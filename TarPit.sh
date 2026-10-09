#!/bin/bash
#
# Apache TarPit Honeypot
# © 2025-2026 Andrew P. Butchart (A. Butchart Consulting)
# Released under the MIT License (see LICENSE file for details)
#
wrkBinPath=$(dirname "$(realpath "$0")");
wrkBinFile=$(basename "$(realpath "$0")" .sh);

# Since not all visitors to the TarPit go through register_shutdown_function add on arbitrary duration entries for them
# Configuration Paths
TARPIT_JSON="/var/www/html/.Data/TarPit.json"
DURATIONS_JSON="/var/www/html/.Data/TarPit_Durations.json"

[ ! -f "$TARPIT_JSON" ] && exit 0

# Step 1: Dump all physically active network IPs to a sorted lookup file
# Universal parser supporting native IPv4, IPv4-mapped IPv6, and native IPv6 addresses
# Step 1: Dump all physically active network IPs to a sorted lookup file
# Uses sed to dynamically strip the final colon and port number from the end of the line
ss -ant state established '( sport = :80 or sport = :443 )' | \
    awk '{print $4}' | \
    sed -e 's/^\[::ffff://' -e 's/^\[//' -e 's/\]//' \
        -e 's/:[^:]*$//' | \
    grep -vE '^Address|^Local' | \
    sort -u > "${wrkBinPath}/temp/active_network_ips.txt"

# Step 2: Use jq to pull out ALL sessions from the master ledger, BUT instantly exclude 
# any sessions whose IPs are currently active on the network card. 
# We output a sorted list of potential ghost session_ids.
# Change --argfile to --slurpfile (slurp reads the file array into a single variable)
jq -r --slurpfile active_ips "${wrkBinPath}/temp/active_network_ips.txt" \
    'select(.ip_address as $ip | $active_ips | index($ip) | not) | .session_id' \
    "$TARPIT_JSON" 2>/dev/null | sort > "${wrkBinPath}/temp/potential_ghost_ids.txt"

# Step 3: Get a sorted list of session_ids that have already properly exited
jq -r '.session_id' "$DURATIONS_JSON" 2>/dev/null | sort > "${wrkBinPath}/temp/completed_ids.txt"

# Step 4: The Core Diff. 'comm -23' outputs lines unique to File 1 (potential ghosts) 
# that do NOT exist in File 2 (already completed). This isolates our true ghosts.
comm -23 "${wrkBinPath}/temp/potential_ghost_ids.txt" "${wrkBinPath}/temp/completed_ids.txt" > "${wrkBinPath}/temp/true_ghost_ids.txt"

# Step 5: If true ghosts exist, loop ONLY over the isolated subset
if [ -s "${wrkBinPath}/temp/true_ghost_ids.txt" ]; then
    
    echo "[Housekeeping] Found $(wc -l < "${wrkBinPath}/temp/true_ghost_ids.txt") ghost sessions. Processing delta subset..."

    # Loop through only the rare ghost IDs
	ONE_HOUR_AGO=$(date +%s -d "1 hour ago")
	while read -r SESSION_ID; do
        [ -z "$SESSION_ID" ] && continue

        # Pull the absolute matching record from your master ledger using grep
        SESSION_LINE=$(grep -F "\"session_id\":\"$SESSION_ID\"" "$TARPIT_JSON" | head -n 1)
        [ -z "${SESSION_LINE}" ] && continue
		#echo "${SESSION_LINE}";
        # Extract values using your verified bulk TSV pattern, but from just this single line
		IFS=$'\t' read -r HOST IP_ADDRESS START_TIME REQ_URL < <(echo "${SESSION_LINE}" | jq -r '.host + "\t" + .ip_address + "\t" + .timestamp + "\t" + (.requested_url // .request)' 2>/dev/null)
        [ -z "$IP_ADDRESS" ] && continue
		SESSION_EPOCH=$(date -d "$START_TIME" +%s 2>/dev/null);
		[ -z "$SESSION_EPOCH" ] && continue

        # Only process if this specific record is genuinely older than 1 hour
        if [ "$SESSION_EPOCH" -lt "$ONE_HOUR_AGO" ]; then
			# Back-calculate the estimated end time (forcing a standard 3-second duration fallback)
			END_TIME=$(date -d "${START_TIME} + 3 seconds" "+%Y-%m-%d %H:%M:%S" 2>/dev/null)
			DURATION_SEC=3
			DURATION_TEXT="00:00:03"

			# Compile the JSON record using your exact verified template layout
			GHOST_JSON=$(jq -cn \
				--arg sid "${SESSION_ID}" \
				--arg ip "${IP_ADDRESS}" \
				--arg host "${HOST}" \
				--arg url "${REQ_URL}" \
				--arg start "${START_TIME}" \
				--arg endtime "${END_TIME}" \
				--arg durtext "${DURATION_TEXT}" \
				--argjson dur "${DURATION_SEC}" \
				'{"session_id": $sid, "ip_address": $ip,"host":$host, "request": $url, "timestamp_start": $start, "timestamp_end": $endtime, "duration_seconds": $dur, "duration_text": $durtext, "status": "GHOST_EXIT"}'\
				);

			# Atomically append the ghost log entry safely
			sync "/var/www/html/.Data/";
			echo "$GHOST_JSON" >> "$DURATIONS_JSON"
			chmod 666 "$DURATIONS_JSON"
			chown www-data:www-data "$DURATIONS_JSON"
			echo "[Housekeeping] Logged ghost exit: $IP_ADDRESS - ${START_TIME} - ${REQ_URL}"
		fi
    done < "${wrkBinPath}/temp/true_ghost_ids.txt"
    echo "[Housekeeping] Delta batch sync complete."
else
    echo "[Housekeeping] No ghost sessions found this hour. All quiet on the Citadel."
fi

# Purge the TarPit files

wrkLines=$( cat "/var/www/html/.Data/TarPit.json" | wc -l);
if (( ${wrkLines} > 30000 )); then
	# Calculate the cutoff timestamp for 1 month ago (in seconds)
	CUTOFF=$(date -d "1 month ago 00:00:00" +%s)
	sync "/var/www/html/.Data/";
	jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit.json" | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit.json"
	#
	sync "/var/www/html/.Data/";
	jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit_404.json" | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit_404.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit_404.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit_404.json"
	#
	/usr/bin/php "${wrkBinPath}/TarPitPurge.php";
	chmod 666 "/var/www/html/.Data/TarPit_Durations.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit_Durations.json"

	#
fi

# merge in the bytes actually served
/usr/bin/php "${wrkBinPath}/TarPitBytes.php";
chmod 666 "/var/www/html/.Data/TarPit_Durations.json"
chown www-data:www-data "/var/www/html/.Data/TarPit_Durations.json"

# now create STIX compliant files
/usr/bin/php "${wrkBinPath}/TarPitToSTIX.php" "30d";
/usr/bin/php "${wrkBinPath}/TarPitToSTIX.php" "7d";
/usr/bin/php "${wrkBinPath}/TarPitToSTIX.php" "24h";

# purge the subnet folder for anyting over 5 days old to reduce creep and to ensure fresh geographic information
sync /var/www/html/.Data/TarPit/
find /var/www/html/.Data/TarPit/ -type f -name "*.geo.json" -mtime +5 -delete

# check for smarter bots
# Execute jq and capture the filename, session metadata, and payload vectors
ALERTS=$(jq -r 'select((._POST and (._POST | length > 0)) or (._COOKIE and (._COOKIE | length > 0)) or (._FILES and (._FILES | length > 0))) | "🚨 FILE: \(input_filename) | SESSION: \(.session_id) | SRC: \(._SERVER.REMOTE_ADDR):\(._SERVER.REMOTE_PORT) | TARGET: \(._SERVER.REQUEST_URI) | DETECTED: [\(if (._POST and ._POST|length>0) then "POST " else "" end)\(if (._COOKIE and ._COOKIE|length>0) then "COOKIE " else "" end)\(if (._FILES and ._FILES|length>0) then "FILES" else "" end)]"' /var/www/html/.Data/TarPit/*.vars.json 2>/dev/null)

if [ -n "${ALERTS}" ]; then
    /usr/bin/python3 ${wrkBinPath}/../utility/gMailSend.py "andrew@floatingbear.ca" "" "🚨 Tarpit Deep Vector Threat Alert!" "${ALERTS}";

    # OPTIONAL FUTURE HOOK:
    # Because input_filename dumps the exact path, you can easily loop through 
    # ${ALERTS} later to move or compress those files out of the active directory 
    # so they do not alert you again next hour.
fi

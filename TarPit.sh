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

echo "$(date +"%Y-%m-%d %H:%M:%S") - Starting TarPit Housekeeping";

echo "$(date +"%Y-%m-%d %H:%M:%S") - Ghost Check";
ss -ant state established '( sport = :80 or sport = :443 )' | \
    awk '{print $4}' | \
    sed -e 's/^\[::ffff://' -e 's/^\[//' -e 's/\]//' \
        -e 's/:[^:]*$//' | \
    grep -vE '^Address|^Local' | \
    sort -u > "${wrkBinPath}/temp/active_network_ips.txt"

# Step 2: Use --rawfile to read plain text IPs safely and build the lookup array natively
jq -r --rawfile active_data "${wrkBinPath}/temp/active_network_ips.txt" '
    # Split the raw multi-line text block by newlines to build a clean index array
    ($active_data | split("\n")) as $clean_ips |
    
    # Select lines where the session IP does not exist in our network array
    select(.ip_address as $ip | $clean_ips | index($ip) | not) | .session_id
' "$TARPIT_JSON" 2>/dev/null | sort > "${wrkBinPath}/temp/potential_ghost_ids.txt"

# Step 3: Get a sorted list of session_ids that have already properly exited
jq -r '.session_id' "$DURATIONS_JSON" 2>/dev/null | sort > "${wrkBinPath}/temp/completed_ids.txt"

comm -23 "${wrkBinPath}/temp/potential_ghost_ids.txt" "${wrkBinPath}/temp/completed_ids.txt" > "${wrkBinPath}/temp/true_ghost_ids.txt"

# Step 5: If true ghosts exist, loop ONLY over the isolated subset
if [ -s "${wrkBinPath}/temp/true_ghost_ids.txt" ]; then
    echo "$(date +"%Y-%m-%d %H:%M:%S") - Ghost Check Found $(wc -l < "${wrkBinPath}/temp/true_ghost_ids.txt") ghost sessions. Processing delta subset..."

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
			GHOST_JSON=$(jq -cn \
				--arg sid "${SESSION_ID}" \
				--arg ip "${IP_ADDRESS}" \
				--arg host "${HOST}" \
				--arg url "${REQ_URL}" \
				--arg start "${START_TIME}" \
				'{"session_id": $sid, "ip_address": $ip,"host":$host, "request": $url, "timestamp_start": $start, "status": "GHOST_EXIT"}'\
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
    echo "[Housekeeping] No ghost sessions found this hour."
fi

# merge in the bytes actually served
echo "$(date +"%Y-%m-%d %H:%M:%S") - Update with bytes served";
/usr/bin/php "${wrkBinPath}/TarPitBytes.php";
chmod 666 "/var/www/html/.Data/TarPit_Durations.json"
chown www-data:www-data "/var/www/html/.Data/TarPit_Durations.json"

# check for smarter bots
# Execute jq and capture the filename, session metadata, and payload vectors
echo "$(date +"%Y-%m-%d %H:%M:%S") - Pull BOTS that are trying to do something";
ALERTS=$(jq -r '
select(
  ((._POST | type == "object" or type == "array") and (._POST | length > 0)) or 
  ((._COOKIE | type == "object" or type == "array") and (._COOKIE | length > 0)) or 
  ((._FILES | type == "object" or type == "array") and (._FILES | length > 0))
) | 
"\(input_filename)|\(._SERVER.SERVER_ADMIN)| 🚨 SESSION: \(.session_id) | SRC: \(._SERVER.REMOTE_ADDR):\(._SERVER.REMOTE_PORT) | TARGET: \(._SERVER.REQUEST_URI) | DETECTED: [\(if (._POST | type == "object" or type == "array") and (._POST | length > 0) then "POST " else "" end)\(if (._COOKIE | type == "object" or type == "array") and (._COOKIE | length > 0) then "COOKIE " else "" end)\(if (._FILES | type == "object" or type == "array") and (._FILES | length > 0) then "FILES" else "" end)]"' /var/www/html/.Data/TarPit/*.vars.json 2>/dev/null)

if [ -n "${ALERTS}" ]; then
	#echo "${ALERTS}";
	AlertsList="";
	AdminArray=();
	declare -A seen_contacts=();
    while IFS='|' read -r file contact A B C; do
		printf -v AlertsList "%s%s|%-28s|%s\n" "$AlertsList" "$A" "$B" "$C"
        # Extract filename and remove leading/trailing spaces cleanly
		if [ -n "${contact}" ]; then
			if [ -z "${seen_contacts[$contact]}" ]; then
				seen_contacts["$contact"]=1  # Mark as seen
				AdminArray+=("$contact")      # Correct way to push to an array
			fi
		fi
        if [ -f "${file}" ]; then
            echo "Archiving & Purging: ${file}"
            jq -c . "${file}" >> /var/www/html/.Data/TarPit_Baddies.json < /dev/null;
            rm "${file}";
        fi
    done <<< "$ALERTS"
	printf -v AlertsList "%s\nMoved To Baddies File\n" "$AlertsList"
	AdminList=$(IFS=,; echo "${AdminArray[*]}")
    /usr/bin/python3 ${wrkBinPath}/../utility/gMailSend.py "andrew@abutchartconsulting.com" "${AdminList}" "🚨 Tarpit Tier 2 Alert!" "${AlertsList}";
fi

echo "$(date +"%Y-%m-%d %H:%M:%S") - Check where else a bad bot may have wandered";
sync "/var/www/html/.Data/";
CUTOFF=$(date -d "3 hours ago 00:00:00" +%s)
TRAPPED_IPS=$(jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit.json" | jq -r '.ip_address' | sort -u);
if [ -n "${TRAPPED_IPS}" ]; then
    grep -F -f <(echo "${TRAPPED_IPS}") "/var/www/html/.Data/TarPit_404.json" > "/var/www/html/.Data/TarPit_404.json.move";
    if [ -s "/var/www/html/.Data/TarPit_404.json.move" ]; then
		echo "$(date +"%Y-%m-%d %H:%M:%S") - Moving data";
		sync "/var/www/html/.Data/";
		cat "/var/www/html/.Data/TarPit_404.json.move" >> "/var/www/html/.Data/TarPit.json";
		chmod 666 "/var/www/html/.Data/TarPit.json"
		chown www-data:www-data "/var/www/html/.Data/TarPit.json"

		Sessions=$(jq -r '.session_id' "/var/www/html/.Data/TarPit_404.json.move");
		if [ -n "${Sessions}" ]; then
			grep -F -v -f <(echo "${Sessions}") "/var/www/html/.Data/TarPit_404.json" > "/var/www/html/.Data/TarPit_404.json.new";
			mv "/var/www/html/.Data/TarPit_404.json.new" "/var/www/html/.Data/TarPit_404.json";
			chmod 666 "/var/www/html/.Data/TarPit_404.json"
			chown www-data:www-data "/var/www/html/.Data/TarPit_404.json"
		fi
	fi
	rm "/var/www/html/.Data/TarPit_404.json.move";
fi

# update the targets list
echo "$(date +"%Y-%m-%d %H:%M:%S") - Pull BOTS that are trying to do something";
jq -r -s '
  map(.request |= sub("\\.[a-zA-Z0-9_]{1,5}$"; "")) |
  group_by(.request)[] | 
  ([.[].duration_seconds] | sort) as $sorted |
  ($sorted | length) as $len |
  (if $len % 2 == 0 then ($sorted[$len/2] + $sorted[$len/2 - 1]) / 2 else $sorted[$len/2 | floor] end) as $median |
  [ .[0].request, $sorted[0], $sorted[-1], $median ] | 
  @tsv
' /var/www/html/.Data/TarPit_Durations.json | grep -v -E $'^\/\t' > /var/www/html/.Data/TarPit_Targets.tsv
#
# now create STIX compliant files
echo "$(date +"%Y-%m-%d %H:%M:%S") - STIX Files";
/usr/bin/php "${wrkBinPath}/TarPitToSTIX.php" "30d";
/usr/bin/php "${wrkBinPath}/TarPitToSTIX.php" "7d";
/usr/bin/php "${wrkBinPath}/TarPitToSTIX.php" "24h";


if [ "$(date +%H)" = "03xxx" ]; then      # date-based retention only needs one run a day
	RETAIN_DAYS=35
	ARCHIVE_DIR="/var/www/html/.Data/archive"
	mkdir -p "$ARCHIVE_DIR"
	CUTOFF=$(date -d "${RETAIN_DAYS} days ago 00:00:00" +%s)
	for NAME in TarPit TarPit_404 TarPit_Durations; do
		SRC="/var/www/html/.Data/${NAME}.json"
		TS="timestamp"; [ "$NAME" = "TarPit_Durations" ] && TS="timestamp_start"
		echo "$(date +"%Y-%m-%d %H:%M:%S") - Archive and purge ${NAME}"
		sync "/var/www/html/.Data/"
		# 1. lines older than the cutoff are appended to one archive file per day
		jq -r --argjson cutoff "$CUTOFF" --arg ts "$TS" 'select((.[$ts] | sub(" "; "T") + "Z" | fromdateiso8601) < $cutoff) | .[$ts][0:10] + "\t" + tojson' "$SRC" \
			| awk -F'\t' -v dir="$ARCHIVE_DIR" -v name="$NAME" '{print $2 >> (dir "/" name "_" $1 ".json")}'
		# 2. everything newer stays live, validated by Sweetums as before
		jq -c --argjson cutoff "$CUTOFF" --arg ts "$TS" 'select((.[$ts] | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "$SRC" | "${wrkBinPath}/../utility/Sweetums.sh" "$SRC" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log"
		chmod 666 "$SRC"; chown www-data:www-data "$SRC"
	done
	# compress finished days; no -f, so an existing .gz is never overwritten
	find "$ARCHIVE_DIR" -name '*.json' -mtime +2 -exec gzip {} \;
fi

# Purge the TarPit files
wrkLines=$( cat "/var/www/html/.Data/TarPit.json" | wc -l);
if (( ${wrkLines} > 30000 )); then
	echo "$(date +"%Y-%m-%d %H:%M:%S") - Purge Old Data";
	# Calculate the cutoff timestamp for 1 month ago (in seconds)
	CUTOFF=$(date -d "1 month ago 00:00:00" +%s)
	sync "/var/www/html/.Data/";
	jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit.json" | tail -n 20000 | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit.json"
	#
	sync "/var/www/html/.Data/";
	jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit_404.json" | tail -n 20000 | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit_404.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit_404.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit_404.json"
	#
	sync "/var/www/html/.Data/";
	jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp_start | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit_Durations.json" | tail -n 20000 | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit_Durations.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit_Durations.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit_Durations.json"

	#
fi
# purge the subnet folder for anyting over 5 days old to reduce creep and to ensure fresh geographic information
sync /var/www/html/.Data/TarPit/
find /var/www/html/.Data/TarPit/ -type f -name "*.geo.json" -mtime +5 -delete
find /var/www/html/.Data/TarPit/ -type f -name "*.vars.json" -mtime +5 -delete
echo "$(date +"%Y-%m-%d %H:%M:%S") - TarPit Maintenance Complete";


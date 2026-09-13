#!/bin/bash
#
# Apache TarPit Honeypot
# © 2025-2026 Andrew P. Butchart (A. Butchart Consulting)
# Released under the MIT License (see LICENSE file for details)
#
wrkBinPath=$(dirname "$(realpath "$0")");
wrkBinFile=$(basename "$(realpath "$0")" .sh);
#
# Purge the TarPit files

wrkLines=$( cat "/var/www/html/.Data/TarPit.json" | wc -l);
if (( ${wrkLines} > 40000 )); then
	# Calculate the cutoff timestamp for 1 month ago (in seconds)
	CUTOFF=$(date -d "1 month ago 00:00:00" +%s)
	sync "/var/www/html/.Data/";
	jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit.json" | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit.json"
	#
	jq --slurpfile main "/var/www/html/.Data/TarPit.json" -c '
	  ($main | reduce .[] as $x ({}; if $x.session_id then .[$x.session_id] = true else . end)) as $valid_ids 
	  | select(.session_id != null and $valid_ids[.session_id])
	' "/var/www/html/.Data/TarPit_Durations.json" | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit_Durations.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit_Durations.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit_Durations.json"

	sync "/var/www/html/.Data/";
	jq -c --argjson cutoff "$CUTOFF" 'select((.timestamp | sub(" "; "T") + "Z" | fromdateiso8601) >= $cutoff)' "/var/www/html/.Data/TarPit_404.json" | "${wrkBinPath}/../utility/Sweetums.sh" "/var/www/html/.Data/TarPit_404.json" 2>> "${wrkBinPath}/../utility/logs/Sweetums.log";
	chmod 666 "/var/www/html/.Data/TarPit_404.json"
	chown www-data:www-data "/var/www/html/.Data/TarPit_404.json"
	#
fi

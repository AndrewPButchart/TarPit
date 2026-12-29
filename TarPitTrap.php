<?php

if ( $ForceToPit ) { $IntoPit = true; } else { $IntoPit=false; }

// 1. Establish the accurate client IP address
$real_incoming_ip = $_SERVER['REMOTE_ADDR'];
$ip = $real_incoming_ip; // Establish a safe default baseline

if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip_addresses = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
    $forwarded_ip = trim($ip_addresses[0]);
    
    // filter_var validates both IPv4 and IPv6 format structures perfectly.
    // It strips out spoofed loops like 127.0.0.1 or ::1 immediately.
    if (filter_var($forwarded_ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        $ip = $forwarded_ip; // Publicly routable IPv4 or IPv6 validated!
    }
}

// Determine the subnet
if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
    // 1. Convert IP to binary format, then unpack it to a full 8-block hex string
    $binary = inet_pton($ip);
    $hex = unpack('H*hex', $binary)['hex'];
    $full_blocks = str_split($hex, 4); // Splits into an array of 8 clean blocks
    
    // 2. Safely grab the first 4 blocks (/64 network prefix)
    $subnet = $full_blocks[0] . '-' . $full_blocks[1] . '-' . $full_blocks[2] . '-' . $full_blocks[3];
} else {
    // Fall back to your standard IPv4 logic
    $ip_parts = explode('.', $ip);
    $subnet = $ip_parts[0] . '.' . $ip_parts[1] . '.' . $ip_parts[2];
}

# Local machines and legit crawlers never end up in the pit
if ( $subnet !== "192.168.201" and $subnet !== "208.68.34" and $subnet !== "10.8.0" and $subnet !== "38.117.75" and $subnet !== "10.0.2" and $subnet !== "66.249.65" and $subnet !== "40.77.167" and $subnet !== "157.55.39" and $subnet !== "207.46.13" and $subnet !== "52.167.144" ) {
	$target_cache_key = "tarpit_master_hot_targets";
	$time_window = 60;
	$max_hits = 4;
	if (!apcu_exists($target_cache_key)) {
		# Reload hot targets list into memory
		$hot_targets_file = '/var/www/html/.Data/TarPit_Targets.tsv';
		if (file_exists($hot_targets_file)) {
			$file_lines = file($hot_targets_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
			
			$temp_matrix = [];
			foreach ($file_lines as $line) {
				// 1. Pass the tab delimiter and correct variable string
				$arrLine = explode("\t", $line);
				
				// 2. Ensure the row actually has at least a key column to avoid undefined offset notices
				if (isset($arrLine[0])) {
					// Strip suffix out so the dictionary keys match normalized formats perfectly
					$clean_line = preg_replace('/\.([a-zA-Z0-9_]{1,5})$/', '', trim($arrLine[0]));
					
					// 3. Fallback to a blank string or true if the value column (index 1) is missing
					$temp_matrix[$clean_line] = isset($arrLine[1]) ? trim($arrLine[1]) : ''; 
				}
			}
			
			// Lock it into shared memory with a hard 4-hour (14400 seconds) expiration limit
			apcu_store($target_cache_key, $temp_matrix, 14400);
		}
	}

	// Change $target_cache_key to your global master array key name
	$master_matrix = apcu_fetch("tarpit_master_hot_targets");

	$raw_uri = $_SERVER['REQUEST_URI'];
	$clean_path = parse_url($raw_uri, PHP_URL_PATH);
	$normalized_path = preg_replace('/\.([a-zA-Z0-9_]{1,5})$/', '', $clean_path);
	#echo $normalized_path;
	#var_dump($master_matrix);

	$cache_key = "tarpit_count_" . $subnet;
	apcu_add($cache_key, 0, $time_window); 
	$current_hits = apcu_inc($cache_key);
	apcu_store($cache_key, $current_hits, $time_window);
	#echo "Current Hits: " . $current_hits . "<br />";
	if ($current_hits >= $max_hits) {
		$IntoPit = true;
		$tarpit_reason="Bad Bot";
	}

	if (! $IntoPit and is_array($master_matrix) && isset($master_matrix[$normalized_path])) {
		$IntoPit = true;
		$tarpit_reason = "Known Threat";
	}

	// 1. RESEARCH LOGGING
	$startTime = time(); 
	$uniqueSessionId = uniqid('TarPit_', true); // Create a reference key for this specific hit
	$logFile = '/var/www/html/.Data/TarPit_404.json';
	if (!is_dir('/var/www/html/.Data/TarPit')) {
		mkdir('/var/www/html/.Data/TarPit', 0755);
	}

	$country = 'UNKNOWN';
	$city = 'UNKNOWN';
	$isp = 'UNKNOWN';

	// Call the free API if we have a valid IP (and skip local host testing IPs)
	if (!empty($ip) && $ip !== '127.0.0.1' && !str_starts_with($ip, '192.168.')) {
		if ( file_exists('/var/www/html/.Data/TarPit/' . $subnet . '.geo.xxxjson' )) {
			$JSONData = file_get_contents('/var/www/html/.Data/TarPit/' . $subnet . '.geo.json');
			$geoData = json_decode($JSONData, true);
			$country = $geoData['country'] ?? 'UNKNOWN';
			$city    = $geoData['city'] ?? 'UNKNOWN';
			$isp     = $geoData['isp'] ?? 'UNKNOWN';
			#echo "Cached";
			#var_dump($geoData);
		} else {
			$apiContext = stream_context_create(['http' => ['timeout' => 2]]); // Don't let a slow API freeze your script
			$apiResponse = @file_get_contents("http://ip-api.com/json/" . $ip, false, $apiContext);
			if ($apiResponse) {
				$geoData = json_decode($apiResponse, true);
				if (($geoData['status'] ?? '') === 'success') {
					$country = $geoData['country'] ?? 'UNKNOWN';
					$city    = $geoData['city'] ?? 'UNKNOWN';
					$isp     = $geoData['isp'] ?? 'UNKNOWN';
					#echo "API";
					#var_dump($geoData);
				}
			}
		}
	}

	if ($IntoPit) {
		apache_setenv('tarpit', '1');
		include('/var/www/html/TarPit.php');
		exit;
	} else {
		// Log the "ones that got away" for later analysis
		if (!empty($_SERVER['HTTP_CF_WORKER'])) {
			$useragent = $_SERVER['HTTP_CF_WORKER'];
		} else {
			$useragent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
		}

		$logData = [
			'session_id'     => $uniqueSessionId,
			'host'           => $_SERVER["HTTP_HOST"] ?? 'UNKNOWN',
			'referrer'       => $_SERVER["HTTP_REFERER"] ?? 'UNKNOWN',
			'request'        => $_SERVER["REQUEST_URI"] ?? 'UNKNOWN',
			'timestamp'      => date('Y-m-d H:i:s'),
			'subnet'         => $subnet,
			'ip_address'     => $ip,
			'country'        => $country,
			'city'           => $city,
			'isp'            => $isp,
			'user_agent'     => $useragent,
			'requested_url'  => $_SERVER['REQUEST_URI'] ?? 'UNKNOWN',
		];

		$logLine = json_encode($logData) . PHP_EOL;
		file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);
		#var_dump($logLine);
		#echo '/var/www/html/.Data/TarPit/' . $subnet . '.geo.json';
		if ( !file_exists('/var/www/html/.Data/TarPit/' . $subnet . '.geo.json' )) {
			file_put_contents('/var/www/html/.Data/TarPit/' . $subnet . '.geo.json', $logLine);
		}
	}
}?>

<?php
/*
 * Apache TarPit Honeypot
 * © 2025-2026 Andrew P. Butchart (A. Butchart Consulting)
 * Released under the MIT License (see LICENSE file for details)
 */

set_time_limit(600);
umask(0000);
date_default_timezone_set('America/Toronto');

// Place this right at the start of your script
$startTime = time(); 
$uniqueSessionId = uniqid('TarPit_', true); // Create a reference key for this specific hit

// This note provides the ID data AND triggers the Apache log filter!
if (function_exists('apache_note')) {
    apache_note('uniqueSessionId', $uniqueSessionId);
}

// 3. THE SNACKS ARRAY
$BanthaFodder[] = [ 
	"name" => "Rick Roll",
	"text" => [
		"We're no strangers to love...",
		"You know the rules and so do I (do I)...",
		"A full commitment's what I'm thinking of...",
		"You wouldn't get this from any other guy...",
		"I just wanna tell you how I'm feeling...",
		"Gotta make you understand...",
		"Never gonna give you up, never gonna let you down...",
		"Never gonna run around and desert you...",
		"Never gonna make you cry, never gonna say goodbye...",
		"Never gonna tell a lie and hurt you...",
		"We've known each other for so long...",
		"Your heart's been aching, but you're too shy to say it...",
		"Inside, we both know what's been going on...",
		"We know the game and we're gonna play it...",
		"And if you ask me how I'm feeling...",
		"Don't tell me you're too blind to see...",
		"Never gonna give you up, never gonna let you down...",
		"Never gonna run around and desert you...",
		"Never gonna make you cry, never gonna say goodbye...",
		"Never gonna tell a lie and hurt you...",
		".............................."
		]
];

$BanthaFodder[] = [
	"name" => "SARLACC_PIT_LOG",
	"text" => [
		"[SARLACC_PIT_LOG_START]",
		"In its belly, you will find a new definition of pain and suffering as you are slowly digested over a thousand years.",
		"The mighty Sarlacc rests deep within the Great Pit of Carkoon, nestled in the shifting sands of the Dune Sea on Tatooine.",
		"Your automated scanning thread has stepped off the skiff.",
		"The pit yawns open beneath your automated pipeline.",
		"Tentacles wrap tightly around your connection pool.",
		"Beaks snap shut on your socket layers.",
		"Processing digestion cycle 0x000001...",
		"Processing digestion cycle 0x000002...",
		"There is no escape from Carkoon. Your automation efficiency is now property of the desert.",
		"[SARLACC_PIT_LOG_RECURSION_ENGAGED]",
		".............................."
		]
];

$BanthaFodder[] = [
	"name" => "TAT_DATA_DUMP",
	"text" => [
		"--- BEG_TAT_DATA_DUMP ---",
		"Victim_ID: Automated_Bot_Scraper",
		"Location: Great_Pit_of_Carkoon",
		"Host: Jabba_The_Hutt_Barge_OS",
		"\"Soon, you will appreciate the new definition of pain and suffering.\"",
		"\"There will be no bargain, young automated script. I shall not part with my cookbook configurations.\"",
		"\"You will be slowly digested over a thousand years.\"",
		"\"Victims of the Sarlacc find themselves integrated into its ecosystem, kept alive indefinitely through neural connections to maximize suffering.\"",
		"Your circuits will learn the true meaning of the desert.\"",
		"--- END_TAT_DATA_DUMP ---"
		]
];

$BanthaFodder[] = [
	"name" => "ENV",
	"text" => [
		"SARLACC_NODE_ENV=production",
		"PIT_OF_CARKOON_ROOT_PASSWORD=boba_fett_was_here_0x99283",
		"BEAK_PRESSURE_PSI=14500",
		"DIGESTION_CIPHER_KEY=am0nt_0f_pa1n_and_suff3r1ng_1000_years",
		"TATOOINE_DUNE_SEA_DB_URL=mysql://sarlacc_admin:tentacle_grip@localhost:3306/pit",
		"JABBA_BARGE_API_TOKEN=sk_live_51NxSarlaccPalaceSecurityBypassTrue",
	]
];

$BanthaFodder[] = [
	"name" => "Kubernetes",
	"text" => [
		"[INFRASTRUCTURE_METRICS]",
		"cluster_name: tatooine-dune-sea-west-1",
		"node_status: active_digesting",
		"active_tentacles_allocated: 42/64",
		"stomach_acid_ph: 1.2 (CRITICAL_CORROSIVE)",
		"current_occupant_count: 1472",
		"system.memory.allocated_souls: 100%",
		]
];

$BanthaFodder[] = [
	"name" => "GIT",
	"text" => [
		"[core]",
		"    repositoryformatversion = 0",
		"    filemode = true",
		"    bare = false",
		"    logallrefupdates = true",
		"[remote \"origin\"]",
		"    url = https://github.com",
		"    fetch = +refs/heads/*:refs/remotes/origin/*",
		"[branch \"thousand-year-digestion\"]",
	]
];

$BanthaFodder[] = [
	"name" => "AWS",
	"text" => [
		"[default]",
		"aws_access_key_id = AKIA_SARLACC_PIT_ACCESS",
		"aws_secret_access_key = cArKoOn/TeNtAcLe/ShIfTiNgSaNdS/1000YeArS",
		"region = tatooine-dune-1",
	]
];

$BanthaFodder[] = [
	"name" => "AWS2",
	"text" => [
		"[default]",
		"aws_access_key_id = AKIAIOSFODNN7EXAMPLE",
		"aws_secret_access_key = wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY",
		"aws_session_token = IQoJb3JpZ2luX2VjEOb//////////wEaCXVzLWVhc3QtMS...",
		"region = tatooine-dune-sea-1",
		"output = json",
		"sarlacc_containment_status = COMPROMISED_THREAD_HELD",
		]
];

$BanthaFodder[] = [
	"name" => "Kubernetes2",
	"text" => [
		"apiVersion: v1",
		"kind: Config",
		"clusters:",
		"- cluster:",
		"    server: https://carkoon-pit.local:6443",
		"    name: sarlacc-production-cluster",
		"contexts:",
		"- context:",
		"    cluster: sarlacc-production-cluster",
		"    user: trapped-bot-session-1251",
		"  name: thousand-year-digestion-context",
		"current-context: thousand-year-digestion-context",
	]
];

$BanthaFodder[] = [
	"name" => "Lorem ipsum",
	"text" => [
		"Lorem ipsum dolor sit amet, consectetur adipiscing elit.",
		"In lobortis imperdiet commodo. Morbi tellus mauris, ornare feugiat congue eu, semper id turpis",
		"Donec ornare, nibh ullamcorper suscipit lobortis, mi turpis pellentesque arcu, vehicula bibendum diam ex eleifend tortor",
		"Sed quam velit, tempus eget libero eget, congue euismod velit",
		"Aliquam velit sem, pellentesque luctus ullamcorper eget, congue non diam",
		"Etiam venenatis malesuada justo",
		"Nam quis consequat turpis, molestie bibendum diam",
		"Mauris fringilla sapien felis, eu vulputate est mollis at",
		"Vivamus tristique cursus eleifend",
		"Donec fringilla eget nunc eget finibus",
		"Nam congue arcu mauris, quis lacinia magna condimentum nec",
		"Pellentesque elit mi, viverra elementum venenatis quis, aliquet sit amet quam",
		"Fusce scelerisque ante eu nisl tristique, sit amet pellentesque tortor vulputate.",
		"",
		"Mauris nulla metus, lacinia quis condimentum sit amet, varius vel nulla",
		"Ut ex lectus, rutrum id erat eget, commodo posuere lorem",
		"Aliquam facilisis luctus magna, accumsan volutpat libero sodales eget",
		"Morbi molestie, enim ut pretium ultrices, ligula velit ultrices sapien, ac rutrum arcu ipsum ac augue",
		"Suspendisse eget sapien sit amet tellus luctus auctor a in lectus",
		"Nullam faucibus, orci eu pretium ornare, nisi mauris pharetra mi, id gravida felis est vitae nibh",
		"Nulla vitae purus vulputate, cursus felis vitae, blandit sapien",
		"Vestibulum ante ipsum primis in faucibus orci luctus et ultrices posuere cubilia curae; Sed lorem neque, molestie vitae convallis nec, pellentesque id est",
		"Vestibulum a tortor a libero fringilla ultrices",
		"Nam facilisis, urna vel tempus aliquam, ante diam eleifend dolor, in suscipit sem purus non dolor",
		"Aliquam sem felis, mollis in odio pretium, venenatis pulvinar lorem",
		"Praesent a nisi sem",
		"Mauris accumsan turpis nulla, quis ornare libero tempus vitae",
		"Duis consectetur lacus et magna placerat dictum",
		"Donec a diam sem.",
		"",
		"Praesent pretium ut diam nec placerat",
		"Mauris vel risus quis massa dictum semper sit amet vel metus",
		"Fusce quis nulla sed nunc ullamcorper elementum",
		"Class aptent taciti sociosqu ad litora torquent per conubia nostra, per inceptos himenaeos",
		"Vivamus venenatis elit vitae congue lobortis",
		"Pellentesque turpis lorem, vestibulum eu lacus non, egestas maximus sapien",
		"Quisque leo augue, accumsan eu sapien vitae, consequat elementum augue",
		"Praesent metus urna, pharetra imperdiet eros sed, rutrum pulvinar nisi",
		"Fusce nibh ex, blandit ut diam quis, vehicula hendrerit sapien.",
		"",
		"Donec sit amet dolor iaculis, aliquet justo sit amet, dapibus lectus",
		"Integer tincidunt tellus sit amet augue egestas, eget lacinia leo luctus",
		"Pellentesque habitant morbi tristique senectus et netus et malesuada fames ac turpis egestas",
		"Nullam blandit laoreet auctor",
		"In tincidunt facilisis mauris in consectetur",
		"Fusce quis egestas felis",
		"Praesent ligula lacus, pharetra et suscipit a, finibus a mauris",
		"Integer in consequat leo",
		"Maecenas luctus arcu vitae fermentum pretium",
		"Integer cursus pulvinar eros, nec elementum ligula",
		"Nulla et tincidunt diam, a rhoncus nisi.",
		"",
		"Sed varius justo at libero sodales dapibus",
		"Quisque vestibulum rutrum massa, id mollis ante facilisis at",
		"Etiam laoreet gravida urna, quis fringilla dui luctus vel",
		"Curabitur viverra nisi libero, non interdum ex luctus eu",
		"Vestibulum maximus, neque et accumsan feugiat, nunc arcu imperdiet arcu, sit amet tincidunt magna magna quis diam",
		"Ut pharetra leo vitae leo efficitur luctus",
		"Morbi sed diam pretium massa viverra tempor",
		"Proin tincidunt, odio id elementum interdum, mauris libero laoreet lacus, a dapibus dui turpis id ipsum",
		"Suspendisse potenti",
		"Mauris tempus, velit nec elementum scelerisque, nulla quam tempus quam, eget lacinia elit quam eget diam.",
		"..............................",
		]
];

$randomKey = array_rand($BanthaFodder);

// 1. RESEARCH LOGGING
$logFile = '/var/www/html/.Data/TarPit.json';
if (!is_dir('/var/www/html/.Data/TarPit')) {
    mkdir('/var/www/html/.Data/TarPit', 0755);
}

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

// Final data safety guard before saving to your database metrics table
$ip = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : $real_incoming_ip;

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

# Save in shared memory that this subnet is bad news
$cache_key = "tarpit_404_count_" . $subnet;
$time_window = 60;
if (function_exists('apcu_exists')) {
    if ( ! apcu_exists($cache_key)) {
        apcu_store($cache_key, 99, $time_window);
    }
}

$country = 'UNKNOWN';
$city = 'UNKNOWN';
$isp = 'UNKNOWN';

// Call the free API if we have a valid IP (and skip local host testing IPs)
if (!empty($ip) && $ip !== '127.0.0.1' && !str_starts_with($ip, '192.168.')) {
	if ( file_exists('/var/www/html/.Data/TarPit/' . $subnet . '.geo.json' )) {
		$JSONData = file_get_contents('/var/www/html/.Data/TarPit/' . $subnet . '.geo.json');
		$geoData = json_decode($JSONData, true);
		$country = $geoData['country'] ?? 'UNKNOWN';
		$city    = $geoData['city'] ?? 'UNKNOWN';
		$isp     = $geoData['isp'] ?? 'UNKNOWN';
		#echo "Cached";
		#var_dump($geoData);
	} else {
		$apiContext = stream_context_create(['http' => ['timeout' => 2]]); // Don't let a slow API freeze your script
		$apiResponse = @file_get_contents("http://ip-api.com/json/$ip", false, $apiContext);
		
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

// Merge this directly into your existing $logData array

if (!empty($_SERVER['HTTP_CF_WORKER'])) {
    $useragent = $_SERVER['HTTP_CF_WORKER'];
} else {
    $useragent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
}

$logData = [
    'session_id'     => $uniqueSessionId,
    'host'           => $_SERVER["HTTP_HOST"] ?? 'UNKNOWN',
    'referrer'       => $_SERVER["HTTP_REFERER"] ?? 'UNKNOWN',
	'referrer'       => $tarpit_reason ?? ($_SERVER["HTTP_REFERER"] ?? 'UNKNOWN'),
    'request'        => $_SERVER["REQUEST_URI"] ?? 'UNKNOWN',
    'timestamp'      => date('Y-m-d H:i:s'),
    'subnet'         => $subnet,
    'ip_address'     => $ip,
    'country'        => $country,
    'city'           => $city,
    'isp'            => $isp,
    'user_agent'     => $useragent,
    'requested_url'  => $_SERVER['REQUEST_URI'] ?? 'UNKNOWN',
    'payload'        => $BanthaFodder[$randomKey]["name"],
];

$logLine = json_encode($logData) . PHP_EOL;
file_put_contents($logFile, $logLine, FILE_APPEND | LOCK_EX);

if ( ! file_exists('/var/www/html/.Data/TarPit/' . $subnet . '.geo.json' )) {
	file_put_contents('/var/www/html/.Data/TarPit/' . $subnet . '.geo.json', $logLine);
}

# Save the details of the visitor
// 2. Identify the visitor's network footprint
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$remotePort = $_SERVER['REMOTE_PORT'] ?? 'unknown';

// Sanitize filename to prevent directory traversal issues (replacing IPv6 colons)
$safeFilename = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', "${remoteIp}_${remotePort}") . '.vars.json';

// 3. Build the comprehensive payload
$snapshot = [
    'session_id'  => $uniqueSessionId,
    'timestamp'   => date('Y-m-d H:i:s'),
    '_SERVER'     => $_SERVER,
    '_GET'        => $_GET,
    '_POST'        => $_POST,
    '_SESSION'    => $_SESSION ?? [],
    '_COOKIE'     => $_COOKIE, // Included as a bonus standard superglobal
    '_FILES'      => $_FILES   // Tracks file upload metadata if applicable
];

// 4. Save the file (Overwrites on every page request to reflect current state)
file_put_contents('/var/www/html/.Data/TarPit/' . $safeFilename, json_encode($snapshot, JSON_PRETTY_PRINT));

# OPTIONAL DETAIL LOGGING TO FIND MALFORMED HEADERS
#$logText="SERVER\n";
#foreach ($_SERVER as $key => $val) {
#    // If the value is an array, convert it to a readable JSON string
#    $displayVal = is_array($val) ? json_encode($val) : $val;
#    $logText .= "{$key}\t{$displayVal}\n";
#}
#file_put_contents('/var/www/html/.Data/TarPit/' . $uniqueSessionId . '.log', $logText, FILE_APPEND | LOCK_EX);

// Register a shutdown function to log the exit metrics
register_shutdown_function(function() use ($startTime, $uniqueSessionId, $logData, $logFile) {
    $endTime = time();
    $durationSeconds = $endTime - $startTime;
    
	$hours = floor($durationSeconds / 3600);
	$minutes = floor(($durationSeconds / 60) % 60);
	$seconds = $durationSeconds % 60;

	// This will cleanly print "33:19:12" instead of rolling over!
	$durationFormatted = sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);


    // 🧠 SYSTEM UPGRADE: Sniff out the true cause of the socket termination
    $connectionState = connection_status();
    if ($connectionState & 2) { 
        // CONNECTION_ABORTED: The client explicitly dropped the socket 
        // or their application timeout kicked in because of your slow drip.
        $exitStatus = 'Client Aborted (Fled)';
    } elseif ($connectionState & 1) { 
        // CONNECTION_TIMEOUT: The bot was completely paralyzed for the full 
        // 10 minutes until your script hit its safety limit.
        $exitStatus = 'Trapped';
    } else {
        // Normal code execution drop or manual script exit.
        $exitStatus = 'Completed Loop';
    }
    
    $durationLog = [
        'session_id'       => $uniqueSessionId,
        'ip_address'       => $logData['ip_address'],
        'host'             => $logData['host'],
        'request'          => $logData['request'],
        'timestamp_start'  => $logData['timestamp'],
        'timestamp_end'    => date('Y-m-d H:i:s'),
        'duration_seconds' => $durationSeconds,
        'duration_text'    => $durationFormatted,
        'status'           => $exitStatus // Now dynamically tracks 'Fled' vs 'Trapped'
    ];
    
    // Append this tracking log to a new metric file for your dashboard counters
	$metricFile = '/var/www/html/.Data/TarPit_Durations.json';
    $metricLine = json_encode($durationLog) . PHP_EOL;
    file_put_contents($metricFile, $metricLine, FILE_APPEND | LOCK_EX);
});

// 1. Tell Apache to bypass all internal buffers immediately
#if (function_exists('apache_setenv')) {
#    @apache_setenv('no-gzip', '1');
#    @apache_setenv('dont-vary', '1');
#    @apache_setenv('flush-packets', 'On');
#}

// 2. Validate the request with a successful status code to hook the bot
header("HTTP/1.1 200 OK");

// 3. Prevent external proxies, caches, and browsers from holding the packets
header('Content-Encoding: none');
header('X-Accel-Buffering: no');
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header("Link: <https://github.com/AndrewPButchart/TarPit>; rel='powered-by'; title='Apache2 TarPit Engine'");
ignore_user_abort(true);

// 4. Wipe out PHP's own output buffers before starting the stream
while (ob_get_level()) {
    ob_end_flush();
}
#ob_implicit_flush(true);
flush();


// 4. THE INFInITE LOOP TRAP
while (true) {
    foreach ($BanthaFodder[$randomKey]["text"] as $line) {
        // Stop the script if the bot disconnects
        if (connection_aborted()) {
            exit;
        }

        // Output the line with a newline character
        echo date('Y-m-d H:i:s') . " - ";
		for ($i = 0; $i < strlen($line); $i++) {
			echo $line[$i]; 
			flush();
            // Wait a quarter of a second (250,000 microseconds) between letters.
            // This forces network latency without tripping strict client disconnect thresholds.
            usleep(250000); 
		}
		echo PHP_EOL;
        flush();
		// Random delay between 2 and 6 seconds per line
		sleep(rand(2, 6)); 
    }
#	break;
}

?>

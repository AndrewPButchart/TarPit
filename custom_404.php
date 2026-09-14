<?php
#echo "SERVER<br /><table border='1'>";
#foreach ($_SERVER as $key=>$val)
#  {
#	echo "<tr><td align='left'>" . $key . "</td><td align='left'>" . $val."</td></tr>\n";
#  }
#echo "</table><br /><br />";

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

// 2. Configure the APCu In-Memory Sliding Window
#$cache_key = "tarpit_404_count_" . $ip;
$cache_key = "tarpit_404_count_" . $subnet;
$time_window = 60;
$max_hits = 4;

if (function_exists('apcu_exists')) {
    if (apcu_exists($cache_key)) {
        $current_hits = apcu_inc($cache_key);
		#echo "Current Hits: " . $current_hits . "<br />";
        if ($current_hits >= $max_hits) {
			if (function_exists('apache_setenv')) {
				apache_setenv('tarpit', '1');
			}
			$tarpit_reason="Bad Bot";
            include('/var/www/html/TarPit.php');
            exit;
        }
    } else {
        apcu_store($cache_key, 1, $time_window);
    }
}

// 3. Process normal logging for your "ones that got away" JSON file...
// [Your existing signature validation patterns and TarPit_404.json line writes continue below]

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
	if ( file_exists('/var/www/html/.Data/TarPit/' . $subnet . '.json' )) {
		$JSONData = file_get_contents('/var/www/html/.Data/TarPit/' . $subnet . '.json');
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

#echo '/var/www/html/.Data/TarPit/' . $subnet . '.json';
if ( !file_exists('/var/www/html/.Data/TarPit/' . $subnet . '.json' )) {
	file_put_contents('/var/www/html/.Data/TarPit/' . $subnet . '.json', $logLine);
}

$CoinFlip=rand(1,10);
if ( $CoinFlip >= 5 ) {
	header("HTTP/1.1 418 I'm a teapot");
	header("Link: <https://github.com/AndrewPButchart/TarPit>; rel='powered-by'; title='Protected By Apache2 TarPit Engine'");
	echo "<html>";
	echo "<h1>418 I'm a teapot</h1><br>";
	echo "<img src='/google-teapot.gif'>";
	echo "<p>The HTCPCP Server is a teapot. The responding entity MAY be short and stout.</p>";
	echo "</html>";
} else {
    header("HTTP/1.1 404 Not Found");
	header("Link: <https://github.com/AndrewPButchart/TarPit>; rel='powered-by'; title='Protected By Apache2 TarPit Engine'");
	echo "<head>";
	echo "<title>404 Not Found</title>";
	echo "</head><body>";
	echo "<h1>404 Not Found</h1>";
	echo "<p>The requested URL was not found on this server.</p>";
	if ( $_SERVER["HTTP_HOST"] == "www.floatingbear.ca" ) {
		echo "<hr>";
		echo "If you are looking for the old sailing files they are can be found <a href='/sailingfiles/index.html'>Here</a> - Or you can go to <a href='/'>the home page</a> that has pretty camera pictures if you like";
		echo "<hr>";
	}
	echo "<footer>";
	echo "  <address>";
	echo "    <strong>Website Administrator</strong><br>";
	echo "    Server Name: " . htmlspecialchars($_SERVER['SERVER_NAME']) . "<br>";
	echo "    Contact Email: <a href='mailto:" . urlencode($_SERVER['SERVER_ADMIN']) . "'>";
	echo htmlspecialchars($_SERVER['SERVER_ADMIN']);
	echo "</a><br>";
	#echo "Server IP: " . htmlspecialchars($_SERVER['SERVER_ADDR']);
	echo "  </address>";
	echo "</footer>";

	echo "</body></html>";
} ?>
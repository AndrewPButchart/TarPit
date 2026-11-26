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

$BanthaFodder[] = [
	"name" => "LiteLLM_AI_Exploit_Bait",
	"text" => [
		"--- # LiteLLM Master Configuration File ---",
		"general_settings:",
		"  master_key: sk-proj-MosEisleyCantinaSecurityOverride0x99283",
		"  allow_user_keys: true",
		"  tarpit_containment_protocol: ENGAGED",
		"",
		"model_list:",
		"  - model_name: gpt-4o-sarlacc",
		"    litellm_params:",
		"      api_base: https://carkoon-pit.local",
		"      api_key: sk-live-TentacleGripThousandYearDigestionCycle...",
		"      rpm: 1000",
		"      description: \"Neural uplink to maximize automated script suffering.\"",
		"",
		"  - model_name: claude-3-5-sonnet-bantha",
		"    litellm_params:",
		"      api_base: https://dune-sea.local",
		"      api_key: ants-sk-live-BobaFettEscapedThePitButYouWillNot...",
		"      max_tokens: 1000000",
		"",
		"router_settings:",
		"  routing_strategy: slow-drip-25ms-latency",
		"  failover_target: http://127.0.0",
		"  status: \"COMPROMISED_THREAD_HELD_BY_ANNOYING_OLD_MAN\"",
	]
];

$BanthaFodder[] = [
	"name" => "Git_Credential_Bait",
	"text" => [
		"--- # Exposed Git Helper Store ---",
		"protocol=https",
		"host=github.com",
		"username=jabba-the-hutt-infrastructure",
		"password=ghp_SarlaccPitSecretTokenThousandYearsOfPain019283",
		"",
		"protocol=ssh",
		"host=gitlab.carkoon-inner-rim.net",
		"username=boba-fett-deployment-pipeline",
		"password=glpat-TentacleGripHoldTightDoNotReleaseConnection",
		"",
		"[credential]",
		"    helper = store --file /home/pi/.git-credentials-cache",
		"    useHttpPath = true",
		"    status = PROBE_CAPTURED_IN_THE_SAND",
		"    system_note = \"Turning 404 into 200 since 2000. Enjoy the tea.\"",
	]
];

$BanthaFodder[] = [
	"name" => "BOUNTY_HUNTER_REGISTRY_SQL",
	"text" => [
		"-- MySQL dump 10.13  Distrib 8.0.32, for Linux (x86_64)",
		"-- Host: localhost    Database: jabba_bounty_exchange",
		"--- ------------------------------------------------------",
		"LOCK TABLES `bounty_registry` WRITE;",
		"INSERT INTO `bounty_registry` VALUES (1,'Boba Fett','Mandalorian','Captured','Han Solo',250000),(2,'Bossk','Trandoshan','Active','Chewbacca',50000);",
		"INSERT INTO `bounty_registry` VALUES (3,'Dengar','Human','Injured','Unknown',12000);",
		"INSERT INTO `bounty_registry` VALUES (4,'IG-88','Assassin_Droid','Malfunctioning','Target_Escaped',150000);",
		"INSERT INTO `bounty_registry` VALUES (5,'Asajj Ventress','Dathomirian','Purged','Raxus_Sec',0);",
		"INSERT INTO `bounty_registry` VALUES (6,'Cad Bane','Duro','Presumed_Dead','Corgan_Files',85000);",
		"UNLOCK TABLES;",
		"-- Processing continuous table stream optimization...",
		"-- Waiting for carbonite freezing block release sequence...",
	]
];

$BanthaFodder[] = [
	"name" => "RSA_PRIVATE_KEY",
	"text" => [
		"-----BEGIN OPENSSH PRIVATE KEY-----",
		"b3BlbnNzaC1rZXktdjEAAAAABG5vbmUAAAAEbm9uZQAAAAAAAAABAAAAMwAAAAtzc2gtcn",
		"NhAAAAAwEAAQAAAhEA0F1M1NhcmxhY2NfUGl0X09mX0Nhcmtvb25fVGVudGFjbGVfR3Jpc",
		"0Nhcmtvb24vVGVudGFjbGUvU2hpZnRpbmdTYW5kcy8xMDAwWWVhcnNfTWlnaHR5X1Nhcmx",
		"hY2NfcmVzdHNfZGVlcF93aXRoaW5fdGhlX0dyZWF0X1BpdF9vZl9DYXJrb29uX25lc3RsZ",
		"WRfaW5fdGhlX3NoaWZ0aW5nX3NhbmRzX29mX3RoZV9EdW5lX1NlYV9vbl9UYXRvb2luZSw",
		"0aGVyZV9pc19ub19lc2NhcGVfZnJvbV9DYXJrb29uLl9Zb3VyX2F1dG9tYXRpb25fZWZma",
		"WNpZW5jeV9pc19ub3dfcHJvcGVydHlfb2ZfdGhlX2Rlc2VydC5fTmV2ZXJfZ29ubmFfZ2l",
		"2ZV95b3VfdXAsX25ldmVyX2dvbm5hX2xldF95b3VfZG93bixfbmV2ZXJfZ29ubmFfcnVuX",
		"Y291cmVfd2lsbF9sZWFybl90aGVfdHJ1ZV9tZWFuaW5nX29mX3RoZV9kZXNlcnQuLS0tLQ",
		"-----END OPENSSH PRIVATE KEY-----"
	]
];

$BanthaFodder[] = [
	"name" => "KUBE_CONFIG",
	"text" => [
		"apiVersion: v1",
		"clusters:",
		"- cluster:",
		"    certificate-authority-data: c2FybGFjY19waXRfMTAwMF95ZWFyc19kaWdlc3Rpb24=",
		"    server: https://infrastructure.local",
		"  name: palace-guard-mesh",
		"contexts:",
		"- context:",
		"    cluster: palace-guard-mesh",
		"    user: jabba-the-hutt-root",
		"  name: barge-navigation-context",
		"current-context: barge-navigation-context",
		"kind: Config",
		"users:",
		"- name: jabba-the-hutt-root",
		"  user:",
		"    token: k8s_live_token_0x99283741_detonate_pipeline_on_read",
	]
];

$BanthaFodder[] = [
	"name" => "JSON",
	"text" => [
		"{",
		"  \"status\": \"digesting\",",
		"  \"pit_name\": \"Great_Pit_of_Carkoon\",",
		"  \"victim_parameters\": {",
		"    \"type\": \"Automated_Scraper_Script\",",
		"    \"neural_link\": \"established\",",
		"    \"suffering_index\": 999.99,",
		"    \"estimated_time_remaining_seconds\": 31536000000000,",
		"    \"digestion_cycles_completed\": [",
		"      0,",
		"      1,",
		"      2,",
		"      3,",
		"      4,",
		"      5,",
		"      \"... waiting for subsequent 25ms buffer flush events ...\""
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
$cache_key = "tarpit_count_" . $subnet;
$time_window = 60;                              // set once, before the key can be created
apcu_add($cache_key, 0, $time_window);          // no-op if the key exists, so the window isn't reset
if (isset($HTMLStatusCode)) {
    $current_hits = (int)apcu_fetch($cache_key);   // already counted higher up
} else {
	$HTMLStatusCode="regex";
    $current_hits = (int)apcu_inc($cache_key);     // atomic, and leaves the expiry alone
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

if (!empty($_SERVER['HTTP_CF_WORKER'])) {
    $useragent = $_SERVER['HTTP_CF_WORKER'];
} else {
    $useragent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
}
$requestUri = $_SERVER['REQUEST_URI'] ?? 'UNKNOWN';

// --- Calculate Attack Type strictly from what the bot requested ---
// --- Advanced Attack Type Detection ---
$attackType = 'Generic Scan / Vulnerability Probe';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? $data['user_agent'] ?? '';
$requestUri = $_SERVER['REQUEST_URI'] ?? $data['request'] ?? '';

if (stripos($requestUri, 'xmlrpc.php') !== false) {
    $attackType = 'WordPress Brute Force / XML-RPC Abuse';
} elseif (preg_match('/wp-admin|wp-json|wp-includes|wp-content|plugins|themes/i', $requestUri)) {
    $attackType = 'CMS & WordPress Enumeration';
} elseif (preg_match('/\.env|\.git|\.aws|credentials|config|settings|database/i', $requestUri)) {
    $attackType = 'Credential & Environment Leak Discovery';
} elseif (preg_match('/actuator|graphql|mcp|sse|\/v1\//i', $requestUri)) {
    $attackType = 'API & LLM/MCP Pipeline Probing';
} elseif (preg_match('/\.well-known\/(tdmrep\.json|ai-plugin\.json)/i', $requestUri)) {
    $attackType = 'AI Deployment & Data-Mining Discovery';
} elseif (preg_match('/ClaudeBot|Googlebot|crawler|scraper|GPTBot|Amazonbot|Bytespider/i', $userAgent)) {
    $attackType = 'AI Scraper / LLM Crawler';
} elseif (stripos($userAgent, 'Censys') !== false) {
    $attackType = 'Internet-wide Infrastructure Scanning';
}

// --- Behavioral Fingerprint Checks ---
$hasLangHeader = isset($_SERVER['HTTP_ACCEPT_LANGUAGE']) || isset($data['_SERVER']['HTTP_ACCEPT_LANGUAGE']);
$acceptHeader = $_SERVER['HTTP_ACCEPT'] ?? $data['_SERVER']['HTTP_ACCEPT'] ?? '';

// Check if a bot claiming to be a standard browser behaves like a basic script
$isImpostorBrowser = preg_match('/Mozilla|Chrome|Safari|Firefox/i', $userAgent) && (!$hasLangHeader || $acceptHeader === '*/*');


// --- Advanced Attacker Tier Calculation ---
$ispName = $isp ?? '';
$attackerTier = 'Tier 3 (Automated Script / Low-Cost VPS)';

if (
    preg_match('/Censys|Shadowserver/i', $ispName) || 
    preg_match('/CensysInspect/i', $userAgent)
) {
    $attackerTier = 'Tier 1 (Commercial / Security Research Scanner)';
} elseif ($isImpostorBrowser) {
    $attackerTier = 'Tier 3 (Spoofed Browser / Masked Automation Script)';
} elseif (
    preg_match('/Google LLC|Amazon\.com|Cloudflare|Microsoft/i', $ispName) || 
    preg_match('/Googlebot|ClaudeBot|GPTBot/i', $userAgent)
) {
    // Check for malicious serverless proxies abusing cloud infrastructure
    if (stripos($ispName, 'Cloudflare') !== false && preg_match('/\.workers\.dev/i', $requestUri . ($host ?? ''))) {
        $attackerTier = 'Tier 2 (Serverless Infrastructure Abuse Proxy)';
    } else {
        $attackerTier = 'Tier 2 (Advanced / Corporate Cloud & AI Infrastructure)';
    }
}

# now check to see if the tarpit is full
// Count active Apache processes safely - cache so we're not hitting the cpu hard during bursts
define('MAX_WORKER_CEILING', 126);
define('THROTTLE_THRESHOLD', 0.60);

$apache_procs = apcu_fetch('apache_procs', $ok);
if ($ok) {
    $pit_count = (int)apcu_fetch('pitstat_count');
} else {
    if (apcu_add('apache_procs_loading', 1, 2)) {
        $ss = shell_exec("/usr/bin/ss -Hant state established '( sport = :80 or sport = :443 )' 2>/dev/null");
        $pit_count = 0;
        $apache_procs = 0;
        foreach (explode("\n", trim((string)$ss)) as $line) {
            $f = preg_split('/\s+/', trim($line));
            if (count($f) < 4) continue;
            $peer = preg_replace('/^\[::ffff:|\]|\[/', '', end($f));       // "1.2.3.4:5678"
            $p = strrpos($peer, ':');
            if ($p === false) continue;
            $name = substr($peer, 0, $p) . '_' . substr($peer, $p + 1);
            if (file_exists('/var/www/html/.Data/TarPit/' . $name . '.vars.json')) $pit_count++;
            $apache_procs++;
        }
        apcu_store('pitstat_count', $pit_count, 5);
        apcu_store('apache_procs_last', $apache_procs, 60);   // stale fallback for the losers
        apcu_store('apache_procs', $apache_procs, 1);         // fresh for 1 second
        apcu_store('pit_admits_recent', 0, 5);                // snapshot is current, restart the delta
        apcu_delete('apache_procs_loading');
    } else {
        for ($i = 0; $i < 20; $i++) {                         // about 200 ms at most
            usleep(10000);
            $apache_procs = apcu_fetch('apache_procs', $ok);
            if ($ok) break;
        }
        if (!$ok) $apache_procs = (int)apcu_fetch('apache_procs_last');   // false becomes 0
        $pit_count = (int)apcu_fetch('pitstat_count');
    }
}

// admissions since the last refresh are not in the snapshot yet
$load = $apache_procs + (int)apcu_fetch('pit_admits_recent');

$hard_full = ($load > (MAX_WORKER_CEILING * 0.90));
$soft_full = ($load > (MAX_WORKER_CEILING * THROTTLE_THRESHOLD));

if ($hard_full) {
    $PitFull = true;                           // out of room: release everyone
} elseif ($soft_full) {
    $PitFull = (($current_hits % 30) !== 0);   // pit is full, but every 30th hit from this subnet still goes in
} else {
    $PitFull = false;
}

if (!$PitFull) apcu_inc('pit_admits_recent', 1, $ok2, 5);   // TTL only applies if the key has to be created

$logData = [
    'session_id'        => $uniqueSessionId,
    'host'              => $_SERVER["HTTP_HOST"] ?? 'UNKNOWN',
    'referrer'          => $_SERVER["HTTP_REFERER"] ?? 'UNKNOWN',
	'referrer'          => $tarpit_reason ?? ($_SERVER["HTTP_REFERER"] ?? 'UNKNOWN'),
    'request'           => $_SERVER["REQUEST_URI"] ?? 'UNKNOWN',
    'timestamp'         => date('Y-m-d H:i:s'),
    'subnet'            => $subnet,
    'ip_address'        => $ip,
    'country'           => $country,
    'city'              => $city,
    'isp'               => $isp,
    'user_agent'        => $useragent,
    'requested_url'     => $requestUri,
    'attack_type'       => $attackType,
    'attacker_tier'     => $attackerTier,
	'isImpostorBrowser' => $isImpostorBrowser,
	'HTMLStatusCode'    => $HTMLStatusCode,
	'ApacheThreads'     => $apache_procs,
	'pit_count'         => $pit_count,
	'PitFull'           => $PitFull,
    'payload'           => $BanthaFodder[$randomKey]["name"],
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

if ( $PitFull ) {
    // Pit Capacity reached! Fast evict with a clean 404
    header("HTTP/1.1 404 Not Found");
    header("Content-Type: text/html; charset=UTF-8");
    header("Connection: close"); // Tell the bot's OS to drop the socket immediately
    
	echo "<!DOCTYPE HTML PUBLIC \"-//IETF//DTD HTML 2.0//EN\">\n";
    echo "<html>\n<head>\n";
    echo "  <title>404 Not Found - Escape From Tatooine</title>\n";
    echo "  <style>body{background:#111;color:#e5b13a;font-family:monospace;padding:40px;text-align:center;}h1{font-size:2em;margin-bottom:10px;}p{color:#888;font-size:1.1em;}</style>\n";
    echo "</head>\n<body>\n";
    echo "  <h1>404: CONNECTION TERMINATED</h1>\n";
    echo "  <p>You have escaped the Great Pit of Carkoon.</p>\n";
    echo "  <p style='font-style:italic;color:#e5b13a;'>\"In its belly, you will find a new definition of pain and suffering, as you are slowly digested over a thousand years...\"</p>\n";
    echo "  <p>The Sarlacc is currently full. Your socket has been closed. Move along.</p>\n";
    echo "</body>\n</html>";
 
    exit; // Stop execution immediately; don't hang the worker thread
}

// --- REST OF YOUR TARPIT TRAP CODE CONTINUES HERE ---

// Register a shutdown function to log the exit metrics
register_shutdown_function(function() use ($startTime, $uniqueSessionId, $logData, $logFile) {
    $endTime = time();
    $durationSeconds = $endTime - $startTime;
    
	$hours = floor($durationSeconds / 3600);
	$minutes = floor(($durationSeconds / 60) % 60);
	$seconds = $durationSeconds % 60;

	// This will cleanly print "33:19:12" instead of rolling over!
	$durationFormatted = sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);

	$connectionState = connection_status();
	if ($connectionState & 1) {
		$exitStatus = 'Client Aborted (Fled)';     // bit 1 = ABORTED
	} elseif ($connectionState & 2) {
		$exitStatus = 'Timeout (Trapped)';         // bit 2 = TIMEOUT
	} else {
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

	// Clean up memory
	apcu_delete('pit_' . $uniqueSessionId);
});

// Validate the request with a successful status code to hook the bot
header("HTTP/1.1 200 OK");

// Prevent external proxies, caches, and browsers from holding the packets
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

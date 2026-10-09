<?php
/**
 * © A. Butchart Consulting 2026 - All rights reserved
 * High-performance, memory-mapped tarpit telemetry compiler.
 * Released under the MIT License (see LICENSE file for details)
*/
// Usage: php TarPitToSTIX.php [24h | 7d | 30d]
date_default_timezone_set('America/Toronto');

$range = isset($argv[1]) ? $argv[1] : '24h';
$logFile = '/var/www/html/.Data/TarPit.json';
$durationFile = '/var/www/html/.Data/TarPit_Durations.json';
$outputDir = '/var/www/html/.Data/TarPit/';

if (!file_exists($logFile)) {
    die("Error: Source log file not found.\n");
}

switch ($range) {
    case '30d': $timeWindow = strtotime('-30 days'); break;
    case '7d':  $timeWindow = strtotime('-7 days'); break;
    case '24h':
    default:    $timeWindow = strtotime('-24 hours'); break;
}

// 1. First Pass: Map the session durations into a fast memory array lookup key table
$sessionDurations = [];
if (file_exists($durationFile)) {
    $durHandle = fopen($durationFile, 'r');
    if ($durHandle) {
        while (($line = fgets($durHandle)) !== false) {
            $durLog = json_decode(trim($line), true);
            if ($durLog && isset($durLog['session_id']) && isset($durLog['duration_seconds'])) {
                $sessionDurations[$durLog['session_id']] = (int)$durLog['duration_seconds'];
            }
        }
        fclose($durHandle);
    }
}

// 2. Second Pass: Parse core traffic logs and aggregate values under matched IP buckets
$groupedAttackers = [];
$fileHandle = fopen($logFile, 'r');

if ($fileHandle) {
    while (($line = fgets($fileHandle)) !== false) {
        $log = json_decode(trim($line), true);
        if (!$log || !isset($log['timestamp']) || !isset($log['ip_address'])) {
            continue;
        }

        $logEpoch = strtotime($log['timestamp']);
        if ($logEpoch < $timeWindow) {
            continue;
        }

        $ip = $log['ip_address'];
        $sid = $log['session_id'] ?? '';
        
        // Fetch matched numeric transaction timing from our fast index map
        $durationSeconds = isset($sessionDurations[$sid]) ? $sessionDurations[$sid] : 0;

        if (!isset($groupedAttackers[$ip])) {
            $groupedAttackers[$ip] = [
                'ip' => $ip,
                'isp' => $log['isp'] ?? 'Unknown ISP',
                'country' => $log['country'] ?? 'Unknown Country',
                'first_seen' => $logEpoch,
                'last_seen' => $logEpoch,
                'hosts' => [$log['host']],
                'requests' => [$log['request']],
                'payloads' => [$log['payload']],
                'total_duration' => $durationSeconds,
                'session_count' => 1
            ];
        } else {
            if ($logEpoch < $groupedAttackers[$ip]['first_seen']) $groupedAttackers[$ip]['first_seen'] = $logEpoch;
            if ($logEpoch > $groupedAttackers[$ip]['last_seen'])  $groupedAttackers[$ip]['last_seen'] = $logEpoch;
            if (!in_array($log['host'], $groupedAttackers[$ip]['hosts'])) $groupedAttackers[$ip]['hosts'][] = $log['host'];
            if (!in_array($log['request'], $groupedAttackers[$ip]['requests'])) $groupedAttackers[$ip]['requests'][] = $log['request'];
            if (!in_array($log['payload'], $groupedAttackers[$ip]['payloads'])) $groupedAttackers[$ip]['payloads'][] = $log['payload'];
            
            // Increment tracking calculations
            $groupedAttackers[$ip]['total_duration'] += $durationSeconds;
            $groupedAttackers[$ip]['session_count']++;
        }
    }
    fclose($fileHandle);
}

// 3. Third Pass: Compile standard STIX 2.1 indicator object metrics
$identityId = "identity--8c23d4e1-2244-48ff-9801-b217e1329abc";
$stixObjects = [
    [
        "type" => "identity",
        "spec_version" => "2.1",
        "id" => $identityId,
        "name" => "A. Butchart Consulting Tarpit Feed",
        "description" => "Automated threat intelligence feed tracking active web scrapers and malicious scanners. https://github.com/AndrewPButchart/TarPit",
        "identity_class" => "organization"
    ]
];

foreach ($groupedAttackers as $ip => $data) {
    $createdZulu = gmdate('Y-m-d\TH:i:s\Z', $data['first_seen']);
    $modifiedZulu = gmdate('Y-m-d\TH:i:s\Z', $data['last_seen']);
    $ipType = (strpos($ip, ':') !== false) ? 'ipv6-addr' : 'ipv4-addr';
    $uuidv5 = generate_stix_uuidv5($ip);

    $hostsList = implode(', ', $data['hosts']);
    $requestsList = implode(', ', $data['requests']);
    $payloadsList = implode(', ', $data['payloads']);
    
    // Convert aggregate seconds to a highly readable standard text clock layout
    $avgDuration = round($data['total_duration'] / $data['session_count'], 1);
    
    // Embed metric narrative into the text block
    $description = "Malicious scanner hosted by {$data['isp']} ({$data['country']}). ";
    $description .= "Trapped across {$data['session_count']} separate sessions for a cumulative duration of {$data['total_duration']} seconds (Average holding time of {$avgDuration}s per connection). ";
    $description .= "Target host(s): [{$hostsList}]. Attempted path probes: [{$requestsList}]. Trapped via tarpit response loops: [{$payloadsList}].";

    $stixObjects[] = [
        "type" => "indicator",
        "spec_version" => "2.1",
        "id" => "indicator--" . $uuidv5,
        "created_by_ref" => $identityId,
        "created" => $createdZulu,
        "modified" => $modifiedZulu,
        "name" => "Tarpit Malicious Attacker IP: " . $ip,
        "description" => $description,
        "indicator_types" => ["malicious-activity"],
        "pattern" => "[{$ipType}:value = '{$ip}']",
        "pattern_type" => "stix",
        "valid_from" => $createdZulu
    ];
}

$bundleUuid = generate_stix_uuidv5($range . time());
$stixBundle = [
    "type" => "bundle",
    "id" => "bundle--" . $bundleUuid,
    "objects" => $stixObjects
];

$outputFile = $outputDir . "tarpit_stix_${range}.json";
file_put_contents($outputFile, json_encode($stixBundle, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "STIX Feed Generation Complete with Duration Intelligence: $outputFile\n";

function generate_stix_uuidv5($value) {
    $namespaceUuid = "6ba7b810-9dad-11d1-80b4-00c04fd430c8";
    $nhex = str_replace(['-','{','}'], '', $namespaceUuid);
    $nstr = '';
    for($i = 0; $i < strlen($nhex); $i+=2) {
        $nstr .= chr(hexdec($nhex[$i].$nhex[$i+1]));
    }
    $hash = sha1($nstr . $value);
    return sprintf('%08s-%04s-%04s-%04s-%12s',
        substr($hash, 0, 8),
        substr($hash, 8, 4),
        sprintf('%04x', (hexdec(substr($hash, 12, 4)) & 0x0fff) | 0x5000),
        sprintf('%04x', (hexdec(substr($hash, 16, 4)) & 0x3fff) | 0x8000),
        substr($hash, 20, 12)
    );
}

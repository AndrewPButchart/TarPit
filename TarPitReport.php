<?php
/*
 * Apache TarPit
 * © 2025-2026 Andrew P. Butchart (A. Butchart Consulting)
 * Released under the MIT License (see LICENSE file for details)
 */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TarPit Dashboard</title>
	<script src="/common/chart.js"></script>
<style>
    body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 2rem; }
    h1 { margin: 0; }
    h2 { margin-top: 0; color: #38bdf8; font-size: 1.25rem; }
    .header-container { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem; flex-wrap: wrap; gap: 2rem; }
    .brand-section { display: flex; flex-direction: column; gap: 1rem; }
    .title-area { display: flex; align-items: top; gap: 1rem; }
    .counter-badge { background: #ef4444; color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: bold; font-size: 1.1rem; box-shadow: 0 0 10px rgba(239,68,68,0.4); }
    .export-group { display: flex; align-items: center; gap: 0.5rem; font-size: 0.85rem; }
    .export-label { color: #94a3b8; font-weight: 500; }
    .btn-stix { background: #1e293b; color: #38bdf8; text-decoration: none; padding: 0.4rem 0.8rem; border-radius: 4px; border: 1px solid #334155; transition: all 0.2s ease; }
    .btn-stix:hover { background: #38bdf8; color: #0f172a; border-color: #38bdf8; }
    .filter-section { display: flex; align-items: flex-start; }
    .filter-form { display: flex; align-items: center; flex-wrap: wrap; gap: 1.25rem; }
    .filter-control { display: flex; align-items: center; gap: 0.5rem; }
    .filter-control label { color: #94a3b8; font-size: 0.9rem; }
    .bot-checkbox input[type="checkbox"] { margin: 0; width: 1rem; height: 1rem; cursor: pointer; }
    select { background: #1e293b; color: #e2e8f0; border: 1px solid #334155; padding: 0.5rem 1rem; border-radius: 6px; font-size: 1rem; cursor: pointer; outline: none; }
    select:focus { border-color: #38bdf8; }
    .btn-clear { background: #334155; color: #e2e8f0; text-decoration: none; padding: 0.4rem 0.9rem; border-radius: 6px; font-size: 0.85rem; border: 1px solid #475569; transition: background 0.2s; }
    .btn-clear:hover { background: #475569; }
    .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
    .card { background: #1e293b; padding: 1.5rem; border-radius: 8px; border: 1px solid #334155; }
    .full-width { grid-column: 1 / -1; }
    
    table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.9rem; }
    th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #334155; }
    th { background: #0f172a; color: #94a3b8; }
    .text-right { text-align: right; }
	.badge { 
	  background: #ef4444; 
	  color: white; 
	  padding: 2px 6px; 
	  border-radius: 4px; 
	  font-size: 0.8rem; 
	  font-weight: bold; 
	  
	  /* Adds text wrapping for long continuous strings */
	  white-space: normal;
	  word-break: break-all; 
	  display: inline-block; /* Ensures padding and wrapping behave correctly inside table cells */
	}

	/* Base structural banner wrapper */
	.tarpit-banner {
		position: relative;
		width: 100%;
		z-index: 1;
		transition: all 0.5s cubic-bezier(0.4, 0, 0.2, 1);
	}

	/* Dynamic State: Swapping layout modes pushes it to the background layer */
	.tarpit-banner.pushed-bg {
		position: fixed;
		top: 0;
		left: 0;
		width: 100vw;
		height: 100vh;
		z-index: -1;
		pointer-events: none;
		opacity: 0.15; /* Softens image so your chart text remains perfectly readable */
	}

	.tarpit-banner img {
		width: 100%;
		height: auto;
		display: block;
		transition: height 0.5s ease;
	}

	/* Adjust image constraints when fixed to fill the background space nicely */
	.tarpit-banner.pushed-bg img {
		height: 100%;
		object-fit: cover;
	}

    @media (max-width: 900px) {
		.header-container { flex-direction: column; align-items: flex-start; }
		.filter-section { width: 100%; }
		.filter-form { width: 100%; justify-content: flex-start; }
    }
    .btn-github { background: #24292e; color: #f0f6fc; text-decoration: none; padding: 0.4rem 0.8rem; border-radius: 4px; border: 1px solid #30363d; display: inline-flex; align-items: center; gap: 0.5rem; font-weight: 500; transition: all 0.2s ease; }
    .btn-github:hover { background: #30363d; color: #ffffff; border-color: #8b949e; }

</style>
</head>
<body>
<?php
$log_file = '/var/www/html/.Data/TarPit.json';
$timezone = new DateTimeZone('America/Toronto');

function getActiveSockets() {
    $cmd = "ss -ant state established '( sport = :80 or sport = :443 )'";
    $output = shell_exec($cmd);
    $lines = explode("\n", trim($output));
    $sockets = [];
	$trapped = 0;
    
    $tarpitDataDir = '/var/www/html/.Data/TarPit/';

    for ($i = 1; $i < count($lines); $i++) {
        if (empty($lines[$i])) continue;
        $columns = preg_split('/\s+/', trim($lines[$i]));
        $total_cols = count($columns);
        if ($total_cols < 4) continue;
        
        if (strpos($columns[$total_cols - 1], ':') !== false) {
            $peerRaw = $columns[$total_cols - 1];
        } else {
            $peerRaw = $columns[$total_cols - 2];
        }
        
        $peerClean = preg_replace('/^\[::ffff:|\]|\[/', '', $peerRaw);
        $lastColon = strrpos($peerClean, ':');
        
        $peerIP = substr($peerClean, 0, $lastColon);
        $peerPort = substr($peerClean, $lastColon + 1);

        if (strpos($peerIP, '192.168.201.') === 0) continue;
        if (strpos($peerIP, $_SERVER['REMOTE_ADDR']) === 0) continue;

        // Initialize detailed threat defaults
        $page = 'Unknown/Idle';
        $method = 'GET';
        $has_post = false;
        $has_cookies = false;
        $has_files = false;
        $user_agent = 'Unknown Agent';

        $jsonFilePath = $tarpitDataDir . $peerIP . '_' . $peerPort . '.vars.json';
        
        if (file_exists($jsonFilePath)) {
            $jsonData = json_decode(file_get_contents($jsonFilePath), true);
            if ($jsonData) {
                // Extract Core Server Variables
                if (isset($jsonData['_SERVER']['REQUEST_URI'])) {
                    $page = $jsonData['_SERVER']['REQUEST_URI'];
#                    if (!empty($jsonData['_SERVER']['QUERY_STRING'])) {
#                        $page .= '?' . $jsonData['_SERVER']['QUERY_STRING'];
#                    }
                }
                $method = isset($jsonData['_SERVER']['REQUEST_METHOD']) ? $jsonData['_SERVER']['REQUEST_METHOD'] : 'GET';
                $user_agent = isset($jsonData['_SERVER']['HTTP_USER_AGENT']) ? $jsonData['_SERVER']['HTTP_USER_AGENT'] : 'Unknown';

                // Interrogate Payload Payload Metrics
                $has_post = !empty($jsonData['_POST']);
                $has_cookies = !empty($jsonData['_COOKIE']);
                $has_files = !empty($jsonData['_FILES']);
            }
			$sockets[] = [
				'ip' => $peerIP,
				'port' => $peerPort,
				'page' => $page,
				'method' => $method,
				'has_post' => $has_post,
				'has_cookies' => $has_cookies,
				'has_files' => $has_files,
				'user_agent' => $user_agent
			];
		}
    }
    return $sockets;
}
$active_sockets = getActiveSockets();
$conn_count = count($active_sockets);

// --- Step 1: Index the Secondary File (Keep as-is for fast lookups) ---
$durationIndex = [];
if (file_exists('/var/www/html/.Data/TarPit_Durations.json')) {
	$secHandle = fopen($metricFile = '/var/www/html/.Data/TarPit_Durations.json', 'r');
    while (($line = fgets($secHandle)) !== false) {
        $row = json_decode(trim($line), true);
        if (!empty($row['session_id']) ) {
			$wrkseconds=0;
			$wrkwire_bytes=0;
			$wrkStatus="";
			if (isset($row['status'])) { if ($row['status'] != "Trapped") { $durationIndex[$row['session_id']]['status'] = '-' . $row['status']; } }
			if (isset($row['duration_seconds'])) { 
				if ( (int)$row['duration_seconds'] < 21600 ) {
					$durationIndex[$row['session_id']]['seconds'] = (int)$row['duration_seconds']; 
				}
			}
			if (isset($row['wire_bytes']))       { $durationIndex[$row['session_id']]['wire_bytes'] = (int)$row['wire_bytes']; }
			#var_dump($row);
			#echo "<br />";
        }
    }
    fclose($secHandle);
}
#var_dump($durationIndex);
#echo "<br />";

$entries = [];

$active_filter = isset($_GET['site']) ? trim($_GET['site']) : 'all';
$bad_bots = isset($_GET['BadBots']) ? trim($_GET['BadBots']) : '';
$available_hosts = [];

// Aggregation structures
$countries = [];
$hosts = [];
$targets = [];
$targettime = [];
$targetbytes = [];
$isps = [];
$isptime = [];
$ispbytes = [];
$hourly_trend = []; // Timeline structure
$daily_trend = []; // Timeline structure
$totalwastedtime = 0;
$totalwastedbytes = 0;
$firstHit=null;
$firstHitString = "";

// Initialize all 24 hours to 0 so the line chart shows a complete day
for ($h = 0; $h < 24; $h++) {
    $hourly_trend[sprintf("%02d:00", $h)] = 0;
}
for ($d = 29; $d >= 0; $d--) {
    $date = new DateTime("-$d days", $timezone);
    $daily_trend[$date->format('Y-m-d')] = 0;
}

// Rolling 24h in 30-minute slots: trapped vs released (PitFull) plus peak Apache threads
$slot_minutes   = 30;
$slot_count     = 48;
$slot_trapped   = [];
$slot_released  = [];
$slot_peak      = [];
$slot_labels    = [];
$slot_ips       = [];   // slot => ip => ['t'=>trapped,'r'=>released]
$ip_meta        = [];   // ip => 'Country / ISP'
$slotStart = (int)(floor(time() / ($slot_minutes * 60)) * ($slot_minutes * 60)) - (($slot_count - 1) * $slot_minutes * 60);
$slotCutoff = '';
for ($sIdx = 0; $sIdx < $slot_count; $sIdx++) {
    $slotDt = (new DateTime('@' . ($slotStart + $sIdx * $slot_minutes * 60)))->setTimezone($timezone);
    $slotKey = $slotDt->format('Y-m-d H:i');
    if ($sIdx === 0) { $slotCutoff = $slotKey; }
    $slot_trapped[$slotKey]  = 0;
    $slot_released[$slotKey] = 0;
    $slot_peak[$slotKey]     = null;
    $slot_labels[$slotKey]   = $slotDt->format('H:i');
}
if (file_exists($log_file)) {
    #$handle = fopen($log_file, "r");
	$handle = popen("tac " . escapeshellarg($log_file), 'r');
    if ($handle) {
        while (($line = fgets($handle)) !== false) {
            $data = json_decode($line, true);
            if (!$data) continue;

			$referrer = $data['referrer'] ?? 'Unknown';
			if ($bad_bots == 'BadBots' && !str_ends_with($referrer, "Bad Bot")) {
                continue;
            }

            $host = $data['host'] ?? 'Unknown';
            if (!in_array($host, $available_hosts)) {
                $available_hosts[] = $host;
            }
            $h = $data['host'] ?? 'Unknown';
            $hosts[$h] = ($hosts[$h] ?? 0) + 1;
			$currentTimestamp = strtotime($data['timestamp']);
			if ($currentTimestamp !== false) {
				// Update if it is the first valid date or older than the current oldest
				if ($firstHit === null || $currentTimestamp < $firstHit) {
					$firstHit = $currentTimestamp;
					$firstHitString = $data['timestamp'];
				}
			}
            if ($active_filter !== 'all' && $host !== $active_filter) {
                continue;
            }

            if (array_key_exists("session_id",$data) ) { 
				if (array_key_exists($data["session_id"],$durationIndex) ) { 
					#var_dump($durationIndex[$data["session_id"]]);
					#echo "<br />";
					$data['wire_bytes'] = $durationIndex[$data["session_id"]]['wire_bytes'] ?? null; 
					$data['duration_seconds'] = $durationIndex[$data["session_id"]]['seconds'] ?? null; 
					$data['status']           = $durationIndex[$data["session_id"]]['status'] ?? null; 
				} else {
					$InPit=false;
					for ($iCtr = 0; $iCtr < count($active_sockets); $iCtr++) {
						if ($active_sockets[$iCtr]["ip"] == $data['ip_address']) { $InPit=true; }
					}

					// Elegant fallback tracking for bots currently listening to Rick Astley in real time
					$data['wire_bytes'] = 0; 
					if ( $InPit ) {
						$data['duration_seconds'] = null; 
						$data['status']           = 'In Pit';
					} else {
						$data['duration_seconds'] = null; 
						$data['status']           = 'Escaped';
					}
					#echo time();
					#echo "<br />";
					#echo $data['timestamp']; 
					#echo "<br />";
					#echo strtotime($data['timestamp']); 
					#echo "<br />";
					#echo $data['duration_seconds'];
					#echo "<br />";
					#echo "<br />";
				}
			}

            $entries[] = $data;

            // 1. Core Metrics
            $c = $data['country'] ?? 'Unknown';
            $t = explode('?', $data['request'] ?? '/')[0]; 
            $i = $data['isp'] ?? 'Unknown';

            $countries[$c] = ($countries[$c] ?? 0) + 1;
            $targets[$t] = ($targets[$t] ?? 0) + 1;
            $isps[$i] = ($isps[$i] ?? 0) + 1;

            $targettime[$t] = ($targettime[$t] ?? 0) + 1;

			if (array_key_exists('duration_seconds',$data) ) { 
				$totalwastedtime += ($data['duration_seconds'] ?? 0); 
				$targettime[$t] = ($targettime[$t] ?? 0) + ($data['duration_seconds'] ?? 0); 
				$isptime[$i] = ($isptime[$i] ?? 0) + ($data['duration_seconds'] ?? 0); 
			}
			if (array_key_exists('wire_bytes',$data) ) { 
				$totalwastedbytes += ($data['wire_bytes'] ?? 0); 
				$targetbytes[$t] = ($targetbytes[$t] ?? 0) + ($data['wire_bytes'] ?? 0); 
				$ispbytes[$i] = ($ispbytes[$i] ?? 0) + ($data['wire_bytes'] ?? 0); 
			}

            // 2. Timeline Aggregation (Extract HH from "YYYY-MM-DD HH:MM:SS")
            if (!empty($data['timestamp'])) {
                $hour = substr($data['timestamp'], 11, 2); 
                $hour_key = $hour . ':00';
                if (isset($hourly_trend[$hour_key])) {
                    $hourly_trend[$hour_key]++;
                }

                $date_key = substr($data['timestamp'], 0, 10); 
                if (isset($daily_trend[$date_key])) {
                    $daily_trend[$date_key]++;
                }

                // Trapped vs released + peak ApacheThreads per 30-minute slot
                if (strlen($data['timestamp']) >= 16 && substr($data['timestamp'], 0, 16) >= $slotCutoff) {
                    $minute   = (int)substr($data['timestamp'], 14, 2);
                    $slot_key = substr($data['timestamp'], 0, 13) . ':' . ($minute < $slot_minutes ? '00' : '30');
                    if (isset($slot_trapped[$slot_key])) {
                        $wasReleased = filter_var($data['PitFull'] ?? false, FILTER_VALIDATE_BOOLEAN);
                        if ($wasReleased) {
                            $slot_released[$slot_key]++;
                        } else {
                            $slot_trapped[$slot_key]++;
                        }
                        $slotIp = $data['ip_address'] ?? 'Unknown';
                        if (!isset($slot_ips[$slot_key][$slotIp])) { $slot_ips[$slot_key][$slotIp] = ['t' => 0, 'r' => 0]; }
                        $slot_ips[$slot_key][$slotIp][$wasReleased ? 'r' : 't']++;
                        if (!isset($ip_meta[$slotIp])) {
                            $ip_meta[$slotIp] = ($data['country'] ?? '?') . ' / ' . ($data['isp'] ?? '?');
                        }
                        if (isset($data['ApacheThreads']) && is_numeric($data['ApacheThreads'])) {
                            $threads = (int)$data['ApacheThreads'];
                            if ($slot_peak[$slot_key] === null || $threads > $slot_peak[$slot_key]) {
                                $slot_peak[$slot_key] = $threads;
                            }
                        }
                    }
                }
            }
        }
        fclose($handle);
    }
}

// Top 3 source IPs per slot (for tooltips) and the busiest slot's top 10 (for the table)
$slot_top_ips = [];
$busiest_slot = null;
$busiest_total = 0;
foreach (array_keys($slot_trapped) as $sk) {
    $ips = $slot_ips[$sk] ?? [];
    uasort($ips, fn($a, $b) => ($b['t'] + $b['r']) <=> ($a['t'] + $a['r']));
    $row = [];
    foreach (array_slice($ips, 0, 3, true) as $ipAddr => $c) {
        $row[] = [$ipAddr, $c['t'] + $c['r'], $ip_meta[$ipAddr] ?? ''];
    }
    $slot_top_ips[] = $row;
    $slotTotal = $slot_trapped[$sk] + $slot_released[$sk];
    if ($slotTotal > $busiest_total) { $busiest_total = $slotTotal; $busiest_slot = $sk; }
}
$busiest_ips = [];
if ($busiest_slot !== null) {
    $busiest_ips = $slot_ips[$busiest_slot] ?? [];
    uasort($busiest_ips, fn($a, $b) => ($b['t'] + $b['r']) <=> ($a['t'] + $a['r']));
    $busiest_ips = array_slice($busiest_ips, 0, 10, true);
}

sort($available_hosts);
arsort($hosts);
arsort($countries);
arsort($targets);
arsort($targettime);
arsort($targetbytes);
arsort($isps);
arsort($isptime);
arsort($ispbytes);

$total_counter = count($entries); // Total metrics counter
$top_hosts = array_slice($hosts, 0, 20);
$top_countries = array_slice($countries, 0, 10);
$top_targets = array_slice($targets, 0, 20);
$top_targettime = array_slice($targettime, 0, 20);
$top_targetbytes = array_slice($targetbytes, 0, 20);
$top_isps = array_slice($isps, 0, 10);
$top_isptime = array_slice($isptime, 0, 10);
$top_ispbytes = array_slice($ispbytes, 0, 10);
#$recent_hits = array_slice(array_reverse($entries), 0, 500);
$recent_hits = array_slice($entries, 0, 500);

function formatTarpitBytes(int $bytes, int $precision = 2): string {
    if ($bytes <= 0) {
        return '0 B';
    }
    
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    // Calculate the log base 1024 to find the matching unit array index
    $base = log($bytes, 1024);
    $floorBase = (int)floor($base);
    
    // Ensure we don't exceed the defined units boundaries
    $index = min($floorBase, count($units) - 1);
    
    $calculatedValue = $bytes / pow(1024, $index);
    
    return round($calculatedValue, $precision) . ' ' . $units[$index];
}
?>
<div class="header-container">
    <!-- Left Column: Branding, Metrics, and Export Actions -->
    <div class="brand-section">
        <div class="title-area">
            <h1>🦊 TarPit Threat Intel</h1>
            <div class="counter-badge" title="Total trapped connection requests for this view">
                Since <?= $firstHitString ?> - <?= number_format($total_counter) ?> Caught<br />
                <?php
                    if ( $totalwastedtime > 5000 ) {
                        echo number_format($totalwastedtime / 60 / 60) . " Hours Wasted";
                    } else {
                        echo number_format($totalwastedtime / 60) . " Minutes Wasted";
                    }
                ?><br /><?= $conn_count ?> Currently Trapped 
            </div>
        </div>
        
        <!-- STIX Export Buttons now sit cleanly underneath -->
        <div class="export-group">
            <span class="export-label">STIX Export:</span>
            <a href="/TarPitSTIX.php?range=7h" target="_blank" class="btn-stix">7 Hours</a>
            <a href="/TarPitSTIX.php?range=24h" target="_blank" class="btn-stix">24 Hours</a>
            <a href="/TarPitSTIX.php?range=30d" target="_blank" class="btn-stix">30 Days</a>
        </div>
        <!-- GitHub Repository Link Upgrade -->
        <div class="export-group">
            <span class="export-label">Repository:</span>
            <a href="https://github.com" target="_blank" class="btn-github">
                <svg viewBox="0 0 16 16" width="14" height="14" fill="currentColor" style="vertical-align: text-bottom;"><path d="M8 0c4.42 0 8 3.58 8 8a8.013 8.013 0 0 1-5.45 7.59c-.4.08-.55-.17-.55-.38 0-.27.01-1.13.01-2.2 0-.75-.25-1.23-.54-1.48 1.78-.2 3.65-.88 3.65-3.95 0-.88-.31-1.59-.82-2.15.08-.2.36-1.02-.08-2.12 0 0-.67-.22-2.2.82A7.933 7.933 0 0 0 8 4.66c-.68.003-1.36.093-2 .27-1.53-1.03-2.2-.82-2.2-.82-.44 1.1-.16 1.92-.08 2.12-.51.56-.82 1.28-.82 2.15 0 3.06 1.86 3.75 3.64 3.95-.23.2-.44.55-.51 1.07-.46.21-1.61.55-2.33-.66-.15-.24-.6-.83-1.23-.82-.67.01-.27.38.01.53.34.16.73.72.82 1.13.16.45.68 1.35 3.12.88.01.47.01.84.01.93 0 .22-.16.47-.55.38A8.013 8.013 0 0 1 0 8c0-4.42 3.58-8 8-8z"/></svg>
                View on GitHub
            </a>
        </div>
	</div>
    
	<!-- Right Column: All Filters and Controls -->
	<div class="filter-section">
		<!-- flex-direction: column stacks row 1 and row 2, while align-items: flex-end pulls everything to the top right -->
		<form method="GET" action="" class="filter-form" style="display: flex; flex-direction: column; align-items: flex-end; gap: 0.75rem;">
			
			<!-- ROW 1: Drops everything horizontally into a unified top row -->
			<div style="display: flex; align-items: center; flex-wrap: wrap; gap: 1.25rem;">
				
				<!-- Explicitly wrapped to measure its own width for the button below -->
				<div id="host-filter-wrapper" style="display: flex; flex-direction: column; align-items: flex-start;">
					<div class="filter-control">
						<label for="site-select">Filter by Host:</label>
						<select id="site-select" name="site" onchange="this.form.submit()">
							<option value="all" <?= $active_filter === 'all' ? 'selected' : '' ?>>All Monitored Domains</option>
							<?php foreach ($available_hosts as $host): ?>
								<option value="<?= htmlspecialchars($host) ?>" <?= $active_filter === $host ? 'selected' : '' ?>>
									<?= htmlspecialchars($host) ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					
					<!-- ROW 2 (Nested): Stays dynamically pinned to the host dropdown, even during responsive wrapping -->
					<div style="padding-left: 95px; margin-top: 0.5rem;">
						<button id="layout-toggle-btn" onclick="toggleLayoutMode()" type="button" style="display: inline-block; padding: 6px 12px; background: rgba(30,41,59,0.9); color: #38bdf8; border: 1px solid #334155; border-radius: 4px; cursor: pointer; white-space: nowrap;">Hide Banner</button>
					</div>
				</div>

				<label class="bot-checkbox" title="Bad bots are automated scripts that scrape data, spam forms that have tried 4 times in the last 60 seconds.">
					<input type="checkbox" name="BadBots" value="BadBots" onchange="this.form.submit()" <?= $bad_bots === 'BadBots' ? 'checked' : '' ?>>
					Filter For Bad Bots 🤖🏴‍☠️
				</label>
				
				<?php if ($active_filter !== 'all'): ?>
					<a href="?" class="btn-clear">✕ Clear Filter</a>
				<?php endif; ?>
				
			</div>
		</form>
	</div>

</div>
<header id="tarpit-hero-banner" class="tarpit-banner">
  <img 
    src="TarPitBanner.png"
    srcset="TarPitBanner.png 1200w, TarPitBanner.png 1920w"
    sizes="100vw"
    loading="lazy"
    alt="A panoramic alien landscape with a cute explorer droid and an oxidized sign in the foreground, fading into a tarpit horizon with subtle holographic hazard overlays."
  >
</header>
<script>
document.addEventListener("DOMContentLoaded", () => {
    // Automatically trigger the position shift after 4 seconds
    setTimeout(() => {
        const banner = document.getElementById('tarpit-hero-banner');
        if (banner && !banner.classList.contains('manually-toggled')) {
            sendBannerToBackground();
        }
    }, 4000);
});

function toggleLayoutMode() {
    const banner = document.getElementById('tarpit-hero-banner');
    if (!banner) return;

    // Flag interaction so automation doesn't override manual control
    banner.classList.add('manually-toggled');

    if (banner.classList.contains('pushed-bg')) {
        bringBannerToFront();
    } else {
        sendBannerToBackground();
    }
}

function sendBannerToBackground() {
    const banner = document.getElementById('tarpit-hero-banner');
    const btn = document.getElementById('layout-toggle-btn');
    
    if (banner) banner.classList.add('pushed-bg');
    if (btn) btn.innerText = "Show Banner";
}

function bringBannerToFront() {
    const banner = document.getElementById('tarpit-hero-banner');
    const btn = document.getElementById('layout-toggle-btn');
    
    if (banner) banner.classList.remove('pushed-bg');
    if (btn) btn.innerText = "Hide Banner";
}
</script>
    <div class="grid">
        <div class="card">
            <h2>Top Probed Paths (hits)</h2>
            <canvas id="targetChart"></canvas>
        </div>
        <div class="card">
            <h2>Top Probed Paths (seconds)</h2>
            <canvas id="targetimeChart"></canvas>
        </div>
        <div class="card">
            <h2>Top Probed Paths (bytes)</h2>
            <canvas id="targebytesChart"></canvas>
        </div>
        <div class="card">
            <h2>Source Networks (hits)</h2>
            <canvas id="ispChart"></canvas>
        </div>
        <div class="card">
            <h2>Source Networks (seconds)</h2>
            <canvas id="isptimeChart"></canvas>
        </div>
        <div class="card">
            <h2>Source Networks (bytes)</h2>
            <canvas id="ispbytesChart"></canvas>
        </div>
        <div class="card">
            <h2>Geographic Origin</h2>
            <canvas id="countryChart"></canvas>
        </div>
        <div class="card">
            <h2>Targeted Hosts</h2>
            <canvas id="hostsChart"></canvas>
        </div>

        <!-- Timeline View -->
        <div class="card full-width">
            <h2>24-Hour Attack Velocity Profile</h2>
            <div style="height: 220px; position: relative;">
                <canvas id="timelineChart"></canvas>
            </div>
        </div>

        <div class="card full-width">
            <h2>Daily Attack Trends</h2>
            <div style="height: 220px; position: relative;">
                <canvas id="dateChart"></canvas>
            </div>
        </div>
        <div class="card full-width">
            <h2>Trapped vs Released &amp; Peak Apache Threads (Last 24 Hours)</h2>
            <div style="height: 260px; position: relative;">
                <canvas id="threadChart"></canvas>
            </div>
<!--
            <?php if ($busiest_slot !== null): ?>
            <h2 style="margin-top: 1.5rem; font-size: 1rem;">Top Sources in Busiest Slot (<?= htmlspecialchars($busiest_slot) ?>, <?= number_format($busiest_total) ?> hits)</h2>
            <table>
                <thead>
                    <tr>
                        <th>IP Address</th>
                        <th>Country / ISP</th>
                        <th class="text-right">Trapped</th>
                        <th class="text-right">Released</th>
                        <th class="text-right">Share of Slot</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($busiest_ips as $bIp => $bc): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($bIp) ?></code></td>
                        <td><?= htmlspecialchars($ip_meta[$bIp] ?? '') ?></td>
                        <td class="text-right"><?= number_format($bc['t']) ?></td>
                        <td class="text-right"><?= number_format($bc['r']) ?></td>
                        <td class="text-right"><?= round(($bc['t'] + $bc['r']) / $busiest_total * 100) ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
-->
        </div>

    </div>
    <div class="card">
        <h2>Latest Interceptions</h2>
        <table>
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Host</th>
                    <th>Target Path</th>
                    <th>IP Address</th>
                    <th>Location / ISP</th>
                    <th class="text-right">Duration<br />(seconds)</th>
                    <th class="text-right">Bytes Consumed<br />(refreshes hourly)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_hits)): ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #94a3b8;">No logged hits for this domain choice.</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($recent_hits as $hit): ?>
                    <tr>
                        <td><?= htmlspecialchars($hit['timestamp']) ?></td>
                        <td><small><?= htmlspecialchars($hit['host']) ?></small></td>
                        <td><span class="badge"><?= htmlspecialchars(explode('?', $hit['request'] ?? '/')[0]) ?></span></td>
                        <td>
							<code><?= htmlspecialchars($hit['ip_address']) ?></code>
							<?php if ( $hit['referrer'] == "Bad Bot" ) { echo "🤖🕷️"; } ?>
						</td>
                        <td><?php
							if ( $hit['isp'] == "Cloudflare, Inc." ) {
								echo htmlspecialchars(($hit['city'] ?? '') . ', ' . ($hit['country'] ?? '') . ' (' . ($hit['isp'] ?? '') . ' / ' . ($hit['user_agent'] ?? '') . ')');
							} else {
								echo htmlspecialchars(($hit['city'] ?? '') . ', ' . ($hit['country'] ?? '') . ' (' . ($hit['isp'] ?? '') . ')');
							}
							?>
						</td>
						<td class="text-right"><?php
							if ( array_key_exists('duration_seconds',$hit) ) {
								if ( is_null($hit['duration_seconds']) ) {
									echo $hit['status'];
								} else {
									echo number_format($hit['duration_seconds']);
								}
							} else {
								echo "&nbsp;";
							} ?>
						</td>
						<td class="text-right"><?php
							// In TarPitReport.php inside your table generation loop:
							if (isset($hit['wire_bytes']) && $hit['wire_bytes'] > 0) {
								echo formatTarpitBytes($hit['wire_bytes']); 
							} elseif (str_contains($hit['status'], '-In Pit')) {
								echo '<span class="text-muted">Streaming...</span>';
							} else {
								echo '-';
							}
						?>
						</td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        Chart.defaults.color = '#94a3b8';
        Chart.defaults.borderColor = '#334155';

        // 1. Probed Paths
        new Chart(document.getElementById('targetChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($top_targets)) ?>,
				datasets: [{ 
					data:<?= json_encode(array_values($top_targets)) ?>, 
					backgroundColor: '#38bdf8'
				}]
            },
            options: { indexAxis: 'y', 
						plugins: { legend: { display: false } }, 
						responsive: true,
                        maintainAspectRatio: true, // 1. Force the chart to keep its shape
                        aspectRatio: 1.1,           // 2. Adjust this number (lower = taller, higher = shorter)
						scales: {
							y: {
                    // This forces the Y axis area to occupy exactly 180px of width
                    afterFit: function(scaleInstance) {
                        scaleInstance.width = 180; 
                    },
								ticks: {
									autoSkip: false // Forces Chart.js to show every single label
								}
							}
						}
			}
        });

        // 1B. Probed Paths
        new Chart(document.getElementById('targetimeChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($top_targettime)) ?>,
				datasets: [{ 
					data:<?= json_encode(array_values($top_targettime)) ?>, 
					backgroundColor: '#38bdf8'
				}]
            },
            options: { indexAxis: 'y', 
						plugins: { legend: { display: false } }, 
						responsive: true,
                        maintainAspectRatio: true, // 1. Force the chart to keep its shape
                        aspectRatio: 1.1,           // 2. Adjust this number (lower = taller, higher = shorter)
						scales: {
							y: {
                    // This forces the Y axis area to occupy exactly 180px of width
                    afterFit: function(scaleInstance) {
                        scaleInstance.width = 180; 
                    },
								ticks: {
									autoSkip: false // Forces Chart.js to show every single label
								}
							}
						}
			}
        });

        // 1B. Probed Paths
        new Chart(document.getElementById('targebytesChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($top_targetbytes)) ?>,
				datasets: [{ 
					data:<?= json_encode(array_values($top_targetbytes)) ?>, 
					backgroundColor: '#38bdf8'
				}]
            },
            options: { indexAxis: 'y', 
						plugins: { legend: { display: false } }, 
						responsive: true,
                        maintainAspectRatio: true, // 1. Force the chart to keep its shape
                        aspectRatio: 1.1,           // 2. Adjust this number (lower = taller, higher = shorter)
						scales: {
							y: {
                    // This forces the Y axis area to occupy exactly 180px of width
                    afterFit: function(scaleInstance) {
                        scaleInstance.width = 180; 
                    },
								ticks: {
									autoSkip: false // Forces Chart.js to show every single label
								}
							}
						}
			}
        });

        // 2. Geography
        new Chart(document.getElementById('countryChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($top_countries)) ?>,
                datasets: [{ data: <?= json_encode(array_values($top_countries)) ?>, backgroundColor: ['#f43f5e', '#fb923c', '#fbbf24', '#34d399', '#a78bfa'] }]
            },
            options: { responsive: true }
        });

        // 3. ISP Networks (Hits)
        new Chart(document.getElementById('ispChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($top_isps)) ?>,
                datasets: [{ data: <?= json_encode(array_values($top_isps)) ?>, backgroundColor: '#fbbf24' }]
            },
            options: { indexAxis: 'x', 
						plugins: { legend: { display: false } }, 
						responsive: true,
						scales: {
							x: {
								ticks: {
									autoSkip: false // Forces Chart.js to show every single label
								}
							}
						}
			}
        });

        // 3B. ISP Networks (Time)
        new Chart(document.getElementById('isptimeChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($top_isptime)) ?>,
                datasets: [{ data: <?= json_encode(array_values($top_isptime)) ?>, backgroundColor: '#fbbf24' }]
            },
            options: { indexAxis: 'x', 
						plugins: { legend: { display: false } }, 
						responsive: true,
						scales: {
							x: {
								ticks: {
									autoSkip: false // Forces Chart.js to show every single label
								}
							}
						}
			}
        });

        // 3C. ISP Networks (bytes)
        new Chart(document.getElementById('ispbytesChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($top_ispbytes)) ?>,
                datasets: [{ data: <?= json_encode(array_values($top_ispbytes)) ?>, backgroundColor: '#fbbf24' }]
            },
            options: { indexAxis: 'x', 
						plugins: { legend: { display: false } }, 
						responsive: true,
						scales: {
							x: {
								ticks: {
									autoSkip: false // Forces Chart.js to show every single label
								}
							}
						}
			}
        });

        // 4. Targeted hosts
        new Chart(document.getElementById('hostsChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_keys($top_hosts)) ?>,
                datasets: [{ 
                    data: <?= json_encode(array_values($top_hosts)) ?>, 
                    backgroundColor: ['#f43f5e', '#fb923c', '#fbbf24', '#34d399', '#a78bfa'] 
                }]
            },
            options: { 
                responsive: true,
                // Add a pointer cursor when hovering over clickable segments
                onHover: (event, chartElement) => {
                    event.native.target.style.cursor = chartElement[0] ? 'pointer' : 'default';
                },
                // Handle the segment click
                onClick: (event, activeElements, chart) => {
                    if (activeElements.length > 0) {
                        const index = activeElements[0].index;
                        const clickedHost = chart.data.labels[index];
                        
                        // Redirect and apply the site filter natively
                        window.location.href = '?site=' + encodeURIComponent(clickedHost) + '&BadBots=<?= $bad_bots ?>';
                    }
                },
                plugins: {
					legend: { 
						position: 'right', 
						align: 'start', 
						labels: { boxWidth: 12, padding: 10 } 
					}
                }
            }
        });

        // 5. hourly trend
        new Chart(document.getElementById('timelineChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_keys($hourly_trend)) ?>,
                datasets: [{
                    label: 'Interceptions',
                    data:  <?= json_encode(array_values($hourly_trend)) ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.3, // Curve smoothness adjustments
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });

        // 7. Trapped vs Released + peak Apache threads (30-minute slots)
        const slotTopIps = <?= json_encode($slot_top_ips) ?>;
        new Chart(document.getElementById('threadChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_values($slot_labels)) ?>,
                datasets: [
                    {
                        type: 'line',
                        label: 'Peak Apache Threads',
                        data: <?= json_encode(array_values($slot_peak)) ?>,
                        borderColor: '#38bdf8',
                        backgroundColor: '#38bdf8',
                        yAxisID: 'y1',
                        tension: 0.3,
                        borderWidth: 2,
                        pointRadius: 2,
                        spanGaps: true,
                        order: 0
                    },
                    {
                        label: 'Trapped',
                        data: <?= json_encode(array_values($slot_trapped)) ?>,
                        backgroundColor: '#10b981',
                        stack: 'bots',
                        yAxisID: 'y',
                        order: 1
                    },
                    {
                        label: 'Released (404)',
                        data: <?= json_encode(array_values($slot_released)) ?>,
                        backgroundColor: '#fbbf24',
                        stack: 'bots',
                        yAxisID: 'y',
                        order: 1
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: true },
                    tooltip: {
                        callbacks: {
                            afterBody: function(items) {
                                const top = slotTopIps[items[0].dataIndex] || [];
                                if (!top.length) return [];
                                return ['', 'Top sources:'].concat(
                                    top.map(r => '  ' + r[0] + ' x' + r[1] + (r[2] ? ' (' + r[2] + ')' : ''))
                                );
                            }
                        }
                    }
                },
                scales: {
                    x: { stacked: true, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 24 } },
                    y: { stacked: true, beginAtZero: true, ticks: { precision: 0 },
                         title: { display: true, text: 'Bots per 30 min' } },
                    y1: { position: 'right', beginAtZero: true, ticks: { precision: 0 },
                          grid: { drawOnChartArea: false },
                          title: { display: true, text: 'Peak Apache threads' } }
                }
            }
        });

        // 6. Daily Trend
        new Chart(document.getElementById('dateChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode(array_keys($daily_trend)) ?>,
                datasets: [{
                    label: 'Daily Interceptions',
                    data:  <?= json_encode(array_values($daily_trend)) ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    fill: true,
                    tension: 0.3, // Curve smoothness adjustments
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } }
                }
            }
        });
    </script>
</body>
</html>

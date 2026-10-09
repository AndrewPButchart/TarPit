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
    .title-area { display: flex; align-items: center; gap: 1rem; }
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
    .badge { background: #ef4444; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }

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

</style>
</head>
<body>
<?php
$log_file = '/var/www/html/.Data/TarPit.json';
$timezone = new DateTimeZone('America/Toronto');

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
			if (isset($row['duration_seconds'])) { $durationIndex[$row['session_id']]['seconds'] = (int)$row['duration_seconds']; }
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
$totalwasted = 0;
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
if (file_exists($log_file)) {
    $handle = fopen($log_file, "r");
    if ($handle) {
        while (($line = fgets($handle)) !== false) {
            $data = json_decode($line, true);
            if (!$data) continue;

			$referrer = $data['referrer'] ?? 'Unknown';
			if ($bad_bots == 'BadBots' &&  $referrer !== "Bad Bot") {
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
					// Elegant fallback tracking for bots currently listening to Rick Astley in real time
					$data['wire_bytes'] = 0; 
					$data['duration_seconds'] = time() - strtotime($data['timestamp']); 
					$data['status']           = '-In Pit';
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
				$totalwasted += ($data['duration_seconds'] ?? 0); 
				$targettime[$t] = ($targettime[$t] ?? 0) + ($data['duration_seconds'] ?? 0); 
				$isptime[$i] = ($isptime[$i] ?? 0) + ($data['duration_seconds'] ?? 0); 
			}
			if (array_key_exists('wire_bytes',$data) ) { 
				$totalwasted += ($data['wire_bytes'] ?? 0); 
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
            }
        }
        fclose($handle);
    }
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
$recent_hits = array_slice(array_reverse($entries), 0, 300);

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
                Since <?= $firstHitString ?> - <?= number_format($total_counter) ?> Caught
                <?php
                    if ( $totalwasted > 5000 ) {
                        echo number_format($totalwasted / 60 / 60) . " Hours Wasted";
                    } else {
                        echo number_format($totalwasted / 60) . " Minutes Wasted";
                    }
                ?>
            </div>
        </div>
        
        <!-- STIX Export Buttons now sit cleanly underneath -->
        <div class="export-group">
            <span class="export-label">STIX Export:</span>
            <a href="/TarPitSTIX.php?range=7h" target="_blank" class="btn-stix">7 Hours</a>
            <a href="/TarPitSTIX.php?range=24h" target="_blank" class="btn-stix">24 Hours</a>
            <a href="/TarPitSTIX.php?range=30d" target="_blank" class="btn-stix">30 Days</a>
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
								echo number_format($hit['duration_seconds']);
								echo $hit['status'];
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

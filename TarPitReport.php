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
        .header-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .title-area { display: flex; align-items: center; gap: 1rem; }
        h1 { margin: 0; }
        .counter-badge { background: #ef4444; color: white; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: bold; font-size: 1.1rem; box-shadow: 0 0 10px rgba(239,68,68,0.4); }
        select { background: #1e293b; color: #e2e8f0; border: 1px solid #334155; padding: 0.5rem 1rem; border-radius: 6px; font-size: 1rem; cursor: pointer; outline: none; }
        select:focus { border-color: #38bdf8; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 1.5rem; margin-bottom: 2rem; }
        .card { background: #1e293b; padding: 1.5rem; border-radius: 8px; border: 1px solid #334155; }
        .full-width { grid-column: 1 / -1; }
        h2 { margin-top: 0; color: #38bdf8; font-size: 1.25rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; font-size: 0.9rem; }
        th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #334155; }
        th { background: #0f172a; color: #94a3b8; }
		.text-right { text-align: right; }
        .badge { background: #ef4444; color: white; padding: 2px 6px; border-radius: 4px; font-size: 0.8rem; font-weight: bold; }

		.tarpit-banner { position: relative; text-align: center; color: #e0d7c6; font-family: 'Orbitron', sans-serif; }
		.tarpit-banner img { width: 100%; height: auto; display: block; }
		.tarpit-banner h1 { position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); font-size: 2.5rem; text-shadow: 2px 2px 6px rgba(0,0,0,0.6); }

    </style>
</head>
<body>
<?php
$log_file = '/var/www/html/.Data/TarPit.json';


// --- Step 1: Index the Secondary File (Keep as-is for fast lookups) ---
$durationIndex = [];
if (file_exists('/var/www/html/.Data/TarPit_Durations.json')) {
	$secHandle = fopen($metricFile = '/var/www/html/.Data/TarPit_Durations.json', 'r');
    while (($line = fgets($secHandle)) !== false) {
        $row = json_decode(trim($line), true);
        if (!empty($row['session_id']) && isset($row['duration_seconds'])) {
            $durationIndex[$row['session_id']] = (int)$row['duration_seconds'];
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
$isps = [];
$isptime = [];
$hourly_trend = []; // Timeline structure
$totalwasted = 0;
$firstHit=null;
$firstHitString = "";

// Initialize all 24 hours to 0 so the line chart shows a complete day
for ($h = 0; $h < 24; $h++) {
    $hourly_trend[sprintf("%02d:00", $h)] = 0;
}
if (file_exists($log_file)) {
    $handle = fopen($log_file, "r");
    if ($handle) {
        while (($line = fgets($handle)) !== false) {
            $data = json_decode($line, true);
            if (!$data) continue;
            if (array_key_exists("session_id",$data) ) { 
				if (array_key_exists($data["session_id"],$durationIndex) ) { 
					#var_dump($durationIndex[$data["session_id"]]);
					#echo "<br />";
					#$data['duration_seconds'] = $durationIndex[$data["session_id"]] - 300 ?? null; 
					$data['duration_seconds'] = $durationIndex[$data["session_id"]] ?? null; 
				} 
			}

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

            // 2. Timeline Aggregation (Extract HH from "YYYY-MM-DD HH:MM:SS")
            if (!empty($data['timestamp'])) {
                $hour = substr($data['timestamp'], 11, 2); 
                $hour_key = $hour . ':00';
                if (isset($hourly_trend[$hour_key])) {
                    $hourly_trend[$hour_key]++;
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
arsort($isps);
arsort($isptime);

$total_counter = count($entries); // Total metrics counter
$top_hosts = array_slice($hosts, 0, 20);
$top_countries = array_slice($countries, 0, 10);
$top_targets = array_slice($targets, 0, 20);
$top_targettime = array_slice($targettime, 0, 20);
$top_isps = array_slice($isps, 0, 10);
$top_isptime = array_slice($isptime, 0, 10);
$recent_hits = array_slice(array_reverse($entries), 0, 300);
?>
    <div class="header-container">
        <div class="title-area">
            <h1>🦊 TarPit Threat Intel</h1>
            <div class="counter-badge" title="Total trapped connection requests for this view">
				Since <?= $firstHitString ?> -
                <?= number_format($total_counter) ?> Caught
				<?php
					#echo $totalwasted . "<br />";
					if ( $totalwasted > 5000 ) {
						echo number_format($totalwasted / 60 / 60) . " Hours Wasted";
					} else {
						echo number_format($totalwasted / 60) . " Minutes Wasted";
					}
					?>
			</div>
        </div>
        
        <form method="GET" action="">
            <label for="site-select" style="margin-right: 0.5rem; color: #94a3b8;">Filter by Host:</label>
            <select id="site-select" name="site" onchange="this.form.submit()">
                <option value="all" <?= $active_filter === 'all' ? 'selected' : '' ?>>All Monitored Domains</option>
                <?php foreach ($available_hosts as $host): ?>
                    <option value="<?= htmlspecialchars($host) ?>" <?= $active_filter === $host ? 'selected' : '' ?>>
                        <?= htmlspecialchars($host) ?>
                    </option>
                <?php endforeach; ?>
            </select>
			<label title="Bad bots are automated scripts that scrape data, spam forms that have tried 10 times in the last 5 minutes." style="margin-left: 1rem; color: #94a3b8; cursor: help;">
				<input type="checkbox" name="BadBots" value="BadBots" onchange="this.form.submit()" <?= $bad_bots === 'BadBots' ? 'checked' : '' ?>>
				Filter For Bad Bots 🤖🏴‍☠️
			</label>
		</form>
		<!-- Clear Filter Button -->
		<?php if ($active_filter !== 'all'): ?>
			<a href="?" style="background: #334155; color: #e2e8f0; text-decoration: none; padding: 0.5rem 1rem; border-radius: 6px; font-size: 0.9rem; border: 1px solid #475569; transition: background 0.2s;" onmouseover="this.style.background='#475569'" onmouseout="this.style.background='#334155'">
				✕ Clear Filter
			</a>
		<?php endif; ?>
	</div>
	<header class="tarpit-banner">
	  <img 
		src="TarPitBanner.png"
		srcset="TarPitBanner.png 1200w, TarPitBanner.png 1920w"
		sizes="100vw"
		loading="lazy"
		alt="A panoramic alien landscape with a cute explorer droid and an oxidized sign in the foreground, fading into a tarpit horizon with subtle holographic hazard overlays."
	  >
	</header>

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
            <h2>Source Networks (hits)</h2>
            <canvas id="ispChart"></canvas>
        </div>
        <div class="card">
            <h2>Source Networks (seconds)</h2>
            <canvas id="isptimeChart"></canvas>
        </div>
        <div class="card">
            <h2>Geographic Origin</h2>
            <canvas id="countryChart"></canvas>
        </div>
        <div class="card">
            <h2>Targeted Hosts</h2>
            <canvas id="hostsChart"></canvas>
        </div>

        <!-- New Timeline View Layer -->
        <div class="card full-width">
            <h2>24-Hour Attack Velocity Profile</h2>
            <div style="height: 220px; position: relative;">
                <canvas id="timelineChart"></canvas>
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
                    <th class="text-right">Duration</th>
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
                        <td><?= htmlspecialchars(($hit['city'] ?? '') . ', ' . ($hit['country'] ?? '') . ' (' . ($hit['isp'] ?? '') . ')') ?></td>
						<td class="text-right"><?php
							if ( array_key_exists('duration_seconds',$hit) ) {
								echo number_format($hit['duration_seconds']);
							} else {
								echo "&nbsp;";
							} ?>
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

        // 5. Upgraded Smooth Timeline Visualizer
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
    </script>
</body>
</html>

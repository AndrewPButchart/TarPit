<?php
/**
 * © A. Butchart Consulting 2026 - All rights reserved
 * High-performance, memory-mapped tarpit telemetry compiler.
 * Released under the MIT License (see LICENSE file for details)
*/

umask(0000);

// Define project paths
$durations_file = '/var/www/html/.Data/TarPit_Durations.json';
$access_log     = '/var/log/apache2/access.log';
$prior_log      = '/var/log/apache2/access.log.1';

$wire_byte_map = [];

// ==========================================
// STEP 1: SCAN LOGS AND BUILD ACCESS INDEX
// ==========================================
// We read the active and prior log files to find completed bytes
$log_files = [$access_log, $prior_log];

foreach ($log_files as $file) {
    if (!file_exists($file) || !is_readable($file)) {
        continue;
    }
    
    $handle = fopen($file, 'r');
    if ($handle) {
        while (($line = fgets($handle)) !== false) {
            // Checks for our custom log tracking signature
            if (str_contains($line, ' 200 ') && str_contains($line, 'ID:TarPit_')) {
                
                // Explode by spaces to extract the fields accurately
                $parts = explode(' ', trim($line));
//echo $line;
//echo $parts[9];
//exit;                
                // Track our targets across your combined_with_tarpit format layout
                $bytes = 0;
                $session_id = null;
                
                foreach ($parts as $part) {
                    if (str_starts_with($part, 'ID:TarPit_')) {
                        $session_id = substr($part, 3); // Strip away the 'ID:' prefix
                    }
                }
                
                // In your log format, %O (bytes) is the 7th element (index 6)
                if (isset($parts[9]) && is_numeric($parts[9])) {
                    $bytes = (int)$parts[9];
                }
                
                // Store in our associative array lookup map
                if ($session_id && $bytes > 0) {
                    $wire_byte_map[$session_id] = $bytes;
                }
            }
        }
        fclose($handle);
    }
}

// Exit early if no fresh tarpit metrics were caught in Apache
if (empty($wire_byte_map)) {
    exit(0);
}

// ==========================================
// STEP 2: COMPILE DATA INTO THE TELEMETRY FILE
// ==========================================
if (!file_exists($durations_file) || !is_writable($durations_file)) {
    die("Error: Telemetry targets are unavailable or locked.\n");
}

$updated_lines = [];
$handle = fopen($durations_file, 'r');

if ($handle) {
    while (($line = fgets($handle)) !== false) {
        $line = trim($line);
        if (empty($line)) continue;
        
        $record = json_decode($line, true);
        
        if ($record && isset($record['session_id'])) {
            $sid = $record['session_id'];
            
            // OPTIMIZATION: Only update if wire_bytes doesn't exist or is 0
            $has_bytes = isset($record['wire_bytes']) && (int)$record['wire_bytes'] > 0;
            
            if (!$has_bytes && isset($wire_byte_map[$sid])) {
                $record['wire_bytes'] = $wire_byte_map[$sid];
            }

			// REVERSE-CALCULATION FOR GHOST_EXITS
			if (isset($record['status']) && $record['status'] === 'GHOST_EXIT' && isset($record['wire_bytes']) && $record['wire_bytes'] > 0) {
				// At a constant trickle of 1 byte per 250,000 microseconds: duration = bytes / 4
				$calculated_seconds = (int)ceil($record['wire_bytes'] / 4);
				
				// Update the duration counters
				$record['duration_seconds'] = $calculated_seconds;
				
				// Build the correct timestamp_end by adding the duration straight to the start time
				$start_epoch = strtotime($record['timestamp_start']);
				$end_epoch   = $start_epoch + $calculated_seconds;
				$record['timestamp_end'] = date('Y-m-d H:i:s', $end_epoch);
				
				// Format the duration text cleanly to handle multi-hour/multi-day captures safely
				$hours   = floor($calculated_seconds / 3600);
				$minutes = floor(($calculated_seconds / 60) % 60);
				$seconds = $calculated_seconds % 60;
				$record['duration_text'] = sprintf("%02d:%02d:%02d", $hours, $minutes, $seconds);
			}
        }
        
        $updated_lines[] = json_encode($record);
    }
    fclose($handle);
    
    // Write out the atomic dataset update back to disk safely using file locks
    $temp_output = $durations_file . '.tmp';
    file_put_contents($temp_output, implode("\n", $updated_lines) . "\n", LOCK_EX);
    
    // Safely swap the files
    if (file_exists($temp_output) && filesize($temp_output) > 0) {
        rename($temp_output, $durations_file);
    }
}

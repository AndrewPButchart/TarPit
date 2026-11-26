<?php
/*
 * Apache TarPit
 * © 2025-2026 Andrew P. Butchart (A. Butchart Consulting)
 * Released under the MIT License (see LICENSE file for details)
 */
 
// Enforce strict output configurations
ini_set('display_errors', 0);
error_reporting(0);

// 1. Sanitize the input parameter down to specific safe strings
$allowedRanges = ['24h', '7d', '30d'];
$range = isset($_GET['range']) && in_array($_GET['range'], $allowedRanges) ? $_GET['range'] : '24h';

// 2. Define the hidden vault path located safely outside your public web root
$secureFilePath = "/var/www/html/.Data/TarPit/tarpit_stix_{$range}.json";

if (!file_exists($secureFilePath)) {
    header("HTTP/1.1 404 Not Found");
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode(["error" => "Requested feed timeline snapshot is currently unavailable."]);
    exit;
}

// 3. Inject standard STIX 2.1 HTTP & CORS Headers
// ✅ FIX: Allows client-side tool platforms like OASIS Visualizer to fetch this feed securely
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Accept");

// Official STIX JSON content type helps enterprise firewalls and SIEMs process objects natively
header("Content-Type: application/vnd.oasis.stix+json; version=2.1");
header("Cache-Control: public, max-age=1800"); // Cache locally for 30 minutes to reduce Pi I/O
header("Content-Length: " . filesize($secureFilePath));

// 4. Stream the data straight from memory out to the requestor
readfile($secureFilePath);
exit;
?>

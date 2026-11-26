<?php
umask(0000);
date_default_timezone_set('America/Toronto');

$ForceToPit=false;
$HTMLStatusCode="503";
include('/var/www/html/TarPitTrap.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>503 Service Unavailable</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; text-align: center; background-color: #f7f9fa; color: #333; padding: 50px; }
        .container { max-width: 500px; margin: auto; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        h1 { color: #2980b9; font-size: 48px; margin-bottom: 10px; }
        h2 { font-size: 24px; margin-top: 0; }
        p { color: #666; line-height: 1.5; }
        a { color: #3498db; text-decoration: none; }
        a:hover { text-underline-position: under; text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>503</h1>
        <h2>Service Unavailable</h2>
        <p>The server is temporarily unable to service your request due to maintenance downtime or capacity problems. Please try again later.</p>
        <p><a href="/">Retry Connection</a></p>
    </div>
</body>
</html>

<?php
umask(0000);
date_default_timezone_set('America/Toronto');

$ForceToPit=true;
$HTMLStatusCode="403";
include('/var/www/html/TarPitTrap.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Forbidden</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; text-align: center; background-color: #f7f9fa; color: #333; padding: 50px; }
        .container { max-width: 500px; margin: auto; padding: 30px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        h1 { color: #d35400; font-size: 48px; margin-bottom: 10px; }
        h2 { font-size: 24px; margin-top: 0; }
        p { color: #666; line-height: 1.5; }
        a { color: #3498db; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>403</h1>
        <h2>Access Forbidden</h2>
        <p>You do not have permission to retrieve this resource. If you believe this is an error, please ensure you are logged in with the correct account or contact the administrator.</p>
        <p><a href="/">Return to Homepage</a></p>
    </div>
</body>
</html>

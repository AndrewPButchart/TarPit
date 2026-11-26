<?php
umask(0000);
date_default_timezone_set('America/Toronto');

$ForceToPit=false;
$HTMLStatusCode="300";
include('/var/www/html/TarPitTrap.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Page Not Found</title>
    <style>
        body { font-family: sans-serif; text-align: center; padding: 50px; color: #333; }
        h1 { font-size: 40px; }
        p { font-size: 18px; }
    </style>
</head>
<body>
    <h1>Oops! Something went wrong.</h1>
    <p>The page you are looking for could not be uniquely identified.</p>
    <p>Please check your spelling, case matching, or try navigating back to the home page.</p>
</body>
</html>

<?php
umask(0000);
date_default_timezone_set('America/Toronto');

$ForceToPit=false;
$HTMLStatusCode="404";
include('/var/www/html/TarPitTrap.php');

$CoinFlip=rand(1,10);
if ( $CoinFlip >= 5 ) {
	header("HTTP/1.1 418 I'm a teapot");
	header("Link: <https://github.com/AndrewPButchart/TarPit>; rel='powered-by'; title='Protected By Apache2 TarPit Engine'");
	echo "<html>";
	echo "<h1>418 I'm a teapot</h1><br>";
	echo "<img src='/google-teapot.gif'>";
	echo "<p>The HTCPCP Server is a teapot. The responding entity MAY be short and stout.</p>";
	echo "</html>";
} else {
    header("HTTP/1.1 404 Not Found");
	header("Link: <https://github.com/AndrewPButchart/TarPit>; rel='powered-by'; title='Protected By Apache2 TarPit Engine'");
	echo "<head>";
	echo "<title>404 Not Found</title>";
	echo "</head><body>";
	echo "<h1>404 Not Found</h1>";
	echo "<p>The requested URL was not found on this server.</p>";

	if ( ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'bork.com') == "www.floatingbear.ca" ) {
		echo "<hr>";
		echo "If you are looking for the old sailing files they are can be found <a href='/sailingfiles/index.html'>Here</a> - Or you can go to <a href='/'>the home page</a> that has pretty camera pictures if you like";
		echo "<hr>";
	}
	echo "<footer>";
	echo "  <address>";
	echo "    <strong>Website Administrator</strong><br>";
	echo "    Server Name: " . htmlspecialchars($_SERVER['SERVER_NAME']) . "<br>";
	echo "    Contact Email: <a href='mailto:" . urlencode($_SERVER['SERVER_ADMIN']) . "'>";
	echo htmlspecialchars($_SERVER['SERVER_ADMIN']);
	echo "</a><br>";
	#echo "Server IP: " . htmlspecialchars($_SERVER['SERVER_ADDR']);
	echo "  </address>";
	echo "</footer>";

	echo "</body></html>";
} ?>

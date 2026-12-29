<?php
// Router fuer den eingebauten Webserver von PHP, B3P_BOARD ist der Ordner des Testboards
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = getenv('B3P_BOARD');
$path = ($path === '/') ? '/index.php' : $path;

if (preg_match('#^(/(?:adm/)?[a-z_]+\.php)(/.*)?$#', $path, $match) && is_file($root . $match[1]))
{
	$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $match[1];
	$_SERVER['SCRIPT_FILENAME'] = $root . $match[1];
	if (isset($match[2]))
	{
		$_SERVER['PATH_INFO'] = $match[2];
		$_SERVER['PHP_SELF'] = $match[1] . $match[2];
	}
	chdir(dirname($root . $match[1]));
	require $root . $match[1];
	return true;
}
return false;

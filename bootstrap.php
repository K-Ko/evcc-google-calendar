<?php

define('ROOT', __DIR__);

$config = require ROOT . '/config/config.php';

if ($config['debug'] ?? false) {
    error_reporting(-1);
    ini_set('display_errors', 1);
}

$config['cache-dir'] = realpath(ROOT . '/cache');

// Read local version
$package = json_decode(file_get_contents(ROOT . '/package.json'), true);

$versionLocal = 'v' . $package['version'];

// Github version
$cacheFile = $config['cache-dir'] . '/version';

if (file_exists($cacheFile) && filemtime($cacheFile) + 3600 > time()) {
    // Not older than 1 hour
    $versionGithub = file_get_contents($cacheFile);
} else {
    // Read latest remote version from GitHub
    $ch = curl_init('https://api.github.com/repos/K-Ko/evcc-google-calendar/tags');

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'curl');

    $response = (array) json_decode(curl_exec($ch), true);
    $next = array_shift($response);
    $versionGithub = $next['name'] ?? '';

    file_put_contents($cacheFile, $versionGithub);
}

include_once ROOT . '/vendor/autoload.php';
include_once ROOT . '/app/functions.php';

$evcc = \Core\EVCC::factory($config);

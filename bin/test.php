#!/usr/bin/env php
<?php

/** @var array $config */
/** @var \Core\EVCC $evcc */

require_once dirname(__DIR__) . '/bootstrap.php';

echo "\n::: Configuration\n::: -------------\n\n";

print_r($config);

echo "\n";

if ($evcc->fetch()) {
    echo "::: Fetched\n::: -------\n\nFound the following evcc relevant events:\n\n";

    $events = $evcc->analyse();

    print_r(array_values($events));
}

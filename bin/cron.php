#!/usr/bin/env php
<?php

/** @var string $versionLocal */
/** @var string $versionGithub */
/** @var \Core\EVCC $evcc */

require_once dirname(__DIR__) . '/bootstrap.php';

echo date('::: r'), "\n";

printf("::: Version: %s\n", $versionLocal);

$versionGithub != $versionLocal && printf("::: Github : %s\n", $versionGithub);

$evcc->fetch() && printf("::: Result\n%s", json_encode($evcc->plan(), JSON_PRETTY_PRINT));

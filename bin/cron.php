#!/usr/bin/env php
<?php

/** @var string $versionLocal */
/** @var string $versionGithub */
/** @var \Core\EVCC $evcc */

require_once dirname(__DIR__) . '/bootstrap.php';

echo date('::: r'), "\n";

printf("::: Version: %s\n", $versionLocal);

$versionGithub != $versionLocal && printf("::: Github : %s\n", $versionGithub);

$evcc->setI18N(new \Core\I18N(require ROOT . '/language/en.php'));

if ($evcc->fetch()) {
    echo implode("\n", $evcc->plan()), "\n";
}

<?php
// Adds demo products. Run with "remove" to delete them.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/config/bootstrap.php';
require ROOT.'/app/demo_seed.php';
if (!db()) exit("Database not connected.\n");
echo demo_seed(($argv[1] ?? '') === 'remove'), "\n";

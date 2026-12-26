<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/config/bootstrap.php';
echo 'PHP '.PHP_VERSION.(PHP_VERSION_ID >= 80000 ? " OK\n" : " TOO OLD (need 8.0+)\n");
foreach (['pdo_mysql','mbstring','fileinfo','curl','openssl'] as $x) echo "$x: ".(extension_loaded($x) ? 'OK' : 'MISSING')."\n";
echo '.env: '.(is_file(ROOT.'/.env') ? 'found' : 'MISSING')."\n";
echo 'Database: '.(db() ? 'connected, '.count(rows('SHOW TABLES')).' tables, '.count(rows('SELECT id FROM categories')).' categories' : 'NOT connected')."\n";

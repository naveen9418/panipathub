<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/config/bootstrap.php';
if (!db()) exit("Database not connected. Run tools/check.php\n");
function ask(string $q): string { echo $q; return trim((string)fgets(STDIN)); }
$n = ask('Name: '); $m = strtolower(ask('Email: ')); $p = ask('Password (min 10, visible while typing): ');
if ($n === '' || !filter_var($m, FILTER_VALIDATE_EMAIL) || strlen($p) < 10) exit("Invalid name, email or password.\n");
if (rows('SELECT id FROM admin_users WHERE email=?', [$m])) exit("That email already exists.\n");
db()->prepare("INSERT INTO admin_users (name,email,password_hash,role) VALUES (?,?,?,'owner')")->execute([$n, $m, password_hash($p, PASSWORD_DEFAULT)]);
echo "Admin created.\n";

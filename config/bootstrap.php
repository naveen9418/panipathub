<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
$env = [];
foreach (is_file(ROOT.'/.env') ? file(ROOT.'/.env', FILE_IGNORE_NEW_LINES) : [] as $line) {
    if ($line !== '' && $line[0] !== '#' && str_contains($line, '=')) {
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v);
    }
}
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT.'/storage/logs/app.log');
session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>!empty($_SERVER['HTTPS'])]);
ini_set('session.use_strict_mode', '1');
session_start();
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string {
    global $env; static $base = null;
    if ($base === null) {
        if (($env['APP_ENV'] ?? 'local') === 'production' && !empty($env['BASE_URL'])) $base = $env['BASE_URL'];
        else { // local: work out the folder name from the request, so any folder works
            $rel = substr(str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? ''), strlen(str_replace('\\', '/', ROOT.'/public')));
            $base = preg_replace('#/public$#', '', substr($_SERVER['SCRIPT_NAME'] ?? '', 0, -strlen($rel) ?: null));
        }
    }
    return rtrim($base, '/').'/'.ltrim($p, '/');
}
function db(): ?PDO {
    global $env; static $pdo = false;
    if ($pdo !== false) return $pdo;
    try {
        $pdo = new PDO('mysql:host='.($env['DB_HOST'] ?? '127.0.0.1').';dbname='.($env['DB_NAME'] ?? 'panipathub_db').';charset=utf8mb4',
            $env['DB_USER'] ?? '', $env['DB_PASS'] ?? '',
            [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    } catch (PDOException $x) { error_log('DB connection failed: '.$x->getCode()); $pdo = null; }
    return $pdo;
}
function rows(string $sql, array $args = []): array {
    if (!db()) return [];
    try { $s = db()->prepare($sql); $s->execute($args); return $s->fetchAll(); }
    catch (PDOException $x) { error_log($x->getMessage()); return []; }
}
/* Shows the uploaded file, or a labelled box naming what to upload. */
function img(?string $path, string $alt, string $class = ''): string {
    if ($path && !str_contains($path, '..') && is_file(ROOT.'/public/'.$path))
        return '<img class="'.e($class).'" src="'.e(url($path)).'" alt="'.e($alt).'" loading="lazy">';
    $n = pathinfo((string)$path, PATHINFO_FILENAME);
    if (is_file(ROOT."/public/assets/images/placeholders/$n.webp")) return '<img class="'.e($class).'" src="'.e(url("assets/images/placeholders/$n.webp")).'" alt="'.e($alt).'" loading="lazy">';
    $icon = ['laptops'=>'laptop','desktop-computers'=>'pc-case','refurbished-computers'=>'refresh-cw','computer-components'=>'cpu','monitors'=>'monitor','printers'=>'printer','networking-products'=>'network','computer-accessories'=>'keyboard','cctv-cameras'=>'cctv','ups-and-power-backup'=>'battery-charging','servers-and-storage'=>'server','software-and-licences'=>'key-round','hero-desktop'=>'image'][$n] ?? 'package';
    return '<div class="ph '.e($class).'" role="img" aria-label="'.e($alt).'"><i data-lucide="'.$icon.'"></i>'.(($GLOBALS['env']['APP_ENV'] ?? '') === 'local' && $path ? '<span>'.e(basename($path)).'</span>' : '').'</div>';
}

require_once ROOT.'/config/seller_automation.php';

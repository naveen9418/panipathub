<?php
// Local setup helper. Works only from this computer.
require dirname(__DIR__).'/config/admin.php';
require ROOT.'/app/demo_seed.php';
if (($env['APP_ENV'] ?? 'local') === 'production' || !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1','::1'], true)) { http_response_code(404); exit; }
function connect(string $user, string $pass, bool $withDb = true): PDO {
    return new PDO('mysql:host=127.0.0.1;charset=utf8mb4'.($withDb ? ';dbname=panipathub_db' : ''), $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
}
function run_sql(PDO $pdo, string $file, string $only = ''): void {
    foreach (preg_split('/;\s*\n/', file_get_contents($file)) as $q) {
        $q = trim(preg_replace('/^--.*$/m', '', $q));
        if ($q === '' || preg_match('/^(CREATE DATABASE|USE )/i', $q) || ($only && !preg_match($only, $q))) continue;
        $pdo->exec($q);
    }
}
$msg = (string)($_GET['done'] ?? ''); $do = (string)($_POST['do'] ?? '');
try {
    if ($do === 'connect') {
        $u = str_replace(["\r","\n"], '', (string)$_POST['user']); $p = str_replace(["\r","\n"], '', (string)$_POST['pass']);
        connect($u, $p, false)->exec('CREATE DATABASE IF NOT EXISTS panipathub_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        if (file_put_contents(ROOT.'/.env', "APP_ENV=local\nDB_HOST=127.0.0.1\nDB_NAME=panipathub_db\nDB_USER=$u\nDB_PASS=$p\n") === false) throw new RuntimeException('Could not write .env');
        go('setup.php?done=Database+connected');
    }
    if ($do === 'tables') {
        $pdo = connect($env['DB_USER'] ?? '', $env['DB_PASS'] ?? '');
        if (!$pdo->query("SHOW TABLES LIKE 'categories'")->fetch()) run_sql($pdo, ROOT.'/database/panipathub_db.sql');
        elseif (!$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn()) run_sql($pdo, ROOT.'/database/panipathub_db.sql', '/^(INSERT|SET)/i');
        run_sql($pdo, ROOT.'/database/migrations/002_newsletter_webhooks.sql');
        $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, migration VARCHAR(190) NOT NULL UNIQUE, applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
        $migrationName = '003_multivendor_marketplace.sql';
        $check = $pdo->prepare('SELECT id FROM schema_migrations WHERE migration=?'); $check->execute([$migrationName]);
        if (!$check->fetch()) {
            run_sql($pdo, ROOT.'/database/migrations/'.$migrationName);
            $mark = $pdo->prepare('INSERT INTO schema_migrations (migration) VALUES (?)'); $mark->execute([$migrationName]);
        }
        go('setup.php?done=Tables+categories+and+marketplace+ready');
    }
    if ($do === 'demo') go('setup.php?done='.urlencode(demo_seed()));
    if ($do === 'admin' && !rows('SELECT id FROM admin_users LIMIT 1')) {
        $n = trim($_POST['name']); $m = strtolower(trim($_POST['email'])); $p = (string)$_POST['password'];
        if ($n === '' || !filter_var($m, FILTER_VALIDATE_EMAIL) || strlen($p) < 10) $msg = 'Enter a name, a valid email and a password of 10+ characters.';
        else { run("INSERT INTO admin_users (name,email,password_hash,role) VALUES (?,?,?,'owner')", [$n, $m, password_hash($p, PASSWORD_DEFAULT)]); go('setup.php?done=Admin+created'); }
    }
} catch (Exception $x) { $msg = 'Error: '.$x->getMessage(); }
$btn = fn(string $v, string $l) => '<form method="post">'.csrf().'<button name="do" value="'.$v.'">'.$l.'</button></form>';
if (!db()) {
    $why = '';
    try { connect($env['DB_USER'] ?? '', $env['DB_PASS'] ?? ''); } catch (PDOException $x) { $why = $x->getMessage(); }
    $h = '<p>'.e($why).'</p><p>Start MySQL in XAMPP, then enter your MySQL login (XAMPP often uses root with an empty password).</p><form method="post">'.csrf().'MySQL user<input name="user" value="root" required>MySQL password<input type="password" name="pass"><button name="do" value="connect">Connect</button></form>';
} else {
    $cats = rows('SELECT c.name,c.slug,COUNT(p.id) n FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id,c.name,c.slug,c.sort_order ORDER BY c.id');
    $h = '<p>Database: connected</p><h3>1. Tables and categories ('.count($cats).')</h3>'.$btn('tables', 'Install or repair').'<h3>2. Demo products</h3>'.($cats ? $btn('demo', 'Add demo products to all categories') : '<p>Do step 1 first.</p>').'<h3>3. Admin account</h3>';
    $h .= rows('SELECT id FROM admin_users LIMIT 1') ? '<p>Admin exists.</p>' : '<form method="post">'.csrf().'Name<input name="name" required>Email<input type="email" name="email" required>Password (10+)<input type="password" name="password" minlength="10" required><button name="do" value="admin">Create admin</button></form>';
    $h .= '<p><a class="btn" href="'.e(url()).'">Open website</a></p><table>';
    foreach ($cats as $c) $h .= '<tr><td><a href="'.e(url('category/'.$c['slug'])).'">'.e($c['name']).'</a></td><td>'.(int)$c['n'].' products</td></tr>';
    $h .= '</table>';
}
page('Website setup', $h, $msg);

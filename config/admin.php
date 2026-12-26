<?php
require __DIR__.'/bootstrap.php';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Form expired. Go back and reload.'); }
function csrf(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function go(string $p): never { header('Location: '.url($p)); exit; }
function need_admin(): void {
    if (empty($_SESSION['admin_id']) || !rows('SELECT id FROM admin_users WHERE id=? AND is_active=1', [$_SESSION['admin_id']])) go('admin/login.php');
}
function run(string $sql, array $a): void { db()->prepare($sql)->execute($a); }
function slugify(string $s): string { return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-') ?: bin2hex(random_bytes(4)); }
function page(string $title, string $body, string $msg = ''): void {
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).'</title><link rel="icon" href="'.e(url('assets/images/logo/favicon.png')).'"><link rel="stylesheet" href="'.e(url('assets/css/style.css')).'"><header><div class="wrap bar"><span class="logo"><img src="'.e(url('assets/images/logo/logo.png')).'" alt="PanipatHub"></span><strong>Admin</strong></div></header><main class="wrap admin">';
    if (!empty($_SESSION['admin_id'])) echo '<p><a href="'.e(url('admin/')).'">Dashboard</a> | <a href="'.e(url('admin/categories.php')).'">Categories</a> | <a href="'.e(url('admin/products.php')).'">Products</a> | <a href="'.e(url('admin/orders.php')).'">Orders</a> | <a href="'.e(url('admin/sellers.php')).'">Sellers</a> | <a href="'.e(url('admin/approvals.php')).'">Product approvals</a> | <a href="'.e(url('admin/commissions.php')).'">Commissions</a></p><form method="post" action="'.e(url('admin/logout.php')).'">'.csrf().'<button>Log out</button></form>';
    echo '<h2>'.e($title).'</h2>'.($msg ? '<p role="alert"><strong>'.e($msg).'</strong></p>' : '').$body.'</main>';
}

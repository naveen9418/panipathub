<?php
require_once __DIR__.'/bootstrap.php';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
const PRODUCT_SQL = "SELECT p.*,(SELECT name FROM brands b WHERE b.id=p.brand_id) brand,COALESCE(i.quantity,0) stock,(SELECT path FROM product_images x WHERE x.product_id=p.id ORDER BY sort_order LIMIT 1) image_path,(SELECT ROUND(AVG(r.rating),1) FROM product_reviews r WHERE r.product_id=p.id AND r.is_approved=1) rating_avg,(SELECT COUNT(*) FROM product_reviews r WHERE r.product_id=p.id AND r.is_approved=1) rating_count FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.status='active' AND p.approval_status='approved' ";
$categories = rows('SELECT name,slug,image_path FROM categories WHERE parent_id IS NULL AND is_active=1 ORDER BY sort_order');
function qs(string $k): string { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : ''; }
function check_csrf(): void { if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Form expired. Go back and reload.'); } }
function token(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function post(string $k): string { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : ''; }

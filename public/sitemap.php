<?php
require dirname(__DIR__).'/config/bootstrap.php';
header('Content-Type: application/xml');
echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
$u = [url()];
foreach (rows('SELECT slug FROM categories WHERE is_active=1') as $r) $u[] = url('category/'.$r['slug']);
foreach (rows("SELECT slug FROM products WHERE status='active'") as $r) $u[] = url('product.php?slug='.$r['slug']);
foreach ($u as $l) echo '<url><loc>'.e($l).'</loc></url>';
echo '</urlset>';

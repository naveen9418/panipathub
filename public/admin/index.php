<?php
require dirname(__DIR__, 2).'/config/admin.php';
need_admin();
$stats = [
 ['Products', (int)(rows('SELECT COUNT(*) n FROM products')[0]['n'] ?? 0), 'package'],
 ['Categories', (int)(rows('SELECT COUNT(*) n FROM categories WHERE is_active=1')[0]['n'] ?? 0), 'grid-2x2'],
 ['Orders', (int)(rows('SELECT COUNT(*) n FROM orders')[0]['n'] ?? 0), 'shopping-bag'],
 ['Customers', (int)(rows('SELECT COUNT(*) n FROM users')[0]['n'] ?? 0), 'users'],
 ['Seller applications', (int)(rows("SELECT COUNT(*) n FROM sellers WHERE status='pending'")[0]['n'] ?? 0), 'store'],
 ['Products awaiting approval', (int)(rows("SELECT COUNT(*) n FROM products WHERE seller_id IS NOT NULL AND approval_status='pending'")[0]['n'] ?? 0), 'clipboard-check'],
 ['Unpaid seller balance', (float)(rows("SELECT COALESCE(SUM(seller_amount),0) n FROM seller_commissions WHERE status='pending'")[0]['n'] ?? 0), 'wallet'],
];
$recent = rows('SELECT order_number,status,total,created_at FROM orders ORDER BY id DESC LIMIT 8');
$low = rows('SELECT p.name,i.quantity FROM products p JOIN inventory i ON i.product_id=p.id WHERE p.status=\'active\' AND i.quantity<=5 ORDER BY i.quantity ASC LIMIT 6');
$body = '<div class="admin-stats">';
foreach ($stats as [$label,$value,$icon]) $body .= '<div class="admin-stat"><small>'.e($label).'</small><strong>'.number_format($value).'</strong></div>';
$body .= '</div><div class="admin-shortcuts"><a href="'.e(url('admin/products.php')).'">Manage products</a><a href="'.e(url('admin/categories.php')).'">Manage categories</a><a href="'.e(url('admin/orders.php')).'">Manage orders</a><a href="'.e(url('admin/sellers.php')).'">Manage sellers</a><a href="'.e(url('admin/approvals.php')).'">Approve products</a><a href="'.e(url('admin/commissions.php')).'">Seller commissions & payouts</a><a href="'.e(url()).'" target="_blank" rel="noopener">View storefront</a></div>';
$body .= '<h3>Recent orders</h3><table><tr><th>Order</th><th>Status</th><th>Total</th><th>Date</th></tr>';
foreach ($recent as $r) $body .= '<tr><td>'.e($r['order_number']).'</td><td>'.e(ucfirst($r['status'])).'</td><td>₹'.number_format((float)$r['total'],2).'</td><td>'.e($r['created_at']).'</td></tr>';
if (!$recent) $body .= '<tr><td colspan="4">No orders yet. Test checkout from the storefront.</td></tr>';
$body .= '</table><h3>Low stock watch</h3><table><tr><th>Product</th><th>Available quantity</th></tr>';
foreach ($low as $r) $body .= '<tr><td>'.e($r['name']).'</td><td>'.(int)$r['quantity'].'</td></tr>';
if (!$low) $body .= '<tr><td colspan="2">No low-stock products.</td></tr>';
$body .= '</table><p class="admin-note">Demo products and prices are sample data for local testing. Verify all details before taking real orders.</p>';
page('Store dashboard', $body);
?>

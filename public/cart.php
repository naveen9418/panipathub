<?php
require dirname(__DIR__).'/config/shop.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Form expired. Go back and reload.'); }
    $id = (int)($_POST['id'] ?? 0);
    $qty = isset($_POST['add']) ? ($_SESSION['cart'][$id] ?? 0) + 1 : (int)($_POST['qty'] ?? 0);
    $p = rows(PRODUCT_SQL.'AND p.id=?', [$id])[0] ?? null;
    $qty = $p ? min($qty, (int)$p['stock'], 10) : 0;
    if ($qty > 0) $_SESSION['cart'][$id] = $qty; else unset($_SESSION['cart'][$id]);
    header('Location: '.url('cart.php')); exit;
}
$title = 'Your cart | PanipatHub.in';
require ROOT.'/includes/header.php';
echo '<h2>Your cart</h2>'; $total = $gst = 0;
foreach ($_SESSION['cart'] ?? [] as $id => $qty):
    $p = rows(PRODUCT_SQL.'AND p.id=?', [$id])[0] ?? null;
    $qty = $p ? min($qty, (int)$p['stock']) : 0;
    if ($qty < 1) { unset($_SESSION['cart'][$id]); continue; }
    $line = $qty * $p['selling_price']; $total += $line; $gst += $line - $line * 100 / (100 + $p['gst_rate']); ?>
<form method="post" class="card"><input type="hidden" name="csrf" value="<?=e($_SESSION['csrf'])?>"><input type="hidden" name="id" value="<?=(int)$id?>">
<strong><?=e($p['name'])?></strong> · ₹<?=number_format($line, 2)?><br>Quantity <input type="number" name="qty" min="0" max="10" value="<?=$qty?>"> <button>Update</button> (0 removes)</form>
<?php endforeach;
echo $total ? '<h3>Total: ₹'.number_format($total, 2).'</h3><p>Includes GST of ₹'.number_format($gst, 2).'</p><p><a class="btn" href="'.e(url('checkout.php')).'">Checkout</a></p>' : '<p class="empty">Your cart is empty.</p>';
require ROOT.'/includes/footer.php';

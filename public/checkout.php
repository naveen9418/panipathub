<?php
require dirname(__DIR__).'/config/shop.php';
check_csrf();
if (empty($_SESSION['user_id'])) { header('Location: '.url('account.php')); exit; }
if (empty($_SESSION['cart'])) { header('Location: '.url('cart.php')); exit; }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('name') === '' || !preg_match('/^[6-9]\d{9}$/', post('phone')) || post('address') === '' || post('city') === '' || post('state') === '' || !preg_match('/^\d{6}$/', post('pincode'))) $msg = 'Fill every field with a valid mobile number and PIN code.';
    else try {
        $db = db(); $db->beginTransaction(); $items = []; $total = $gst = 0;
        foreach ($_SESSION['cart'] as $id => $qty) {
            $s = $db->prepare("SELECT p.*,i.quantity stock FROM products p JOIN inventory i ON i.product_id=p.id WHERE p.id=? AND p.status='active' AND p.approval_status='approved' FOR UPDATE");
            $s->execute([$id]); $p = $s->fetch();
            if (!$p || $qty < 1 || $qty > $p['stock']) throw new RuntimeException('stock');
            $line = $qty * $p['selling_price']; $total += $line; $gst += $line - $line * 100 / (100 + $p['gst_rate']); $items[] = [$p, $qty];
        }
        $addr = implode(', ', array_map('post', ['name','phone','address','city','state','pincode']));
        $no = 'PH'.date('ymd').strtoupper(bin2hex(random_bytes(4)));
        $db->prepare('INSERT INTO orders (user_id,order_number,subtotal,gst_total,total,billing_address,shipping_address) VALUES (?,?,?,?,?,?,?)')->execute([$_SESSION['user_id'], $no, $total, round($gst, 2), $total, $addr, $addr]);
        $oid = $db->lastInsertId();
        foreach ($items as [$p, $qty]) {
            $db->prepare('INSERT INTO order_items (order_id,product_id,seller_id,product_name,sku,unit_price,gst_rate,hsn_code,quantity,commission_rate,commission_amount) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([$oid, $p['id'], $p['seller_id'] ?? null, $p['name'], $p['sku'], $p['selling_price'], $p['gst_rate'], $p['hsn_code'], $qty, 5.00, round(($p['seller_id'] ? $p['selling_price'] * $qty * 0.05 : 0), 2)]);
            $db->prepare('UPDATE inventory SET quantity=quantity-? WHERE product_id=?')->execute([$qty, $p['id']]);
        }
        $db->commit(); unset($_SESSION['cart']);
        header('Location: '.url('account.php?placed=1')); exit;
    } catch (Exception $x) { if (db()->inTransaction()) db()->rollBack(); error_log($x->getMessage()); $msg = 'Could not place the order. Check stock in your cart.'; }
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') $_POST = rows('SELECT name,phone,address,city,state,pincode FROM user_addresses WHERE user_id=? ORDER BY id DESC LIMIT 1', [$_SESSION['user_id']])[0] ?? [];
$title = 'Checkout | PanipatHub.in';
require ROOT.'/includes/header.php';
echo '<h2>Delivery address</h2>'.($msg ? '<p role="alert">'.e($msg).'</p>' : '').'<form method="post" class="card stack">'.token();
foreach (['name'=>'Full name','phone'=>'Mobile number','address'=>'House, street, area','city'=>'City','state'=>'State','pincode'=>'PIN code'] as $k=>$l) echo '<input name="'.$k.'" placeholder="'.$l.'" aria-label="'.$l.'" value="'.e(post($k)).'" required maxlength="200">';
echo '<p>Payment: Cash on delivery</p><button class="btn">Place order</button></form>';
require ROOT.'/includes/footer.php';

<?php
require dirname(__DIR__, 2).'/config/admin.php';
need_admin();
$all = ['pending','confirmed','packed','shipped','delivered','cancelled','returned'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['status'] ?? '', $all, true)) {
    db()->beginTransaction();
    $s = db()->prepare('SELECT status FROM orders WHERE id=? FOR UPDATE'); $s->execute([(int)$_POST['id']]); $old = $s->fetchColumn();
    if ($old && !in_array($old, ['cancelled','returned'], true)) {
        run('UPDATE orders SET status=? WHERE id=?', [$_POST['status'], (int)$_POST['id']]);
        if ($_POST['status'] === 'cancelled') run('UPDATE inventory i JOIN order_items o ON o.product_id=i.product_id SET i.quantity=i.quantity+o.quantity WHERE o.order_id=?', [(int)$_POST['id']]);
        if ($_POST['status'] === 'delivered') {
            $lines = rows('SELECT id,seller_id,unit_price,quantity,commission_rate FROM order_items WHERE order_id=? AND seller_id IS NOT NULL', [(int)$_POST['id']]);
            foreach ($lines as $line) {
                $gross = round((float)$line['unit_price'] * (int)$line['quantity'], 2);
                $rate = (float)$line['commission_rate']; $fee = round($gross * $rate / 100, 2);
                run("INSERT IGNORE INTO seller_commissions (seller_id,order_id,order_item_id,gross_amount,commission_rate,commission_amount,seller_amount,status) VALUES (?,?,?,?,?,?,?,'pending')",
                    [(int)$line['seller_id'],(int)$_POST['id'],(int)$line['id'],$gross,$rate,$fee,round($gross-$fee,2)]);
            }
        }
        if (in_array($_POST['status'], ['returned','cancelled'], true)) {
            run("UPDATE seller_commissions SET status='reversed' WHERE order_id=? AND status='pending'", [(int)$_POST['id']]);
        }
    }
    db()->commit(); go('admin/orders.php');
}
$h = '<table>';
foreach (rows('SELECT * FROM orders ORDER BY id DESC LIMIT 100') as $o) {
    $h .= '<tr><td>'.e($o['order_number']).'<br>₹'.e($o['total']).'</td><td>'.e($o['shipping_address']);
    foreach (rows('SELECT product_name,quantity FROM order_items WHERE order_id=?', [$o['id']]) as $i) $h .= '<br>'.e($i['product_name']).' × '.(int)$i['quantity'];
    $h .= '</td><td><form method="post">'.csrf().'<input type="hidden" name="id" value="'.$o['id'].'"><select name="status">';
    foreach ($all as $st) $h .= '<option'.($st===$o['status']?' selected':'').'>'.$st.'</option>';
    $h .= '</select><button>Save</button></form></td></tr>';
}
page('Orders', $h.'</table>');

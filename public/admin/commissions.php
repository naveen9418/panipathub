<?php
require dirname(__DIR__,2).'/config/admin.php';need_admin();
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['commission_id'])){
 $id=(int)$_POST['commission_id'];$ref=trim((string)($_POST['reference']??''));
 db()->beginTransaction();
 $c=rows("SELECT * FROM seller_commissions WHERE id=? AND status='pending' FOR UPDATE",[$id])[0]??null;
 if($c && $ref!==''){run("UPDATE seller_commissions SET status='paid',paid_at=NOW() WHERE id=?",[$id]);run("INSERT INTO seller_payouts (seller_id,amount,reference_number,note,status,paid_at) VALUES (?,?,?,?, 'paid',NOW())",[$c['seller_id'],$c['seller_amount'],$ref?:null,'Commission settlement for order '.$c['order_id']]);}
 db()->commit();go('admin/commissions.php');
}
$h='<p>Commission is calculated at 5% of seller product line value after an order is marked delivered. Reversed/returned orders are excluded.</p><table><tr><th>Seller</th><th>Order</th><th>Gross</th><th>Commission (5%)</th><th>Seller net</th><th>Status / payout</th></tr>';
foreach(rows('SELECT sc.*,s.store_name,o.order_number FROM seller_commissions sc JOIN sellers s ON s.id=sc.seller_id JOIN orders o ON o.id=sc.order_id ORDER BY sc.id DESC LIMIT 250') as $c){
 $h.='<tr><td>'.e($c['store_name']).'</td><td>'.e($c['order_number']).'</td><td>₹'.number_format((float)$c['gross_amount'],2).'</td><td>₹'.number_format((float)$c['commission_amount'],2).'</td><td>₹'.number_format((float)$c['seller_amount'],2).'</td><td>'.e($c['status']);
 if($c['status']==='pending')$h.='<form method="post">'.csrf().'<input type="hidden" name="commission_id" value="'.$c['id'].'"><input name="reference" placeholder="UTR / payment reference" required><button>Mark paid</button></form>';
 $h.='</td></tr>';
}
page('Seller commissions & payouts',$h.'</table>');

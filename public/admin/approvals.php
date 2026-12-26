<?php
require dirname(__DIR__,2).'/config/admin.php';need_admin();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=(int)($_POST['id']??0);$action=$_POST['action']??'';$note=trim((string)($_POST['note']??''));
 if($action==='approve')run("UPDATE products SET approval_status='approved',status='active',rejection_note=NULL WHERE id=? AND seller_id IN (SELECT id FROM sellers WHERE status='approved')",[$id]);
 elseif($action==='reject')run("UPDATE products SET approval_status='rejected',status='draft',rejection_note=? WHERE id=? AND seller_id IN (SELECT id FROM sellers WHERE status='approved')",[$note?:'Please contact admin for details.',$id]);
 go('admin/approvals.php');
}
$h='<p>Only approved products appear in the customer storefront. Review product images, condition, pricing and seller information.</p><table><tr><th>Product</th><th>Seller</th><th>Price / stock</th><th>Details</th><th>Action</th></tr>';
foreach(rows("SELECT p.*,s.store_name,s.id seller_id,i.quantity,(SELECT path FROM product_images pi WHERE pi.product_id=p.id ORDER BY sort_order LIMIT 1) image_path FROM products p JOIN sellers s ON s.id=p.seller_id LEFT JOIN inventory i ON i.product_id=p.id WHERE p.approval_status='pending' ORDER BY p.id") as $p){
 $h.='<tr><td>'.($p['image_path']?'<img src="'.e(url($p['image_path'])).'" style="width:90px;height:70px;object-fit:contain">':'').'<br><b>'.e($p['name']).'</b><br>'.e($p['sku']).'</td><td>'.e($p['store_name']).'</td><td>₹'.number_format((float)$p['selling_price'],2).'<br>Stock: '.(int)$p['quantity'].'</td><td>'.e($p['item_condition']).'<br>'.e($p['warranty']).'<br>'.e($p['description']??'').'</td><td><form method="post">'.csrf().'<input type="hidden" name="id" value="'.$p['id'].'"><input name="note" placeholder="Reason if rejected"><button name="action" value="approve">Approve</button><button name="action" value="reject">Reject</button></form></td></tr>';
}
page('Product approvals',$h.'</table>');

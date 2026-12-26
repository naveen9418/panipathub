<?php
require dirname(__DIR__,2).'/config/admin.php'; need_admin(); panipathub_auto_approve_sellers();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $id=(int)($_POST['id']??0);$action=$_POST['action']??'';$note=trim((string)($_POST['note']??''));
 if(in_array($action,['approved','rejected','suspended'],true)) {
   run('UPDATE sellers SET status=?,admin_note=? WHERE id=?',[$action,$note?:null,$id]);
   if($action!=='approved') run("UPDATE products SET status='archived' WHERE seller_id=? AND approval_status='approved'",[$id]);
   else run("UPDATE products SET status='active' WHERE seller_id=? AND approval_status='approved'",[$id]);
 }
 go('admin/sellers.php');
}
$h='<p>Review seller identity and business details before enabling product uploads.</p><table><tr><th>Seller</th><th>Type / Contact</th><th>Tax details</th><th>Address</th><th>Status / action</th></tr>';
foreach(rows('SELECT * FROM sellers ORDER BY FIELD(status,"pending","approved","rejected","suspended"),id DESC') as $s){
 $h.='<tr><td><b>'.e($s['store_name']).'</b><br>'.e($s['contact_name']).'<br>'.e($s['email']).'</td><td>'.e($s['seller_type']).'<br>'.e($s['phone']).'</td><td>GSTIN: '.e($s['gstin']??'Not provided').'<br>PAN: '.e($s['pan_number']??'Not provided').'</td><td>'.e($s['address'].', '.$s['city'].', '.$s['state'].' '.$s['pincode']).'</td><td><b>'.e($s['status']).'</b><form method="post">'.csrf().'<input type="hidden" name="id" value="'.$s['id'].'"><input name="note" placeholder="Admin note" value="'.e($s['admin_note']??'').'"><select name="action"><option value="approved">Approve</option><option value="rejected">Reject</option><option value="suspended">Suspend</option></select><button>Save</button></form></td></tr>';
}
page('Seller applications',$h.'</table>');

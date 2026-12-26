<?php
require dirname(__DIR__).'/config/shop.php'; check_csrf(); panipathub_auto_approve_sellers();
if (!function_exists('run')) { function run(string $sql,array $args=[]): void { db()->prepare($sql)->execute($args); } }
$uid=(int)($_SESSION['user_id']??0); if(!$uid){header('Location: '.url('seller/login.php'));exit;}
$seller=rows('SELECT * FROM sellers WHERE user_id=?',[$uid])[0]??null;if(!$seller){header('Location: '.url('seller/register.php'));exit;}
$sid=(int)$seller['id'];$msg='';
if($_SERVER['REQUEST_METHOD']==='POST' && post('do')==='logout'){unset($_SESSION['user_id']);session_regenerate_id(true);header('Location: '.url('seller/login.php'));exit;}
if($_SERVER['REQUEST_METHOD']==='POST' && post('do')==='add_product' && $seller['status']==='approved'){
 $name=post('name');$sku=post('sku');$cat=(int)post('category_id');$brand=trim(post('brand'));$mrp=(float)post('mrp');$price=(float)post('selling_price');$qty=(int)post('quantity');$gst=(float)post('gst_rate');$cond=in_array(post('item_condition'),['new','refurbished','used'],true)?post('item_condition'):'new';
 $f=$_FILES['image']??null;$types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];$ext=null;
 if($f && $f['error']!==UPLOAD_ERR_NO_FILE){$mime=$f['error']===UPLOAD_ERR_OK?mime_content_type($f['tmp_name']):'';$ext=($f['error']===UPLOAD_ERR_OK && $f['size']<=5*1024*1024 && getimagesize($f['tmp_name']))?($types[$mime]??false):false;}
 if($name===''||$sku===''||!rows('SELECT id FROM categories WHERE id=? AND is_active=1',[$cat])||$price<=0||$mrp<$price||$qty<0||$gst<0||!$f||$f['error']!==UPLOAD_ERR_OK||$ext===false)$msg='Complete all fields. Add a JPG/PNG/WebP product image up to 5 MB. Selling price must not exceed MRP.';
 else try{
   db()->beginTransaction();$bid=null;
   if($brand!==''){$slug='brand-'.slugify($brand);run('INSERT INTO brands (name,slug,is_active) VALUES (?,?,1) ON DUPLICATE KEY UPDATE name=VALUES(name),is_active=1',[$brand,$slug]);$bid=(int)(rows('SELECT id FROM brands WHERE slug=?',[$slug])[0]['id']??0);}
   $slug=slugify($name.'-'.$sku.'-'.bin2hex(random_bytes(3)));
   run("INSERT INTO products (seller_id,category_id,brand_id,name,slug,sku,description,mrp,selling_price,gst_rate,item_condition,warranty,status,approval_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?, 'active','pending')",
     [$sid,$cat,$bid,$name,$slug,$sku,post('description'),$mrp,$price,$gst,$cond,post('warranty')]);
   $pid=(int)db()->lastInsertId();run('INSERT INTO inventory (product_id,quantity) VALUES (?,?)',[$pid,$qty]);
   $path='uploads/products/seller-'.$sid.'-'.bin2hex(random_bytes(12)).'.'.$ext;$dir=ROOT.'/public/uploads/products';if(!is_dir($dir))mkdir($dir,0755,true);
   if(!move_uploaded_file($f['tmp_name'],$dir.'/'.basename($path)))throw new RuntimeException('image upload failed');
   run('INSERT INTO product_images (product_id,path,alt_text) VALUES (?,?,?)',[$pid,$path,$name]);
   db()->commit();$msg='Product submitted successfully. It will appear in the store after admin approval.';
 }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();error_log($e->getMessage());$msg='Could not submit product. Check SKU uniqueness and try again.';}
}
$counts=rows("SELECT COUNT(*) total,SUM(approval_status='pending') pending,SUM(approval_status='approved') approved,SUM(approval_status='rejected') rejected FROM products WHERE seller_id=?",[$sid])[0]??[];
$orders=rows('SELECT COUNT(DISTINCT oi.order_id) orders_count,COALESCE(SUM(oi.unit_price*oi.quantity),0) gross FROM order_items oi WHERE oi.seller_id=?',[$sid])[0]??[];
$earn=rows("SELECT COALESCE(SUM(CASE WHEN status IN ('pending','paid') THEN seller_amount ELSE 0 END),0) earned,COALESCE(SUM(CASE WHEN status='pending' THEN seller_amount ELSE 0 END),0) pending,COALESCE(SUM(CASE WHEN status='paid' THEN seller_amount ELSE 0 END),0) paid FROM seller_commissions WHERE seller_id=?",[$sid])[0]??[];
$title='Seller Centre | PanipatHub.in';require ROOT.'/includes/header.php';
?>
<div class="cathead"><h1>Seller Centre</h1><p><?=e($seller['store_name'])?> · <?=e(ucfirst($seller['seller_type']))?> account</p></div>
<div class="seller-nav"><a href="#overview">Overview</a><a href="#add-product">Add product</a><a href="#my-products">My products</a><a href="#orders">Orders</a><a href="#earnings">Earnings</a></div>
<?php if($msg):?><p class="ok"><?=e($msg)?></p><?php endif?>
<?php if($seller['status']==='pending') { $seller=rows('SELECT * FROM sellers WHERE id=?',[$sid])[0]??$seller; }
if($seller['status']!=='approved'):?><div class="card seller-pending"><h2>Application: <?=e(ucfirst($seller['status']))?></h2><p>Your seller account is not yet approved. Product upload and selling will be enabled after PanipatHub admin verification.</p><?php if($seller['admin_note']):?><p><?=e($seller['admin_note'])?></p><?php endif?></div><?php endif?>
<section id="overview" class="seller-stats">
<div class="card"><small>Total products</small><strong><?=(int)($counts['total']??0)?></strong></div><div class="card"><small>Pending approval</small><strong><?=(int)($counts['pending']??0)?></strong></div><div class="card"><small>Approved products</small><strong><?=(int)($counts['approved']??0)?></strong></div><div class="card"><small>Orders</small><strong><?=(int)($orders['orders_count']??0)?></strong></div>
</section>
<section id="add-product" class="card seller-form"><h2>Add a product</h2><?php if($seller['status']==='approved'):?>
<form method="post" enctype="multipart/form-data" class="stack"><?=token()?><input type="hidden" name="do" value="add_product">
<label>Product name<input name="name" maxlength="190" required></label><div class="form-two"><label>SKU / unique product code<input name="sku" maxlength="80" required></label><label>Brand name<input name="brand" maxlength="190" placeholder="e.g. Dell, HP, Lenovo"></label></div>
<label>Category<select name="category_id" required><option value="">Select category</option><?php foreach(rows('SELECT id,name FROM categories WHERE is_active=1 ORDER BY name') as $c):?><option value="<?=(int)$c['id']?>"><?=e($c['name'])?></option><?php endforeach?></select></label>
<div class="form-two"><label>MRP (₹)<input type="number" name="mrp" min="1" step=".01" required></label><label>Selling price (₹)<input type="number" name="selling_price" min="1" step=".01" required></label></div>
<div class="form-two"><label>Stock quantity<input type="number" name="quantity" min="0" required></label><label>GST rate (%)<input type="number" name="gst_rate" min="0" max="100" step=".01" value="18" required></label></div>
<div class="form-two"><label>Condition<select name="item_condition"><option value="new">New</option><option value="refurbished">Refurbished</option><option value="used">Used</option></select></label><label>Warranty<input name="warranty" placeholder="e.g. 6 months"></label></div>
<label>Description and specifications<textarea name="description" rows="5" maxlength="5000"></textarea></label><label>Product image (JPG, PNG, WebP; max 5 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp" required></label>
<p class="admin-note">Your product remains pending until an admin approves it. Ensure brand, model, condition, warranty, GST and images are accurate.</p><button>Submit for admin approval</button></form>
<?php else:?><p>Product submission becomes available after seller approval.</p><?php endif?></section>
<section id="my-products"><h2>My products</h2><div class="card"><?php foreach(rows('SELECT p.id,p.name,p.sku,p.selling_price,p.approval_status,p.rejection_note,i.quantity FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.seller_id=? ORDER BY p.id DESC',[$sid]) as $p):?><div class="seller-row"><div><b><?=e($p['name'])?></b><small><?=e($p['sku'])?> · ₹<?=number_format((float)$p['selling_price'],2)?> · Stock <?= (int)$p['quantity']?></small><?php if($p['rejection_note']):?><small>Admin note: <?=e($p['rejection_note'])?></small><?php endif?></div><span class="status-pill"><?=e($p['approval_status'])?></span></div><?php endforeach?></div></section>
<section id="orders"><h2>Recent orders</h2><div class="card"><?php foreach(rows('SELECT o.order_number,o.status,o.created_at,oi.product_name,oi.quantity,oi.unit_price FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.seller_id=? ORDER BY o.id DESC LIMIT 30',[$sid]) as $o):?><div class="seller-row"><div><b><?=e($o['order_number'])?> · <?=e($o['product_name'])?></b><small><?= (int)$o['quantity']?> × ₹<?=number_format((float)$o['unit_price'],2)?> · <?=e(date('d M Y',strtotime($o['created_at'])))?></small></div><span class="status-pill"><?=e($o['status'])?></span></div><?php endforeach?></div></section>
<section id="earnings"><h2>Earnings & commission</h2><div class="seller-stats"><div class="card"><small>Net earnings</small><strong>₹<?=number_format((float)($earn['earned']??0),2)?></strong></div><div class="card"><small>Awaiting payout</small><strong>₹<?=number_format((float)($earn['pending']??0),2)?></strong></div><div class="card"><small>Paid</small><strong>₹<?=number_format((float)($earn['paid']??0),2)?></strong></div></div><p class="admin-note">PanipatHub commission: 5% of eligible product line value on successful delivery. Payouts are recorded by admin after payment verification.</p></section>
<form method="post"><?=token()?><button name="do" value="logout" class="secondary">Log out</button></form>
<?php require ROOT.'/includes/footer.php';?>

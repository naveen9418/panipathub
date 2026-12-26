<?php
require dirname(__DIR__, 2).'/config/admin.php';
need_admin();
$id = (int)($_GET['id'] ?? 0); $msg = isset($_GET['saved']) ? 'Saved.' : '';
$fields = ['name'=>'Name','sku'=>'SKU','mrp'=>'MRP (₹)','selling_price'=>'Selling price (₹)','gst_rate'=>'GST %','hsn_code'=>'HSN code','warranty'=>'Warranty','quantity'=>'Stock quantity'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = []; foreach ($fields as $k=>$l) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $cond = in_array($_POST['item_condition'], ['new','refurbished','used'], true) ? $_POST['item_condition'] : 'new';
    $status = in_array($_POST['status'], ['draft','active','archived'], true) ? $_POST['status'] : 'draft';
    $f = $_FILES['image'] ?? null; $ext = null;
    if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $ext = $f['error'] === 0 && $f['size'] <= 2097152 && getimagesize($f['tmp_name']) ? ($types[mime_content_type($f['tmp_name'])] ?? false) : false;
    }
    if ($v['name']==='' || $v['sku']==='' || !is_numeric($v['mrp']) || !is_numeric($v['selling_price']) || $v['selling_price']<0 || $v['selling_price']>$v['mrp'] || !is_numeric($v['gst_rate']) || !ctype_digit($v['quantity'])) $msg = 'Check the fields. Selling price cannot be above MRP.';
    elseif ($ext === false) $msg = 'Image must be JPG, PNG or WebP, up to 2 MB.';
    else try {
        db()->beginTransaction();
        $a = [$v['name'],$v['sku'],$v['mrp'],$v['selling_price'],$v['gst_rate'],$v['hsn_code'],$v['warranty'],(int)$_POST['category_id'],$cond,$status,isset($_POST['is_bestseller'])?1:0,trim((string)$_POST['description'])];
        $set = 'name=?,sku=?,mrp=?,selling_price=?,gst_rate=?,hsn_code=?,warranty=?,category_id=?,item_condition=?,status=?,is_bestseller=?,description=?';
        $pid = $id;
        if ($id) run("UPDATE products SET $set WHERE id=?", [...$a, $id]);
        else { run("INSERT INTO products SET $set,slug=?", [...$a, slugify($v['name'].' '.$v['sku'])]); $pid = (int)db()->lastInsertId(); }
        run('INSERT INTO inventory (product_id,quantity) VALUES (?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)', [$pid, $v['quantity']]);
        if ($ext) {
            $path = 'uploads/products/'.bin2hex(random_bytes(16)).'.'.$ext;
            if (is_file(ROOT.'/public/uploads/products') && !filesize(ROOT.'/public/uploads/products')) unlink(ROOT.'/public/uploads/products');
            if (!is_dir(ROOT.'/public/uploads/products')) mkdir(ROOT.'/public/uploads/products', 0755, true);
            if (!move_uploaded_file($f['tmp_name'], ROOT.'/public/'.$path)) throw new RuntimeException('upload');
            run('DELETE FROM product_images WHERE product_id=?', [$pid]);
            run('INSERT INTO product_images (product_id,path,alt_text) VALUES (?,?,?)', [$pid, $path, $v['name']]);
        }
        db()->commit(); go('admin/products.php?saved=1');
    } catch (Exception $x) { db()->rollBack(); error_log($x->getMessage()); $msg = 'Could not save. Is the SKU already used?'; }
}
$p = $_SERVER['REQUEST_METHOD']==='POST' ? $_POST : (rows('SELECT p.*,i.quantity FROM products p LEFT JOIN inventory i ON i.product_id=p.id WHERE p.id=?', [$id])[0] ?? ['gst_rate'=>18,'quantity'=>0]);
$opt = function (array $list, $sel) { $o=''; foreach ($list as $k=>$l) $o.='<option value="'.e((string)$k).'"'.((string)$k===(string)$sel?' selected':'').'>'.e($l).'</option>'; return $o; };
$h = '<form method="post" enctype="multipart/form-data">'.csrf();
foreach ($fields as $k=>$l) $h .= $l.'<input name="'.$k.'" value="'.e((string)($p[$k]??'')).'">';
$h .= 'Category<select name="category_id">'.$opt(array_column(rows('SELECT id,name FROM categories ORDER BY name'),'name','id'), $p['category_id']??'').'</select>Condition<select name="item_condition">'.$opt(['new'=>'New','refurbished'=>'Refurbished','used'=>'Used'], $p['item_condition']??'new').'</select>Status<select name="status">'.$opt(['active'=>'Active (shown on site)','draft'=>'Draft','archived'=>'Archived'], $p['status']??'active').'</select>Description<textarea name="description" rows="4">'.e($p['description']??'').'</textarea>Photo (JPG, PNG, WebP, max 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><label><input type="checkbox" name="is_bestseller"'.(!empty($p['is_bestseller'])?' checked':'').'> Best seller</label><p><button>'.($id?'Update':'Add').' product</button></p></form><table>';
foreach (rows('SELECT id,name,sku,selling_price,status FROM products ORDER BY id DESC LIMIT 100') as $r) $h .= '<tr><td>'.e($r['name']).'</td><td>'.e($r['sku']).'</td><td>₹'.e($r['selling_price']).'</td><td>'.e($r['status']).'</td><td><a href="?id='.$r['id'].'">Edit</a></td></tr>';
page('Products', $h.'</table>', $msg);

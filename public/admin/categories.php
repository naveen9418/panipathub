<?php
require dirname(__DIR__, 2).'/config/admin.php';
need_admin();
$id = (int)($_GET['id'] ?? 0); $msg = isset($_GET['saved']) ? 'Saved.' : '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)$_POST['name']); $parent = (int)$_POST['parent_id'] ?: null;
    $a = [$name, $parent, (int)$_POST['sort_order'], isset($_POST['is_active']) ? 1 : 0];
    if ($name === '' || ($id && $parent === $id)) $msg = 'Enter a name and a valid parent.';
    else try {
        if ($id) run('UPDATE categories SET name=?,parent_id=?,sort_order=?,is_active=? WHERE id=?', [...$a, $id]);
        else run('INSERT INTO categories (name,parent_id,sort_order,is_active,slug) VALUES (?,?,?,?,?)', [...$a, slugify($name)]);
        go('admin/categories.php?saved=1');
    } catch (PDOException $x) { $msg = 'Could not save. The name may already exist.'; }
}
$c = rows('SELECT * FROM categories WHERE id=?', [$id])[0] ?? ['name'=>'','parent_id'=>0,'sort_order'=>0,'is_active'=>1];
$h = '<form method="post">'.csrf().'Name<input name="name" required maxlength="190" value="'.e($c['name']).'">Parent<select name="parent_id"><option value="0">None (main category)</option>';
foreach (rows('SELECT id,name FROM categories WHERE parent_id IS NULL ORDER BY name') as $p) $h .= '<option value="'.$p['id'].'"'.($p['id']==$c['parent_id']?' selected':'').'>'.e($p['name']).'</option>';
$h .= '</select>Sort order<input type="number" name="sort_order" value="'.(int)$c['sort_order'].'"><label><input type="checkbox" name="is_active"'.($c['is_active']?' checked':'').'> Visible</label><p><button>'.($id?'Update':'Add').' category</button></p></form><table>';
foreach (rows('SELECT id,name,is_active FROM categories ORDER BY parent_id,sort_order,name') as $r) $h .= '<tr><td>'.e($r['name']).'</td><td>'.($r['is_active']?'Visible':'Hidden').'</td><td><a href="?id='.$r['id'].'">Edit</a></td></tr>';
page('Categories', $h.'</table>', $msg);

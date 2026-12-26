<?php
require dirname(__DIR__).'/config/shop.php';
check_csrf(); $msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(post('do'), ['register','login','logout'], true) && db()) {
    $do = post('do'); $m = strtolower(post('email')); $pw = (string)($_POST['password'] ?? '');
    if ($do === 'logout') { $_SESSION = []; session_destroy(); header('Location: '.url('account.php')); exit; }
    $uid = 0;
    if ($do === 'register') {
        if (post('name') === '' || !filter_var($m, FILTER_VALIDATE_EMAIL) || !preg_match('/^[6-9]\d{9}$/', post('phone')) || strlen($pw) < 8) $msg = 'Enter your name, a valid email, a 10-digit mobile number and a password of 8+ characters.';
        else try { db()->prepare('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)')->execute([post('name'), $m, post('phone'), password_hash($pw, PASSWORD_DEFAULT)]); $uid = (int)db()->lastInsertId(); }
        catch (PDOException $x) { $msg = 'Could not register. Try logging in.'; }
    } else {
        $key = substr('c:'.$m, 0, 190);
        $tries = rows('SELECT COUNT(*) c FROM login_attempts WHERE identifier=? AND ip=? AND created_at > NOW() - INTERVAL 15 MINUTE', [$key, $_SERVER['REMOTE_ADDR']])[0]['c'];
        $u = rows('SELECT id,password_hash FROM users WHERE email=? AND is_active=1', [$m])[0] ?? null;
        if ($tries >= 5) $msg = 'Too many attempts. Try again after 15 minutes.';
        elseif ($u && password_verify($pw, $u['password_hash'])) $uid = (int)$u['id'];
        else { db()->prepare('INSERT INTO login_attempts (identifier,ip) VALUES (?,?)')->execute([$key, $_SERVER['REMOTE_ADDR']]); $msg = 'Wrong email or password.'; }
    }
    if ($uid) { session_regenerate_id(true); $_SESSION['user_id'] = $uid; header('Location: '.url(empty($_SESSION['cart']) ? 'account.php' : 'checkout.php')); exit; }
}
$uid = (int)($_SESSION['user_id'] ?? 0);
if ($uid && $_SERVER['REQUEST_METHOD'] === 'POST' && db()) {
    $do = post('do'); $back = 'profile';
    if ($do === 'profile') {
        if (post('name') === '' || !preg_match('/^[6-9]\d{9}$/', post('phone'))) $msg = 'Enter your name and a 10-digit mobile number.';
        else db()->prepare('UPDATE users SET name=?,phone=? WHERE id=?')->execute([post('name'), post('phone'), $uid]);
    } elseif ($do === 'password') {
        $u = rows('SELECT password_hash FROM users WHERE id=?', [$uid])[0]; $new = (string)($_POST['new'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash']) || strlen($new) < 8) $msg = 'Current password is wrong, or the new one is under 8 characters.';
        else { db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]); session_regenerate_id(true); }
    } elseif ($do === 'address') {
        $back = 'addresses'; $v = array_map('post', ['name','phone','address','city','state','pincode']);
        if (in_array('', $v, true) || !preg_match('/^[6-9]\d{9}$/', $v[1]) || !preg_match('/^\d{6}$/', $v[5])) $msg = 'Fill every field with a valid mobile number and PIN code.';
        else db()->prepare('INSERT INTO user_addresses (user_id,name,phone,address,city,state,pincode) VALUES (?,?,?,?,?,?,?)')->execute([$uid, ...$v]);
    } elseif ($do === 'delete_address') { $back = 'addresses'; db()->prepare('DELETE FROM user_addresses WHERE id=? AND user_id=?')->execute([(int)post('id'), $uid]); }
    if (!$msg) { header('Location: '.url("account.php?tab=$back&saved=1")); exit; }
}
$title = 'My account | PanipatHub.in';
require ROOT.'/includes/header.php';
if ($msg) echo '<p role="alert"><strong>'.e($msg).'</strong></p>';
if (!$uid): ?>
<div class="auth">
<form method="post" class="card stack"><h2>Log in</h2><p class="empty">Track orders and check out faster.</p><?=token()?>
<label>Email<input type="email" name="email" autocomplete="email" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button name="do" value="login">Log in</button></form>
<form method="post" class="card stack"><h2>Create account</h2><p class="empty">New to PanipatHub.in? Register here.</p><?=token()?>
<label>Full name<input name="name" autocomplete="name" required></label><label>Email<input type="email" name="email" autocomplete="email" required></label><label>Mobile number<input name="phone" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" required></label><label>Password (8+ characters)<input type="password" name="password" minlength="8" autocomplete="new-password" required></label><button name="do" value="register">Register</button></form></div>
<?php else: $u = rows('SELECT name,email,phone FROM users WHERE id=?', [$uid])[0] ?? ['name'=>'','email'=>'','phone'=>''];
$tab = in_array(qs('tab'), ['profile','addresses'], true) ? qs('tab') : 'orders'; ?>
<div class="cathead"><h1>Hello, <?=e($u['name'])?></h1><p><?=e($u['email'])?></p><?php foreach (['orders'=>'My orders','profile'=>'Profile and password','addresses'=>'Addresses'] as $k=>$l): ?><a class="<?=$k===$tab?'on':''?>" href="?tab=<?=$k?>"><?=$l?></a><?php endforeach ?></div>
<?php if (isset($_GET['saved'])) echo '<p class="ok">Saved.</p>'; if (isset($_GET['placed'])) echo '<p class="ok">Order placed. Pay cash on delivery.</p>';
if ($tab === 'orders'):
    $orders = rows('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC', [$uid]);
    if (!$orders) echo '<p class="empty">No orders yet. <a class="btn" href="'.e(url('shop.php')).'">Start shopping</a></p>';
    foreach ($orders as $o): $steps = ['pending','confirmed','packed','shipped','delivered']; $at = array_search($o['status'], $steps, true); ?>
<div class="card order"><strong><?=e($o['order_number'])?></strong> · <?=e(date('d M Y', strtotime($o['created_at'])))?> · ₹<?=number_format((float)$o['total'], 2)?>
<?php if ($at === false): ?><p><?=e(ucfirst($o['status']))?></p><?php else: ?><ol class="track"><?php foreach ($steps as $n=>$st): ?><li class="<?=$n<=$at?'done':''?>"><?=ucfirst($st)?></li><?php endforeach ?></ol><?php endif ?>
<details><summary>Order details</summary><?php foreach (rows('SELECT product_name,quantity,unit_price FROM order_items WHERE order_id=?', [$o['id']]) as $i) echo '<p>'.e($i['product_name']).' × '.(int)$i['quantity'].' at ₹'.number_format((float)$i['unit_price'], 2).'</p>'; ?><p>Deliver to: <?=e($o['shipping_address'])?></p></details></div>
<?php endforeach;
elseif ($tab === 'profile'): ?>
<div class="auth"><form method="post" class="card stack"><h3>Profile</h3><?=token()?><label>Full name<input name="name" value="<?=e($u['name'])?>" required></label><label>Mobile number<input name="phone" value="<?=e($u['phone'])?>" required></label><button name="do" value="profile">Save profile</button></form>
<form method="post" class="card stack"><h3>Change password</h3><?=token()?><label>Current password<input type="password" name="current" required></label><label>New password<input type="password" name="new" minlength="8" required></label><button name="do" value="password">Change password</button></form></div>
<?php else: ?>
<div class="auth"><div><?php foreach (rows('SELECT * FROM user_addresses WHERE user_id=? ORDER BY id DESC', [$uid]) as $d): ?><form method="post" class="card"><?=token()?><input type="hidden" name="id" value="<?=(int)$d['id']?>"><strong><?=e($d['name'])?></strong><p><?=e("{$d['address']}, {$d['city']}, {$d['state']} {$d['pincode']}")?><br><?=e($d['phone'])?></p><button name="do" value="delete_address">Remove</button></form><?php endforeach ?></div>
<form method="post" class="card stack"><h3>Add address</h3><?=token()?><?php foreach (['name'=>'Full name','phone'=>'Mobile number','address'=>'House, street, area','city'=>'City','state'=>'State','pincode'=>'PIN code'] as $k=>$l): ?><label><?=$l?><input name="<?=$k?>" maxlength="200" required></label><?php endforeach ?><button name="do" value="address">Save address</button></form></div>
<?php endif ?>
<form method="post"><?=token()?><p><button name="do" value="logout">Log out</button></p></form>
<?php endif; require ROOT.'/includes/footer.php';

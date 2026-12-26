<?php
require dirname(__DIR__).'/config/shop.php'; check_csrf(); panipathub_auto_approve_sellers(); $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $email=strtolower(post('email')); $u=rows('SELECT id,password_hash FROM users WHERE email=? AND is_active=1',[$email])[0]??null;
 if($u && password_verify((string)($_POST['password']??''),$u['password_hash'])) {
   $seller=rows('SELECT id FROM sellers WHERE user_id=?',[$u['id']])[0]??null;
   if($seller){session_regenerate_id(true);$_SESSION['user_id']=(int)$u['id'];header('Location: '.url('seller/'));exit;}
 }
 $msg='Seller account not found or login details are incorrect.';
}
$title='Seller login | PanipatHub.in';require ROOT.'/includes/header.php';?>
<div class="auth"><form method="post" class="card stack"><?=token()?><h2>Seller login</h2><?php if($msg):?><p role="alert"><?=e($msg)?></p><?php endif?><label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label><button>Log in to seller centre</button><p><a href="<?=e(url('seller/register.php'))?>">Register as a seller</a></p></form></div>
<?php require ROOT.'/includes/footer.php';?>

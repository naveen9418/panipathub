<?php
require dirname(__DIR__).'/config/shop.php';
check_csrf(); $msg='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $type=in_array(post('seller_type'),['business','individual'],true)?post('seller_type'):'individual';
    $name=post('contact_name'); $store=post('store_name'); $email=strtolower(post('email')); $phone=post('phone'); $pw=(string)($_POST['password']??'');
    $gst=strtoupper(preg_replace('/\s+/','',post('gstin'))); $pan=strtoupper(preg_replace('/\s+/','',post('pan_number')));
    $vals=[$name,$store,$email,$phone,post('address'),post('city'),post('state'),post('pincode')];
    if (in_array('', $vals,true) || !filter_var($email,FILTER_VALIDATE_EMAIL) || !preg_match('/^[6-9]\d{9}$/',$phone) || !preg_match('/^\d{6}$/',post('pincode')) || strlen($pw)<8 || ($gst!=='' && !preg_match('/^[0-9A-Z]{15}$/',$gst)) || ($pan!=='' && !preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/',$pan))) $msg='Please check all required fields, mobile, PIN code, password and optional GSTIN/PAN format.';
    else try {
        db()->beginTransaction();
        $q=db()->prepare('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)');
        $q->execute([$name,$email,$phone,password_hash($pw,PASSWORD_DEFAULT)]); $uid=(int)db()->lastInsertId();
        $q=db()->prepare("INSERT INTO sellers (user_id,seller_type,store_name,contact_name,phone,email,gstin,pan_number,address,city,state,pincode,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?, 'pending')");
        $q->execute([$uid,$type,$store,$name,$phone,$email,$gst?:null,$pan?:null,post('address'),post('city'),post('state'),post('pincode')]);
        db()->commit();
        // Notify marketplace owner; a missing SMTP configuration is logged and does not undo registration.
        require_once ROOT.'/config/mailer.php';
        $notifyTo = 'panipathub24@gmail.com';
        $registeredAt = date('d M Y, h:i A');
        $safe = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $mailHtml = '<h2>New seller registration - PanipatHub.in</h2>'
          .'<p>A new seller has registered on PanipatHub.in.</p><table cellpadding="7" cellspacing="0" border="1">'
          .'<tr><td><b>Seller type</b></td><td>'.$safe($type).'</td></tr>'
          .'<tr><td><b>Contact person</b></td><td>'.$safe($name).'</td></tr>'
          .'<tr><td><b>Shop / store</b></td><td>'.$safe($store).'</td></tr>'
          .'<tr><td><b>Email</b></td><td>'.$safe($email).'</td></tr>'
          .'<tr><td><b>Mobile</b></td><td>'.$safe($phone).'</td></tr>'
          .'<tr><td><b>GSTIN</b></td><td>'.$safe($gst ?: 'Not provided').'</td></tr>'
          .'<tr><td><b>PAN</b></td><td>'.$safe($pan ?: 'Not provided').'</td></tr>'
          .'<tr><td><b>Registered at</b></td><td>'.$safe($registeredAt).'</td></tr></table>'
          .'<p>Seller account will be automatically approved 2 minutes after registration. Product listings still require manual admin approval.</p>';
        $mailText = "New seller registration - PanipatHub.in\nSeller type: {$type}\nContact: {$name}\nStore: {$store}\nEmail: {$email}\nMobile: {$phone}\nGSTIN: ".($gst ?: 'Not provided')."\nPAN: ".($pan ?: 'Not provided')."\nRegistered at: {$registeredAt}\nSeller auto-approval: 2 minutes. Product listings still require manual approval.";
        panipathub_send_email($notifyTo, 'New seller registration - '.$store, $mailHtml, $mailText);
        session_regenerate_id(true); $_SESSION['user_id']=$uid; header('Location: '.url('seller/')); exit;
    } catch (Throwable $e) { if(db()->inTransaction())db()->rollBack(); $msg='This email may already be registered. Try seller login or another email.'; }
}
$title='Become a seller | PanipatHub.in'; require ROOT.'/includes/header.php';
?>
<div class="cathead"><h1>Start selling on PanipatHub</h1><p>Register as a computer shop or an individual seller. Your seller account will be automatically activated 2 minutes after registration. Product listings are still reviewed manually.</p></div>
<?php if($msg):?><p role="alert"><?=e($msg)?></p><?php endif?>
<form method="post" class="card seller-form stack"><?=token()?>
<h3>Seller account details</h3>
<label>Seller type<select name="seller_type"><option value="business">Registered business / shop</option><option value="individual">Individual seller</option></select></label>
<label>Contact person name<input name="contact_name" required></label><label>Shop / Store name<input name="store_name" required></label>
<label>Email<input type="email" name="email" required></label><label>Mobile number<input name="phone" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" required></label>
<label>Password (minimum 8 characters)<input type="password" name="password" minlength="8" required></label>
<h3>Business and address information</h3>
<label>GSTIN (optional where not applicable)<input name="gstin" maxlength="15" placeholder="15-character GSTIN"></label><label>PAN (optional at application stage)<input name="pan_number" maxlength="10" placeholder="ABCDE1234F"></label>
<label>Full address<input name="address" required></label><div class="form-two"><label>City<input name="city" required></label><label>State<input name="state" value="Haryana" required></label></div><label>PIN code<input name="pincode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required></label>
<p class="admin-note">Seller accounts are automatically approved after 2 minutes. Do not upload or share bank passwords, OTPs or card details. Bank and tax verification should be completed securely before payouts.</p>
<button>Create seller account</button></form>
<?php require ROOT.'/includes/footer.php';?>

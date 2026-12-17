<?php
require_once __DIR__.'/../includes/bootstrap.php';
if(current_user()) redirect('');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_verify();
 if(login_user(trim($_POST['username']??''),$_POST['password']??'')){
  $r=current_user()['role'];
  redirect($r==='admin'||$r==='facility_manager'?'admin/dashboard.php':($r==='receptionist'?'reception/dashboard.php':($r==='staff'?'staff/dashboard.php':'patient/dashboard.php')));
 }
 $error='We could not sign you in. Check your username and password and try again.';
}
page_header('Sign in');?>
<div class="login-shell">
<div class="login-layout">
<section class="login-visual">
<div>
<img class="login-logo" src="<?=app_url('assets/images/gauteng-health-wordmark.svg')?>" alt="Gauteng Province Health">
<span class="login-badge">Digital patient-flow platform</span>
<h1>Care without the unnecessary queue.</h1>
<p>Use the Stanza Bopape Community Health Centre Smart Queue Management System to manage appointments, check-in and track your queue journey.</p>
</div>
<div><strong>Emergency?</strong><br>Do not use the digital queue for an emergency. Seek immediate assistance from clinic staff.</div>
</section>
<section class="login-panel">
<h1 class="login-form-title">Welcome back</h1>
<p class="login-form-subtitle">Sign in to continue to your portal.</p>
<?php if($error):?><div class="alert alert-danger" role="alert"><?=e($error)?></div><?php endif;?>
<form method="post" autocomplete="on"><?=csrf_field()?>
<label>Username<input name="username" required autocomplete="username" autofocus placeholder="Enter your username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password" placeholder="Enter your password"></label>
<button class="login-submit" type="submit">Sign in securely</button>
</form>
<div class="login-links"><a href="<?=app_url('patient/register.php')?>">New patient? Register</a><a href="<?=app_url()?>">Back to home</a></div>
<div class="login-help"><strong>Privacy reminder</strong><br>Only use your own account. Staff access should be assigned individually according to your role.</div>
</section>
</div>
</div>
<?php page_footer();?>

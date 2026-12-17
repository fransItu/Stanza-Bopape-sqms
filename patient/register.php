<?php
require_once __DIR__.'/../includes/bootstrap.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_verify();
 $name=trim($_POST['full_name']??''); $idno=trim($_POST['id_number']??''); $phone=trim($_POST['phone']??'');
 $username=trim($_POST['username']??''); $password=$_POST['password']??'';
 if(!$name||!$phone||!$username||strlen($password)<8) $error='Complete all required fields; password must be at least 8 characters.';
 else {
  try{
   $db=db(); $db->begin_transaction();
   $s=$db->prepare("INSERT INTO patients(full_name,id_number,phone) VALUES(?,?,?)"); $s->bind_param("sss",$name,$idno,$phone); $s->execute(); $pid=$db->insert_id;
   $role=$db->query("SELECT id FROM roles WHERE name='patient'")->fetch_assoc()['id'];
   $hash=password_hash($password,PASSWORD_DEFAULT);
   $s=$db->prepare("INSERT INTO users(role_id,patient_id,full_name,username,password_hash,status) VALUES(?,?,?,?,?,'active')");
   $s->bind_param("iisss",$role,$pid,$name,$username,$hash); $s->execute();
   $db->commit(); flash('success','Registration successful. Please sign in.'); redirect('auth/login.php');
  }catch(Throwable $e){ if(isset($db))$db->rollback(); $error='Unable to register. Username or ID may already exist.'; }
 }
}
page_header('Patient Registration'); ?>
<section class="card"><h1>Patient Registration</h1>
<?php if($error):?><div class="alert alert-danger"><?=e($error)?></div><?php endif;?>
<form method="post"><?=csrf_field()?>
<div class="form-grid">
<label>Full name<input name="full_name" required></label>
<label>South African ID / Passport (optional)<input name="id_number"></label>
<label>Mobile number<input name="phone" required></label>
<label>Username<input name="username" required></label>
<label>Password<input type="password" name="password" minlength="8" required></label>
</div><button>Create account</button></form></section>
<?php page_footer(); ?>

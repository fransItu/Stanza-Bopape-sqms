<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_role(['admin']);
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_verify();$name=trim($_POST['name']??'');$code=strtoupper(trim($_POST['code']??''));$dep=(int)($_POST['department_id']??0);
 if($name&&$code&&$dep){$s=db()->prepare("INSERT INTO services(department_id,name,code,active) VALUES(?,?,?,1)");$s->bind_param("iss",$dep,$name,$code);$s->execute();flash('success','Service added.');redirect('admin/services.php');}}
$deps=db()->query("SELECT * FROM departments WHERE active=1 ORDER BY name")->fetch_all(MYSQLI_ASSOC);
$rows=db()->query("SELECT s.*,d.name department FROM services s JOIN departments d ON d.id=s.department_id ORDER BY d.name,s.name")->fetch_all(MYSQLI_ASSOC);
page_header('Services');?><h1>Services</h1><div class="card"><form method="post"><?=csrf_field()?><div class="form-grid">
<label>Department<select name="department_id"><?php foreach($deps as $d):?><option value="<?=$d['id']?>"><?=e($d['name'])?></option><?php endforeach;?></select></label>
<label>Service name<input name="name" required></label><label>Code<input name="code" maxlength="5" required></label></div><button>Add service</button></form></div>
<div class="card"><table><tr><th>Department</th><th>Service</th><th>Code</th></tr><?php foreach($rows as $r):?><tr><td><?=e($r['department'])?></td><td><?=e($r['name'])?></td><td><?=e($r['code'])?></td></tr><?php endforeach;?></table></div><?php page_footer();?>

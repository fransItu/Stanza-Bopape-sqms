<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_role(['admin']);
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_verify();$name=trim($_POST['name']??'');if($name){$s=db()->prepare("INSERT INTO rooms(name,active) VALUES(?,1)");$s->bind_param("s",$name);$s->execute();flash('success','Room added.');redirect('admin/rooms.php');}}
$rows=db()->query("SELECT * FROM rooms ORDER BY name")->fetch_all(MYSQLI_ASSOC);
page_header('Rooms');?><h1>Rooms / Counters</h1><div class="card"><form method="post"><?=csrf_field()?><label>Name<input name="name" required></label><button>Add room</button></form></div>
<div class="card"><table><tr><th>Name</th><th>Status</th></tr><?php foreach($rows as $r):?><tr><td><?=e($r['name'])?></td><td><?=$r['active']?'Active':'Inactive'?></td></tr><?php endforeach;?></table></div><?php page_footer();?>

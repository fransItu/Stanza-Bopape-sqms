<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_role(['patient']);
$pid=patient_id_for_user((int)current_user()['id']);
if($_SERVER['REQUEST_METHOD']==='POST'){
 csrf_verify(); $slot=(int)($_POST['slot_id']??0);
 $s=db()->prepare("SELECT x.*,(SELECT COUNT(*) FROM appointments a WHERE a.slot_id=x.id AND a.status IN('booked','confirmed','checked_in')) booked FROM appointment_slots x WHERE x.id=? AND x.active=1 AND x.slot_date>=CURDATE()");
 $s->bind_param("i",$slot);$s->execute();$x=$s->get_result()->fetch_assoc();
 if($x && (int)$x['booked']<(int)$x['capacity']){
  $i=db()->prepare("INSERT INTO appointments(patient_id,service_id,slot_id,appointment_date,appointment_time) VALUES(?,?,?,?,?)");
  $i->bind_param("iiiss",$pid,$x['service_id'],$slot,$x['slot_date'],$x['start_time']);$i->execute();
  flash('success','Appointment booked.');redirect('patient/appointments.php');
 }
 flash('danger','Slot unavailable.');
}
$slots=db()->query("SELECT x.*,s.name service_name,(SELECT COUNT(*) FROM appointments a WHERE a.slot_id=x.id AND a.status IN('booked','confirmed','checked_in')) booked FROM appointment_slots x JOIN services s ON s.id=x.service_id WHERE x.active=1 AND x.slot_date>=CURDATE() HAVING booked<capacity ORDER BY slot_date,start_time LIMIT 50")->fetch_all(MYSQLI_ASSOC);
$q=db()->prepare("SELECT a.*,s.name service_name FROM appointments a JOIN services s ON s.id=a.service_id WHERE a.patient_id=? ORDER BY appointment_date DESC,appointment_time DESC");$q->bind_param("i",$pid);$q->execute();$mine=$q->get_result()->fetch_all(MYSQLI_ASSOC);
page_header('Appointments');?>
<h1>Appointments</h1>
<div class="card"><h2>My appointments</h2><div class="table-wrap"><table><tr><th>Service</th><th>Date</th><th>Time</th><th>Status</th></tr>
<?php foreach($mine as $a):?><tr><td><?=e($a['service_name'])?></td><td><?=e($a['appointment_date'])?></td><td><?=e(substr($a['appointment_time'],0,5))?></td><td><?=e($a['status'])?></td></tr><?php endforeach;?></table></div></div>
<div class="card"><h2>Available slots</h2><div class="table-wrap"><table><tr><th>Service</th><th>Date</th><th>Time</th><th>Spaces</th><th></th></tr>
<?php foreach($slots as $x):?><tr><td><?=e($x['service_name'])?></td><td><?=e($x['slot_date'])?></td><td><?=e(substr($x['start_time'],0,5))?></td><td><?=(int)$x['capacity']-(int)$x['booked']?></td><td><form method="post"><?=csrf_field()?><input type="hidden" name="slot_id" value="<?=$x['id']?>"><button>Book</button></form></td></tr><?php endforeach;?></table></div></div>
<?php page_footer();?>

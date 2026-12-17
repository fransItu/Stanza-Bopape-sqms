<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role(['admin','facility_manager']);
$stats=db()->query("SELECT COUNT(*) total,SUM(status='waiting') waiting,SUM(status='called') called,SUM(status='serving') serving,SUM(status='completed') completed,ROUND(AVG(CASE WHEN called_at IS NOT NULL THEN TIMESTAMPDIFF(MINUTE,checked_in_at,called_at) END),0) avg_wait FROM queue_tickets WHERE queue_date=CURDATE()")->fetch_assoc();
$ap=db()->query("SELECT COUNT(*) total,SUM(status='booked') booked,SUM(status='checked_in') checked_in,SUM(status='no_show') no_show FROM appointments WHERE appointment_date=CURDATE()")->fetch_assoc();
$services=db()->query("SELECT s.id,s.name,COUNT(q.id) total,SUM(q.status='waiting') waiting,SUM(q.status='serving') serving FROM services s LEFT JOIN queue_tickets q ON q.service_id=s.id AND q.queue_date=CURDATE() WHERE s.active=1 GROUP BY s.id ORDER BY s.name")->fetch_all(MYSQLI_ASSOC);
page_header('Clinical Operations Dashboard');
?>
<div class="section-head"><div><h1>Clinical Operations</h1><p>Real-time overview of patient flow, queues and appointments.</p></div><span class="pill"><span class="status-dot"></span><?=date('d M Y')?> · Live operations</span></div>
<div class="dashboard-grid">
<?php
$cards=[
 ['Total queue visits',(int)$stats['total'],'👥','All queue tickets created today.','Queue activity','admin/queue_monitor.php'],
 ['Currently waiting',(int)$stats['waiting'],'⏳','Patients waiting for the next service point.','Active waiting queue','admin/queue_monitor.php'],
 ['Appointments',(int)$ap['total'],'📅','Booked, confirmed and checked-in appointments.','Appointment capacity','admin/appointment_slots.php'],
 ['No-shows',(int)$ap['no_show'],'⚠️','Appointments not attended or not checked in.','Patient flow','admin/phase2_dashboard.php'],
 ['Average wait',((int)($stats['avg_wait']??0)).'m','🕐','Average time from check-in to being called.','Performance reports','admin/reports.php'],
 ['Access control','→','🔐','Manage staff accounts, roles and access.','User administration','admin/users.php']
];
foreach($cards as [$label,$value,$icon,$body,$action,$href]):
?>
<?php $modalBody='<p>'.e($body).'</p><div class="modal-kpis"><div class="modal-kpi"><span>Today</span><b>'.e((string)$value).'</b></div><div class="modal-kpi"><span>Module</span><b>'.e($action).'</b></div><div class="modal-kpi"><span>Status</span><b>Ready</b></div></div><p>Use the module to review details, take action and continue the patient-flow workflow.</p>'; ?><a href="<?=app_url($href)?>" class="metric-card clickable" data-modal-title="<?=e($label)?>" data-modal-body="<?=e($modalBody)?>" data-modal-action="Open module"><span class="card-arrow">↗</span><div class="metric-top"><div><div class="metric-label"><?=e($label)?></div><div class="metric-value"><?=e((string)$value)?></div></div><div class="metric-icon"><?=$icon?></div></div><div class="metric-help"><?=e($body)?></div></a>
<?php endforeach; ?>
</div>
<div class="section-head"><div><h2>Service queues</h2><p>Click a service card to preview its current operating status.</p></div><a class="button" href="<?=app_url('admin/services.php')?>">Manage services</a></div>
<div class="dashboard-grid">
<?php foreach($services as $s): ?>
<?php $serviceModal='<div class="modal-kpis"><div class="modal-kpi"><span>Waiting</span><b>'.(int)$s['waiting'].'</b></div><div class="modal-kpi"><span>Serving</span><b>'.(int)$s['serving'].'</b></div><div class="modal-kpi"><span>Total today</span><b>'.(int)$s['total'].'</b></div></div><p>This service currently has '.(int)$s['waiting'].' patient(s) waiting and '.(int)$s['serving'].' patient(s) being served.</p>'; ?><a class="metric-card clickable" href="<?=app_url('staff/dashboard.php')?>?service_id=<?=$s['id']?>" data-modal-title="<?=e($s['name'])?> queue" data-modal-body="<?=e($serviceModal)?>" data-modal-action="Open service queue"><span class="card-arrow">↗</span><div class="metric-top"><div><div class="metric-label"><?=e($s['name'])?></div><div class="metric-value"><?= (int)$s['waiting']?></div></div><div class="metric-icon">🏥</div></div><div class="metric-help"><?= (int)$s['total']?> today · <?= (int)$s['serving']?> serving · Click for details</div></a>
<?php endforeach; ?>
</div>
<div class="section-head"><div><h2>Clinical operations</h2><p>Quick access to the main control areas.</p></div></div>
<div class="grid">
<a class="action clickable" href="<?=app_url('admin/phase2_dashboard.php')?>" data-modal-title="Patient flow analytics" data-modal-body="<p>Review appointments, patient visits and completion metrics.</p>" data-modal-action="Open analytics"><span class="action-icon">📊</span><span><b>Patient flow analytics</b><br><small>Appointments, visits and completion.</small></span></a>
<a class="action clickable" href="<?=app_url('display/queue_board.php')?>" data-modal-title="Public queue board" data-modal-body="<p>Open the anonymous queue display used for patient calling.</p>" data-modal-action="Open queue board"><span class="action-icon">📺</span><span><b>Public queue board</b><br><small>Display called tickets without exposing patient names.</small></span></a>
<a class="action clickable" href="<?=app_url('admin/advanced_features.php')?>" data-modal-title="Advanced operations" data-modal-body="<p>Access capacity planning, routing, access control and operational tools.</p>" data-modal-action="Open operations"><span class="action-icon">⚙️</span><span><b>Advanced operations</b><br><small>Capacity, routing, users and service configuration.</small></span></a>
</div>
<?php page_footer(); ?>

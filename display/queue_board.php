<?php
require_once __DIR__.'/../includes/bootstrap.php';
$rows=db()->query("SELECT q.ticket_number,s.name service_name,r.name room_name,q.status,q.called_at
 FROM queue_tickets q JOIN services s ON s.id=q.service_id LEFT JOIN rooms r ON r.id=q.room_id
 WHERE q.queue_date=CURDATE() AND q.status IN('called','serving') ORDER BY q.called_at DESC LIMIT 12")->fetch_all(MYSQLI_ASSOC);
page_header('Queue Board'); ?>
<h1>Now Calling</h1><div class="board">
<?php foreach($rows as $r):?><div class="board-item"><div class="ticket-no"><?=e($r['ticket_number'])?></div><div><?=e($r['service_name'])?></div><strong><?=e($r['room_name']?:'Please see staff')?></strong></div><?php endforeach;?>
<?php if(!$rows):?><div class="card">No tickets are currently being called.</div><?php endif;?></div>
<script>setTimeout(()=>location.reload(),10000)</script>
<?php page_footer(); ?>

<?php
require_once __DIR__.'/../includes/bootstrap.php';
header('Content-Type: application/json');
$rows=db()->query("SELECT q.ticket_number,s.name service,r.name room,q.status FROM queue_tickets q JOIN services s ON s.id=q.service_id LEFT JOIN rooms r ON r.id=q.room_id WHERE q.queue_date=CURDATE() AND q.status IN('called','serving') ORDER BY q.called_at DESC LIMIT 12")->fetch_all(MYSQLI_ASSOC);
echo json_encode(['ok'=>true,'data'=>$rows],JSON_UNESCAPED_SLASHES);

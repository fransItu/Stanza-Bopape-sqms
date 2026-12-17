<?php
function next_ticket_number(int $serviceId): string {
    $db=db();
    $stmt=$db->prepare("SELECT code FROM services WHERE id=? AND active=1");
    $stmt->bind_param("i",$serviceId); $stmt->execute();
    $service=$stmt->get_result()->fetch_assoc();
    if(!$service) throw new RuntimeException('Invalid service');
    $today=date('Y-m-d');
    $stmt=$db->prepare("SELECT COUNT(*) c FROM queue_tickets WHERE service_id=? AND queue_date=?");
    $stmt->bind_param("is",$serviceId,$today); $stmt->execute();
    $n=(int)$stmt->get_result()->fetch_assoc()['c']+1;
    return strtoupper($service['code']).'-'.str_pad((string)$n,3,'0',STR_PAD_LEFT);
}
function create_ticket(int $patientId,int $serviceId,int $createdBy,string $priority='normal'): int {
    $db=db(); $db->begin_transaction();
    try {
        $ticket=next_ticket_number($serviceId); $today=date('Y-m-d');
        $stmt=$db->prepare("INSERT INTO queue_tickets(ticket_number,patient_id,service_id,priority,status,queue_date,checked_in_at,created_by)
                           VALUES(?,?,?,?,'waiting',?,NOW(),?)");
        $stmt->bind_param("siissi",$ticket,$patientId,$serviceId,$priority,$today,$createdBy); $stmt->execute();
        $id=$db->insert_id;
        $ev=$db->prepare("INSERT INTO queue_events(ticket_id,event_type,user_id) VALUES(?,'checked_in',?)");
        $ev->bind_param("ii",$id,$createdBy); $ev->execute();
        $db->commit(); audit('queue_ticket_created','queue_ticket',$id); return $id;
    } catch(Throwable $e){ $db->rollback(); throw $e; }
}
function update_ticket_status(int $ticketId,string $status,int $userId,?int $roomId=null): void {
    $allowed=['waiting','called','serving','completed','skipped','no_show','cancelled'];
    if(!in_array($status,$allowed,true)) throw new InvalidArgumentException('Invalid status');
    $sets=["status=?"]; $types="s"; $params=[$status];
    if($roomId){$sets[]="room_id=?";$types.="i";$params[]=$roomId;}
    if($status==='called')$sets[]="called_at=NOW()";
    if($status==='serving')$sets[]="service_started_at=NOW()";
    if($status==='completed')$sets[]="completed_at=NOW()";
    $types.="i"; $params[]=$ticketId;
    $stmt=db()->prepare("UPDATE queue_tickets SET ".implode(',',$sets)." WHERE id=?");
    $stmt->bind_param($types,...$params); $stmt->execute();
    $ev=db()->prepare("INSERT INTO queue_events(ticket_id,event_type,user_id) VALUES(?,?,?)");
    $ev->bind_param("isi",$ticketId,$status,$userId); $ev->execute();
    audit('queue_'.$status,'queue_ticket',$ticketId);
}

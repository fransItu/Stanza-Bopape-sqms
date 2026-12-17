<?php
function patient_id_for_user(int $uid): int {
    $s=db()->prepare("SELECT patient_id FROM users WHERE id=?");
    $s->bind_param("i",$uid); $s->execute();
    return (int)($s->get_result()->fetch_assoc()['patient_id'] ?? 0);
}
function create_visit(int $patientId,int $createdBy,string $type='walk_in',?int $appointmentId=null): int {
    $ref='V'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    $today=date('Y-m-d');
    $s=db()->prepare("INSERT INTO patient_visits(visit_reference,patient_id,appointment_id,visit_date,visit_type,status,checked_in_at,created_by) VALUES(?,?,?,?,?,'checked_in',NOW(),?)");
    $s->bind_param("siissi",$ref,$patientId,$appointmentId,$today,$type,$createdBy);
    $s->execute(); return (int)$s->insert_id;
}

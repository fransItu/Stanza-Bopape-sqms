<?php
require_once __DIR__.'/../includes/bootstrap.php'; require_role(['staff','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST') redirect('staff/dashboard.php');
csrf_verify(); $id=(int)($_POST['ticket_id']??0); $status=$_POST['status']??''; $room=(int)($_POST['room_id']??0);
try{update_ticket_status($id,$status,(int)current_user()['id'],$room?:null); flash('success','Queue updated.');}
catch(Throwable $e){flash('danger','Unable to update queue.');}
redirect('staff/dashboard.php');

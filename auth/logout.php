<?php
require_once __DIR__.'/../includes/bootstrap.php';
if(current_user()) audit('logout','user',(int)current_user()['id']);
$_SESSION=[]; session_destroy(); redirect('');

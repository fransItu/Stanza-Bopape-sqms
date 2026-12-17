<?php
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!current_user()) redirect('auth/login.php'); }
function require_role(array $roles): void {
    require_login();
    if (!in_array(current_user()['role'], $roles, true)) { http_response_code(403); exit('Forbidden'); }
}
function login_user(string $username, string $password): bool {
    $stmt=db()->prepare("SELECT u.id,u.full_name,u.username,u.password_hash,u.status,r.name role
                         FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=? LIMIT 1");
    $stmt->bind_param("s",$username); $stmt->execute(); $row=$stmt->get_result()->fetch_assoc();
    $ok=$row && $row['status']==='active' && password_verify($password,$row['password_hash']);
    $uid=$row['id'] ?? null; $ip=$_SERVER['REMOTE_ADDR'] ?? null;
    $la=db()->prepare("INSERT INTO login_activity(user_id,username,success,ip_address) VALUES(?,?,?,?)");
    $success=$ok?1:0; $la->bind_param("isis",$uid,$username,$success,$ip); $la->execute();
    if (!$ok) return false;
    session_regenerate_id(true);
    unset($row['password_hash'],$row['status']);
    $_SESSION['user']=$row;
    audit('login','user',(int)$row['id']);
    return true;
}

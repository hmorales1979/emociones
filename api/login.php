<?php
require_once __DIR__.'/../config.php';
$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$pass  = $_POST['pass'] ?? '';
if (!$email || !$pass) json_out(['ok'=>false,'msg'=>'Datos inválidos']);
$mysqli=db();
$stmt=$mysqli->prepare("SELECT id, pass_hash, role FROM usuarios WHERE email=?");
$stmt->bind_param('s',$email); $stmt->execute(); $stmt->bind_result($id,$hash,$role);
if ($stmt->fetch() && password_verify($pass,$hash)) {
  $_SESSION['uid']=$id; $_SESSION['email']=$email; $_SESSION['role']=$role;
  json_out(['ok'=>true]);
}
json_out(['ok'=>false,'msg'=>'Credenciales incorrectas']);

<?php
require_once __DIR__.'/../config.php';
$email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
$pass  = $_POST['pass'] ?? '';
if (!$email || strlen($pass)<6) json_out(['ok'=>false,'msg'=>'Datos inválidos']);
$mysqli = db();
$stmt = $mysqli->prepare("SELECT id FROM usuarios WHERE email=?");
$stmt->bind_param('s',$email); $stmt->execute(); $stmt->store_result();
if ($stmt->num_rows>0) json_out(['ok'=>false,'msg'=>'Email ya registrado']);
$stmt->close();
$hash = password_hash($pass, PASSWORD_DEFAULT);
$stmt = $mysqli->prepare("INSERT INTO usuarios (email,pass_hash) VALUES (?,?)");
$stmt->bind_param('ss',$email,$hash); $ok=$stmt->execute();
json_out(['ok'=>$ok]);

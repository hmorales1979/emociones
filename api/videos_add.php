<?php
require_once __DIR__.'/../config.php'; require_login();
if (!is_admin()) json_out(['ok'=>false,'msg'=>'No autorizado']);
$titulo = trim($_POST['titulo'] ?? ''); $url = trim($_POST['url'] ?? '');
if (!$titulo || !$url) json_out(['ok'=>false,'msg'=>'Faltan datos']);
$mysqli = db();
$stmt = $mysqli->prepare("INSERT INTO videos (titulo,url,creado_por) VALUES (?,?,?)");
$uid = $_SESSION['uid']; $stmt->bind_param('ssi', $titulo, $url, $uid);
$ok = $stmt->execute();
json_out(['ok'=>$ok,'id'=>$mysqli->insert_id]);

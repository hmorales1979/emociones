<?php
require_once __DIR__.'/../config.php'; require_login();
if (!is_admin()) json_out(['ok'=>false,'msg'=>'No autorizado']);
$id = intval($_POST['id'] ?? 0); if ($id<=0) json_out(['ok'=>false,'msg'=>'ID inválido']);
$mysqli = db();
$stmt = $mysqli->prepare("UPDATE videos SET activo=0 WHERE id=?");
$stmt->bind_param('i',$id); $ok=$stmt->execute();
json_out(['ok'=>$ok]);

<?php
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../config.php';
require_login();

$raw = file_get_contents('php://input');
if (!$raw) { echo json_encode(["ok"=>false]); exit; }
$d = json_decode($raw, true);

$ok     = !empty($d['ok']) ? 1 : 0;
$dur    = isset($d['dur_ms']) ? intval($d['dur_ms']) : 0;
$ep     = substr($d['endpoint'] ?? '', 0, 80);
$fv     = substr($d['fuente_video'] ?? '', 0, 255);
$emoc   = substr($d['emocion_top'] ?? '', 0, 32);
$err    = substr($d['error'] ?? '', 0, 255);

$mysqli = db();
$stmt = $mysqli->prepare("
  INSERT INTO api_llamadas_log (usuario_id, endpoint, fuente_video, emocion_top, ok, dur_ms, error_msg)
  VALUES (?,?,?,?,?,?,?)
");
$uid = $_SESSION['uid'];
$stmt->bind_param('isssiis', $uid, $ep, $fv, $emoc, $ok, $dur, $err);
$stmt->execute();
$stmt->close();

echo json_encode(["ok"=>true]);

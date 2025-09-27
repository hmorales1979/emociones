<?php
// ========= Configuración base =========
session_start();

// ---- MySQL ----
define('DB_HOST', '50.6.3.228');
define('DB_USER', 'mxtprhmy_adminsysdb');
define('DB_PASS', 'Molly##2025');
define('DB_NAME', 'mxtprhmy_ingesystemsDB');


// ---- SMTP (PHPMailer) ----
// Usa tus datos de cPanel
define('SMTP_HOST', 'ingesistems.sisweb.site');
define('SMTP_USER', 'notificationserver@ingesistems.sisweb.site');
define('SMTP_PASS', 'NotMailSErver');
define('SMTP_PORT', 465);
define('SMTP_SECURE', 'ssl'); // 'ssl' (465) o 'tls' (587)
define('SMTP_FROM', SMTP_USER);
define('SMTP_FROM_NAME', 'Detector de Emociones');
define('SMTP_TO', 'tu_correo@dominio.com'); // destinatario del reporte
define('SMTP_TO_NAME', 'Destino');

// ---- Helpers ----
function db(){
  static $m; if ($m) return $m;
  $m = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
  if ($m->connect_errno) { http_response_code(500); exit('DB error'); }
  $m->set_charset('utf8mb4');
  return $m;
}
function require_login(){
  if (empty($_SESSION['uid'])) { header('Location: /emociones/index.php'); exit; }
}
function is_admin(){ return !empty($_SESSION['uid']) && (($_SESSION['role'] ?? '') === 'admin'); }
function json_out($arr){ header('Content-Type: application/json'); echo json_encode($arr); exit; }

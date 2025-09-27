<?php
// ======================================
// Guarda una fila por captura + envía correo
// (no interrumpe el flujo si falla el correo)
// ======================================
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
ignore_user_abort(true);

require_once __DIR__ . '/config.php';
require_login();

// ------------- entrada -------------
$raw = file_get_contents('php://input');
if (!$raw) { echo json_encode(["ok"=>false,"msg"=>"sin cuerpo"]); exit; }

$d = json_decode($raw, true);
$emocion  = $d['emocion'] ?? null;
$probs    = $d['probabilidades'] ?? null;
$graf_b64 = $d['grafico_base64'] ?? null;
$snap_b64 = $d['snapshot_base64'] ?? null;
$fuente   = $d['fuente_video'] ?? null;
$capturas = intval($d['capturas'] ?? 0); // lo usamos como captura_idx para consistencia

if (!$emocion || !$probs) { echo json_encode(["ok"=>false,"msg"=>"faltan campos"]); exit; }

// ------------- guardar en DB -------------
$mysqli = db();
$stmt = $mysqli->prepare("
  INSERT INTO emociones_log (usuario_id, captura_idx, emocion, probabilidades_json, fuente_video, capturas)
  VALUES (?,?,?,?,?,?)
");
$uid  = $_SESSION['uid'];
$json = json_encode($probs, JSON_UNESCAPED_UNICODE);
$stmt->bind_param('iisssi', $uid, $capturas, $emocion, $json, $fuente, $capturas);
$stmt->execute();
$stmt->close();

// ------------- correo (si PHPMailer está) -------------
$correo_enviado = false;
$phpm_ok = file_exists(__DIR__.'/phpmailer/PHPMailer.php')
        && file_exists(__DIR__.'/phpmailer/SMTP.php')
        && file_exists(__DIR__.'/phpmailer/Exception.php');

if ($phpm_ok) {
  require_once __DIR__ . '/phpmailer/PHPMailer.php';
  require_once __DIR__ . '/phpmailer/SMTP.php';
  require_once __DIR__ . '/phpmailer/Exception.php';

  try {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = SMTP_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = SMTP_USER;
    $mail->Password   = SMTP_PASS;
    $mail->Port       = SMTP_PORT;
    $mail->SMTPSecure = (SMTP_SECURE === 'ssl')
      ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
      : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;

    $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
    $mail->addAddress(SMTP_TO, SMTP_TO_NAME);

    $mail->isHTML(true);
    $mail->Subject = 'Resultado emociones - '.$_SESSION['email'].' (captura #'.$capturas.')';

    $cidGraf = 'graf'.uniqid();
    $cidSnap = 'snap'.uniqid();

    if ($graf_b64) {
      $mail->addStringEmbeddedImage(
        base64_decode($graf_b64),
        $cidGraf,
        'grafico.png',
        'base64',
        'image/png'
      );
    }

    if ($snap_b64) {
      $mail->addStringEmbeddedImage(
        base64_decode(preg_replace('#^data:image/\w+;base64,#','',$snap_b64)),
        $cidSnap,
        'captura.png',
        'base64',
        'image/png'
      );
    }

    $html_json   = '<pre style="font-size:14px">'.
      htmlspecialchars(json_encode($probs, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)).
      '</pre>';
    $fuente_html = htmlspecialchars($fuente ?: 'N/D');

    $mail->Body = "
      <p><strong>Usuario:</strong> ".htmlspecialchars($_SESSION['email'])."</p>
      <p><strong>Emoción detectada:</strong> {$emocion}</p>
      <p><strong>Fuente:</strong> {$fuente_html} &nbsp; | &nbsp; <strong>Captura #</strong> {$capturas}</p>
      {$html_json}
      ".($graf_b64 ? "<p><img src='cid:{$cidGraf}' alt='Gráfica' style='max-width:600px;border:1px solid #ddd;border-radius:8px' /></p>" : "")."
      ".($snap_b64 ? "<p><img src='cid:{$cidSnap}' alt='Captura' style='max-width:320px;border:1px solid #ddd;border-radius:8px' /></p>" : "")."
      <p style='color:#6b7280;font-size:12px'>Aviso: las fotografías no se almacenan en el servidor; se usan temporalmente para este correo.</p>
    ";

    $mail->send();
    $correo_enviado = true;

  } catch (\Throwable $e) {
    // log SMTP/PHPMailer
    @file_put_contents(
      __DIR__.'/mail_error.log',
      '['.date('c')."] ".$e->getMessage()."\n",
      FILE_APPEND
    );
  }
}

// ------------- respuesta -------------
echo json_encode(["ok"=>true,"correo"=>$correo_enviado]);

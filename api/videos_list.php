<?php
require_once __DIR__.'/../config.php'; require_login();
$mysqli = db();
$res = $mysqli->query("SELECT id, titulo, url FROM videos WHERE activo=1 ORDER BY id DESC");
$rows = []; while($r=$res->fetch_assoc()) $rows[]=$r;
json_out(['ok'=>true,'videos'=>$rows,'is_admin'=>is_admin()]);

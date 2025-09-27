<?php require_once __DIR__.'/config.php'; require_login(); ?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Emociones | Reproductor</title>
<link rel="stylesheet" href="styles.css">
<style>
.grid2{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(320px,1fr))}
iframe{width:100%;max-width:720px;aspect-ratio:16/9;margin-inline:auto;border:1px solid #2b2f45;border-radius:12px;background:#000}
</style>
</head><body>
<header class="topbar">
  <div>👤 <?=htmlspecialchars($_SESSION['email'])?><?= is_admin() ? ' · <span class="pill">admin</span>' : '' ?></div>
  <nav><a class="link" href="api/logout.php">Salir</a></nav>
</header>

<div class="container">
  <h1>Emociones en reproducción</h1>
  <p class="muted">Selecciona un video, acepta el aviso y presiona <strong>Reproducir</strong>.</p>

  <section class="card">
    <div class="row">
      <select id="selVideo" class="input" style="min-width:320px">
        <option value="">— Selecciona un video —</option>
      </select>
      <input id="intervalo" type="number" min="5" step="5" value="20" class="input sm" title="Intervalo (seg)" />
      <button id="btnPlay" disabled>Reproducir</button>
      <button id="btnStop" disabled>Terminar</button>
    </div>

    <!-- Panel admin -->
    <div id="adminPanel" class="row" style="margin-top:10px;display:none">
      <input id="vidTitulo" class="input" placeholder="Título del video">
      <input id="vidUrl" class="input" placeholder="URL (YouTube/TikTok)">
      <button id="btnAddVideo">Agregar</button>
    </div>
    <div id="adminList" class="muted sm" style="display:none;margin-top:6px"></div>

    <div class="muted sm">Intervalo actual: <span id="intLbl">20</span> s</div>
  </section>

  <main class="grid2">
    <section class="card">
      <h3>Video</h3>
      <iframe id="player" allow="autoplay; encrypted-media; fullscreen" allowfullscreen
              referrerpolicy="strict-origin-when-cross-origin"></iframe>
    </section>

    <section class="card">
      <h3>Tu cámara</h3>
      <video id="video" width="320" height="240" autoplay playsinline muted></video>
      <canvas id="canvas" width="320" height="240" style="display:none"></canvas>
      <div class="muted sm">Se toma una foto cada <span id="intLbl2">20</span> s. No se almacenan fotografías en el servidor.</div>
    </section>
  </main>

  <section class="card">
    <h3>Resultado en vivo</h3>
    <div class="grid2">
      <div>
        <p><strong>Emoción:</strong> <span id="emocion">—</span></p>
        <img id="grafica" alt="Gráfica" style="max-width:520px;border-radius:8px;border:1px solid #2b2f45" />
        <pre id="json"></pre>
      </div>
      <div>
        <h4>Última captura</h4>
        <img id="snapshot" style="max-width:320px;border-radius:8px;border:1px solid #2b2f45" />
      </div>
    </div>
  </section>

  <section class="card" id="historialCard" style="display:none">
    <h3>Resultados por captura</h3>
    <div id="resultList" class="grid2"></div>
  </section>
</div>

<dialog id="privacidad">
  <h3>Aviso de privacidad</h3>
  <p>
    Usaremos tu cámara para capturar una imagen cada <span id="intLbl3">20</span> segundos mientras se reproduce el video.<br>
    Las imágenes se usan <strong>solo</strong> para calcular la emoción, generar la gráfica y enviar un correo con los resultados; 
    <strong>no se almacenan</strong> en el servidor y se descartan tras el envío.
  </p>
  <label><input type="checkbox" id="acepto"> Acepto el aviso de privacidad</label>
  <div class="row" style="margin-top:10px">
    <button id="btnAceptar" disabled>Continuar</button>
    <button type="button" onclick="document.getElementById('privacidad').close()">Cancelar</button>
  </div>
</dialog>

<script>window.API_URL="https://api-emociones.onrender.com";</script>
<script src="app_dashboard.js"></script>
</body></html>

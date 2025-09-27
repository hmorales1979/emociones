// ==============================
// Dashboard de emociones (frontend)
// - Reproductor YouTube/TikTok
// - Captura de cámara cada N segundos (una llamada a la vez)
// - Aviso previo visible antes de cada foto
// - Registra métricas del API en la BD (inicio, fin, duración, estado)
// - Resultado en vivo (última) + tarjetas por cada captura
// - Guarda cada captura y envía correo (servidor)
// ==============================

let CAPTURE_MS = 20000; // intervalo por defecto: 20s
const API = window.API_URL; // definido en dashboard.php

const $ = s => document.querySelector(s);
const els = {
  selVideo: $('#selVideo'),
  btnPlay: $('#btnPlay'),
  btnStop: $('#btnStop'),
  intervalo: $('#intervalo'),
  intLbl: $('#intLbl'),
  intLbl2: $('#intLbl2'),
  intLbl3: $('#intLbl3'),

  player: $('#player'),

  video: $('#video'),
  canvas: $('#canvas'),

  emocion: $('#emocion'),
  graf: $('#grafica'),
  json: $('#json'),
  shot: $('#snapshot'),

  dlg: $('#privacidad'),
  chk: $('#acepto'),
  btnAceptar: $('#btnAceptar'),

  adminPanel: $('#adminPanel'),
  adminList: $('#adminList'),
  vidTitulo: $('#vidTitulo'),
  vidUrl: $('#vidUrl'),
  btnAddVideo: $('#btnAddVideo'),

  histCard: $('#historialCard'),
  resultList: $('#resultList'),
  // banda de estado (si no existe la creamos)
  statusBar: $('#statusBar')
};

// crear statusBar si no existe
if (!els.statusBar) {
  const bar = document.createElement('div');
  bar.id = 'statusBar';
  Object.assign(bar.style, {
    position: 'sticky',
    top: '8px',
    zIndex: 50,
    margin: '0 0 12px 0',
    padding: '10px 14px',
    background: '#1f2937',
    color: '#fef3c7',
    border: '1px solid #f59e0b55',
    borderRadius: '10px',
    display: 'none',
    fontWeight: '600',
    boxShadow: '0 6px 18px rgba(0,0,0,.35)'
  });
  bar.textContent = 'Listo';
  const anchor = document.querySelector('#resultadoEnVivoAnchor') || document.body;
  anchor.prepend(bar);
  els.statusBar = bar;
}

let stream = null;
let timer = null;
let inFlight = false;
let captureIdx = 0;
let currentVideoUrl = "";
let stopped = false;

const toast = (msg) => {
  const t = document.createElement('div');
  t.textContent = msg;
  Object.assign(t.style, {
    position: 'fixed',
    right: '16px',
    bottom: '16px',
    padding: '8px 12px',
    background: '#111827',
    color: '#e5e7eb',
    border: '1px solid #2b2f45',
    borderRadius: '10px',
    zIndex: 9999,
    boxShadow: '0 8px 20px rgba(0,0,0,.35)'
  });
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 1800);
};

function showStatus(msg, highlight = true) {
  if (!els.statusBar) return;
  els.statusBar.textContent = msg;
  els.statusBar.style.display = 'block';
  els.statusBar.style.background = highlight ? '#1f2937' : '#0f172a';
  els.statusBar.style.color = highlight ? '#fef3c7' : '#cbd5e1';
}

function hideStatusDelayed(ms = 1200) {
  if (!els.statusBar) return;
  setTimeout(() => (els.statusBar.style.display = 'none'), ms);
}

function stopStream() {
  try {
    if (stream) {
      stream.getTracks().forEach(t => t.stop());
      stream = null;
    }
    if (els.video) els.video.srcObject = null;
  } catch (e) {}
}

function clearTickTimer() {
  if (timer) clearInterval(timer);
  timer = null;
}

// ------------- catálogo de videos -------------
async function cargarCatalogo() {
  const r = await fetch('api/videos_list.php');
  const j = await r.json();
  if (!j.ok) return;

  els.selVideo.innerHTML = `<option value="">— Selecciona un video —</option>`;
  j.videos.forEach(v => {
    const opt = document.createElement('option');
    opt.value = v.url;
    opt.textContent = v.titulo;
    els.selVideo.appendChild(opt);
  });

  if (j.is_admin) {
    els.adminPanel.style.display = 'flex';
    els.adminList.style.display = 'block';
    els.adminList.textContent = `Admin: ${j.videos.length} videos activos`;
    els.btnAddVideo.onclick = agregarVideo;
  }
}

async function agregarVideo() {
  const fd = new FormData();
  fd.append('titulo', els.vidTitulo.value.trim());
  fd.append('url', els.vidUrl.value.trim());
  const r = await fetch('api/videos_add.php', { method: 'POST', body: fd });
  const j = await r.json();
  if (j.ok) {
    toast('Video agregado');
    els.vidTitulo.value = '';
    els.vidUrl.value = '';
    cargarCatalogo();
  } else {
    toast(j.msg || 'Error al agregar');
  }
}

function toEmbed(u) {
  const tk = u.match(/tiktok\.com\/.*\/video\/(\d+)/);
  if (tk) return `https://www.tiktok.com/embed/v2/${tk[1]}`;
  const yt1 = u.match(/[?&]v=([\w-]{11})/);
  const yt2 = u.match(/youtu\.be\/([\w-]{11})/);
  const yt3 = u.match(/youtube\.com\/shorts\/([\w-]{11})/);
  const id = (yt1 && yt1[1]) || (yt2 && yt2[1]) || (yt3 && yt3[1]);
  if (id) return `https://www.youtube-nocookie.com/embed/${id}?rel=0`;
  return u;
}

// ------------- cámara -------------
async function iniciarCam() {
  try {
    stream = await navigator.mediaDevices.getUserMedia({
      video: {
        width:  { ideal: 1280 },
        height: { ideal: 720  },
        facingMode: 'user' // cámara frontal
      },
      audio: false
    });
    els.video.setAttribute('playsinline', 'true');
    els.video.muted = true;
    els.video.srcObject = stream;
    await els.video.play();

    // Esperar a que tenga datos suficientes (muy importante)
    if (els.video.readyState < 2) {
      await new Promise(res => {
        const onCanPlay = () => { els.video.removeEventListener('canplay', onCanPlay); res(); };
        els.video.addEventListener('canplay', onCanPlay);
      });
    }
  } catch (e) {
    alert('No se pudo acceder a la cámara: ' + e.message);
  }
}


// ------------- eventos UI -------------
els.selVideo.addEventListener('change', () => {
  els.btnPlay.disabled = !els.selVideo.value;
});

els.intervalo && els.intervalo.addEventListener('change', () => {
  CAPTURE_MS = Math.max(5000, (+els.intervalo.value || 20) * 1000);
  if (els.intLbl) els.intLbl.textContent = CAPTURE_MS / 1000;
  if (els.intLbl2) els.intLbl2.textContent = CAPTURE_MS / 1000;
  if (els.intLbl3) els.intLbl3.textContent = CAPTURE_MS / 1000;
});

els.btnPlay.onclick = () => els.dlg.showModal();
els.chk.onchange = () => (els.btnAceptar.disabled = !els.chk.checked);

els.btnAceptar.onclick = async () => {
  els.dlg.close();
  await iniciarCam();
  currentVideoUrl = els.selVideo.value;
  els.player.src = toEmbed(currentVideoUrl);
  comenzar();
};

els.btnStop.onclick = () => terminar();

// ------------- control de reproducción -------------
function comenzar() {
  stopped = false;
  captureIdx = 0;

  els.btnPlay.disabled = true;
  els.btnStop.disabled = false;
  els.histCard.style.display = 'block';

  // primera captura inmediata
  tick();

  // timer robusto
  clearTickTimer();
  timer = setInterval(() => {
    if (!stopped) tick().catch(() => {});
  }, CAPTURE_MS);
}

function terminar() {
  stopped = true;
  clearTickTimer();
  stopStream();

  els.btnPlay.disabled = false;
  els.btnStop.disabled = true;

  showStatus('Reproducción finalizada', false);
  hideStatusDelayed(1500);
}

// pausar/reanudar si cambia de pestaña
document.addEventListener('visibilitychange', () => {
  if (document.hidden) {
    stopped = true;
    clearTickTimer();
  } else {
    if (els.btnStop && !els.btnStop.disabled && !timer) {
      stopped = false;
      timer = setInterval(() => {
        if (!stopped) tick().catch(() => {});
      }, CAPTURE_MS);
    }
  }
});

// limpieza al salir
window.addEventListener('beforeunload', () => {
  stopped = true;
  clearTickTimer();
  stopStream();
});

// ------------- bucle de captura -------------
async function tick() {
  if (inFlight || stopped) return;

  // Aviso previo visible
  showStatus('⚠️ Se tomará una fotografía en 1 segundo…', true);
  await new Promise(r => setTimeout(r, 1000));
  if (stopped) return;

  inFlight = true;

  // ---- capturar el frame actual de la cámara ----
  const ctx = els.canvas.getContext('2d');
  let w = 640, h = 480; // fallback

  try {
    // Preferir ImageCapture para garantizar frame *actual*
    const track = stream && stream.getVideoTracks ? stream.getVideoTracks()[0] : null;
    if (track && 'ImageCapture' in window) {
      const ic = new ImageCapture(track);
      const bitmap = await ic.grabFrame(); // <- frame fresco
      w = bitmap.width; h = bitmap.height;
      els.canvas.width = w; els.canvas.height = h;
      ctx.clearRect(0, 0, w, h);
      ctx.drawImage(bitmap, 0, 0, w, h);
    } else {
      // Fallback seguro con <video>: ajustar a tamaño real del video
      // y esperar a que tenga datos (HAVE_ENOUGH_DATA)
      if (els.video.readyState < 2) {
        await new Promise(res => requestAnimationFrame(res));
      }
      w = els.video.videoWidth  || 640;
      h = els.video.videoHeight || 480;
      els.canvas.width = w; els.canvas.height = h;
      ctx.clearRect(0, 0, w, h);
      ctx.drawImage(els.video, 0, 0, w, h);
    }

    // Sello de tiempo para verificar que cambia cada captura
    const ts = new Date().toLocaleTimeString();
    ctx.fillStyle = 'rgba(0,0,0,.55)';
    ctx.fillRect(10, h - 40, 180, 30);
    ctx.fillStyle = '#f8fafc';
    ctx.font = '16px system-ui, -apple-system, Segoe UI, Roboto';
    ctx.fillText(ts, 18, h - 20);
  } catch (capErr) {
    console.warn('Error capturando frame:', capErr);
  }

  const snapshot = els.canvas.toDataURL('image/png');

  // ---- cronometrar llamada al API ----
  let t0 = performance.now();
  let apiOk = false;
  let emocionTop = '';
  let dur = 0;
  let errorMsg = '';

  try {
    const resp = await fetch(`${API}/predecir-base64`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ imagen_base64: snapshot })
    });

    const res = await resp.json();
    dur = Math.round(performance.now() - t0);

    if (res && res.status === 'ok') {
      apiOk = true;
      emocionTop = res.emocion_top;

      captureIdx++;

      // Resultado en vivo
      els.emocion.textContent = emocionTop;
      els.json.textContent = JSON.stringify(res.probabilidades, null, 2);
      els.graf.src = 'data:image/png;base64,' + res.grafico_base64;
      els.shot.src = snapshot;

      // Historial
      appendCaptureCard({
        idx: captureIdx,
        snapshot,
        grafico: res.grafico_base64,
        probs: res.probabilidades,
        emocion: emocionTop
      });

      // Guardar + correo
      const payload = {
        emocion: emocionTop,
        probabilidades: res.probabilidades,
        grafico_base64: res.grafico_base64,
        snapshot_base64: snapshot,
        fuente_video: currentVideoUrl,
        capturas: captureIdx // == captura_idx
      };
      const g = await fetch('guardar_y_enviar.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const gj = await g.json().catch(() => ({}));
      console.log('guardar', gj);

      showStatus(`✅ Captura #${captureIdx} procesada (API ${dur} ms)`, false);
      hideStatusDelayed();
    } else {
      apiOk = false;
      errorMsg = (res && res.detail) ? JSON.stringify(res.detail) : 'respuesta inválida';
      showStatus('⚠️ Error del modelo', true);
      hideStatusDelayed();
    }
  } catch (e) {
    dur = Math.round(performance.now() - t0);
    apiOk = false;
    errorMsg = e?.message || 'excepción';
    showStatus('⚠️ Error de red/servidor', true);
    hideStatusDelayed();
  } finally {
    // Log de métricas de la llamada (no bloqueante)
    try {
      const metric = {
        ok: apiOk,
        emocion_top: emocionTop,
        dur_ms: dur,
        fuente_video: currentVideoUrl,
        endpoint: '/predecir-base64',
        error: errorMsg
      };
      fetch('api/log_api.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(metric)
      }).catch(()=>{});
    } catch(e) {}

    inFlight = false;
  }
}


function appendCaptureCard({ idx, snapshot, grafico, probs, emocion }) {
  const card = document.createElement('div');
  card.className = 'card';
  card.innerHTML = `
    <h4>Captura #${idx} — Emoción: ${emocion}</h4>
    <div class="grid2">
      <div>
        <img style="max-width:320px;border-radius:8px;border:1px solid #2b2f45" src="${snapshot}">
      </div>
      <div>
        <img style="max-width:520px;border-radius:8px;border:1px solid #2b2f45" src="data:image/png;base64,${grafico}">
      </div>
    </div>
    <pre>${JSON.stringify(probs, null, 2)}</pre>
  `;
  els.resultList.prepend(card);
}

// init
cargarCatalogo();

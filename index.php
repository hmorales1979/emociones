<?php require_once __DIR__.'/config.php'; if (!empty($_SESSION['uid'])) { header('Location: dashboard.php'); exit; } ?>
<!doctype html><html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Emociones | Acceso</title>
<link rel="stylesheet" href="styles.css">
</head><body class="auth">
  <div class="card auth-card">
    <h1>Reconocimiento de emociones</h1>
    <p class="muted">Crea tu cuenta o inicia sesión para continuar.</p>

    <div class="tabs">
      <button class="tab active" data-tab="login">Ingresar</button>
      <button class="tab" data-tab="reg">Registrarme</button>
    </div>

    <form id="formLogin" class="pane active">
      <label>Email</label>
      <input type="email" name="email" required>
      <label>Contraseña</label>
      <input type="password" name="pass" required>
      <button type="submit">Entrar</button>
      <div id="msgLogin" class="msg"></div>
    </form>

    <form id="formReg" class="pane">
      <label>Email</label>
      <input type="email" name="email" required>
      <label>Contraseña</label>
      <input type="password" name="pass" minlength="6" required>
      <button type="submit">Crear cuenta</button>
      <div class="muted sm">Al registrarte aceptas el aviso de privacidad.</div>
      <div id="msgReg" class="msg"></div>
    </form>
  </div>

<script>
const tabs=document.querySelectorAll('.tab'), panes=document.querySelectorAll('.pane');
tabs.forEach(t=>t.onclick=()=>{ tabs.forEach(x=>x.classList.remove('active')); t.classList.add('active');
  panes.forEach(p=>p.classList.remove('active')); document.querySelector('#form'+t.dataset.tab[0].toUpperCase()+t.dataset.tab.slice(1)).classList.add('active');
});

document.getElementById('formReg').addEventListener('submit', async e=>{
  e.preventDefault(); const fd=new FormData(e.target);
  const r=await fetch('api/register.php',{method:'POST',body:fd}); const j=await r.json();
  document.getElementById('msgReg').textContent = j.ok? 'Cuenta creada, ahora inicia sesión' : (j.msg||'Error');
  if(j.ok){ tabs[0].click(); }
});

document.getElementById('formLogin').addEventListener('submit', async e=>{
  e.preventDefault(); const fd=new FormData(e.target);
  const r=await fetch('api/login.php',{method:'POST',body:fd}); const j=await r.json();
  document.getElementById('msgLogin').textContent = j.ok? 'Ingresando...' : (j.msg||'Error');
  if(j.ok){ location.href='dashboard.php'; }
});
</script>
</body></html>

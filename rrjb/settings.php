<?php
// settings.php
require "admin_protect.php";
require "db.php";
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Settings — RRJB</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <style>
    body{margin:0;font-family:Inter,Arial;background:linear-gradient(180deg,#0f1724,#071026);color:#e6eef6;padding:20px}
    .card{background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));padding:18px;border-radius:12px}
    label{display:block;color:#94a3b8;margin-top:8px}
    input{width:100%;padding:10px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:inherit;margin-top:6px}
    .btn{padding:8px 12px;border-radius:8px;border:0;background:linear-gradient(90deg,#06b6d4,#7c3aed);color:#021124;margin-top:10px}
  </style>
</head>
<body>
<?php include 'admin_sidebar.php'; ?>

  <h2>Settings</h2>
  <div class="card">
    <h3>Profile</h3>
    <label>Username</label>
    <input value="<?=htmlspecialchars($_SESSION['admin_username'])?>" disabled>
    <label>Theme</label>
    <div style="margin-top:8px">
      <button onclick="toggleTheme()" class="btn">Toggle theme</button>
    </div>
  </div>

  </div></div>

<script>
function toggleTheme(){
  const current = document.body.getAttribute('data-theme') || 'dark';
  const next = current === 'dark' ? 'light' : 'dark';
  document.body.setAttribute('data-theme', next);
  localStorage.setItem('rrjb_theme', next);
}
(function(){
  const saved = localStorage.getItem('rrjb_theme') || 'dark';
  document.body.setAttribute('data-theme', saved);
})();
</script>

</body>
</html>

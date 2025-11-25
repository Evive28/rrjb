<?php
// dashboard.php
require "admin_protect.php";
require "db.php";
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>RRJB Admin — Dashboard</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <style>
    :root{--accent1:#06b6d4;--accent2:#7c3aed;--muted:#94a3b8}
    body{margin:0;font-family:Inter,Arial;background:linear-gradient(180deg,#0f1724,#071026);color:#e6eef6;padding:20px}
    .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px}
    .header h1{margin:0;font-size:22px}
    .controls{display:flex;gap:12px;align-items:center}
    .stats-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:18px}
    .card{background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));padding:18px;border-radius:12px;border:1px solid rgba(255,255,255,0.03)}
    .card h3{margin:0 0 8px 0;font-size:14px;color:var(--muted)}
    .card p{margin:0;font-size:22px;font-weight:700}
    .theme-toggle{padding:8px;border-radius:10px;border:0;background:linear-gradient(90deg,var(--accent1),var(--accent2));color:#021124;cursor:pointer}
  </style>
</head>
<body>

<?php include 'admin_sidebar.php'; ?>

  <div class="header">
    <div>
      <h1>Dashboard</h1>
      <div style="color:var(--muted)">Welcome, <?=htmlspecialchars($_SESSION['admin_username'])?></div>
    </div>
    <div class="controls">
      <button id="themeBtn" class="theme-toggle">Toggle Theme</button>
    </div>
  </div>

  <?php
    // quick statistics
    $totalBookings = $conn->query("SELECT COUNT(*) AS c FROM bookings")->fetch_assoc()['c'] ?? 0;
    $totalPassengers = $conn->query("SELECT COUNT(*) AS c FROM passengers")->fetch_assoc()['c'] ?? 0;
    $totalFlights = $conn->query("SELECT COUNT(*) AS c FROM flights")->fetch_assoc()['c'] ?? 0;
  ?>

  <div class="stats-grid">
    <div class="card">
      <h3>Total bookings</h3>
      <p><?= $totalBookings ?></p>
    </div>
    <div class="card">
      <h3>Total passengers</h3>
      <p><?= $totalPassengers ?></p>
    </div>
    <div class="card">
      <h3>Total flights</h3>
      <p><?= $totalFlights ?></p>
    </div>
  </div>

  </div></div> <!-- close main and layout from sidebar include -->

<script>
(function(){
  const body = document.body;
  const saved = localStorage.getItem('rrjb_theme') || 'dark';
  body.setAttribute('data-theme', saved);
  document.getElementById('themeBtn').addEventListener('click', ()=>{
    const next = body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    body.setAttribute('data-theme', next);
    localStorage.setItem('rrjb_theme', next);
  });
})();
</script>

</body>
</html>

<?php
session_start();
if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>RRJB Admin Login</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <style>
    :root{--bg:#0f1724; --card:#071026; --accent1:#06b6d4; --accent2:#7c3aed; --muted:#94a3b8; --radius:14px;}
    html,body{height:100%;margin:0;font-family:Inter,Arial;background:linear-gradient(180deg,var(--bg),#071026);color:#e6eef6}
    .wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:28px}
    .card{width:420px;background:linear-gradient(180deg, rgba(255,255,255,0.02), transparent);border-radius:16px;padding:22px;box-shadow:0 12px 30px rgba(2,6,23,0.6);border:1px solid rgba(255,255,255,0.04)}
    .logo {display:flex;align-items:center;gap:12px;margin-bottom:12px}
    .logo img{width:56px;height:56px;border-radius:12px;object-fit:cover}
    h2{margin:0 0 8px 0}
    label{display:block;margin-top:10px;font-size:13px;color:var(--muted)}
    input{width:100%;padding:10px;border-radius:10px;border:1px solid rgba(255,255,255,0.04);background:transparent;color:inherit;margin-top:6px}
    .btn{width:100%;margin-top:14px;padding:10px;border-radius:10px;border:0;background:linear-gradient(90deg,var(--accent1),var(--accent2));color:#021124;font-weight:700;cursor:pointer}
    .muted{font-size:13px;color:var(--muted);margin-top:8px;text-align:center}
    .error{background:#4c1f1f;padding:8px;border-radius:8px;color:#ffdada;margin-top:10px}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="logo">
        <img src='/mnt/data/A_digital_screenshot_showcases_the_admin_control_c.png' alt="RRJB logo">
        <div>
          <h2>RRJB Skyways Admin</h2>
          <div style="color:var(--muted);font-size:13px">Sign in to manage bookings</div>
        </div>
      </div>

      <?php if(isset($_GET['error'])): ?>
        <div class="error">Invalid credentials. Try again.</div>
      <?php endif; ?>

      <form method="POST" action="admin_auth.php">
        <label>Username</label>
        <input name="username" required>

        <label>Password</label>
        <input type="password" name="password" required>

        <button class="btn" type="submit">Sign in</button>
      </form>

      <div class="muted">Use <strong>admin / admin123</strong> if you ran create_admin.php (change it).</div>
    </div>
  </div>
</body>
</html>
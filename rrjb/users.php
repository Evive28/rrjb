<?php
// users.php
require "admin_protect.php";
require "db.php";

$admins = $conn->query("SELECT id, username, created_at FROM admins ORDER BY id");
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>Admins — RRJB</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <style>
    body{margin:0;font-family:Inter,Arial;background:linear-gradient(180deg,#0f1724,#071026);color:#e6eef6;padding:20px}
    .card{background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));padding:18px;border-radius:12px}
    table{width:100%;border-collapse:collapse;margin-top:10px}
    th,td{padding:10px;border-bottom:1px solid rgba(255,255,255,0.04)}
  </style>
</head>
<body>
<?php include 'admin_sidebar.php'; ?>

  <h2>Admin users</h2>
  <div class="card">
    <table>
      <tr><th>ID</th><th>Username</th><th>Created</th></tr>
      <?php while($a = $admins->fetch_assoc()): ?>
        <tr><td><?= $a['id'] ?></td><td><?= htmlspecialchars($a['username']) ?></td><td><?= $a['created_at'] ?></td></tr>
      <?php endwhile; ?>
    </table>
  </div>

  </div></div>
</body>
</html>

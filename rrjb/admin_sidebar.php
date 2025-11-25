<?php
// admin_sidebar.php
?>
<style>
  .layout { display:flex; gap:22px; }
  .sidebar {
    width:220px;
    min-height:90vh;
    padding:20px;
    border-radius:16px;
    background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
    color: #e6eef6;
    border:1px solid rgba(255,255,255,0.03);
    box-shadow:0 12px 30px rgba(2,6,23,0.6);
  }
  .sidebar .logo {display:flex;align-items:center;gap:12px;margin-bottom:12px}
  .sidebar .logo img{width:46px;height:46px;border-radius:10px;object-fit:cover}
  .sidebar a{display:block;color:inherit;padding:10px;border-radius:10px;text-decoration:none;margin:6px 0;}
  .sidebar a:hover{background:rgba(255,255,255,0.03)}
  .main {flex:1}
</style>

<div class="layout" style="align-items:flex-start;">
  <aside class="sidebar">
    <div class="logo">
      <img src='/mnt/data/A_digital_screenshot_showcases_the_admin_control_c.png' alt="RRJB logo">
      <div>
        <div style="font-weight:700">RRJB Skyways</div>
        <div style="font-size:13px;color:#94a3b8">Admin</div>
      </div>
    </div>

    <nav>
      <a href="dashboard.php">Dashboard</a>
      <a href="bookings.php">Bookings</a>
      <a href="add_booking.php">Add Booking</a>
      <a href="users.php">Users</a>
      <a href="settings.php">Settings</a>
      <a href="logout.php" style="margin-top:14px;color:#ffdede">Logout</a>
    </nav>
  </aside>

  <div class="main">

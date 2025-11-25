<?php
// FRONT PAGE — RRJB Skyways
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>RRJB Skyways — Book Your Flight</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

<style>
  :root{--bg:#0f1724;--accent1:#06b6d4;--accent2:#7c3aed;--text:#e2e8f0;--muted:#94a3b8}
  body {margin:0;font-family: 'Inter', Arial, sans-serif;background: linear-gradient(180deg,#0b1120,#0f1724,#07101d);color: var(--text);}
  header {padding: 18px 30px;display:flex;justify-content:space-between;align-items:center;backdrop-filter: blur(8px);background: rgba(10,15,25,0.35);position: sticky;top:0;border-bottom: 1px solid rgba(255,255,255,0.05);}
  header h1 {margin:0;font-size:26px;background: linear-gradient(90deg,var(--accent1),var(--accent2));-webkit-background-clip:text;color: transparent;}
  header a {color: var(--text);text-decoration:none;padding:10px 16px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);transition:0.2s;}
  header a:hover{background:rgba(255,255,255,0.1);}
  .hero {padding: 80px 30px;text-align:center;}
  .hero h2{font-size:48px;margin:0;font-weight:800}
  .hero p{margin-top:10px;font-size:20px;color:var(--muted)}
  .book-btn{margin-top:28px;padding:14px 26px;font-size:18px;font-weight:700;border-radius:12px;background: linear-gradient(90deg,var(--accent1),var(--accent2));color:#02131d;border:0;cursor:pointer;transition:0.25s}
  .book-btn:hover{transform: scale(1.05)}
  .section {margin-top:80px;padding:0 30px 60px}
  .section h3{font-size:28px;margin-bottom:20px}
  .destinations{display:grid;grid-template-columns: repeat(auto-fit,minmax(240px,1fr));gap:20px}
  .card{background:rgba(255,255,255,0.03);border-radius:16px;padding:16px;border:1px solid rgba(255,255,255,0.06);transition:0.25s}
  .card:hover{transform:translateY(-5px);background:rgba(255,255,255,0.05)}
  .card img{width:100%;height:150px;border-radius:12px;object-fit:cover;margin-bottom:12px}
  .footer{margin-top:60px;padding:20px;text-align:center;color:var(--muted);font-size:14px}
</style>
</head>

<body>

<header>
  <h1>RRJB Skyways</h1>
  <a href="login.php">Admin Login</a>
</header>

<section class="hero">
  <h2>Fly Better. Fly RRJB Skyways.</h2>
  <p>Your journey begins with comfort, safety, and world-class service.</p>

  <button class="book-btn" onclick="window.location.href='manual_booking.php'">
    Book a Flight
  </button>
</section>

<div class="section">
  <h3>Featured Destinations</h3>

  <div class="destinations">
    <div class="card">
      <img src="https://images.unsplash.com/photo-1526470498-9ae73c665de8?auto=format&fit=crop&w=900&q=60">
      <h4>Manila → Cebu</h4>
      <p style="color:var(--muted)">Daily flights starting at ₱1,299</p>
    </div>

    <div class="card">
      <img src="https://images.unsplash.com/photo-1505731132164-cca2d1a48d90?auto=format&fit=crop&w=900&q=60">
      <h4>Manila → Davao</h4>
      <p style="color:var(--muted)">Safe and scenic travels</p>
    </div>

    <div class="card">
      <img src="https://images.unsplash.com/photo-1526772662000-3f88f10405ff?auto=format&fit=crop&w=900&q=60">
      <h4>Clark → Singapore</h4>
      <p style="color:var(--muted)">International fares from ₱3,499</p>
    </div>
  </div>
</div>

<div class="footer">
  © <?php echo date('Y'); ?> RRJB Skyways — All Rights Reserved.
</div>

</body>
</html>
<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
require "db.php";

/* ---------- Handle search/filter/pagination inputs ---------- */
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 8; // change page size here
$offset = ($page - 1) * $perPage;

/* Build where clause safely */
$where = "1=1";
$params = [];
$types = "";

if ($search !== '') {
    $where .= " AND (passenger LIKE CONCAT('%',?,'%') OR origin LIKE CONCAT('%',?,'%') OR destination LIKE CONCAT('%',?,'%'))";
    $params[] = $search; $params[] = $search; $params[] = $search;
    $types .= "sss";
}
if ($statusFilter !== '') {
    $where .= " AND status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

/* Count total */
$countSql = "SELECT COUNT(*) FROM bookings WHERE $where";
$countStmt = $conn->prepare($countSql);
if ($types) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();

$totalPages = max(1, ceil($totalRows / $perPage));

/* Fetch page rows */
$dataSql = "SELECT id, passenger, origin, destination, depart_date, status FROM bookings WHERE $where ORDER BY id DESC LIMIT ? OFFSET ?";
$dataStmt = $conn->prepare($dataSql);

/* bind params + pagination ints */
$bindParams = $params;
$bindTypes = $types . "ii";
$bindParams[] = $perPage;
$bindParams[] = $offset;

$refs = [];
foreach ($bindParams as $key => $value) $refs[$key] = &$bindParams[$key];
array_unshift($refs, $bindTypes);
call_user_func_array([$dataStmt, 'bind_param'], $refs);

$dataStmt->execute();
$result = $dataStmt->get_result();

?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>RRJB Admin — Bookings</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    :root{
  --bg:#0f1724;
  --bg2:#071026;
  --card:#0b1220;
  --muted:#94a3b8;
  --accent1:#06b6d4;
  --accent2:#7c3aed;
  --radius:14px;

  --light-bg:#f4f7fb;
  --light-card:#ffffff;
  --light-text:#021124;
}

html,body{
  margin:0;
  height:100%;
  font-family:Inter,Arial;
}

/* DARK MODE THEME */
body[data-theme="dark"]{
  background:linear-gradient(180deg,var(--bg),var(--bg2));
  color:#e6eef6;
  padding:28px;
}

/* LIGHT MODE THEME */
body[data-theme="light"]{
  background:var(--light-bg);
  color:var(--light-text);
  padding:28px;
}

.container{
  max-width:1100px;
  margin:0 auto;
}

/* ---------- HEADER ---------- */
header{
  display:flex;
  justify-content:space-between;
  align-items:center;
  margin-bottom:22px;
  padding-bottom:10px;
  border-bottom:1px solid rgba(255,255,255,0.06);
}

header h2{
  margin:0;
  font-size:22px;
  font-weight:700;
}

.controls{
  display:flex;
  gap:12px;
  align-items:center;
}

/* ---------- INPUTS ---------- */
.search input,
select,
input[type="date"]{
  padding:10px 12px;
  border-radius:var(--radius);
  border:1px solid rgba(255,255,255,0.08);
  background:rgba(255,255,255,0.02);
  color:inherit;
  transition:0.25s;
}

body[data-theme="light"] .search input,
body[data-theme="light"] select{
  background:white;
  border:1px solid #d0d4dd;
  color:#021124;
}

input:focus,
select:focus{
  outline:none;
  border-color:var(--accent2);
  box-shadow:0 0 0 3px rgba(124,58,237,0.25);
}

/* ---------- BUTTONS ---------- */
.btn{
  padding:10px 14px;
  border-radius:var(--radius);
  border:0;
  cursor:pointer;
  font-weight:600;
  transition:0.25s;
}

.btn-add{
  background:linear-gradient(90deg,var(--accent1),var(--accent2));
  color:#021124;
  box-shadow:0 8px 20px rgba(6,182,212,0.25);
}

.btn-add:hover{
  filter:brightness(1.15);
  transform:translateY(-2px);
}

.btn-ghost{
  background:rgba(255,255,255,0.03);
  border:1px solid rgba(255,255,255,0.06);
  color:var(--muted);
}

.btn-ghost:hover{
  background:rgba(255,255,255,0.06);
}

.theme-toggle{
  padding:8px 10px;
  border-radius:var(--radius);
  cursor:pointer;
  border:1px solid rgba(255,255,255,0.15);
  background:rgba(255,255,255,0.05);
}

.theme-toggle:hover{
  background:rgba(255,255,255,0.12);
}

/* ---------- TABLE ---------- */
table{
  width:100%;
  border-collapse:collapse;
  margin-top:18px;
  background:rgba(255,255,255,0.02);
  border-radius:var(--radius);
  overflow:hidden;
}

th{
  text-align:left;
  font-size:13px;
  color:var(--muted);
  padding:14px;
  background:rgba(255,255,255,0.04);
  font-weight:600;
}

td{
  padding:14px;
  border-bottom:1px solid rgba(255,255,255,0.04);
  font-size:14px;
}

tr:hover{
  background:rgba(255,255,255,0.05);
}

/* CANCEL BUTTON */
.actions button{
  margin-right:6px;
}

.actions .cancel{
  background:#ef4444;
  color:white;
  border-radius:8px;
  padding:8px 12px;
}

.actions .cancel:hover{
  background:#dc2626;
}

/* ---------- PAGINATION ---------- */
.pagination{
  display:flex;
  gap:10px;
  align-items:center;
  margin-top:20px;
}

.pagination a{
  padding:8px 12px;
  border-radius:8px;
  text-decoration:none;
  transition:0.25s;
  border:1px solid rgba(255,255,255,0.05);
}

.pagination a:hover{
  background:rgba(255,255,255,0.10);
}

.pagination .active{
  background:linear-gradient(90deg,var(--accent1),var(--accent2));
  color:#021124;
  box-shadow:0 0 12px rgba(124,58,237,0.45);
  font-weight:700;
}

/* ---------- MODAL ---------- */
.modal-bg{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,0.6);
  display:none;
  align-items:center;
  justify-content:center;
  backdrop-filter:blur(4px);
}

.modal{
  background:var(--card);
  padding:22px;
  border-radius:18px;
  width:420px;
  box-shadow:0 12px 28px rgba(0,0,0,0.4);
  animation:fadeIn 0.25s ease-out;
}

body[data-theme="light"] .modal{
  background:white;
  color:#021124;
}

.modal h3{
  margin-top:0;
  margin-bottom:16px;
  font-size:20px;
  font-weight:700;
}

.modal input,
.modal select{
  width:100%;
  padding:10px 12px;
  border-radius:var(--radius);
  border:1px solid rgba(255,255,255,0.08);
  background:rgba(255,255,255,0.03);
  margin-bottom:10px;
}

/* animation */
@keyframes fadeIn{
  from{opacity:0;transform:translateY(10px)}
  to{opacity:1;transform:translateY(0)}
}

  </style>
</head>
<body>
  <div class="container">
    <header>
      <div>
        <h2>RRJB Skyways — Admin</h2>
        <div style="color:var(--muted)">Signed in as <strong><?=htmlspecialchars($_SESSION['admin_username'])?></strong></div>
      </div>

      <div class="controls">
        <form method="GET" class="search" style="display:flex;gap:8px;align-items:center;">
          <input name="q" placeholder="Search passenger / origin / dest" value="<?=htmlspecialchars($search)?>" />
          <select name="status">
            <option value="">All status</option>
            <option <?= $statusFilter==='Confirmed'?'selected':'' ?>>Confirmed</option>
            <option <?= $statusFilter==='Pending'?'selected':'' ?>>Pending</option>
            <option <?= $statusFilter==='Cancelled'?'selected':'' ?>>Cancelled</option>
          </select>
          <button class="btn btn-ghost" type="submit">Filter</button>
        </form>

        <button class="btn btn-add" id="openAdd">+ Add Booking</button>
        <button class="theme-toggle" id="themeBtn">Toggle theme</button>
        <a href="logout.php" style="text-decoration:none"><button class="btn btn-ghost">Logout</button></a>
      </div>
    </header>

    <!-- bookings table -->
    <table>
      <thead>
        <tr>
          <th>#</th><th>Passenger</th><th>From</th><th>To</th><th>Date</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id'] ?></td>
            <td><?= htmlspecialchars($row['passenger']) ?></td>
            <td><?= htmlspecialchars($row['origin']) ?></td>
            <td><?= htmlspecialchars($row['destination']) ?></td>
            <td><?= $row['depart_date'] ?></td>
            <td><?= $row['status'] ?></td>
            <td class="actions">
              <button onclick="openEdit(<?= $row['id'] ?>)" class="btn">Edit</button>
              <button onclick="cancelBooking(<?= $row['id'] ?>)" class="btn" style="background:#ef4444;color:white;border-radius:6px">Cancel</button>
            </td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>

    <!-- pagination -->
    <div class="pagination">
      <?php
      $baseUrl = strtok($_SERVER["REQUEST_URI"], '?');
      // keep q and status in links
      $qs = [];
      if ($search !== '') $qs['q'] = $search;
      if ($statusFilter !== '') $qs['status'] = $statusFilter;
      for ($p=1;$p<=$totalPages;$p++):
        $qs['page'] = $p;
        $href = $baseUrl . '?' . http_build_query($qs);
      ?>
        <a href="<?= $href ?>" style="padding:8px 10px;border-radius:6px;background:<?= $p==$page ? 'linear-gradient(90deg,var(--accent),#7c3aed)' : 'transparent' ?>;color:<?= $p==$page ? '#021124' : 'inherit' ?>;text-decoration:none;"><?= $p ?></a>
      <?php endfor; ?>
      <div style="margin-left:auto;color:var(--muted)">Showing page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?> bookings)</div>
    </div>

  </div>

  <!-- ADD / EDIT MODAL -->
  <div class="modal-bg" id="modalBg">
    <div class="modal" id="modal">
      <h3 id="modalTitle">Add booking</h3>
      <form id="bookingForm">
        <input type="hidden" id="booking_id" name="id" value="">
        <label>Passenger</label><input id="passenger" name="passenger" required>
        <label>From</label><input id="origin" name="origin" required>
        <label>To</label><input id="destination" name="destination" required>
        <label>Depart date</label><input id="depart_date" name="depart_date" type="date" required>
        <label>Status</label>
        <select id="status" name="status">
          <option>Confirmed</option>
          <option>Pending</option>
          <option>Cancelled</option>
        </select>
        <div style="display:flex;gap:8px;margin-top:10px">
          <button type="button" class="btn btn-add" onclick="submitBooking()">Save</button>
          <button type="button" class="btn btn-ghost" onclick="closeModal()">Close</button>
        </div>
      </form>
    </div>
  </div>

<script>
/* Theme toggle persisted in localStorage */
(function(){
  const body = document.body;
  const saved = localStorage.getItem('rrjb_theme') || 'dark';
  body.setAttribute('data-theme', saved);
  document.getElementById('themeBtn').addEventListener('click', ()=>{
    const current = body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    body.setAttribute('data-theme', current);
    localStorage.setItem('rrjb_theme', current);
  });
})();

const modalBg = document.getElementById('modalBg');
function closeModal(){ modalBg.style.display='none'; resetForm(); }
document.getElementById('openAdd').addEventListener('click', ()=>{
  document.getElementById('modalTitle').textContent = 'Add booking';
  modalBg.style.display='flex';
});
modalBg.addEventListener('click', e=>{ if(e.target === modalBg) closeModal(); });

function resetForm(){
  document.getElementById('bookingForm').reset();
  document.getElementById('booking_id').value = '';
}

/* open edit by fetching booking row via AJAX (simple) */
function openEdit(id){
  fetch('get_booking.php?id='+id).then(r=>r.json()).then(data=>{
    if (data.success){
      document.getElementById('modalTitle').textContent = 'Edit booking';
      document.getElementById('booking_id').value = data.booking.id;
      document.getElementById('passenger').value = data.booking.passenger;
      document.getElementById('origin').value = data.booking.origin;
      document.getElementById('destination').value = data.booking.destination;
      document.getElementById('depart_date').value = data.booking.depart_date;
      document.getElementById('status').value = data.booking.status;
      modalBg.style.display = 'flex';
    } else alert('Booking not found');
  });
}

/* submit add/edit */
function submitBooking(){
  const form = document.getElementById('bookingForm');
  const fd = new FormData(form);
  const url = fd.get('id') ? 'update_booking.php' : 'add_booking.php';
  fetch(url, { method:'POST', body: fd})
    .then(r => r.text())
    .then(msg => { alert(msg); location.reload(); })
    .catch(e => alert('Error: '+e));
}

/* cancel booking */
function cancelBooking(id){
  if(!confirm('Cancel this booking?')) return;
  const fd = new FormData(); fd.append('id', id);
  fetch('cancel_booking.php', { method:'POST', body:fd})
    .then(r => r.text()).then(msg=>{ alert(msg); location.reload(); });
}
</script>
</body>
</html>
<?php
$dataStmt->close();
$conn->close();
?>

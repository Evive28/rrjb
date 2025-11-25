<?php
// bookings.php
require "admin_protect.php";
require "db.php";

/* inputs */
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

/* build where */
$where = "1=1";
$params = [];
$types = "";
if ($search !== '') {
    $where .= " AND (p.firstname LIKE CONCAT('%',?,'%') OR p.lastname LIKE CONCAT('%',?,'%') OR f.flight_no LIKE CONCAT('%',?,'%'))";
    $params[] = $search; $params[] = $search; $params[] = $search;
    $types .= "sss";
}
if ($statusFilter !== '') {
    $where .= " AND b.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

/* count */
$countSql = "SELECT COUNT(*) FROM bookings b JOIN passengers p ON b.passenger_id=p.id JOIN flights f ON b.flight_id=f.id WHERE $where";
$countStmt = $conn->prepare($countSql);
if ($types) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();
$totalPages = max(1, ceil($totalRows / $perPage));

/* data */
$dataSql = "SELECT b.id, b.depart_date, b.return_date, b.seat_no, b.price, b.status,
            p.firstname, p.lastname, p.email, p.phone,
            f.flight_no, f.origin, f.destination
            FROM bookings b
            JOIN passengers p ON b.passenger_id = p.id
            JOIN flights f ON b.flight_id = f.id
            WHERE $where
            ORDER BY b.id DESC LIMIT ? OFFSET ?";
$dataStmt = $conn->prepare($dataSql);

/* bind dynamic params + ints */
$bindParams = $params;
$bindTypes = $types . "ii";
$bindParams[] = $perPage; $bindParams[] = $offset;
$refs = [];
foreach ($bindParams as $k => $v) $refs[$k] = &$bindParams[$k];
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
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <style>
    :root{--accent1:#06b6d4;--accent2:#7c3aed;--muted:#94a3b8}
    body{margin:0;font-family:Inter,Arial;background:linear-gradient(180deg,#0f1724,#071026);color:#e6eef6;padding:20px}
    .header{display:flex;justify-content:space-between;align-items:center;margin-bottom:14px}
    .controls{display:flex;gap:10px;align-items:center}
    .search input, select{padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:inherit}
    .btn{padding:8px 12px;border-radius:8px;border:0;cursor:pointer}
    .btn-add{background:linear-gradient(90deg,var(--accent1),var(--accent2));color:#021124;font-weight:700}
    table{width:100%;border-collapse:collapse;margin-top:12px;background:rgba(255,255,255,0.02);border-radius:10px;overflow:hidden}
    th{background:rgba(255,255,255,0.04);padding:12px;color:var(--muted);text-align:left}
    td{padding:12px;border-bottom:1px solid rgba(255,255,255,0.04)}
    .actions button{margin-right:6px}
    .cancel{background:#ef4444;color:white;border-radius:8px;padding:8px}
    .modal-bg{position:fixed;inset:0;background:rgba(0,0,0,0.6);display:none;align-items:center;justify-content:center}
    .modal{background:#071026;padding:18px;border-radius:12px;width:420px}
  </style>
</head>
<body>

<?php include 'admin_sidebar.php'; ?>

  <div class="header">
    <div>
      <h2>Bookings</h2>
      <div style="color:var(--muted)">Search, filter and manage bookings</div>
    </div>
    <div class="controls">
      <form method="GET" style="display:flex;gap:8px;align-items:center">
        <input name="q" placeholder="Search passenger or flight" value="<?=htmlspecialchars($search)?>" />
        <select name="status">
          <option value="">All status</option>
          <option <?= $statusFilter==='Confirmed'?'selected':'' ?>>Confirmed</option>
          <option <?= $statusFilter==='Pending'?'selected':'' ?>>Pending</option>
          <option <?= $statusFilter==='Cancelled'?'selected':'' ?>>Cancelled</option>
        </select>
        <button class="btn" type="submit" style="background:rgba(255,255,255,0.03);border-radius:8px">Filter</button>
      </form>

      <a href="add_booking.php" class="btn btn-add">+ Add Booking</a>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>#</th><th>Passenger</th><th>Flight</th><th>Date</th><th>Seat</th><th>Price</th><th>Status</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['firstname'].' '.$row['lastname']) ?><br><small style="color:var(--muted)"><?= htmlspecialchars($row['email']) ?></small></td>
          <td><?= htmlspecialchars($row['flight_no']) ?> <br><small style="color:var(--muted)"><?= htmlspecialchars($row['origin'].' → '.$row['destination']) ?></small></td>
          <td><?= $row['depart_date'] ?></td>
          <td><?= htmlspecialchars($row['seat_no']) ?></td>
          <td>₱<?= number_format($row['price'],2) ?></td>
          <td><?= htmlspecialchars($row['status']) ?></td>
          <td class="actions">
            <button class="btn" onclick="openEdit(<?= $row['id'] ?>)">Edit</button>
            <button class="cancel" onclick="cancelBooking(<?= $row['id'] ?>)">Cancel</button>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <div style="display:flex;gap:8px;align-items:center;margin-top:14px">
    <?php
      $baseUrl = strtok($_SERVER["REQUEST_URI"], '?');
      $qs = [];
      if ($search !== '') $qs['q'] = $search;
      if ($statusFilter !== '') $qs['status'] = $statusFilter;
      for ($p=1;$p<=$totalPages;$p++):
        $qs['page'] = $p;
        $href = $baseUrl . '?' . http_build_query($qs);
        $active = $p == $page;
    ?>
      <a href="<?= $href ?>" style="padding:8px 10px;border-radius:8px;text-decoration:none;<?= $active ? 'background:linear-gradient(90deg,var(--accent1),var(--accent2));color:#021124;font-weight:700' : 'background:transparent;color:inherit' ?>"><?= $p ?></a>
    <?php endfor; ?>
    <div style="margin-left:auto;color:var(--muted)">Page <?= $page ?> of <?= $totalPages ?> (<?= $totalRows ?>)</div>
  </div>

  </div></div> <!-- close sidebar main -->

<!-- EDIT/ADD modal (reused) -->
<div class="modal-bg" id="modalBg">
  <div class="modal" id="modal">
    <h3 id="modalTitle">Edit Booking</h3>
    <form id="modalForm">
      <input type="hidden" name="id" id="b_id">
      <label>Passenger</label>
      <input type="text" id="b_passenger" readonly>

      <label>Flight</label>
      <input type="text" id="b_flight" readonly>

      <label>Depart</label>
      <input type="date" id="b_depart">

      <label>Seat</label>
      <input type="text" id="b_seat">

      <label>Price</label>
      <input type="number" id="b_price" step="0.01">

      <label>Status</label>
      <select id="b_status">
        <option>Confirmed</option>
        <option>Pending</option>
        <option>Cancelled</option>
      </select>

      <div style="display:flex;gap:8px;margin-top:10px">
        <button type="button" class="btn btn-add" onclick="saveEdit()">Save</button>
        <button type="button" class="btn" onclick="closeModal()">Close</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEdit(id){
  fetch('get_booking.php?id='+id)
    .then(r=>r.json())
    .then(data=>{
      if(!data.success){ alert('Not found'); return; }
      const b = data.booking;
      document.getElementById('b_id').value = b.id;
      document.getElementById('b_passenger').value = b.firstname + ' ' + b.lastname;
      document.getElementById('b_flight').value = b.flight_no + ' (' + b.origin + '→' + b.destination + ')';
      document.getElementById('b_depart').value = b.depart_date;
      document.getElementById('b_seat').value = b.seat_no;
      document.getElementById('b_price').value = b.price;
      document.getElementById('b_status').value = b.status;
      document.getElementById('modalBg').style.display = 'flex';
    });
}

function closeModal(){ document.getElementById('modalBg').style.display = 'none'; }

function saveEdit(){
  const id = document.getElementById('b_id').value;
  const fd = new FormData();
  fd.append('id', id);
  fd.append('depart_date', document.getElementById('b_depart').value);
  fd.append('seat_no', document.getElementById('b_seat').value);
  fd.append('price', document.getElementById('b_price').value);
  fd.append('status', document.getElementById('b_status').value);

  fetch('update_booking.php', { method:'POST', body:fd })
    .then(r=>r.text()).then(txt=>{ alert(txt); location.reload(); })
    .catch(e=>alert('Error: '+e));
}

function cancelBooking(id){
  if(!confirm('Cancel booking?')) return;
  const fd = new FormData(); fd.append('id', id);
  fetch('cancel_booking.php', { method:'POST', body:fd})
    .then(r=>r.text()).then(txt=>{ alert(txt); location.reload(); })
    .catch(e=>alert('Error: '+e));
}
</script>

</body>
</html>
<?php
$dataStmt->close();
$conn->close();
?>

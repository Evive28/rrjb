<?php
require "admin_protect.php";
require "db.php";

/* ---------- Handle search/filter/pagination inputs ---------- */
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 8;
$offset = ($page - 1) * $perPage;

/* ---------- Build WHERE clause (search across passengers & flights) ---------- */
$where = "1=1";
$params = [];
$types = "";

if ($search !== '') {
    $where .= " AND (
        p.firstname LIKE CONCAT('%',?,'%')
        OR p.lastname LIKE CONCAT('%',?,'%')
        OR f.flight_no LIKE CONCAT('%',?,'%')
        OR f.origin LIKE CONCAT('%',?,'%')
        OR f.destination LIKE CONCAT('%',?,'%')
    )";
    for ($i=0;$i<5;$i++) { $params[] = $search; }
    $types .= str_repeat("s", 5);
}

if ($statusFilter !== '') {
    $where .= " AND b.status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

/* ---------- Count total rows ---------- */
$countSql = "SELECT COUNT(*) FROM bookings b
             JOIN passengers p ON b.passenger_id = p.id
             JOIN flights f ON b.flight_id = f.id
             WHERE $where";
$countStmt = $conn->prepare($countSql);
if ($types) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$countStmt->bind_result($totalRows);
$countStmt->fetch();
$countStmt->close();

$totalPages = max(1, ceil($totalRows / $perPage));

/* ---------- Fetch page rows (joined) ---------- */
$sql = "SELECT b.id,
               CONCAT(p.firstname, ' ', p.lastname) AS passenger_name,
               f.flight_no,
               f.origin,
               f.destination,
               f.price AS flight_price,
               b.depart_date,
               b.return_date,
               b.seat_no,
               b.price AS booking_price,
               b.status
        FROM bookings b
        JOIN passengers p ON b.passenger_id = p.id
        JOIN flights f ON b.flight_id = f.id
        WHERE $where
        ORDER BY b.id DESC
        LIMIT ? OFFSET ?";

$stmt = $conn->prepare($sql);

/* bind dynamic params + pagination ints */
$bindParams = $params;
$bindTypes = $types . "ii";
$bindParams[] = $perPage;
$bindParams[] = $offset;

/* mysqli bind_param needs references */
$refs = [];
foreach ($bindParams as $key => $value) {
    $refs[$key] = &$bindParams[$key];
}
array_unshift($refs, $bindTypes); // prepend types string
call_user_func_array([$stmt, 'bind_param'], $refs);

$stmt->execute();
$result = $stmt->get_result();

/* ---------- Fetch flights for modal select (price included) ---------- */
$flightsQ = $conn->query("SELECT id, flight_no, origin, destination, departure_time, price FROM flights ORDER BY flight_no");
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8">
  <title>RRJB Skyways — Bookings</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{--accent1:#06b6d4;--accent2:#7c3aed;--muted:#94a3b8;--bg:#0f1724;--card:#0b1220}
    html,body{margin:0;font-family:Inter,Arial;height:100%}
    body[data-theme="dark"]{background:linear-gradient(180deg,var(--bg),#071026);color:#e7efff;padding:28px}
    body[data-theme="light"]{background:#f4f7fb;color:#021124;padding:28px}
    .container{max-width:1150px;margin:0 auto}
    header{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px}
    .controls{display:flex;gap:10px;align-items:center}
    input,select{padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:inherit}
    .btn{padding:8px 12px;border-radius:8px;border:0;cursor:pointer}
    .btn-add{background:linear-gradient(90deg,var(--accent1),var(--accent2));color:#021124;font-weight:700}
    .btn-ghost{background:transparent;border:1px solid rgba(255,255,255,0.05);color:var(--muted)}
    table{width:100%;border-collapse:collapse;margin-top:15px;background:rgba(255,255,255,0.02)}
    th,td{padding:12px;border-bottom:1px solid rgba(255,255,255,0.04);vertical-align:top}
    th{color:var(--muted);font-size:13px;text-align:left}
    tr:hover{background:rgba(255,255,255,0.03)}
    .pagination{display:flex;gap:8px;align-items:center;margin-top:14px}
    .modal-bg{position:fixed;inset:0;background:rgba(0,0,0,0.6);display:none;align-items:center;justify-content:center}
    .modal{background:var(--card);padding:18px;border-radius:12px;width:520px;max-width:95%}
    label{display:block;margin-top:8px;color:var(--muted)}
    input[type="text"], input[type="date"], input[type="number"], select{width:100%;padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,0.06);background:transparent;color:inherit}
    .row{display:flex;gap:8px}
    .row > *{flex:1}
    .muted{color:var(--muted);font-size:13px}
  </style>
</head>
<body>

<div class="container">
  <header>
    <div>
      <h2>RRJB Skyways — Bookings</h2>
      <div class="muted">Signed in as <b><?= htmlspecialchars($_SESSION['admin_username']) ?></b></div>
    </div>

    <div class="controls">
      <form method="GET" style="display:flex;gap:8px;align-items:center;">
        <input name="q" placeholder="Search passenger / flight / origin / dest" value="<?= htmlspecialchars($search) ?>">
        <select name="status">
          <option value="">All status</option>
          <option <?= $statusFilter==='Confirmed' ? 'selected':'' ?>>Confirmed</option>
          <option <?= $statusFilter==='Pending' ? 'selected':'' ?>>Pending</option>
          <option <?= $statusFilter==='Cancelled' ? 'selected':'' ?>>Cancelled</option>
        </select>
        <button class="btn btn-ghost" type="submit">Filter</button>
      </form>

      <button class="btn btn-add" id="openAdd">+ Add Booking</button>
      <button class="btn btn-ghost" id="themeBtn">Toggle theme</button>
      <a href="logout.php"><button class="btn btn-ghost">Logout</button></a>
    </div>
  </header>

  <table>
    <thead>
      <tr>
        <th>#</th>
        <th>Passenger</th>
        <th>Flight</th>
        <th>Route</th>
        <th>Depart</th>
        <th>Seat</th>
        <th>Price</th>
        <th>Status</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= htmlspecialchars($row['passenger_name']) ?></td>
          <td><?= htmlspecialchars($row['flight_no']) ?></td>
          <td><?= htmlspecialchars($row['origin'] . ' → ' . $row['destination']) ?></td>
          <td><?= htmlspecialchars($row['depart_date']) ?></td>
          <td><?= htmlspecialchars($row['seat_no']) ?></td>
          <td>₱<?= number_format((float)$row['booking_price'], 2) ?></td>
          <td><?= htmlspecialchars($row['status']) ?></td>
          <td>
            <button class="btn btn-ghost" onclick="openEdit(<?= $row['id'] ?>)">Edit</button>
            <button class="btn" style="background:#ef4444;color:#fff;border-radius:8px" onclick="cancelBooking(<?= $row['id'] ?>)">Cancel</button>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>

  <div class="pagination">
    <?php
      $baseUrl = strtok($_SERVER["REQUEST_URI"], '?');
      $qs = [];
      if ($search !== '') $qs['q'] = $search;
      if ($statusFilter !== '') $qs['status'] = $statusFilter;
      for ($p = 1; $p <= $totalPages; $p++):
        $qs['page'] = $p;
        $href = $baseUrl . '?' . http_build_query($qs);
        $active = $p == $page;
    ?>
      <a href="<?= $href ?>" style="padding:8px 10px;border-radius:6px;text-decoration:none;<?= $active ? 'background:linear-gradient(90deg,var(--accent1),var(--accent2));color:#021124;font-weight:700' : '' ?>">
        <?= $p ?>
      </a>
    <?php endfor; ?>

    <div style="margin-left:auto;color:var(--muted)">
      Page <?= $page ?> / <?= $totalPages ?> (<?= $totalRows ?> bookings)
    </div>
  </div>
</div>

<!-- modal used for both Add and Edit -->
<div class="modal-bg" id="modalBg">
  <div class="modal">
    <h3 id="modalTitle">Add Booking</h3>

    <form id="modalForm">
      <input type="hidden" id="booking_id" name="id" value="">

      <label>Passenger (full name)</label>
      <input type="text" id="m_passenger" name="passenger" placeholder="Juan Dela Cruz" required>

      <div class="row">
        <div>
          <label>Flight</label>
          <select id="m_flight" name="flight_id" required>
            <option value="">Select a flight</option>
            <?php
              // rewind result pointer if needed
              $flightsQ->data_seek(0);
              while($f = $flightsQ->fetch_assoc()):
            ?>
              <option value="<?= $f['id'] ?>" data-price="<?= $f['price'] ?>">
                <?= htmlspecialchars($f['flight_no'] . ' — ' . $f['origin'] . ' → ' . $f['destination']) ?>
                <?= isset($f['departure_time']) ? ' (' . $f['departure_time'] . ')' : '' ?>
              </option>
            <?php endwhile; ?>
          </select>
        </div>

        <div>
          <label>Trip type / Passengers</label>
          <select id="m_passenger_count" name="passenger_count">
            <option value="1">Solo (1)</option>
            <option value="2">With someone (2)</option>
          </select>
        </div>
      </div>

      <div class="row">
        <div>
          <label>Depart date</label>
          <input type="date" id="m_depart" name="depart_date" required>
        </div>
        <div>
          <label>Seat no</label>
          <input type="text" id="m_seat" name="seat_no" placeholder="e.g. 12A">
        </div>
      </div>

      <label>Base price (per passenger)</label>
      <input type="number" id="m_base_price" name="base_price" step="0.01" readonly>

      <label>Total price</label>
      <input type="number" id="m_total_price" name="price" step="0.01" readonly>

      <label>Status</label>
      <select id="m_status" name="status">
        <option>Confirmed</option>
        <option>Pending</option>
        <option>Cancelled</option>
      </select>

      <div style="display:flex;gap:8px;margin-top:12px">
        <button type="button" class="btn btn-add" onclick="submitModal()">Save</button>
        <button type="button" class="btn btn-ghost" onclick="closeModal()">Close</button>
      </div>
    </form>
  </div>
</div>

<script>
/* theme */
(function(){
  const b = document.body;
  const saved = localStorage.getItem('rrjb_theme') || 'dark';
  b.setAttribute('data-theme', saved);
  document.getElementById('themeBtn').addEventListener('click', ()=>{
    const next = b.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    b.setAttribute('data-theme', next); localStorage.setItem('rrjb_theme', next);
  });
})();

/* modal helpers */
const modalBg = document.getElementById('modalBg');
function closeModal(){ modalBg.style.display = 'none'; }
document.getElementById('openAdd').addEventListener('click', ()=>{
  document.getElementById('modalTitle').textContent = 'Add Booking';
  document.getElementById('modalForm').reset();
  document.getElementById('booking_id').value = '';
  // clear price fields
  document.getElementById('m_base_price').value = '';
  document.getElementById('m_total_price').value = '';
  modalBg.style.display = 'flex';
});
modalBg.addEventListener('click', e=>{ if(e.target===modalBg) closeModal(); });

/* Auto-update price when flight or passenger count changes */
const flightSelect = document.getElementById('m_flight');
const passengerCountSelect = document.getElementById('m_passenger_count');
const basePriceInput = document.getElementById('m_base_price');
const totalPriceInput = document.getElementById('m_total_price');

function updatePricesFromSelection(){
  const opt = flightSelect.options[flightSelect.selectedIndex];
  if(!opt || !opt.dataset) {
    basePriceInput.value = '';
    totalPriceInput.value = '';
    return;
  }
  const base = parseFloat(opt.dataset.price) || 0;
  const count = parseInt(passengerCountSelect.value) || 1;
  basePriceInput.value = base.toFixed(2);
  totalPriceInput.value = (base * count).toFixed(2);
}

flightSelect.addEventListener('change', updatePricesFromSelection);
passengerCountSelect.addEventListener('change', updatePricesFromSelection);

/* load booking into modal for edit */
function openEdit(id){
  fetch('get_booking.php?id='+id)
    .then(r=>r.json())
    .then(data=>{
      if(!data.success) return alert('Booking not found');
      const b = data.booking;
      document.getElementById('modalTitle').textContent = 'Edit Booking';
      document.getElementById('booking_id').value = b.id;
      document.getElementById('m_passenger').value = (b.firstname + ' ' + b.lastname).trim();

      // select flight option by flight_no (we have flight_no from get_booking)
      const flightNo = b.flight_no;
      let found = false;
      for (let i=0;i<flightSelect.options.length;i++){
        if (flightSelect.options[i].text.includes(flightNo) || flightSelect.options[i].value == b.flight_id){
          flightSelect.selectedIndex = i;
          found = true; break;
        }
      }
      // set passenger count to 1 by default; if booking price suggests 2x base, we can infer but keep simple
      passengerCountSelect.value = "1";
      document.getElementById('m_depart').value = b.depart_date;
      document.getElementById('m_seat').value = b.seat_no;
      document.getElementById('m_status').value = b.status;

      // set base and total price using data-price if available; otherwise fallback to booking price
      updatePricesFromSelection();
      if (!basePriceInput.value || parseFloat(basePriceInput.value) === 0){
        basePriceInput.value = parseFloat(b.price || 0).toFixed(2);
        totalPriceInput.value = parseFloat(b.price || 0).toFixed(2);
      } else {
        // if booking price exists and differs, set total to booking price
        const bookingPrice = parseFloat(b.price || 0);
        const computedTotal = parseFloat(totalPriceInput.value);
        if (Math.abs(bookingPrice - computedTotal) > 0.01) {
          totalPriceInput.value = bookingPrice.toFixed(2);
        }
      }

      modalBg.style.display = 'flex';
    });
}

/* submit modal:
   - if editing (id present) -> call update_booking.php with allowed fields: depart_date, seat_no, price, status
   - if creating (no id) -> redirect to add_booking.php for full form (safer)
*/
function submitModal(){
  const id = document.getElementById('booking_id').value;
  const depart_date = document.getElementById('m_depart').value;
  const seat_no = document.getElementById('m_seat').value;
  const price = document.getElementById('m_total_price').value || 0;
  const status = document.getElementById('m_status').value;

  if(id){
    const fd = new FormData();
    fd.append('id', id);
    fd.append('depart_date', depart_date);
    fd.append('seat_no', seat_no);
    fd.append('price', price);
    fd.append('status', status);

    fetch('update_booking.php', { method:'POST', body: fd })
      .then(r=>r.text())
      .then(txt=>{ alert(txt); location.reload(); })
      .catch(e=>alert('Error: '+e));
  } else {
    // For new bookings, redirect to full add form (so passenger record etc. are created properly).
    // Pre-fill add_booking.php via querystring (optional)
    const flightId = flightSelect.value;
    const passengerName = encodeURIComponent(document.getElementById('m_passenger').value || '');
    const depart = encodeURIComponent(depart_date || '');
    const seat = encodeURIComponent(seat_no || '');
    const total = encodeURIComponent(price || '');

    // Send user to the full add booking page where they can enter passenger details
    window.location = 'add_booking.php?prefill_flight=' + flightId + '&prefill_name=' + passengerName + '&prefill_depart=' + depart + '&prefill_seat=' + seat + '&prefill_price=' + total;
  }
}

/* cancel booking */
function cancelBooking(id){
  if(!confirm('Cancel this booking?')) return;
  const fd = new FormData(); fd.append('id', id);
  fetch('cancel_booking.php', { method:'POST', body: fd })
    .then(r=>r.text()).then(txt=>{ alert(txt); location.reload(); })
    .catch(e=>alert('Error: '+e));
}
</script>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>

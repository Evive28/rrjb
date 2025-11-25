<?php
// manual_booking.php
require "db.php";

/*
  Endpoint helper: return taken seats for a flight+date (AJAX)
  URL example: manual_booking.php?action=seats&flight_id=1&date=2025-12-01
*/
if (isset($_GET['action']) && $_GET['action'] === 'seats') {
    $flight_id = intval($_GET['flight_id'] ?? 0);
    $date = $_GET['date'] ?? '';

    header('Content-Type: application/json');

    if (!$flight_id || !$date) {
        echo json_encode(['success' => false, 'message' => 'Missing flight or date']);
        exit;
    }

    $taken = [];
    $q = $conn->prepare("SELECT seat_no FROM bookings WHERE flight_id = ? AND depart_date = ?");
    $q->bind_param("is", $flight_id, $date);
    $q->execute();
    $res = $q->get_result();
    while ($r = $res->fetch_assoc()) {
        if (!empty($r['seat_no'])) {
            // seat_no may be comma-separated
            $parts = array_map('trim', explode(',', $r['seat_no']));
            foreach ($parts as $s) if ($s !== '') $taken[] = $s;
        }
    }
    $q->close();

    // unique
    $taken = array_values(array_unique($taken));
    echo json_encode(['success' => true, 'taken' => $taken]);
    exit;
}

/* Fetch flights for the main form (include price) */
$flightQuery = $conn->query("SELECT id, flight_no, origin, destination, departure_time, price FROM flights ORDER BY id DESC");

/* Handle form submission (create passenger + booking) */
$successMessage = '';
$errorMessage = '';
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Basic server-side validation
    $firstname = trim($_POST['firstname'] ?? '');
    $lastname  = trim($_POST['lastname'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $flight_id = intval($_POST['flight_id'] ?? 0);
    $depart_date = $_POST['depart_date'] ?? '';
    $return_date = $_POST['return_date'] ?: null;
    $adults = max(0, intval($_POST['adults'] ?? 0));
    $children = max(0, intval($_POST['children'] ?? 0));
    $seniors = max(0, intval($_POST['seniors'] ?? 0));
    $selectedSeats = trim($_POST['selected_seats'] ?? ''); // comma separated
    $total_price = floatval($_POST['total_price'] ?? 0.0);

    $totalPassengers = $adults + $children + $seniors;

    if (!$firstname || !$lastname || !$email || !$phone || !$flight_id || !$depart_date) {
        $errorMessage = "Please fill required contact, flight and date fields.";
    } elseif ($totalPassengers < 1) {
        $errorMessage = "Please specify at least one passenger.";
    } else {
        // Seats count validation (server-side)
        $seatsArray = [];
        if ($selectedSeats !== '') {
            $seatsArray = array_filter(array_map('trim', explode(',', $selectedSeats)));
        }
        if (count($seatsArray) !== $totalPassengers) {
            $errorMessage = "Selected seats (" . count($seatsArray) . ") do not match number of passengers ($totalPassengers).";
        } else {
            // Insert passenger (primary contact)
            $stmt = $conn->prepare("INSERT INTO passengers (firstname, lastname, email, phone) VALUES (?,?,?,?)");
            $stmt->bind_param("ssss", $firstname, $lastname, $email, $phone);
            if (!$stmt->execute()) {
                $errorMessage = "Error creating passenger: " . $stmt->error;
                $stmt->close();
            } else {
                $passenger_id = $stmt->insert_id;
                $stmt->close();

                // Insert booking record (stores total price and seat list)
                $seat_no_db = $selectedSeats; // store as comma-separated
                $status = "Pending";

                $stmt2 = $conn->prepare("INSERT INTO bookings (passenger_id, flight_id, depart_date, return_date, seat_no, price, status) VALUES (?,?,?,?,?,?,?)");
                $stmt2->bind_param("iisssds", $passenger_id, $flight_id, $depart_date, $return_date, $seat_no_db, $total_price, $status);
                if (!$stmt2->execute()) {
                    $errorMessage = "Error creating booking: " . $stmt2->error;
                    $stmt2->close();
                } else {
                    $stmt2->close();
                    $successMessage = "Booking created successfully. Reference ID: " . $conn->insert_id;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>RRJB Skyways – Manual Booking</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
/* Basic styling */
body{font-family:Inter,Arial, sans-serif;background:#f4f7fb;margin:0;padding:20px}
.container{max-width:900px;margin:20px auto;background:#fff;padding:20px;border-radius:10px;box-shadow:0 6px 18px rgba(0,0,0,0.06)}
h2{text-align:center;margin-top:0}
.label{font-weight:600;margin-top:12px;display:block}
.row{display:flex;gap:12px}
.col{flex:1}
input,select,button{width:100%;padding:10px;border-radius:8px;border:1px solid #d1d5db;margin-top:6px;box-sizing:border-box}
button{cursor:pointer;background:#06b6d4;border:0;color:#022; font-weight:700}
.success{background:#ecfdf5;color:#065f46;padding:12px;border-radius:8px;margin-bottom:12px}
.error{background:#fff1f2;color:#7f1d1d;padding:12px;border-radius:8px;margin-bottom:12px}
.seatmap{display:grid;grid-auto-rows:34px;gap:6px;margin-top:8px;user-select:none}
.seat{border-radius:6px;border:1px solid #cbd5e1;display:flex;align-items:center;justify-content:center;background:#f8fafc;cursor:pointer}
.seat.taken{background:#ef4444;color:#fff;cursor:not-allowed;opacity:0.85}
.seat.selected{background:#06b6d4;color:#021124;font-weight:700}
.map-row{display:flex;gap:6px}
.small{font-size:13px;color:#6b7280}
.legend{display:flex;gap:12px;margin-top:8px;align-items:center}
.legend .item{display:flex;gap:6px;align-items:center}
.legend .box{width:18px;height:18px;border-radius:4px}
</style>
</head>
<body>
<div class="container">
  <h2>RRJB Skyways — Manual Booking</h2>

  <?php if ($successMessage): ?>
    <div class="success"><?=htmlspecialchars($successMessage)?></div>
  <?php endif; ?>
  <?php if ($errorMessage): ?>
    <div class="error"><?=htmlspecialchars($errorMessage)?></div>
  <?php endif; ?>

  <form id="bookingForm" method="POST">
    <h3>Primary Passenger (contact)</h3>
    <div class="row">
      <div class="col">
        <label class="label">First name</label>
        <input name="firstname" required>
      </div>
      <div class="col">
        <label class="label">Last name</label>
        <input name="lastname" required>
      </div>
    </div>

    <label class="label">Email</label>
    <input name="email" type="email" required>

    <label class="label">Phone</label>
    <input name="phone" required>

    <h3 style="margin-top:18px">Flight & passengers</h3>

    <div class="row">
      <div class="col">
        <label class="label">Select flight</label>
        <select id="flightSelect" name="flight_id" required onchange="onFlightChange()">
          <option value="">— pick flight —</option>
          <?php while ($f = $flightQuery->fetch_assoc()): ?>
            <option value="<?=$f['id']?>" data-price="<?= $f['price'] ?>">
              <?=htmlspecialchars($f['flight_no'] . ' — ' . $f['origin'] . ' → ' . $f['destination'])?>
              <?= isset($f['departure_time']) ? ' ('. $f['departure_time'] .')' : '' ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>

      <div class="col">
        <label class="label">Depart date</label>
        <input id="departDate" name="depart_date" type="date" required onchange="refreshTakenSeats()">
      </div>
    </div>

    <div class="row">
      <div class="col">
        <label class="label">Adults</label>
        <input id="adults" name="adults" type="number" min="0" value="1" oninput="recalculateTotal()" required>
      </div>
      <div class="col">
        <label class="label">Children (30% off)</label>
        <input id="children" name="children" type="number" min="0" value="0" oninput="recalculateTotal()">
      </div>
      <div class="col">
        <label class="label">Seniors (20% off)</label>
        <input id="seniors" name="seniors" type="number" min="0" value="0" oninput="recalculateTotal()">
      </div>
    </div>

    <div class="row">
      <div class="col">
        <label class="label">Trip Type</label>
        <select id="tripType" name="trip_type" onchange="toggleReturnDate()">
          <option value="oneway">One-way</option>
          <option value="roundtrip">Round trip</option>
        </select>
      </div>
      <div class="col">
        <label class="label">Return date</label>
        <input id="returnDate" name="return_date" type="date" disabled>
      </div>
    </div>

    <label class="label">Seat selection (select exactly the number of passengers)</label>
    <div id="seatInfo" class="small">Choose a flight and date to load seats.</div>

    <!-- seat map container generated by JS -->
    <div id="seatMap" style="margin-top:10px"></div>

    <div class="legend">
      <div class="item"><div class="box" style="background:#06b6d4"></div><div class="small">Selected</div></div>
      <div class="item"><div class="box" style="background:#f8fafc;border:1px solid #cbd5e1"></div><div class="small">Available</div></div>
      <div class="item"><div class="box" style="background:#ef4444"></div><div class="small">Taken</div></div>
    </div>

    <label class="label">Selected seats</label>
    <input id="selectedSeatsInput" name="selected_seats" readonly placeholder="Click seats on the map">

    <div style="display:flex;gap:12px;margin-top:12px">
      <div style="flex:1">
        <label class="label">Base price (per passenger)</label>
        <input id="basePrice" readonly>
      </div>
      <div style="flex:1">
        <label class="label">Total price (PHP)</label>
        <input id="totalPrice" name="total_price" readonly>
      </div>
    </div>

    <div style="margin-top:14px;display:flex;gap:8px">
      <button type="button" onclick="prepareAndSubmit()">Submit Booking</button>
      <button type="reset" onclick="resetSeatSelection()" style="background:#cbd5e1">Reset</button>
    </div>
  </form>
</div>

<script>
/* Configuration for seat map */
const ROWS = 20; // rows 1..20
const COLS = ['A','B','C','D','E','F']; // columns
let takenSeats = []; // loaded from server
let selectedSeats = []; // user-chosen seats

function toggleReturnDate(){
  const tp = document.getElementById('tripType').value;
  const ret = document.getElementById('returnDate');
  if(tp === 'roundtrip'){ ret.disabled = false; ret.required = true; }
  else { ret.disabled = true; ret.required = false; ret.value = ''; }
}

/* When flight changes: update base price and refresh seats if date present */
function onFlightChange(){
  const flightSel = document.getElementById('flightSelect');
  const base = parseFloat(flightSel.options[flightSel.selectedIndex]?.dataset?.price || 0);
  document.getElementById('basePrice').value = base ? base.toFixed(2) : '';
  recalculateTotal();
  refreshTakenSeats();
}

/* Recalculate total price using discounts:
   child 30% off -> factor 0.7
   senior 20% off -> factor 0.8
*/
function recalculateTotal(){
  const flightSel = document.getElementById('flightSelect');
  const base = parseFloat(flightSel.options[flightSel.selectedIndex]?.dataset?.price || 0);
  const adults = Math.max(0, parseInt(document.getElementById('adults').value) || 0);
  const children = Math.max(0, parseInt(document.getElementById('children').value) || 0);
  const seniors = Math.max(0, parseInt(document.getElementById('seniors').value) || 0);

  const adultTotal = adults * base;
  const childTotal = children * (base * 0.70);
  const seniorTotal = seniors * (base * 0.80);
  const total = adultTotal + childTotal + seniorTotal;

  document.getElementById('totalPrice').value = isNaN(total) ? '' : total.toFixed(2);
  // update seat selection requirement text
  document.getElementById('seatInfo').innerText = "Select exactly " + (adults+children+seniors) + " seat(s) on the map.";
}

/* AJAX: fetch taken seats for current flight + date */
function refreshTakenSeats(){
  selectedSeats = []; // clear selection when flight/date changes
  updateSelectedSeatsInput();
  const flightId = document.getElementById('flightSelect').value;
  const date = document.getElementById('departDate').value;
  if(!flightId || !date){
    document.getElementById('seatInfo').innerText = "Choose a flight and date to load seats.";
    renderSeatMap([]); // empty seatmap still show all available
    return;
  }
  document.getElementById('seatInfo').innerText = "Loading seats...";
  fetch(`manual_booking.php?action=seats&flight_id=${encodeURIComponent(flightId)}&date=${encodeURIComponent(date)}`)
    .then(r => r.json())
    .then(json => {
      if(json.success){
        takenSeats = json.taken || [];
        renderSeatMap(takenSeats);
        document.getElementById('seatInfo').innerText = "Select exactly " + getTotalPassengers() + " seat(s).";
      } else {
        takenSeats = [];
        renderSeatMap([]);
        document.getElementById('seatInfo').innerText = "No seat data (server): " + (json.message || '');
      }
    }).catch(e=>{
      takenSeats = [];
      renderSeatMap([]);
      document.getElementById('seatInfo').innerText = "Error loading seats";
    });
}

/* Build seat map UI */
function renderSeatMap(taken){
  const container = document.getElementById('seatMap');
  container.innerHTML = '';
  container.className = 'seatmap';

  for(let r=1;r<=ROWS;r++){
    const rowDiv = document.createElement('div');
    rowDiv.className = 'map-row';
    for(let c=0;c<COLS.length;c++){
      const seatCode = r + COLS[c]; // e.g., 12A
      const seatDiv = document.createElement('div');
      seatDiv.className = 'seat';
      seatDiv.style.minWidth = '48px';
      seatDiv.style.textAlign = 'center';
      seatDiv.dataset.seat = seatCode;
      seatDiv.textContent = seatCode;

      if(taken.includes(seatCode)){
        seatDiv.classList.add('taken');
      } else {
        // clickable
        seatDiv.addEventListener('click', function(e){
          onSeatClick(seatCode, seatDiv);
        });
      }

      rowDiv.appendChild(seatDiv);
    }
    container.appendChild(rowDiv);
  }
}

/* Seat click handler: toggle selection, ensure not exceed passenger count */
function onSeatClick(seatCode, dom){
  const totalPax = getTotalPassengers();
  if(dom.classList.contains('selected')){
    // deselect
    dom.classList.remove('selected');
    selectedSeats = selectedSeats.filter(s=>s !== seatCode);
  } else {
    // select only if we have space
    if(selectedSeats.length >= totalPax){
      alert('You already selected ' + totalPax + ' seat(s). Deselect one before choosing another.');
      return;
    }
    dom.classList.add('selected');
    selectedSeats.push(seatCode);
  }
  updateSelectedSeatsInput();
}

/* Get total passengers */
function getTotalPassengers(){
  const adults = Math.max(0, parseInt(document.getElementById('adults').value) || 0);
  const children = Math.max(0, parseInt(document.getElementById('children').value) || 0);
  const seniors = Math.max(0, parseInt(document.getElementById('seniors').value) || 0);
  return adults + children + seniors;
}

/* Keep the selected seats input in sync */
function updateSelectedSeatsInput(){
  document.getElementById('selectedSeatsInput').value = selectedSeats.join(', ');
}

/* Reset seat selection (used by Reset button) */
function resetSeatSelection(){
  selectedSeats = [];
  updateSelectedSeatsInput();
  // re-render to clear selected class
  renderSeatMap(takenSeats);
}

/* Validate, then submit form (server will still validate again) */
function prepareAndSubmit(){
  const totalPax = getTotalPassengers();
  if(totalPax < 1){
    alert('Please enter number of passengers.');
    return;
  }
  if(selectedSeats.length !== totalPax){
    alert('Please select exactly ' + totalPax + ' seat(s) on the seat map.');
    return;
  }
  // copy the total price to hidden field (already bound to name total_price input)
  const totalPrice = document.getElementById('totalPrice').value;
  if(!totalPrice || parseFloat(totalPrice) <= 0){
    if(!confirm('Total price looks like 0. Are you sure you want to continue?')) return;
  }
  // assign selected seats input (already done), then submit
  // small UX: disable button to prevent double submit
  document.querySelector('button[onclick="prepareAndSubmit()"]').disabled = true;
  document.getElementById('bookingForm').submit();
}

/* On page load, render an empty seat map */
document.addEventListener('DOMContentLoaded', function(){
  renderSeatMap([]);
  recalculateTotal();
});
</script>
</body>
</html>

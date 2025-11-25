<?php
require "admin_protect.php";
require "db.php";

header("Content-Type: application/json");

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
    exit;
}

$id = intval($_GET['id']);

/*
   Join bookings with passengers and flights
*/
$sql = "SELECT 
            b.id,
            b.depart_date,
            b.return_date,
            b.seat_no,
            b.price,
            b.status,
            p.firstname,
            p.lastname,
            f.flight_no,
            f.origin,
            f.destination
        FROM bookings b
        JOIN passengers p ON b.passenger_id = p.id
        JOIN flights f ON b.flight_id = f.id
        WHERE b.id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'message' => 'SQL Error: ' . $conn->error]);
    exit;
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    exit;
}

$data = $result->fetch_assoc();

echo json_encode([
    'success' => true,
    'booking' => $data
]);

$stmt->close();
$conn->close();
?>

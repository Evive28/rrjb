<?php
// cancel_booking.php
require "admin_protect.php";
require "db.php";

$id = intval($_POST['id'] ?? 0);
if (!$id) { die("Invalid ID"); }

$stmt = $conn->prepare("UPDATE bookings SET status='Cancelled' WHERE id=?");
$stmt->bind_param("i", $id);
if ($stmt->execute()) {
    echo "Booking cancelled.";
} else {
    echo "Error: " . $stmt->error;
}
$stmt->close();
$conn->close();
?>

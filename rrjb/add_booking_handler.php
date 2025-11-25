<?php
// add_booking_handler.php
require "admin_protect.php";
require "db.php";

$firstname = $_POST['firstname'] ?? '';
$lastname = $_POST['lastname'] ?? '';
$email = $_POST['email'] ?? '';
$phone = $_POST['phone'] ?? '';
$flight_id = intval($_POST['flight_id'] ?? 0);
$depart_date = $_POST['depart_date'] ?? '';
$return_date = $_POST['return_date'] ?? null;
$seat_no = $_POST['seat_no'] ?? '';
$price = floatval($_POST['price'] ?? 0);
$status = $_POST['status'] ?? 'Confirmed';

if (!$firstname || !$lastname || !$flight_id || !$depart_date) {
    die("Missing fields.");
}

/* insert passenger */
$stmt = $conn->prepare("INSERT INTO passengers (firstname, lastname, email, phone) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $firstname, $lastname, $email, $phone);
if (!$stmt->execute()) { die("Error: " . $stmt->error); }
$passenger_id = $stmt->insert_id;
$stmt->close();

/* insert booking */
$stmt = $conn->prepare("INSERT INTO bookings (passenger_id, flight_id, depart_date, return_date, seat_no, price, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
$stmt->bind_param("iisssds", $passenger_id, $flight_id, $depart_date, $return_date, $seat_no, $price, $status);
if ($stmt->execute()) {
    header("Location: bookings.php?msg=created");
    exit;
} else {
    die("Error creating booking: " . $stmt->error);
}
?>

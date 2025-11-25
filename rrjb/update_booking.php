<?php
require "admin_protect.php";
require "db.php";

if (!isset($_POST['id'])) {
    die("Missing booking ID");
}

$id = intval($_POST["id"]);
$depart_date = $_POST["depart_date"];
$status = $_POST["status"];

$sql = "UPDATE bookings 
        SET depart_date = ?, status = ?
        WHERE id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ssi", $depart_date, $status, $id);

if ($stmt->execute()) {
    echo "Booking updated successfully";
} else {
    echo "Error updating booking: " . $conn->error;
}

$stmt->close();
$conn->close();
?>

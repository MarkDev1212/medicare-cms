<?php
// db.php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "CMS_db";


$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Database Connection failed: " . mysqli_connect_error());
}

$expire_registrations_sql = "UPDATE users AS patient
    SET status = 'Pending'
    WHERE patient.role = 'Patient'
      AND patient.status = 'Active'
      AND NOT EXISTS (
          SELECT 1
          FROM billing AS registration_fee
          WHERE registration_fee.patient_id = patient.id
            AND registration_fee.bill_type = 'Registration'
            AND registration_fee.payment_status = 'Paid'
            AND registration_fee.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
      )";

if (!mysqli_query($conn, $expire_registrations_sql)) {
    error_log("Failed to expire patient registration fees: " . mysqli_error($conn));
}
?>
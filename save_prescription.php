<?php
// save_prescription.php
include 'db.php'; // Your DB connection

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_POST['patient_id'];
    $doctor_id = $_POST['doctor_id'];
    $diagnosis = $_POST['diagnosis'];
    $advice = $_POST['advice'];
    $medicines = $_POST['medicines']; // This will be an array from JS

    // 1. Insert into main table
    $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_id, diagnosis, advice) VALUES (?, ?, ?, ?)");
    $stmt->execute([$patient_id, $doctor_id, $diagnosis, $advice]);
    $prescription_id = $conn->lastInsertId();

    // 2. Insert medicines
    $itemStmt = $conn->prepare("INSERT INTO prescription_items (prescription_id, medicine_name, strength, dosage, frequency, duration, qty) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    foreach ($medicines as $med) {
        $itemStmt->execute([
            $prescription_id, 
            $med['name'], 
            $med['strength'], 
            $med['dosage'], 
            $med['frequency'], 
            $med['duration'], 
            $med['qty']
        ]);
    }

    echo json_encode(['status' => 'success', 'id' => $prescription_id]);
}
?>
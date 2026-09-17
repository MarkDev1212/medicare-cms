<?php
require_once 'db.php'; // This file creates the $conn variable
$msg = "";
$msgClass = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = mysqli_real_escape_string($conn, trim($_POST['fullname']));
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email    = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone    = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $password = $_POST['password'];
    $confirm  = $_POST['confirm_password'];

    // 1. Basic Validation
    if ($password !== $confirm) {
        $msg = "Passwords do not match!";
        $msgClass = "alert-danger";
    } else {
        // 2. Check if username exists (Using MySQLi)
        $checkQuery = "SELECT id FROM users WHERE username = '$username'";
        $checkResult = mysqli_query($conn, $checkQuery);
        
        if (mysqli_num_rows($checkResult) > 0) {
            $msg = "Username already taken!";
            $msgClass = "alert-danger";
        } else {
            // 3. Hash Password
            $hash = password_hash($password, PASSWORD_DEFAULT);
            
            // 4. Insert User (Added 'phone' to the query as well)
            // Note: I used 'password' as the column name to match your previous errors. 
            // If your DB column is named 'password_hash', change it below.
            $sql = "INSERT INTO users (full_name, username, email, phone, password, role, status) 
                    VALUES (?, ?, ?, ?, 'Patient', 'Pending')";
            
            $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, username, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, 'Patient', 'Pending')");
            
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "sssss", $fullname, $username, $email, $phone, $hash);
                
                if (mysqli_stmt_execute($stmt)) {
                    $msg = "Registration successful! Your account is <strong>Pending Approval</strong>. Please visit the reception to pay your card fee and activate your account.";
                    $msgClass = "alert-success";
                    $success = true;
                } else {
                    $msg = "System error: " . mysqli_error($conn);
                    $msgClass = "alert-danger";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Registration | MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary-color: #0076fe; --dark-navy: #0f172a; }
        body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
        .navbar { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 0.7rem 0; }
        .navbar-brand { font-size: 1.4rem; color: var(--primary-color) !important; font-weight: 700; }
        .reg-card { border: none; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); overflow: hidden; }
        .reg-header { background: var(--primary-color); color: white; padding: 30px; text-align: center; }
        .btn-primary { background-color: var(--primary-color); border: none; padding: 12px; font-weight: 600; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.php"><i class="fa-solid fa-hospital-user me-1"></i><span>MediCare</span></a>
        <div class="ms-auto">
            <ul class="navbar-nav flex-row align-items-center">
                <li class="nav-item d-none d-sm-block"><a class="nav-link px-3" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link px-2 px-sm-3" href="login.php">Login</a></li>
                <li class="nav-item"><a class="btn btn-primary rounded-pill px-3 shadow-sm" href="register.php">Register</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card reg-card">
                <div class="reg-header">
                    <i class="fa-solid fa-user-plus fa-3x mb-3"></i>
                    <h3 class="fw-bold">Patient Registration</h3>
                    <p class="mb-0 opacity-75">Create your medical portal account</p>
                </div>
                <div class="card-body p-4 p-md-5">
                    
                    <?php if ($msg): ?>
                        <div class="alert <?= $msgClass ?> alert-dismissible fade show" role="alert">
                            <?= $msg ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (!isset($success)): ?>
                    <form action="register.php" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Full Name</label>
                            <input type="text" name="fullname" class="form-control" placeholder="Enter your full name" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small">Username</label>
                                <input type="text" name="username" class="form-control" placeholder="Create username" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small">Phone Number</label>
                                <input type="text" name="phone" class="form-control" placeholder="09..." required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Email Address</label>
                            <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold small">Password</label>
                                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                            </div>
                            <div class="col-md-6 mb-4">
                                <label class="form-label fw-semibold small">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                            </div>
                        </div>
                        
                        <div class="bg-light p-3 rounded mb-4 border-start border-4 border-warning">
                            <p class="small mb-0 text-dark">
                                <i class="fa-solid fa-circle-info me-2 text-warning"></i>
                                <strong>Note:</strong> Your account will be <strong>Locked</strong> initially. You must visit the reception to activate your account.
                            </p>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 rounded-pill shadow">Create Account</button>
                    </form>
                    <?php else: ?>
                        <div class="text-center">
                            <a href="login.php" class="btn btn-primary rounded-pill px-4">Go to Login</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
<?php
// 1. Session Management
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 2. Database Connection
require_once 'db.php'; 

$error_msg = '';

// Check if already logged in (redirect to prevent double login)
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Admin') header("Location: ../staffs/admin.php");
    elseif ($_SESSION['role'] === 'Doctor') header("Location: ../staffs/doctor.php");
    // ... add others as needed
}

// 3. Authentication & Authorization Process
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = $_POST['password'];

    // --- STEP A: MASTER ADMIN BYPASS (Override for first time use) ---
    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['user_id'] = 0; 
        $_SESSION['role'] = 'Admin'; 
        $_SESSION['fullname'] = 'System Administrator';
        $_SESSION['username'] = 'admin';
        header("Location: ../staffs/admin.php"); 
        exit;
    }

    // --- STEP B: AUTHENTICATION (Check Username & Password) ---
    $query = "SELECT * FROM users WHERE username = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        // Is Password Correct?
        if (password_verify($password, $user['password'])) {
            
            // --- STEP C: CHECK ACCOUNT STATUS (Active?) ---
            if ($user['status'] !== 'Active') {
                $error_msg = "<strong>Access Denied:</strong> Your account is currently <strong>" . $user['status'] . "</strong>. <br> Please visit the admin to activate.";
            } else {
                
                // --- STEP D: CREATE SESSION ---
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['role']     = $user['role'];
                $_SESSION['fullname'] = $user['full_name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['profile_pic'] = $user['profile_pic'];

                // --- STEP E: CHECK USER ROLE & REDIRECT ---
                $role = strtolower($user['role']);
                switch($role) {
                    case 'admin':          header("Location: ../staffs/admin.php"); break;
                    case 'doctor':         header("Location: ../staffs/doctor.php"); break;
                    case 'nurse':          header("Location: ../staffs/nurse.php"); break;
                    case 'receptionist':   header("Location: ../staffs/receptionist.php"); break;
                    case 'pharmacist':     header("Location: ../staffs/pharmacist.php"); break;
                    case 'lab technician': header("Location: ../staffs/lab_technician.php"); break;
                    case 'finance':        header("Location: ../staffs/finance.php"); break;
                    case 'patient':        header("Location: ../staffs/patient.php"); break;
                    default:               header("Location: index.php");
                }
                exit;
            }
        } else {
            // Error if password wrong
            $error_msg = "Invalid password. Please try again.";
        }
    } else {
        // Error if username wrong
        $error_msg = "Username not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Login | MediCare CMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #0f172a; --accent: #0284c7; }
        body { 
            background: linear-gradient(135deg, var(--primary) 0%, #1e293b 100%);
            height: 100vh; display: flex; align-items: center; justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-card {
            background: white; border: none; border-radius: 24px;
            width: 400px; padding: 40px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        .form-control { border-radius: 12px; padding: 12px; background: #f8fafc; }
        .form-control:focus { box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.1); border-color: var(--accent); }
        .btn-primary { 
            background: var(--accent); border: none; padding: 14px; border-radius: 12px;
            font-weight: 700; transition: 0.3s;
        }
        .btn-primary:hover { background: #0369a1; transform: translateY(-2px); }
        .brand-icon { width: 60px; height: 60px; background: #e0f2fe; color: var(--accent); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; font-size: 24px; }
    </style>
</head>
<body>

    <div class="login-card">
        <!-- Brand Header -->
        <div class="text-center mb-4">
            <div class="brand-icon shadow-sm"><i class="fa-solid fa-staff-snake"></i></div>
            <h3 class="fw-bold text-dark">MediCare CMS</h3>
            <p class="text-muted small">Centralized Management & Clinic Control</p>
        </div>

        <!-- Validation Error Display -->
        <?php if($error_msg): ?>
            <div class="alert alert-danger border-0 small text-center animate__animated animate__shakeX">
                <i class="fa fa-circle-exclamation me-2"></i><?= $error_msg ?>
            </div>
        <?php endif; ?>

        <!-- Authentication Form -->
        <form method="POST" action="login.php">
            <div class="mb-3">
                <label class="small fw-bold text-muted mb-1">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa fa-user-circle"></i></span>
                    <input type="text" name="username" class="form-control border-start-0" placeholder="Username" required>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="small fw-bold text-muted mb-1">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa fa-lock"></i></span>
                    <input type="password" name="password" class="form-control border-start-0" placeholder="••••••••" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 shadow-sm">
                Sign In to Workstation
            </button>
        </form>

        <div class="mt-4 pt-3 border-top text-center">
            <a href="index.php" class="text-decoration-none text-muted small hover-primary">
                <i class="fa fa-arrow-left me-1"></i> back
            </a>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
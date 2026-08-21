<?php
session_start();
// Check if user is logged in to adjust dashboard link
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
$dashboardLink = "../main/login.php";

if ($isLoggedIn) {
    if (isset($_SESSION['admin_logged_in'])) {
        $dashboardLink = "../admin/admin-users.php";
    } else {
        $role = strtolower($_SESSION['role'] ?? '');
        $dashboardLink = "../" . ($role == 'patient' ? 'patiant' : $role) . "/" . $role . "-dashboard.php";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy | MediCare Specialized Hospital</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0076fe;
            --dark-navy: #0f172a;
            --light-bg: #f8fafc;
        }
        body { font-family: 'Segoe UI', sans-serif; background-color: var(--light-bg); color: #334155; }

        /* Navbar Logic (Persistent side-by-side) */
        .navbar { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 0.7rem 0; }
        .navbar-brand { font-size: 1.4rem; color: var(--primary-color) !important; font-weight: 700; }
        .nav-link { font-weight: 600; color: var(--dark-navy) !important; font-size: 0.9rem; }
        
        @media (max-width: 576px) {
            .navbar-brand span { display: none; }
            .nav-link { padding: 0.5rem 0.3rem !important; font-size: 0.75rem; }
            .btn-header { padding: 0.3rem 0.6rem !important; font-size: 0.7rem !important; }
        }

        .policy-container { background: white; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 40px; }
        .section-title { color: var(--primary-color); font-weight: 700; margin-bottom: 20px; border-left: 5px solid var(--primary-color); padding-left: 15px; }
        
        footer { background: var(--dark-navy); color: #94a3b8; padding: 40px 0; margin-top: 50px; }
        footer a { color: #cbd5e1; text-decoration: none; font-size: 0.85rem; }
    </style>
</head>
<body>

<!-- Navigation (Relative Paths to Main Folder) -->
<nav class="navbar navbar-expand sticky-top">
    <div class="container">
        <a class="navbar-brand" href="../main/index.php">
            <i class="fa-solid fa-hospital-user me-1"></i><span>MediCare</span>
        </a>
        <div class="ms-auto">
            <ul class="navbar-nav flex-row align-items-center">
                <li class="nav-item d-none d-md-block"><a class="nav-link px-3" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link px-2 px-sm-3" href="features.php">Services</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary btn-header rounded-pill px-3 mx-1" href="register.php">Join</a></li>
                <li class="nav-item"><a class="btn btn-primary btn-header rounded-pill px-3 shadow-sm" href="<?= $dashboardLink ?>"><?= $isLoggedIn ? 'Dashboard' : 'Login' ?></a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="policy-container">
                <div class="text-center mb-5">
                    <i class="fa-solid fa-user-shield fa-4x text-primary mb-3"></i>
                    <h1 class="fw-bold">Privacy Policy</h1>
                    <p class="text-muted">Last Updated: July 2024</p>
                </div>

                <div class="mb-5">
                    <h4 class="section-title">1. Information We Collect</h4>
                    <p>MediCare Specialized Hospital collects various types of information to provide better medical care:</p>
                    <ul>
                        <li><strong>Personal Identity:</strong> Full name, date of birth, gender, and government-issued ID.</li>
                        <li><strong>Contact Information:</strong> Phone numbers, email addresses, and emergency contact details.</li>
                        <li><strong>Health Records (EHR):</strong> Medical history, allergy profiles, lab results, and diagnostic images.</li>
                        <li><strong>Financial Data:</strong> Billing information and insurance provider details.</li>
                    </ul>
                </div>

                <div class="mb-5">
                    <h4 class="section-title">2. How We Use Your Data</h4>
                    <p>Your information is used strictly for clinical and administrative purposes:</p>
                    <ul>
                        <li>To provide accurate clinical consultation and surgical treatment.</li>
                        <li>To synchronize digital prescriptions with our in-house pharmacy.</li>
                        <li>To process laboratory diagnostics and deliver results to your portal.</li>
                        <li>To improve hospital resource management and staff scheduling.</li>
                    </ul>
                </div>

                <div class="mb-5">
                    <h4 class="section-title">3. Data Security & Encryption</h4>
                    <p>We implement rigorous security standards to protect patient confidentiality:</p>
                    <p>All health records are stored in an encrypted MySQL database. Access is strictly controlled via <strong>Role-Based Access Control (RBAC)</strong>, ensuring that only your assigned doctor or authorized nurse can view your medical history.</p>
                </div>

                <div class="mb-5">
                    <h4 class="section-title">4. Third-Party Sharing</h4>
                    <p>We do not sell your data. We only share clinical information with:</p>
                    <ul>
                        <li>Authorized external laboratories if specialized testing is required.</li>
                        <li>Insurance companies for medical claim processing.</li>
                        <li>Legal authorities when required by the healthcare laws of Ethiopia.</li>
                    </ul>
                </div>

                <div class="bg-light p-4 rounded-4 border-start border-4 border-primary">
                    <h5 class="fw-bold mb-2">Patient Consent</h5>
                    <p class="small mb-0">By using the MediCare CMS portal, you consent to the collection and processing of your medical data as outlined in this policy. You have the right to request a digital copy of your records or update your contact information through the patient dashboard at any time.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer>
    <div class="container text-center">
        <h6 class="text-white fw-bold mb-3">MediCare Specialized Hospital</h6>
        <div class="d-flex justify-content-center gap-3 mb-4">
            <a href="index.php">Home</a>
            <a href="features.php">Services</a>
            <a href="security-standards.php">Security</a>
            <a href="system-status.php">Status</a>
        </div>
        <p class="small text-muted mb-0">&copy; <?= date('Y') ?> MediCare CMS. Protecting Patient Confidentiality.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
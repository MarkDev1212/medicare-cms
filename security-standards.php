<?php
session_start();
// Authentication-aware navigation logic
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
    <title>Security Standards | MediCare Specialized Hospital</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0076fe;
            --dark-navy: #0f172a;
            --security-gold: #f39c12;
            --light-bg: #f8fafc;
        }
        body { font-family: 'Segoe UI', sans-serif; background-color: white; color: #334155; }

        /* Permanent Header Side-by-Side */
        .navbar { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 0.7rem 0; }
        .navbar-brand { font-size: 1.4rem; color: var(--primary-color) !important; font-weight: 700; }
        .nav-link { font-weight: 600; color: var(--dark-navy) !important; font-size: 0.9rem; }
        
        @media (max-width: 576px) {
            .navbar-brand span { display: none; }
            .nav-link { padding: 0.5rem 0.3rem !important; font-size: 0.75rem; }
            .btn-header { padding: 0.3rem 0.6rem !important; font-size: 0.7rem !important; }
        }

        .security-hero {
            background-color: var(--dark-navy);
            color: white;
            padding: 60px 0;
            text-align: center;
        }
        
        .security-card {
            border: none;
            border-radius: 15px;
            background: var(--light-bg);
            padding: 30px;
            height: 100%;
            transition: 0.3s;
        }
        .security-card:hover {
            transform: scale(1.02);
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        .security-icon {
            font-size: 2.5rem;
            color: var(--security-gold);
            margin-bottom: 20px;
        }

        footer { background: var(--dark-navy); color: #94a3b8; padding: 40px 0; }
        footer a { color: #cbd5e1; text-decoration: none; font-size: 0.85rem; }
    </style>
</head>
<body>

<!-- Navigation -->
<nav class="navbar navbar-expand sticky-top">
    <div class="container">
        <a class="navbar-brand" href="../main/index.php">
            <i class="fa-solid fa-hospital-user me-1"></i><span>MediCare</span>
        </a>
        <div class="ms-auto">
            <ul class="navbar-nav flex-row align-items-center">
                <li class="nav-item d-none d-md-block"><a class="nav-link px-3" href="../main/index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link px-2 px-sm-3" href="../main/features.php">Services</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary btn-header rounded-pill px-3 mx-1" href="../main/register.php">Join</a></li>
                <li class="nav-item"><a class="btn btn-primary btn-header rounded-pill px-3 shadow-sm" href="<?= $dashboardLink ?>"><?= $isLoggedIn ? 'Dashboard' : 'Login' ?></a></li>
            </ul>
        </div>
    </div>
</nav>

<!-- Security Hero -->
<header class="security-hero">
    <div class="container">
        <i class="fa-solid fa-user-lock fa-4x text-primary mb-4"></i>
        <h1 class="display-5 fw-bold">Our Security Standards</h1>
        <p class="lead opacity-75">MediCare Specialized Hospital employs enterprise-grade security to ensure clinical integrity and patient privacy.</p>
    </div>
</header>

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Standard 1 -->
            <div class="col-md-4">
                <div class="security-card">
                    <div class="security-icon"><i class="fa-solid fa-key"></i></div>
                    <h5 class="fw-bold">Role-Based Access Control</h5>
                    <p class="small">We use strict RBAC policies. Pharmacists cannot see surgical notes, and doctors cannot access detailed financial payroll, ensuring total data compartmentalization.</p>
                </div>
            </div>
            <!-- Standard 2 -->
            <div class="col-md-4">
                <div class="security-card">
                    <div class="security-icon"><i class="fa-solid fa-vault"></i></div>
                    <h5 class="fw-bold">Encrypted Storage</h5>
                    <p class="small">All medical records and passwords are encrypted using the <strong>BCRYPT</strong> algorithm and stored in a protected MySQL environment behind a clinical firewall.</p>
                </div>
            </div>
            <!-- Standard 3 -->
            <div class="col-md-4">
                <div class="security-card">
                    <div class="security-icon"><i class="fa-solid fa-clipboard-check"></i></div>
                    <h5 class="fw-bold">System Audit Logs</h5>
                    <p class="small">Every login, clinical update, and diagnostic result entry is logged with a timestamp and IP address to prevent unauthorized internal data manipulation.</p>
                </div>
            </div>
            <!-- Standard 4 -->
            <div class="col-md-4">
                <div class="security-card">
                    <div class="security-icon"><i class="fa-solid fa-shield-virus"></i></div>
                    <h5 class="fw-bold">Endpoint Security</h5>
                    <p class="small">Terminal access at the hospital is restricted to authorized workstations in Wing A and Wing B, preventing session hijacking from outside networks.</p>
                </div>
            </div>
            <!-- Standard 5 -->
            <div class="col-md-4">
                <div class="security-card">
                    <div class="security-icon"><i class="fa-solid fa-database"></i></div>
                    <h5 class="fw-bold">Automated Backups</h5>
                    <p class="small">Our database generates hourly snapshots to ensure zero data loss during unforeseen power outages or system maintenance cycles.</p>
                </div>
            </div>
            <!-- Standard 6 -->
            <div class="col-md-4">
                <div class="security-card">
                    <div class="security-icon"><i class="fa-solid fa-eye-slash"></i></div>
                    <h5 class="fw-bold">Confidentiality Guarantee</h5>
                    <p class="small">Patient identity is masked in all general system reports. Full identity is only visible during active clinical treatment by the attending physician.</p>
                </div>
            </div>
        </div>

        <div class="mt-5 p-4 bg-light rounded-4 text-center">
            <h5 class="fw-bold"><i class="fa-solid fa-circle-info text-primary me-2"></i>Information Security Officer</h5>
            <p class="mb-0 small">For any security concerns or vulnerability disclosures, please contact our IT Compliance office at <strong>security@medicare.org</strong></p>
        </div>
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container text-center">
        <h6 class="text-white fw-bold mb-3">MediCare CMS Security Office</h6>
        <div class="d-flex justify-content-center gap-3 mb-4">
            <a href="index.php">Home</a>
            <a href="features.php">Our Tech</a>
            <a href="privacy-policy.php">Privacy</a>
            <a href="system-status.php">System Status</a>
        </div>
        <p class="small text-muted mb-0">&copy; <?= date('Y') ?> MediCare Specialized Hospital. Certified Secure System.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
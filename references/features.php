<?php
session_start();
// Check if user is already logged in for the dashboard button
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
$dashboardLink = "login.php";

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
    <title>System Features | MediCare Specialized Hospital</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0076fe;
            --secondary-color: #10b981;
            --dark-navy: #0f172a;
            --light-bg: #f8fafc;
        }
        body { font-family: 'Segoe UI', sans-serif; background-color: white; color: #334155; }

        /* Navbar Styling (Non-collapsing) */
        .navbar { background: white; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 0.7rem 0; }
        .navbar-brand { font-size: 1.4rem; color: var(--primary-color) !important; font-weight: 700; }
        .nav-link { font-weight: 600; color: var(--dark-navy) !important; font-size: 0.9rem; }
        
        @media (max-width: 576px) {
            .navbar-brand span { display: none; }
            .nav-link { padding: 0.5rem 0.3rem !important; font-size: 0.75rem; }
            .btn-header { padding: 0.3rem 0.6rem !important; font-size: 0.7rem !important; }
        }

        /* Hero Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--dark-navy) 0%, var(--primary-color) 100%);
            padding: 80px 0;
            color: white;
            text-align: center;
        }

        /* Feature Section Styling */
        .feature-box {
            padding: 40px;
            border-radius: 20px;
            background: var(--light-bg);
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            height: 100%;
        }
        .feature-box:hover {
            background: white;
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            border-color: var(--primary-color);
        }
        .feature-icon {
            width: 60px; height: 60px;
            background: white;
            color: var(--primary-color);
            display: flex; align-items: center; justify-content: center;
            border-radius: 15px;
            font-size: 1.5rem;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }

        .highlight-text { color: var(--secondary-color); font-weight: 700; }

        footer { background: var(--dark-navy); color: #94a3b8; padding: 60px 0 30px; }
        footer a { color: #cbd5e1; text-decoration: none; font-size: 0.9rem; }
        footer a:hover { color: var(--primary-color); }
        .social-link {
            width: 38px; height: 38px; background: rgba(255, 255, 255, 0.08);
            display: flex; align-items: center; justify-content: center;
            border-radius: 50%; color: white !important; font-size: 1.1rem; transition: 0.3s;
        }
        .social-link:hover { background: var(--primary-color); transform: translateY(-5px); }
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
                <li class="nav-item"><a class="nav-link px-2 px-sm-3 active text-primary" href="features.php">Services</a></li>
                <li class="nav-item"><a class="btn btn-outline-primary btn-header rounded-pill px-3 mx-1" href="../main/login.php">login</a></li>
                <!-- <li class="nav-item"><a class="btn btn-primary btn-header rounded-pill px-3 shadow-sm" href="<?= $dashboardLink ?>"><?= $isLoggedIn ? 'Dashboard' : 'Login' ?></a></li> -->
            </ul>
        </div>
    </div>
</nav>

<!-- Page Header -->
<header class="page-header">
    <div class="container">
        <h1 class="display-5 fw-bold mb-3">System Capabilities</h1>
        <p class="lead opacity-75">Explore the advanced digital infrastructure powering MediCare Specialized Hospital.</p>
    </div>
</header>

<!-- Detailed Modules Section -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <!-- Module 1 -->
            <div class="col-lg-4 col-md-6">
                <div class="feature-box">
                    <div class="feature-icon"><i class="fa-solid fa-address-card"></i></div>
                    <h5 class="fw-bold">Electronic Health Records (EHR)</h5>
                    <p class="small">A centralized, encrypted database storing patient medical history, allergy profiles, and surgical records accessible by authorized doctors 24/7.</p>
                    <ul class="small list-unstyled">
                        <li><i class="fa-solid fa-check text-success me-2"></i>Real-time updates</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i>HIPAA Compliant Security</li>
                    </ul>
                </div>
            </div>
            <!-- Module 2 -->
            <div class="col-lg-4 col-md-6">
                <div class="feature-box">
                    <div class="feature-icon"><i class="fa-solid fa-vial-circle-check"></i></div>
                    <h5 class="fw-bold">Laboratory Information System</h5>
                    <p class="small">Integrated diagnostic workflow from sample collection to digital result verification. Patients receive SMS alerts when results are ready.</p>
                    <ul class="small list-unstyled">
                        <li><i class="fa-solid fa-check text-success me-2"></i>Automated Pathology</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i>Digital X-Ray Imaging</li>
                    </ul>
                </div>
            </div>
            <!-- Module 3 -->
            <div class="col-lg-4 col-md-6">
                <div class="feature-box">
                    <div class="feature-icon"><i class="fa-solid fa-pills"></i></div>
                    <h5 class="fw-bold">Pharmacy & Inventory Control</h5>
                    <p class="small">Real-time tracking of medicine stock levels and expiration dates. Doctors issue E-Prescriptions directly to the pharmacist's terminal.</p>
                    <ul class="small list-unstyled">
                        <li><i class="fa-solid fa-check text-success me-2"></i>Automated Re-ordering</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i>Prescription History</li>
                    </ul>
                </div>
            </div>
            <!-- Module 4 -->
            <div class="col-lg-4 col-md-6">
                <div class="feature-box">
                    <div class="feature-icon"><i class="fa-solid fa-money-bill-transfer"></i></div>
                    <h5 class="fw-bold">Financial & Billing Management</h5>
                    <p class="small">Streamlined invoicing for outpatient and inpatient services. Support for multiple insurance providers and mobile payment integrations.</p>
                    <ul class="small list-unstyled">
                        <li><i class="fa-solid fa-check text-success me-2"></i>Itemized Digital Billing</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i>Insurance Verification</li>
                    </ul>
                </div>
            </div>
            <!-- Module 5 -->
            <div class="col-lg-4 col-md-6">
                <div class="feature-box">
                    <div class="feature-icon"><i class="fa-solid fa-user-nurse"></i></div>
                    <h5 class="fw-bold">Nurse Care & Ward Monitoring</h5>
                    <p class="small">A dedicated interface for nursing staff to manage vitals, medication schedules, and patient bed assignments in real-time.</p>
                    <ul class="small list-unstyled">
                        <li><i class="fa-solid fa-check text-success me-2"></i>Vitals Charting</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i>Shift Handover Logs</li>
                    </ul>
                </div>
            </div>
            <!-- Module 6 -->
            <div class="col-lg-4 col-md-6">
                <div class="feature-box">
                    <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <h5 class="fw-bold">Admin Control & Security</h5>
                    <p class="small">Super-admin tools for staff provisioning, system audit logs, and encrypted database backups to ensure maximum uptime.</p>
                    <ul class="small list-unstyled">
                        <li><i class="fa-solid fa-check text-success me-2"></i>Role-Based Access (RBAC)</li>
                        <li><i class="fa-solid fa-check text-success me-2"></i>Database Snapshots</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action -->
<section class="py-5 bg-light">
    <div class="container text-center">
        <h2 class="fw-bold mb-4">Ready to experience the future of care?</h2>
        <p class="mb-4">Register as a patient today or contact our administration for partnership inquiries.</p>
        <!-- <a href="register.php" class="btn btn-primary btn-lg rounded-pill px-5">Join MediCare Now</a> -->
    </div>
</section>

<!-- Footer -->
<footer>
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h5 class="text-white fw-bold mb-4">MediCare CMS</h5>
                <p class="small pe-lg-5">Our technology is built to save time, reduce medical errors, and provide a higher standard of healthcare for everyone.</p>
                <div class="d-flex gap-2 mt-4">
                    <a href="https://facebook.com" class="social-link"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="https://linkdin.com" class="social-link"><i class="fa-brands fa-linkedin-in"></i></a>
                    <a href="https://instagram.com" class="social-link"><i class="fa-brands fa-instagram"></i></a>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-4 col-6 mb-4">
                <h6 class="text-white fw-bold mb-3 text-uppercase small">Information</h6>
                <ul class="list-unstyled">
                    <li><a href="privacy-policy.php">Privacy Policy</a></li>
                    <li><a href="security-standards.php">Security Standards</a></li>
                </ul>
            </div>
            <div class="col-lg-3 col-md-4 mb-4">
                <h6 class="text-white fw-bold mb-3 text-uppercase small">Hospital Contact</h6>
                <p class="small mb-1"><i class="fa-solid fa-phone me-2 text-primary"></i>+251 943284967</p>
                <p class="small"><i class="fa-solid fa-envelope me-2"></i>support@medicare.org</p>
            </div>
        </div>
        <hr class="mt-4 mb-4 border-secondary opacity-25">
        <div class="text-center text-muted small">
            &copy; <?= date('Y') ?> MediCare Specialized Hospital. Official System Features.
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
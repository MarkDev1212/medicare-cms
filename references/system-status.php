<?php
session_start();
// Navigation logic based on authentication state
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
    <title>System Status | MediCare Specialized Hospital</title>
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
            --status-green: #2ecc71;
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

        /* Status Pulse Animation */
        .status-pulse {
            width: 12px; height: 12px;
            background-color: var(--status-green);
            border-radius: 50%;
            display: inline-block;
            margin-right: 10px;
            box-shadow: 0 0 0 rgba(46, 204, 113, 0.4);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(46, 204, 113, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(46, 204, 113, 0); }
            100% { box-shadow: 0 0 0 0 rgba(46, 204, 113, 0); }
        }

        .status-header {
            background: white; border-radius: 20px; padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05); text-align: center;
        }
        
        .service-card {
            background: white; border: none; border-radius: 15px; padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03); transition: 0.3s;
        }
        .service-card:hover { transform: translateY(-5px); }

        footer { background: var(--dark-navy); color: #94a3b8; padding: 40px 0; margin-top: 50px; }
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
                <li class="nav-item d-none d-sm-block"><a class="nav-link px-3" href="../main/index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link px-2 px-sm-3" href="features.php">Services</a></li>
                <!-- <li class="nav-item"><a class="btn btn-outline-primary btn-header rounded-pill px-3 mx-1" href="register.php">Join</a></li> -->
                <li class="nav-item"><a class="btn btn-primary btn-header rounded-pill px-3 shadow-sm" href="../main/login.php">login</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container py-5">
    <!-- Main Overall Status -->
    <div class="status-header mb-5">
        <h5 class="text-uppercase small fw-bold text-muted mb-3">Current System Health</h5>
        <h1 class="fw-bold mb-3"><span class="status-pulse"></span> All Systems Operational</h1>
        <p class="text-muted">MediCare CMS clinical modules and database clusters are performing at 99.9% efficiency.</p>
        <div class="mt-4">
            <span class="badge bg-light text-dark border px-3 py-2">Uptime: 1,442 Hours</span>
            <span class="badge bg-light text-dark border px-3 py-2 ms-2">Latency: 24ms</span>
        </div>
    </div>

    <!-- Service Specifics -->
    <div class="row g-4">
        <div class="col-md-4">
            <div class="service-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Patient EHR Database</h6>
                    <small class="text-muted">Clinical records sync</small>
                </div>
                <span class="text-success fw-bold small">Online</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="service-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Laboratory Interface</h6>
                    <small class="text-muted">Diagnostic results engine</small>
                </div>
                <span class="text-success fw-bold small">Online</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="service-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Pharmacy Inventory</h6>
                    <small class="text-muted">Prescription routing</small>
                </div>
                <span class="text-success fw-bold small">Online</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="service-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Staff Dashboard</h6>
                    <small class="text-muted">Role-based access portal</small>
                </div>
                <span class="text-success fw-bold small">Online</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="service-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">Billing & Finance API</h6>
                    <small class="text-muted">Payment gateways</small>
                </div>
                <span class="text-success fw-bold small">Online</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="service-card d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="fw-bold mb-0">SMS Alert System</h6>
                    <small class="text-muted">Appointment notifications</small>
                </div>
                <span class="text-success fw-bold small">Online</span>
            </div>
        </div>
    </div>

    <!-- Maintenance Log -->
    <div class="mt-5 card border-0 shadow-sm p-4 rounded-4">
        <h5 class="fw-bold border-bottom pb-3 mb-3"><i class="fa-solid fa-screwdriver-wrench me-2 text-primary"></i>Recent Maintenance Logs</h5>
        <div class="table-responsive">
            <table class="table table-sm table-borderless align-middle mb-0">
                <tbody>
                    <tr class="border-bottom">
                        <td class="py-3"><span class="badge bg-info text-dark">Completed</span></td>
                        <td><small class="fw-bold">Database Optimization</small></td>
                        <td class="text-muted small">July 15, 2024</td>
                        <td class="text-end small text-muted">22 mins duration</td>
                    </tr>
                    <tr>
                        <td class="py-3"><span class="badge bg-info text-dark">Completed</span></td>
                        <td><small class="fw-bold">Laboratory API Security Patch</small></td>
                        <td class="text-muted small">July 02, 2024</td>
                        <td class="text-end small text-muted">14 mins duration</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Footer -->
<footer>
    <div class="container text-center">
        <h6 class="text-white fw-bold mb-3">MediCare System Operations Center</h6>
        <div class="d-flex justify-content-center gap-3 mb-4">
            <a href="../main/index.php">Home</a>
            <a href="privacy-policy.php">Privacy</a>
            <a href="security-standards.php">Security</a>
        </div>
        <p class="small text-muted mb-0">&copy; <?= date('Y') ?> MediCare Specialized Hospital. 24/7 Monitoring active.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
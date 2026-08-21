<?php
session_start();
// Preserved Logic
$isLoggedIn = isset($_SESSION['user_id']) || isset($_SESSION['admin_logged_in']);
$dashboardLink = "login.php";

if ($isLoggedIn) {
    if (isset($_SESSION['admin_logged_in'])) {
        $dashboardLink = "../admin/admin-users.php";
    } else {
        $role = strtolower($_SESSION['role']);
        $dashboardLink = "../" . ($role == 'patient' ? 'patiant' : $role) . "/" . $role . "-dashboard.php";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MediCare CMS | Smart Healthcare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #0076fe;
            --secondary: #10b981;
            --dark: #0f172a;
        }
        body { font-family: 'Inter', 'Segoe UI', sans-serif; overflow-x: hidden; }

        /* Navbar Enhancements */
        .navbar { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); box-shadow: 0 2px 15px rgba(0,0,0,0.05); }
        .nav-link { font-weight: 600; color: var(--dark) !important; position: relative; }
        .nav-link::after { content: ''; width: 0; height: 2px; background: var(--primary); position: absolute; bottom: 0; left: 0; transition: 0.3s; }
        .nav-link:hover::after { width: 100%; }

        /* Animated Hero */
        .hero-section {
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.85) 0%, rgba(0, 118, 254, 0.3) 100%), 
                        url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1400&q=80');
            background-size: cover; background-attachment: fixed;
            height: 90vh; display: flex; align-items: center; color: white;
        }
        .hero-title { font-weight: 800; font-size: 3.5rem; letter-spacing: -1px; }

        /* Floating Stat Cards */
        .impact-bar { margin-top: -80px; position: relative; z-index: 5; }
        .stat-card {
            background: white; border: none; border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 2rem;
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .stat-card:hover { transform: translateY(-15px); }
        .stat-card i { font-size: 2.5rem; color: var(--primary); margin-bottom: 1rem; }

        /* Ecosystem Section */
        .eco-item { 
            padding: 1.5rem; border-radius: 15px; background: #fff; border: 1px solid #f1f5f9; 
            transition: 0.3s; cursor: pointer;
        }
        .eco-item:hover { background: var(--primary); color: white !important; }
        .eco-item:hover p { color: rgba(255,255,255,0.8) !important; }

        /* Section Transitions */
        .reveal { opacity: 0; transform: translateY(30px); transition: 0.8s ease-out; }
        .reveal.active { opacity: 1; transform: translateY(0); }

        footer { background: var(--dark); color: #94a3b8; padding: 60px 0 30px; }
        .social-link {
            width: 40px; height: 40px; background: #1e293b; border-radius: 50%;
            display: inline-flex; align-items: center; justify-content: center;
            transition: 0.3s; margin-right: 8px; color: white; text-decoration: none;
        }
        .social-link:hover { background: var(--primary); transform: rotate(360deg); }

        .pulse-btn {
            animation: pulse-shadow 2s infinite;
        }
        @keyframes pulse-shadow {
            0% { box-shadow: 0 0 0 0 rgba(0, 118, 254, 0.4); }
            70% { box-shadow: 0 0 0 15px rgba(0, 118, 254, 0); }
            100% { box-shadow: 0 0 0 0 rgba(0, 118, 254, 0); }
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php" style="color: var(--primary);">
            <i class="fa-solid fa-staff-snake me-2"></i>MediCare
        </a>
        
        <div class="ms-auto d-flex align-items-center">
            <ul class="navbar-nav flex-row align-items-center gap-2">
                <li class="nav-item d-none d-md-block"><a class="nav-link px-3" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link px-3" href="features.php">features</a></li>
                <!-- <li class="nav-item">
                    <a class="btn btn-outline-primary rounded-pill px-3" href="register.php">Sign Up</a> -->
                </li>
                <li class="nav-item">
                    <!-- Preserved Dynamic Logic - Always labeled "Login" -->
                    <a class="btn btn-primary rounded-pill px-4 pulse-btn" href="login.php">
                        <i class="fa-solid fa-lock-open me-2"></i>Login
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<header class="hero-section">
    <div class="container text-center reveal">
        <span class="badge bg-success mb-3 rounded-pill px-3 py-2">EHR Compliance Level 4.0</span>
        <h1 class="hero-title mb-4">Clinic Intelligence <br><span style="color: var(--secondary);">Redefined.</span></h1>
        <p class="lead mb-5 opacity-75">Connect doctors, patients, lab technicians, and pharmacies into one unified digital pulse.</p>
        
    </div>
</header>

<!-- Floating Stats Section -->
<section class="container impact-bar">
    <div class="row g-4 justify-content-center">
        <div class="col-md-3 reveal">
            <div class="stat-card text-center">
                <i class="fa-solid fa-microscope"></i>
                <h4 class="fw-bold">Fast Results</h4>
                <p class="small text-muted">Digital lab reports instantly sent to your dashboard.</p>
            </div>
        </div>
        <div class="col-md-3 reveal" style="transition-delay: 0.2s;">
            <div class="stat-card text-center">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <h4 class="fw-bold">Paperbased Billing</h4>
                <p class="small text-muted">Direct Telebirr and mobile bank for payments.</p>
            </div>
        </div>
        <div class="col-md-3 reveal" style="transition-delay: 0.4s;">
            <div class="stat-card text-center">
                <i class="fa-solid fa-hand-holding-medical"></i>
                <h4 class="fw-bold">8 Specialist Roles</h4>
                <p class="small text-muted">Unique permissions for each users.</p>
            </div>
        </div>
    </div>
</section>

<!-- Integrated Ecosystem (Interactive) -->
<section id="services" class="py-5 mt-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-5 reveal">
                <h2 class="display-6 fw-bold mb-4">A Hospital in One <br><span class="text-primary">Ecosystem</span></h2>
                <p class="text-muted">No more disconnected workflows. Every clinical action feeds into a secure patient medical folder automatically.</p>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fa-solid fa-circle-check text-success me-2"></i> Real-time staff notifications</li>
                    <li class="mb-2"><i class="fa-solid fa-circle-check text-success me-2"></i> AI-driven pharmacy stock alerts</li>
                    <li><i class="fa-solid fa-circle-check text-success me-2"></i> AES-256 data encryption</li>
                </ul>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    <div class="col-6 reveal" style="transition-delay: 0.1s;">
                        <div class="eco-item"><i class="fa-solid fa-user-doctor mb-2"></i><h6>Specialists</h6><p class="small text-muted m-0">Write prescriptions & track history.</p></div>
                    </div>
                    <div class="col-6 reveal" style="transition-delay: 0.2s;">
                        <div class="eco-item"><i class="fa-solid fa-pills mb-2"></i><h6>Pharma Hub</h6><p class="small text-muted m-0">Live stock tracking & distribution.</p></div>
                    </div>
                    <div class="col-6 reveal" style="transition-delay: 0.3s;">
                        <div class="eco-item"><i class="fa-solid fa-money-check-dollar mb-2"></i><h6>Billing Center</h6><p class="small text-muted m-0">Instant e-invoice & auditing.</p></div>
                    </div>
                    <div class="col-6 reveal" style="transition-delay: 0.4s;">
                        <div class="eco-item"><i class="fa-solid fa-flask mb-2"></i><h6>Diagnostic Lab</h6><p class="small text-muted m-0">Digital result sync across pods.</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer>
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4">
                <h4 class="text-white fw-bold mb-4">MediCare <span class="text-primary">CMS</span></h4>
                <p class="small text-white-50">Leading the Ethiopian medical transition into the digital era with cutting-edge local technologies.</p>
                <div class="socials">
                    <a href="https://facebook.co" class="social-link"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://linkdin.com" class="social-link"><i class="fab fa-linkedin-in"></i></a>
                    <a href="https://whatsapp.com" class="social-link"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <h6 class="text-white small fw-bold mb-3">INFRASTRUCTURE</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="privacy-policy.php">System Privacy</a></li>
                    <li class="mb-2"><a href="security-standards.php">Encryption Data</a></li>
                    <li><a href="system-status.php">Cloud Server Health</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-4">
                <h6 class="text-white small fw-bold mb-3">SUPPORT</h6>
                <p class="small mb-1"><i class="fa fa-headset me-2 text-primary"></i> Addis Ababa: +251 911 00 00</p>
                <p class="small"><i class="fa fa-envelope me-2 text-primary"></i> tech@medicare-et.com</p>
            </div>
        </div>
        <div class="text-center mt-5 pt-3 border-top border-secondary">
            <p class="small mb-0 text-muted">&copy; <?= date('Y') ?> MediCare Smart Health System. quality Version </p>
        </div>
    </div>
</footer>

<script>
    // Smooth Reveal Animation on Scroll
    window.addEventListener('scroll', reveal);
    function reveal() {
        let reveals = document.querySelectorAll(".reveal");
        for (let i = 0; i < reveals.length; i++) {
            let windowHeight = window.innerHeight;
            let elementTop = reveals[i].getBoundingClientRect().top;
            let elementVisible = 120;
            if (elementTop < windowHeight - elementVisible) {
                reveals[i].classList.add("active");
            }
        }
    }
    window.onload = reveal;
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
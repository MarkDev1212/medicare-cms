<?php
require_once 'db.php'; 
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// 1. SECURITY & ROLE ACCESS
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'Finance') {
    header("Location: login.php"); exit;
}

$user_id = $_SESSION['user_id'];
$view = $_GET['view'] ?? 'dashboard';

$status_check = mysqli_query($conn, "SELECT status, full_name, profile_pic FROM users WHERE id = '$user_id'");
$me = mysqli_fetch_assoc($status_check);
if ($me['status'] !== 'Active') { session_destroy(); header("Location: login.php?error=inactive"); exit; }

// ==========================================
// 2. LOGIC: FINANCE ACTIONS
// ==========================================

// --- UNIFIED BILL PAYMENT (FINANCIAL & PHARMACY SYNC) ---
if (isset($_POST['action']) && ($_POST['action'] === 'pay_bill' || $_POST['action'] === 'pay_lab_bill')) {
    $bid = (int)$_POST['bill_id']; // This is the ID used for the receipt
    $redirect = ($_POST['action'] === 'pay_lab_bill') ? 'lab_fees' : 'billing';
    
    // 1. Fetch Bill details to see if it's linked to a prescription
    $bill_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT reference_id, bill_type FROM billing WHERE id = '$bid'"));
    $rid = $bill_info['reference_id'];

    // 2. Update the Billing record to Paid
    mysqli_query($conn, "UPDATE billing SET payment_status = 'Paid' WHERE id = '$bid'");

    // 3. CRITICAL SYNC: If this is a Pharmacy/Medical bill, update the prescription status
    if ($rid && ($bill_info['bill_type'] === 'Pharmacy' || $bill_info['bill_type'] === 'Medical')) {
        mysqli_query($conn, "UPDATE prescriptions SET status = 'Paid' WHERE id = '$rid'");
    }

    // 4. REDIRECT: Added &print_id=$bid to allow the receipt to print
    header("Location: finance.php?view=$redirect&msg=paid&print_id=$bid");
    exit;
}

// --- ACTIVATE PATIENT & COLLECT REGISTRATION FEE ---
if (isset($_POST['action']) && $_POST['action'] === 'activate_patient') {
    $pid = (int)$_POST['pid'];
    $amount = (float)$_POST['amount'];
    if ($amount <= 0) { header("Location: finance.php?view=registrations&msg=error_amount"); exit; }
    mysqli_query($conn, "UPDATE users SET status = 'Active' WHERE id = '$pid'");
    mysqli_query($conn, "INSERT INTO billing (patient_id, amount, bill_type, payment_status) VALUES ('$pid', '$amount', 'Registration', 'Paid')");
    $new_bill_id = mysqli_insert_id($conn); 
    header("Location: finance.php?view=registrations&msg=activated&print_id=$new_bill_id"); 
    exit;
}

// --- APPROVE LAB TEST PAYMENT ---
if (isset($_POST['action']) && $_POST['action'] === 'approve_lab_payment') {
    $request_id = (int)$_POST['request_id'];
    mysqli_query($conn, "UPDATE lab_requests SET status = 'Paid' WHERE id = '$request_id'");
    header("Location: finance.php?view=lab_fees&msg=paid");
    exit;
}

// ==========================================
// 3. DATA FETCHING (PRESERVED)
// ==========================================
$pendingPatients = mysqli_query($conn, "SELECT * FROM users WHERE role = 'Patient' AND status = 'Pending' ORDER BY id DESC");
$unpaidBills = mysqli_query($conn, "SELECT b.*, u.full_name FROM billing b JOIN users u ON b.patient_id = u.id WHERE b.payment_status = 'Unpaid' AND b.bill_type IN ('Pharmacy', 'Medical') ORDER BY b.created_at DESC");
$labBills = mysqli_query($conn, "SELECT b.*, u.full_name, u.username FROM billing b JOIN users u ON b.patient_id = u.id WHERE b.bill_type = 'Laboratory' AND b.payment_status = 'Unpaid' ORDER BY b.created_at DESC");

$count_pending_activation = ($pendingPatients) ? mysqli_num_rows($pendingPatients) : 0;
$count_unpaid_bills = ($unpaidBills) ? mysqli_num_rows($unpaidBills) : 0;
$count_lab_payments = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM lab_requests WHERE status = 'Pending Payment'"));

$rev_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM billing WHERE payment_status = 'Paid'"));
$reg_rev = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM billing WHERE payment_status = 'Paid' AND bill_type = 'Registration'"))['total'] ?? 0;
$med_rev = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(amount) as total FROM billing WHERE payment_status = 'Paid' AND bill_type != 'Registration'"))['total'] ?? 0;
$lab_rev = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(billed_amount) as total FROM lab_requests WHERE status = 'Paid'"))['total'] ?? 0;
$revenue = $reg_rev + $med_rev + $lab_rev;
$total_rev = $revenue;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Finance | MediCare CMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --navy: #0f172a; --money: #10b981; --light: #f8fafc; }
        body { background: var(--light); font-family: 'Segoe UI', sans-serif; display: flex; min-height: 100vh;}
        
        .sidebar { width: 280px; background: var(--navy); color: white; position: fixed; height: 100vh; }
        .sidebar-profile-box { padding: 40px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-img { width: 90px; height: 90px; border-radius: 50%; border: 3px solid var(--money); object-fit: cover; }
        .sidebar .nav-link { color: #94a3b8; padding: 12px 25px; margin: 5px 15px; border-radius: 12px; }
        .sidebar .nav-link.active { background: rgba(16, 185, 129, 0.1); color: white; border-left: 4px solid var(--money); }
        .sidebar { 
    width: 280px; 
    background: var(--navy); 
    color: white; 
    position: fixed; 
    height: 100vh; 
    /* --- Add these lines --- */
    overflow-y: auto; 
    overflow-x: hidden;
}

/* Custom Scrollbar for Sidebar (Webkit browsers like Chrome/Edge) */
.sidebar::-webkit-scrollbar {
    width: 6px;
}
.sidebar::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
}
.sidebar::-webkit-scrollbar-thumb {
    background: rgba(16, 185, 129, 0.3); /* Matches your green theme */
    border-radius: 10px;
}
.sidebar::-webkit-scrollbar-thumb:hover {
    background: var(--money);
}


        .main-wrapper { margin-left: 280px; width: 100%; padding: 40px; }
        .card-stat { border: none; border-radius: 20px; box-shadow: 0 4px 20px rgba(0,0,0,0.02); }
        .hero-finance { 
            background: linear-gradient(45deg, #064e3b, #065f46), url('https://images.unsplash.com/photo-1554224155-6726b3ff858f?auto=format&fit=crop&w=1200&q=80');
            height: 250px; background-size: cover; background-blend-mode: overlay; border-radius: 25px; color: white; display: flex; align-items: center; padding-left: 40px; margin-bottom: 40px;
        }
        .btn-money { background: var(--money); color: white; border: none; }
        .btn-money:hover { background: #059669; color: white; }
        @media print { .sidebar, .btn, .no-print { display: none !important; } .main-wrapper { margin-left: 0; } #receipt { display: block !important; } }
    </style>
</head>
<body>

    <aside class="sidebar d-flex flex-column">
        <div class="sidebar-profile-box">
            <img src="<?= !empty($me['profile_pic']) ? $me['profile_pic'] : 'https://ui-avatars.com/api/?name='.urlencode($me['full_name']).'&background=10b981&color=fff' ?>" class="sidebar-img mb-3">
            <h6 class="fw-bold mb-1"><?= $me['full_name'] ?></h6>
            <div class="small opacity-50 mb-2">Finance Department</div>
            <span class="badge bg-success rounded-pill">Status: Online</span>
        </div>
<nav class="nav flex-column mt-3 flex-grow-1">
    <a href="finance.php?view=dashboard" class="nav-link <?= $view=='dashboard'?'active':'' ?>">
        <i class="fa fa-chart-line me-2"></i> overview
    </a>
    
    <a href="finance.php?view=registrations" class="nav-link <?= $view=='registrations'?'active':'' ?>">
        <i class="fa fa-user-check me-2"></i> Account Activations
    </a>

    <a href="finance.php?view=lab_fees" class="nav-link <?= $view=='lab_fees'?'active':'' ?>">
    <i class="fa fa-flask me-2"></i> Lab Payments
</a>

<a href="finance.php?view=billing" class="nav-link <?= $view=='billing'?'active':'' ?>">
    <i class="fa fa-file-invoice-dollar me-2"></i> medical Fee
</a>
    <a href="finance.php?view=revenue" class="nav-link <?= $view=='revenue'?'active':'' ?>">
    <i class="fa fa-chart-pie me-2"></i> Revenue Report
</a>
   <hr class="mx-4 opacity-10"> 
    <a href="logout.php" class="nav-link text-danger">
        <i class="fa fa-power-off me-2"></i> Sign Out
    </a>
</nav>
    </aside>

    <main class="main-wrapper">

      <?php if ($view === 'dashboard'): ?>
    <div class="hero-finance shadow">
        <div>
            <h1 class="fw-bold">Total Managed Revenue</h1>
            <h2 class="display-4 fw-bold">ETB <?= number_format($revenue, 2) ?></h2>
        </div>
    </div>
    
    <div class="row g-4">
        <!-- Card 1: Account Activations -->
        <div class="col-md-4">
            <div class="card card-stat p-4 bg-white border-start border-4 border-warning h-100">
                <h6 class="text-muted fw-bold small text-uppercase">Pending Activations</h6>
                <h2 class="fw-bold mb-0"><?= $count_pending_activation ?></h2>
                <small class="text-muted">New registrations</small>
            </div>
        </div>

        <!-- Card 2: Medical Bills (Pharmacy/General) -->
        <div class="col-md-4">
            <div class="card card-stat p-4 bg-white border-start border-4 border-primary h-100">
                <h6 class="text-muted fw-bold small text-uppercase">Pending Medical Bills</h6>
                <h2 class="fw-bold mb-0"><?= $count_unpaid_bills ?></h2>
                <small class="text-muted">Pharmacy & General</small>
            </div>
        </div>

        <!-- NEW Card 3: Pending Lab Payments -->
        <div class="col-md-4">
            <div class="card card-stat p-4 bg-white border-start border-4 border-info h-100">
                <h6 class="text-muted fw-bold small text-uppercase">Pending Lab Fees</h6>
                <h2 class="fw-bold mb-0"><?= $count_lab_payments ?></h2>
                <small class="text-muted">Waiting for payment confirmation</small>
            </div>
        </div>
    </div>

        <?php elseif ($view === 'registrations'): ?>
    <?php if(isset($_GET['print_id'])): 
        $bid = (int)$_GET['print_id'];
        $bill_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT b.*, u.full_name FROM billing b JOIN users u ON b.patient_id = u.id WHERE b.id = '$bid'"));
    ?>
        <div class="alert alert-success d-flex justify-content-between align-items-center rounded-4 shadow-sm mb-4">
            <div>
                <i class="fa fa-check-circle me-2"></i> 
                <strong>Payment Successful!</strong> Registration fee for <?= htmlspecialchars($bill_data['full_name']) ?> collected.
            </div>

            <button class="btn btn-dark btn-sm rounded-pill px-3" 
               onclick="executePrint('<?= $bill_data['id'] ?>', '<?= addslashes($bill_data['full_name']) ?>', 'Registration Fee', '<?= $bill_data['amount'] ?>')">
                <i class="fa fa-print me-2"></i> Print Receipt
           </button>
        </div>
    <?php endif; ?>

    <?php if (mysqli_num_rows($pendingPatients) > 0): ?>
        <!-- Show this if there ARE users -->
        <h3 class="fw-bold mb-4">Account Activations</h3> 
        
        <div class="card card-stat overflow-hidden shadow-sm">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Patient Name</th><th>Username</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php while($p = mysqli_fetch_assoc($pendingPatients)): ?>
                    <tr>
                        <td><strong><?= $p['full_name'] ?></strong></td>
                        <td><code><?= $p['username'] ?></code></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-success rounded-pill px-3" 
                                    data-bs-toggle="modal" 
                                    data-bs-target="#activationModal"
                                    onclick="prepareModal(<?= $p['id'] ?>, '<?= htmlspecialchars($p['full_name']) ?>')">
                                <i class="fa fa-hand-holding-dollar me-1"></i> Collect Fee & Activate
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <!-- Show this if there are NO users (Full Screen Message) -->
        <div class="d-flex flex-column justify-content-center align-items-center text-center" style="min-height: 70vh;">
            <div class="display-1 text-muted mb-4">
                <i class="fa fa-users-slash"></i>
            </div>
            <h2 class="fw-bold text-secondary">There is no user to activate account</h2>
            <p class="text-muted">All pending registrations have been processed.</p>
            <a href="finance.php" class="btn btn-primary rounded-pill px-4 mt-3">Refresh </a>
        </div>
    <?php endif; ?>

      
<?php elseif ($view === 'billing'): ?>

    <!-- SUCCESS MESSAGE ALERT WITH PRINT OPTION -->
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'paid'): ?>
        <?php 
            // Fetch the details of the bill just paid to populate the receipt
            $print_id = isset($_GET['print_id']) ? (int)$_GET['print_id'] : 0;
            $bill_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT b.*, u.full_name FROM billing b JOIN users u ON b.patient_id = u.id WHERE b.id = '$print_id'"));
        ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm mb-4 border-0 p-3" role="alert">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="bg-success text-white rounded-circle p-2 me-3">
                        <i class="fa fa-check"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold">Payment Confirmed!</h6>
                        <small>Transaction ID: #INV-<?= $print_id ?></small>
                    </div>
                </div>
                
                <?php if ($bill_data): ?>
                <button class="btn btn-dark btn-sm rounded-pill px-4" 
                        onclick="executePrint('<?= $bill_data['id'] ?>', '<?= addslashes($bill_data['full_name']) ?>', '<?= $bill_data['bill_type'] ?> Fee', '<?= $bill_data['amount'] ?>')">
                    <i class="fa fa-print me-2"></i> Print Receipt
                </button>
                <?php endif; ?>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

<h3 class="fw-bold mb-4">Unpaid medical Fees</h3>

<div class="row g-4">
    <?php if (mysqli_num_rows($unpaidBills) > 0): ?>
        <?php while($b = mysqli_fetch_assoc($unpaidBills)): 
            // DETECT TYPE: Is this from Lab or Pharmacy?
            $is_lab = ($b['bill_type'] === 'Laboratory');
            $fee_label = $is_lab ? 'Lab Fee' : 'Medical Fee';
            $badge_color = $is_lab ? 'bg-info' : 'bg-success';
            $icon = $is_lab ? 'fa-flask' : 'fa-pills';
        ?>
            <div class="col-md-6">
                <div class="card card-stat p-4 bg-white border-0 shadow-sm h-100 border-start border-4 <?= $is_lab ? 'border-info' : 'border-success' ?>">
                    <div class="d-flex justify-content-between mb-2">
                        <!-- Dynamic Badge -->
                        <span class="badge <?= $badge_color ?> rounded-pill">
                            <i class="fa <?= $icon ?> me-1"></i> <?= strtoupper($b['bill_type']) ?>
                        </span>
                        <small class="text-muted">ID: #INV-<?= $b['id'] ?></small>
                    </div>
                    
                    <h5 class="fw-bold mb-1"><?= htmlspecialchars($b['full_name']) ?></h5>
                    
                    <div class="bg-light p-3 rounded my-3 d-flex justify-content-between align-items-center">
                        <!-- DYNAMIC SCREEN LABEL -->
                        <span class="small fw-bold text-uppercase text-muted"><?= $fee_label ?></span>
                        <h4 class="fw-bold mb-0">ETB <?= number_format($b['amount'], 2) ?></h4>
                    </div>
                    
                    <form method="POST">
                        <!-- If it's lab, use pay_lab_bill to trigger the sync to lab technician -->
                        <input type="hidden" name="action" value="<?= $is_lab ? 'pay_lab_bill' : 'pay_bill' ?>">
                        <input type="hidden" name="bill_id" value="<?= $b['id'] ?>">
                        <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold">
                            <i class="fa fa-check-circle me-2"></i> Confirm <?= $fee_label ?> Payment
                        </button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <!-- Full screen message if nothing is pending -->
        <div class="col-12">
            <div class="d-flex flex-column justify-content-center align-items-center text-center" style="min-height: 60vh;">
                <div class="display-1 text-muted mb-4" style="opacity: 0.3;">
                    <i class="fa fa-receipt"></i>
                </div>
                <h2 class="fw-bold text-secondary">All Clear!</h2>
                <p class="text-muted">There are currently no unpaid Medical fees.</p>
                <a href="?view=billing" class="btn btn-outline-secondary rounded-pill px-4 mt-3">refresh</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php elseif ($view === 'lab_fees'): ?>
    <h3 class="fw-bold mb-4">Laboratory Fee Approvals</h3>

   <?php if (isset($_GET['msg']) && $_GET['msg'] === 'paid'): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm mb-4 border-0 p-3" role="alert">
            <div class="d-flex align-items-center">
                <i class="fa fa-check-circle fa-2x me-3"></i>
                <div>
                    <h6 class="mb-0 fw-bold">Payment Successfully Confirmed!</h6>
                    <small>The laboratory technician can now proceed with the test results.</small>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php 
    // FIXED QUERY: Joining with 'users' table to get the 'full_name' column
    $labQueue = mysqli_query($conn, "SELECT lr.*, u.full_name 
                                    FROM lab_requests lr 
                                    JOIN users u ON lr.patient_id = u.id 
                                    WHERE lr.status = 'Pending Payment' 
                                    ORDER BY lr.id DESC"); 
    ?>

    <div class="row g-4">
        <?php if ($labQueue && mysqli_num_rows($labQueue) > 0): ?>
            <?php while($f = mysqli_fetch_assoc($labQueue)): ?>
                <div class="col-md-6">
                    <div class="card card-stat p-4 bg-white border-0 shadow-sm border-start border-4 border-warning">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge bg-warning text-dark rounded-pill">PAYMENT PENDING</span>
                            <small class="text-muted">Req #<?= $f['id'] ?></small>
                        </div>
                        
                        <h5 class="fw-bold mb-1"><?= htmlspecialchars($f['full_name']) ?></h5>
                        <p class="text-muted small">Test: <strong><?= $f['test_name'] ?></strong></p>
                        
                        <div class="bg-light p-3 rounded mb-3 d-flex justify-content-between align-items-center">
                            <span class="small fw-bold text-muted">COLLECT AMOUNT:</span>
                            <h4 class="fw-bold text-primary mb-0">ETB <?= number_format($f['billed_amount'], 2) ?></h4>
                        </div>
                        
                        <form method="POST">
                            <input type="hidden" name="action" value="approve_lab_payment">
                            <input type="hidden" name="request_id" value="<?= $f['id'] ?>">
                            <button type="submit" class="btn btn-success w-100 rounded-pill py-2 fw-bold shadow-sm">
                                <i class="fa fa-check-circle me-2"></i> Confirm Payment Received
                            </button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="display-1 text-muted mb-3" style="opacity:0.2"><i class="fa fa-check-double"></i></div>
                <h4 class="text-muted">No pending lab payments at the moment.</h4>
            </div>
        <?php endif; ?>
    </div>

  <?php elseif ($view === 'revenue'): ?>
    <h3 class="fw-bold mb-4">Financial Revenue Overview</h3>

    <!-- Summary Cards -->
    <div class="row g-4 mb-5">
        <!-- Total Revenue Card (Main) -->
        <div class="col-12">
            <div class="card card-stat border-0 shadow-sm overflow-hidden" style="background: linear-gradient(to right, #064e3b, #10b981); color: white;">
                <div class="card-body p-5 d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-uppercase opacity-75 mb-1">Gross Total Revenue (All Departments)</h6>
                        <h1 class="display-3 fw-bold mb-0">ETB <?= number_format($total_rev, 2) ?></h1>
                    </div>
                    <div class="display-1 opacity-25">
                        <i class="fa fa-wallet"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Registration Fees Card -->
        <div class="col-md-4">
            <div class="card card-stat p-4 bg-white border-start border-4 border-success h-100 shadow-sm">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle me-3">
                        <i class="fa fa-user-plus"></i>
                    </div>
                    <h6 class="mb-0 fw-bold text-muted">REGISTRATION</h6>
                </div>
                <h3 class="fw-bold">ETB <?= number_format($reg_rev, 2) ?></h3>
                <small class="text-muted">From account activations</small>
            </div>
        </div>

        <!-- Laboratory Fees Card -->
        <div class="col-md-4">
            <div class="card card-stat p-4 bg-white border-start border-4 border-info h-100 shadow-sm">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle me-3">
                        <i class="fa fa-flask"></i>
                    </div>
                    <h6 class="mb-0 fw-bold text-muted">LABORATORY</h6>
                </div>
                <h3 class="fw-bold">ETB <?= number_format($lab_rev, 2) ?></h3>
                <small class="text-muted">From confirmed lab tests</small>
            </div>
        </div>

        <!-- Medical Fees Card -->
        <div class="col-md-4">
            <div class="card card-stat p-4 bg-white border-start border-4 border-primary h-100 shadow-sm">
                <div class="d-flex align-items-center mb-3">
                    <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle me-3">
                        <i class="fa fa-stethoscope"></i>
                    </div>
                    <h6 class="mb-0 fw-bold text-muted">MEDICAL/GENERAL</h6>
                </div>
                <h3 class="fw-bold">ETB <?= number_format($med_rev, 2) ?></h3>
                <small class="text-muted">From pharmacy & consultation</small>
            </div>
        </div>
    </div>

    <!-- Revenue Contribution Percentage -->
    <div class="card card-stat p-4 bg-white shadow-sm border-0">
        <h6 class="fw-bold mb-4">Revenue Contribution Percentage</h6>
        <?php 
            $p_reg = ($total_rev > 0) ? ($reg_rev / $total_rev) * 100 : 0;
            $p_lab = ($total_rev > 0) ? ($lab_rev / $total_rev) * 100 : 0;
            $p_med = ($total_rev > 0) ? ($med_rev / $total_rev) * 100 : 0;
        ?>
        <div class="progress rounded-pill mb-3" style="height: 30px;">
            <div class="progress-bar bg-success" style="width: <?= $p_reg ?>%"><?= round($p_reg) ?>% Reg</div>
            <div class="progress-bar bg-info" style="width: <?= $p_lab ?>%"><?= round($p_lab) ?>% Lab</div>
            <div class="progress-bar bg-primary" style="width: <?= $p_med ?>%"><?= round($p_med) ?>% Med</div>
        </div>
        <div class="d-flex justify-content-center gap-4 small text-muted">
            <span><i class="fa fa-circle text-success me-1"></i> Registration</span>
            <span><i class="fa fa-circle text-info me-1"></i> Laboratory</span>
            <span><i class="fa fa-circle text-primary me-1"></i> Medical</span>
        </div>
    </div>
<?php endif; ?>
    </main>

    <div id="receipt" style="display:none; padding: 40px; font-family: 'Courier New', monospace;">
        <center><h2>MEDICARE CLINIC</h2><p>Official Receipt</p></center>
        <hr>
        <p>PATIENT: <span id="r_name"></span></p>
        <p>SERVICE: <span id="r_type"></span></p>
        <p>DATE: <?= date('Y-m-d H:i') ?></p>
        <hr>
        <h3 style="text-align:right">PAID: ETB <span id="r_amount"></span></h3>
    </div>
 <!-- 1. PLACED HERE: THE ACTIVATION MODAL -->
    <div class="modal fade" id="activationModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content border-0 shadow-lg rounded-4" method="POST">
                <div class="modal-header bg-success text-white border-0 py-3">
                    <h5 class="modal-title fw-bold">Registration Payment</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <input type="hidden" name="action" value="activate_patient">
                    <input type="hidden" name="pid" id="modal_pid">
                    <p class="mb-1 text-muted small">Patient Name</p>
                    <h5 id="modal_pname" class="fw-bold mb-4"></h5>
                    <div class="mb-3">
    <label class="form-label fw-bold">Registration Fee Amount (ETB)</label>
    <div class="input-group">
        <span class="input-group-text bg-light border-0">ETB</span>
        <!-- Added min="0.01" here -->
        <input type="number" name="amount" 
               class="form-control form-control-lg bg-light border-0" 
               step="0.01" min="0.01" value="50.00" required autofocus>
    </div>
</div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="submit" class="btn btn-success w-100 py-3 rounded-pill fw-bold shadow-sm">Confirm Payment & Activate Account</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function prepareModal(pid, pname) {
        // This function simply fills the hidden fields before the modal pops up
        document.getElementById('modal_pid').value = pid;
        document.getElementById('modal_pname').innerText = pname;
    }

    // Optional: Print Logic
    function printInvoice(data) {
        if(!data) return;
        document.getElementById('r_name').innerText = data.full_name;
        document.getElementById('r_amount').innerText = parseFloat(data.amount).toFixed(2);
        window.print();
    }

   function executePrint(id, name, type, amount) {
    // Check if elements exist before filling them
    if(document.getElementById('r_id')) document.getElementById('r_id').innerText = id;
    if(document.getElementById('r_name')) document.getElementById('r_name').innerText = name;
    if(document.getElementById('r_type')) document.getElementById('r_type').innerText = type;
    if(document.getElementById('r_amount')) document.getElementById('r_amount').innerText = amount;
    
    window.print();
}
</script>
</body>
</html>
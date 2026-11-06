<?php
require_once '../main/db.php'; 

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==========================================
// 1. ENHANCED SECURITY CHECK
// ==========================================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Patient') {
    header("Location: ../main/login.php");
    exit;
}

$patient_id = $_SESSION['user_id'];

$status_check = mysqli_query($conn, "SELECT * FROM users WHERE id = '$patient_id'");
$user_data = mysqli_fetch_assoc($status_check);

if (!$user_data || $user_data['status'] !== 'Active') {
    session_destroy();
    header("Location: ../main/login.php?error=account_not_active");
    exit;
}

$patient_name = $user_data['full_name'];
$profile_pic = !empty($user_data['profile_pic']) ? $user_data['profile_pic'] : 'https://ui-avatars.com/api/?name='.urlencode($patient_name).'&background=0284c7&color=fff';

// ==========================================
// 2. Profile & Security Update Logic
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $new_name     = mysqli_real_escape_string($conn, $_POST['fullname']);
    $new_email    = mysqli_real_escape_string($conn, $_POST['email']);
    $new_phone    = mysqli_real_escape_string($conn, $_POST['phone']);
    $new_username = mysqli_real_escape_string($conn, $_POST['username']);
    $new_password = $_POST['new_password'];

    $update_sql = "UPDATE users SET full_name='$new_name', email='$new_email', phone='$new_phone', username='$new_username'";
    
    if (!empty($new_password)) {
        $hashed_pass = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql .= ", password='$hashed_pass'"; 
    }
    
    if (!empty($_FILES['profile_image']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_name = "pat_" . $patient_id . "_" . time() . ".jpg";
        $target_file = $target_dir . $file_name;
        if (move_uploaded_file($_FILES["profile_image"]["tmp_name"], $target_file)) {
            $update_sql .= ", profile_pic='$target_file'";
        }
    }

    $update_sql .= " WHERE id = '$patient_id'";
    mysqli_query($conn, $update_sql);
    header("Location: patient.php?view=profile&msg=success");
    exit;
}

// ==========================================
// 3. ACTION HANDLERS (Avoid Rx & Appt)
// ==========================================

// --- HIDE/AVOID PRESCRIPTION ---
if (isset($_GET['action']) && $_GET['action'] === 'avoid_rx') {
    $rx_id = (int)$_GET['id'];
    // Note: Updated to target the structured prescriptions table
    mysqli_query($conn, "UPDATE prescriptions SET status = 'Avoided' WHERE id = '$rx_id' AND patient_id = '$patient_id'");
    header("Location: patient.php?view=prescriptions&msg=avoided");
    exit;
}

// --- HIDE/AVOID APPOINTMENT ---
if (isset($_GET['action']) && $_GET['action'] === 'avoid_appt') {
    $appt_id = (int)$_GET['id'];
    mysqli_query($conn, "UPDATE appointments SET status = 'Avoided' WHERE id = '$appt_id' AND patient_id = '$patient_id'");
    header("Location: patient.php?view=appointments&msg=hidden");
    exit;
}

// ==========================================
// 4. DATA FETCHING (Everything for the Views)
// ==========================================
$view = $_GET['view'] ?? 'home';

// A. Fetch Medical History (Legacy/Summary)
$historyQuery = "SELECT mh.*, u.full_name as doctor_name FROM medical_history mh 
                 JOIN users u ON mh.doctor_id = u.id 
                 WHERE mh.patient_id = '$patient_id' 
                 ORDER BY mh.created_at DESC";
$historyResult = mysqli_query($conn, $historyQuery);

// B. Fetch patient-visible prescription details without diagnosis
$prescriptionsResult = mysqli_query($conn, "SELECT p.id, p.patient_id, p.doctor_id,
                                                   p.special_instructions, p.advice, p.status, p.created_at,
                                                   u.full_name as doctor_name
                                            FROM prescriptions p
                                            JOIN users u ON p.doctor_id = u.id
                                            WHERE p.patient_id = '$patient_id' 
                                            ORDER BY p.created_at DESC");

// C. Fetch Appointments
$aptQuery = "SELECT a.*, u.full_name as doctor_name FROM appointments a 
             JOIN users u ON a.doctor_id = u.id 
             WHERE a.patient_id = '$patient_id' AND a.status != 'Avoided' 
             ORDER BY CASE WHEN a.appointment_date >= NOW() THEN 0 ELSE 1 END,
                      a.appointment_date ASC";
$aptResult = mysqli_query($conn, $aptQuery);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Portal | MediCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --navy: #0f172a; --primary: #0284c7; --bg: #f8fafc; }
        body { background: var(--bg); font-family: 'Segoe UI', sans-serif; display: flex; }
        /* Professional Sidebar */
        .sidebar { width: 280px; background: var(--navy); min-height: 100vh; position: fixed; color: white; display: flex; flex-direction: column; transition: 0.3s; z-index: 1000; }
        .sidebar-header { padding: 30px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-header img { width: 85px; height: 85px; border-radius: 50%; border: 3px solid var(--primary); object-fit: cover; margin-bottom: 10px; }
        .nav-link { color: #94a3b8; padding: 12px 25px; margin: 4px 15px; border-radius: 10px; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background: rgba(2, 132, 199, 0.1); color: white; border-left: 4px solid var(--primary); }
        /* Content Area */
        .main-content { margin-left: 280px; width: 100%; padding: 40px; }
        .card-custom { border: none; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.02); background: white; }
    </style>
</head>
<body>

    <!-- 1. FEATURED SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <img src="<?= $profile_pic ?>" id="side_preview">
            <h6 class="fw-bold mb-0 text-white"><?= htmlspecialchars($patient_name) ?></h6>
            <small class="text-primary fw-bold">Verified Patient</small>
            <div class="mt-2"><span class="badge bg-success rounded-pill px-3">Active Account</span></div>
        </div>

        <nav class="nav flex-column mt-3 flex-grow-1">
            <a href="patient.php?view=home" class="nav-link <?= $view=='home'?'active':'' ?>"><i class="fa fa-home me-2"></i> Dashboard</a>
            <a href="patient.php?view=appointments" class="nav-link <?= $view=='appointments'?'active':'' ?>"><i class="fa fa-calendar-check me-2"></i> Appointments</a>
            <a href="patient.php?view=prescriptions" class="nav-link <?= $view=='prescriptions'?'active':'' ?>"><i class="fa fa-file-medical me-2"></i> Prescriptions</a>
            <a href="patient.php?view=profile" class="nav-link <?= $view=='profile'?'active':'' ?>"><i class="fa fa-user-shield me-2"></i> Account Security</a>
        </nav>
 <hr class="mx-3 opacity-10 my-3">
        <div class="p-4"><a href="../main/logout.php" class="btn btn-outline-danger w-100 rounded-pill"><i class="fa fa-power-off me-2"></i> Log Out</a></div>
    </aside>

    <main class="main-content">
        <!-- Dashboard Greeting -->
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold mb-1">Hello, <?= explode(' ', $patient_name)[0] ?>!</h2>
                <p class="text-muted">Today is <?= date('l, F jS Y') ?></p>
            </div>
            <div class="text-end">
                <span class="text-muted small">Current Portal: Patient CMS</span>
            </div>
        </div>

      <!-- 2. HOME VIEW (DASHBOARD) -->
        <?php if ($view === 'home'): ?>
            
            <!-- NEW: Welcome Hero Banner with Image -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card border-0 rounded-4 shadow-sm overflow-hidden" style="background: linear-gradient(rgba(2, 132, 199, 0.8), rgba(15, 23, 42, 0.9)), url('https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?auto=format&fit=crop&w=1200&q=80'); background-size: cover; background-position: center; min-height: 200px; display: flex; align-items: center; padding: 40px;">
                        <div class="text-white">
                            <h2 class="fw-bold mb-2">Welcome to MediCare Digital Hub</h2>
                            <p class="opacity-75 mb-0">Your health records, appointments, and prescriptions—all in one secure place.</p>
                           
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <!-- Stats Card -->
                <div class="col-md-4">
                    <div class="card card-custom p-4 bg-white border-start border-4 border-primary shadow-sm h-100">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <small class="text-muted fw-bold text-uppercase" style="font-size: 0.7rem;">Total Records</small>
                                <h2 class="fw-bold mb-0 text-primary"><?= mysqli_num_rows($historyResult) ?></h2>
                            </div>
                            <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                                <i class="fa fa-folder-open text-primary fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Notice Card -->
                <div class="col-md-8">
                    <div class="card card-custom p-4 h-100">
                        <div class="d-flex gap-3">
                            <div class="bg-warning bg-opacity-10 p-3 rounded-3 align-self-start">
                                <i class="fa fa-bullhorn text-warning fs-4"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Clinic Notice</h6>
                                <p class="mb-0 text-muted small">You can now view your lab results and medications online. If you need a refill, please book an appointment with your attending doctor.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- NEW: Clinic Facility Gallery -->
<div class="col-12 mt-4">
    <h5 class="fw-bold mb-3">Our Specialized Facilities</h5>
    <div class="row g-3">
        <!-- Facility 1: Consultations -->
        <div class="col-md-4">
            <div class="card border-0 rounded-4 overflow-hidden shadow-sm h-100">
                <div style="height: 150px; background: #e2e8f0; overflow: hidden;">
                    <img src="https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?q=80&w=500&auto=format&fit=crop" 
                         class="w-100 h-100" style="object-fit: cover;"
                         alt="Consultation Room"
                         onerror="this.src='https://placehold.co/400x150/0284c7/white?text=Consultation+Room'">
                </div>
                <div class="p-3 bg-white text-center text-md-start">
                    <h6 class="fw-bold mb-1 small">Modern Consultations</h6>
                    <p class="text-muted mb-0" style="font-size: 0.7rem;">Private and comfortable rooms for patient care.</p>
                </div>
            </div>
        </div>

        <!-- Facility 2: Lab -->
        <div class="col-md-4">
            <div class="card border-0 rounded-4 overflow-hidden shadow-sm h-100">
                <div style="height: 150px; background: #e2e8f0; overflow: hidden;">
                    <img src="https://images.unsplash.com/photo-1581594632702-52c11393962a?q=80&w=500&auto=format&fit=crop" 
                         class="w-100 h-100" style="object-fit: cover;"
                         alt="Laboratory"
                         onerror="this.src='https://placehold.co/400x150/0284c7/white?text=Medical+Lab'">
                </div>
                <div class="p-3 bg-white text-center text-md-start">
                    <h6 class="fw-bold mb-1 small">Advanced Lab</h6>
                    <p class="text-muted mb-0" style="font-size: 0.7rem;">Accurate testing with high-end diagnostic tools.</p>
                </div>
            </div>
        </div>

        <!-- Facility 3: Pharmacy -->
        <div class="col-md-4">
            <div class="card border-0 rounded-4 overflow-hidden shadow-sm h-100">
                <div style="height: 150px; background: #e2e8f0; overflow: hidden;">
                    <img src="https://images.unsplash.com/photo-1576602976047-174e57a47881?q=80&w=500&auto=format&fit=crop" 
                         class="w-100 h-100" style="object-fit: cover;"
                         alt="Pharmacy"
                         onerror="this.src='https://placehold.co/400x150/0284c7/white?text=24/7+Pharmacy'">
                </div>
                <div class="p-3 bg-white text-center text-md-start">
                    <h6 class="fw-bold mb-1 small">24/7 Pharmacy</h6>
                    <p class="text-muted mb-0" style="font-size: 0.7rem;">Quality medications always available in stock.</p>
                </div>
            </div>
        </div>
    </div>
</div>
               
            </div>
       
<!-- 3. APPOINTMENTS VIEW -->
<?php elseif ($view === 'appointments'): ?>
    <div class="card card-custom p-4">
        <h4 class="fw-bold mb-2">Your Appointments</h4>
        <p class="text-muted mb-4">Upcoming appointments are shown first. Appointments scheduled by your doctor appear here.</p>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Doctor</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($aptResult && mysqli_num_rows($aptResult) > 0): ?>
                        <?php while($a = mysqli_fetch_assoc($aptResult)): ?>
                            <?php 
                                // Check if the appointment date has passed
                                $isPassed = strtotime($a['appointment_date']) < time(); 
                            ?>
                            <tr>
                                <td>Dr. <?= htmlspecialchars($a['doctor_name']) ?></td>
                                <td><?= date('d M Y - h:i A', strtotime($a['appointment_date'])) ?></td>
                                <td>
                                    <span class="badge <?= $isPassed ? 'bg-secondary' : 'bg-success' ?> rounded-pill">
                                        <?= htmlspecialchars($a['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <?php if($isPassed): ?>
                                        <a href="patient.php?view=appointments&action=avoid_appt&id=<?= $a['id'] ?>" 
                                           class="btn btn-sm btn-outline-danger border-0" 
                                           onclick="return confirm('Hide this past appointment from your history?')">
                                           <i class="fa fa-eye-slash me-1"></i> Avoid
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small italic">Upcoming</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">No appointments found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>



    

<!-- 4. PRESCRIPTIONS VIEW -->
<?php elseif ($view === 'prescriptions'): ?>
    <div class="mb-4">
        <h4 class="fw-bold">your Medical Prescriptions</h4>
        <p class="text-muted small">Detailed medicine list synced from your doctor.</p>
    </div>

    <div class="row g-4">
        <?php 
        // Use the Structured Prescriptions result
        if($prescriptionsResult && mysqli_num_rows($prescriptionsResult) > 0): 
            while($row = mysqli_fetch_assoc($prescriptionsResult)): 
        ?>
            <div class="col-md-12">
                <div class="card shadow-sm border-0 rounded-4 mb-3">
                    <div class="card-header bg-white py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0 text-primary">
                                <i class="fa fa-file-prescription me-2"></i>Prescription details
                            </h6>
                            <span class="badge bg-light text-dark border">
                                <?= date('d M, Y', strtotime($row['created_at'])) ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php
                        $p_id = $row['id'];
                        $items = mysqli_query($conn, "SELECT * FROM prescription_items WHERE prescription_id = '$p_id'");
                        ?>
                        <?php if ($items && mysqli_num_rows($items) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead class="table-light">
                                        <tr class="small text-uppercase">
                                            <th>Medicine</th>
                                            <th>Strength</th>
                                            <th>Dosage</th>
                                            <th>Frequency</th>
                                            <th>Route</th>
                                            <th>Duration</th>
                                            <th>Qty</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($item = mysqli_fetch_assoc($items)): ?>
                                            <tr>
                                                <td class="fw-bold"><?= htmlspecialchars($item['medicine_name']) ?></td>
                                                <td><?= htmlspecialchars($item['strength']) ?></td>
                                                <td><?= htmlspecialchars($item['dosage']) ?></td>
                                                <td><?= htmlspecialchars($item['frequency']) ?></td>
                                                <td><?= htmlspecialchars($item['route']) ?></td>
                                                <td><?= htmlspecialchars($item['duration']) ?></td>
                                                <td class="text-danger fw-bold"><?= htmlspecialchars($item['qty']) ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($row['special_instructions'])): ?>
                            <div class="mt-3 p-2 bg-light rounded">
                                <small class="text-muted d-block fw-bold">SPECIAL INSTRUCTIONS:</small>
                                <p class="small mb-0"><?= nl2br(htmlspecialchars($row['special_instructions'])) ?></p>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($row['advice'])): ?>
                            <div class="mt-3 p-2 bg-light rounded">
                                <small class="text-muted d-block fw-bold">PATIENT ADVICE:</small>
                                <p class="small mb-0"><?= nl2br(htmlspecialchars($row['advice'])) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-footer bg-white border-0 text-end pb-3">
                        <small class="text-muted">Prescribed by: <strong>Dr. <?= htmlspecialchars($row['doctor_name']) ?></strong></small>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <i class="fa fa-pills fa-3x text-light mb-3"></i>
                <p class="text-muted">No structured prescriptions found.</p>
            </div>
        <?php endif; ?>
    </div>


        <!-- 4. PROFILE & SECURITY VIEW -->
        <?php elseif ($view === 'profile'): ?>
            <div class="card card-custom p-5">
                <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
                    <h4 class="fw-bold mb-0">Profile & Security Settings</h4>
                    <?php if(isset($_GET['msg'])) echo '<span class="badge bg-success px-4 py-2">Account Updated!</span>'; ?>
                </div>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row">
                        <!-- Left Side: Pic & Phone/Email -->
                        <div class="col-md-4 text-center border-end">
                            <div class="position-relative d-inline-block mb-3">
                                <img src="<?= $profile_pic ?>" id="preview" class="rounded-circle shadow-sm" style="width: 150px; height: 150px; object-fit: cover;">
                                <label for="upload" class="btn btn-sm btn-primary position-absolute bottom-0 end-0 rounded-circle shadow-sm"><i class="fa fa-camera"></i></label>
                                <input type="file" name="profile_image" id="upload" class="d-none" onchange="previewImg(event)">
                            </div>
                            <h5 class="fw-bold"><?= $patient_name ?></h5>
                            <hr class="mx-5">
                            <div class="mb-3">
                                <label class="small fw-bold text-muted">EMAIL</label>
                                <input type="email" name="email" class="form-control text-center bg-light border-0" value="<?= $user_data['email'] ?>">
                            </div>
                            <div class="mb-3">
                                <label class="small fw-bold text-muted">PHONE</label>
                                <input type="text" name="phone" class="form-control text-center bg-light border-0" value="<?= $user_data['phone'] ?>">
                            </div>
                        </div>

                        <!-- Right Side: Name, Username, Security -->
                        <div class="col-md-8 ps-md-5">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="small fw-bold mb-1">Full Legal Name</label>
                                    <input type="text" name="fullname" class="form-control py-2" value="<?= $patient_name ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="small fw-bold mb-1">System Username</label>
                                    <input type="text" name="username" class="form-control py-2" value="<?= $user_data['username'] ?>" required>
                                </div>
                                <div class="col-12 mt-4 pt-3 border-top">
                                    <h6 class="fw-bold text-danger"><i class="fa fa-lock me-2"></i> SECURITY & AUTHENTICATION</h6>
                                    <p class="text-muted small">Enter a new password below only if you want to change it.</p>
                                </div>
                                <div class="col-md-12">
                                    <label class="small fw-bold mb-1">Reset Password</label>
                                    <input type="password" name="new_password" class="form-control" placeholder="••••••••">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 mt-5 py-3 rounded-pill fw-bold shadow">
                                <i class="fa fa-save me-2"></i> Save All Identity Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Image Preview logic
        var previewImg = function(event) {
            var reader = new FileReader();
            reader.onload = function(){
                var output = document.getElementById('preview');
                output.src = reader.result;
            };
            reader.readAsDataURL(event.target.files[0]);
        };
    </script>
</body>
</html>
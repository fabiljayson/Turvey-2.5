<?php
session_start();
if(!isset($_SESSION["user"]) || $_SESSION["usertype"] != 'p'){
    header("location: ../login.php");
    exit();
}

include("../connection.php");

$useremail = $_SESSION["user"];
$userrow = $database->query("SELECT * FROM patient WHERE pemail='$useremail'");
$userfetch = $userrow->fetch_assoc();
$userid = $userfetch["pid"];
$username = $userfetch["pname"];

// Fetch prescriptions for this patient
$prescriptions = [];
$prescription_result = $database->query("
    SELECT p.*, d.docname 
    FROM prescriptions p 
    INNER JOIN doctor d ON p.doctor_id = d.docid 
    WHERE p.patient_id = '$userid' 
    ORDER BY p.prescription_date DESC
");

if($prescription_result && $prescription_result->num_rows > 0) {
    while($row = $prescription_result->fetch_assoc()) {
        $prescriptions[] = $row;
    }
}

// Fetch medical notes for this patient
$medical_notes = [];
$notes_result = $database->query("
    SELECT n.*, d.docname 
    FROM medical_notes n 
    INNER JOIN doctor d ON n.doctor_id = d.docid 
    WHERE n.patient_id = '$userid' 
    ORDER BY n.created_at DESC
");

if($notes_result && $notes_result->num_rows > 0) {
    while($row = $notes_result->fetch_assoc()) {
        $medical_notes[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dossier Médical | Docto Link</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c5cc7;
            --primary-light: #e0e8ff;
            --primary-dark: #1e429f;
            --secondary: #6c757d;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
            --light: #f8f9fa;
            --dark: #343a40;
            --gray-100: #f8f9fa;
            --gray-200: #e9ecef;
            --gray-300: #dee2e6;
            --gray-400: #ced4da;
            --gray-500: #adb5bd;
            --gray-600: #6c757d;
            --gray-700: #495057;
            --gray-800: #343a40;
            --gray-900: #212529;
            --border-radius: 10px;
            --border-radius-sm: 6px;
            --box-shadow: 0 5px 15px rgba(0,0,0,0.06);
            --box-shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f8fafc;
            color: var(--gray-800);
            line-height: 1.6;
            font-weight: 400;
        }
        
        .container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Menu Styles */
        .menu {
            width: 280px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            z-index: 100;
            height: 100vh;
            position: fixed;
            overflow-y: auto;
            padding: 24px 0;
            box-shadow: var(--box-shadow-lg);
        }
        
        .menu-container {
            width: 100%;
            border-collapse: collapse;
        }
        
        .profile-container {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.15);
            margin-bottom: 24px;
        }
        
        .profile-container img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255,255,255,0.3);
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .profile-title {
            font-weight: 600;
            margin-top: 16px;
            color: white;
            font-size: 16px;
            letter-spacing: 0.3px;
        }
        
        .profile-subtitle {
            font-size: 13px;
            color: rgba(255,255,255,0.8);
            margin-top: 4px;
        }
        
        .logout-btn {
            width: 100%;
            padding: 12px;
            background: rgba(255,255,255,0.12);
            color: white;
            border: none;
            border-radius: var(--border-radius-sm);
            cursor: pointer;
            margin-top: 16px;
            transition: var(--transition);
            font-weight: 500;
            letter-spacing: 0.3px;
        }
        
        .logout-btn:hover {
            background: rgba(255,255,255,0.2);
            transform: translateY(-1px);
        }
        
        .menu-row {
            border-bottom: none;
        }
        
        .menu-btn {
            padding: 16px 24px;
            display: flex;
            align-items: center;
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            transition: var(--transition);
            border-left: 4px solid transparent;
            font-size: 15px;
        }
        
        .menu-btn:hover {
            background: rgba(255,255,255,0.08);
            color: white;
            border-left-color: rgba(255,255,255,0.4);
        }
        
        .menu-active {
            background: rgba(255,255,255,0.12);
            color: white;
            border-left: 4px solid white;
        }
        
        .menu-btn i {
            width: 20px;
            text-align: center;
            margin-right: 16px;
            font-size: 18px;
        }
        
        .menu-text {
            font-weight: 500;
            letter-spacing: 0.3px;
        }
        
        .non-style-link-menu {
            text-decoration: none;
            display: flex;
            align-items: center;
            color: inherit;
            width: 100%;
        }
        
        /* Main Content Styles */
        .dash-body {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }
        
        .nav-bar {
            background: white;
            padding: 20px 30px;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .nav-bar p {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .date-display {
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--gray-600);
        }
        
        .date-display .heading-sub12 {
            font-weight: 500;
            color: var(--gray-700);
            font-size: 15px;
        }
        
        .btn-label {
            background: var(--primary-light);
            border: none;
            border-radius: var(--border-radius-sm);
            padding: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }
        
        .btn-label:hover {
            background: var(--primary);
        }
        
        .btn-label:hover img {
            filter: brightness(0) invert(1);
        }
        
        /* Medical Container */
        .medical-container {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-bottom: 30px;
            overflow: hidden;
        }
        
        /* Section Cards */
        .section-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 30px;
            margin-bottom: 30px;
            border-top: 4px solid var(--primary);
            transition: var(--transition);
        }
        
        .section-card:hover {
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }
        
        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        /* Records List */
        .records-list {
            margin-top: 20px;
        }
        
        .record-item {
            padding: 24px;
            border-bottom: 1px solid var(--gray-200);
            transition: var(--transition);
            border-radius: var(--border-radius-sm);
            margin-bottom: 16px;
            background: var(--gray-100);
        }
        
        .record-item:hover {
            background: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transform: translateY(-2px);
        }
        
        .record-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .record-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
        
        .record-title {
            font-weight: 600;
            color: var(--primary-dark);
            font-size: 18px;
        }
        
        .record-date {
            font-size: 14px;
            color: var(--gray-600);
            background: var(--gray-200);
            padding: 4px 10px;
            border-radius: 20px;
        }
        
        .record-details {
            margin-bottom: 16px;
        }
        
        .record-detail {
            margin-bottom: 8px;
            display: flex;
            align-items: flex-start;
        }
        
        .detail-label {
            font-weight: 500;
            min-width: 110px;
            color: var(--gray-700);
            font-size: 14px;
        }
        
        .record-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            font-size: 14px;
            color: var(--gray-600);
            padding-top: 12px;
            border-top: 1px solid var(--gray-200);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0.3px;
        }
        
        .status-active {
            background: #e0f8e9;
            color: #28a745;
        }
        
        .status-completed {
            background: #e8eaf6;
            color: #3f51b5;
        }
        
        .status-cancelled {
            background: #ffebee;
            color: #f44336;
        }
        
        .note-type-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            margin-right: 10px;
            letter-spacing: 0.3px;
        }
        
        .note-type-diagnosis {
            background: #ffebee;
            color: #f44336;
        }
        
        .note-type-observation {
            background: #fff8e1;
            color: #ffa000;
        }
        
        .note-type-treatment {
            background: #e8f5e9;
            color: #4caf50;
        }
        
        .note-type-follow_up {
            background: #e3f2fd;
            color: #2196f3;
        }
        
        /* Patient Header */
        .patient-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 30px;
            border-radius: var(--border-radius);
            margin-bottom: 30px;
            box-shadow: var(--box-shadow);
        }
        
        .patient-header h2 {
            font-size: 26px;
            font-weight: 600;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .patient-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 16px;
            margin-top: 20px;
        }
        
        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(255,255,255,0.12);
            padding: 12px 16px;
            border-radius: var(--border-radius-sm);
        }
        
        .info-item i {
            font-size: 16px;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray-500);
        }
        
        .empty-state i {
            font-size: 60px;
            margin-bottom: 20px;
            color: var(--gray-300);
            opacity: 0.7;
        }
        
        .empty-state p {
            margin-bottom: 20px;
            font-size: 16px;
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .record-item {
            animation: fadeIn 0.4s ease forwards;
        }
        
        /* Responsive */
        @media (max-width: 1200px) {
            .menu {
                width: 240px;
            }
            
            .dash-body {
                margin-left: 240px;
                padding: 25px;
            }
        }
        
        @media (max-width: 992px) {
            .menu {
                width: 80px;
            }
            
            .menu-text, .profile-container td:last-child, .logout-btn span {
                display: none;
            }
            
            .profile-container {
                padding: 15px 10px;
            }
            
            .profile-container img {
                width: 50px;
                height: 50px;
            }
            
            .menu-btn {
                justify-content: center;
                padding: 18px 10px;
            }
            
            .menu-btn i {
                margin-right: 0;
                font-size: 20px;
            }
            
            .dash-body {
                margin-left: 80px;
                padding: 20px;
            }
            
            .patient-info {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .nav-bar {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
            
            .date-display {
                align-self: flex-end;
            }
            
            .record-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .record-date {
                margin-top: 5px;
            }
            
            .record-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .dash-body {
                padding: 15px;
            }
            
            .medical-container, .section-card {
                padding: 20px;
            }
        }
        
        @media (max-width: 576px) {
            .menu {
                width: 60px;
            }
            
            .dash-body {
                margin-left: 60px;
            }
            
            .record-detail {
                flex-direction: column;
                gap: 5px;
            }
            
            .detail-label {
                min-width: auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="menu">
            <table class="menu-container" border="0">
                <tr>
                    <td style="padding:10px" colspan="2">
                        <table border="0" class="profile-container">
                            <tr>
                                <td width="30%" style="padding-left:20px">
                                    <img src="../img/user.png" alt="" width="100%" style="border-radius:50%">
                                </td>
                                <td style="padding:0px;margin:0px;">
                                    <p class="profile-title"><?php echo substr($username,0,13) ?>..</p>
                                    <p class="profile-subtitle"><?php echo substr($useremail,0,22) ?></p>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <a href="../logout.php"><button class="logout-btn btn"><i class="fas fa-sign-out-alt"></i> <span>Log out</span></button></a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn">
                        <a href="index.php" class="non-style-link-menu">
                            <i class="fas fa-home"></i>
                            <p class="menu-text">Home</p>
                        </a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn">
                        <a href="doctors.php" class="non-style-link-menu">
                            <i class="fas fa-user-md"></i>
                            <p class="menu-text">All Doctors</p>
                        </a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn">
                        <a href="schedule.php" class="non-style-link-menu">
                            <i class="fas fa-calendar"></i>
                            <p class="menu-text">Scheduled Sessions</p>
                        </a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn">
                        <a href="appointment.php" class="non-style-link-menu">
                            <i class="fas fa-calendar-check"></i>
                            <p class="menu-text">My Bookings</p>
                        </a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-active">
                        <a href="patient_medical_record.php" class="non-style-link-menu">
                            <i class="fas fa-file-medical"></i>
                            <p class="menu-text">Medical Record</p>
                        </a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn">
                        <a href="settings.php" class="non-style-link-menu">
                            <i class="fas fa-cog"></i>
                            <p class="menu-text">Settings</p>
                        </a>
                    </td>
                </tr>
            </table>
        </div>
        
        <div class="dash-body">
            <table border="0" width="100%" style="border-spacing: 0;margin:0;padding:0;">
                <tr>
                    <td colspan="1" class="nav-bar">
                        <p><i class="fas fa-file-medical"></i> Medical Record</p>
                        <div class="date-display">
                            <p style="font-size: 14px;color: var(--gray-600);padding: 0;margin: 0;text-align: right;">
                                Today's Date
                            </p>
                            <p class="heading-sub12" style="padding: 0;margin: 0;">
                                <?php echo date('d/m/Y'); ?>
                            </p>
                            <button class="btn-label">
                                <img src="../img/calendar.svg" width="20">
                            </button>
                        </div>
                    </td>
                </tr>
                
                <tr>
                    <td colspan="4">
                        <div class="medical-container">
                            <!-- Patient Header -->
                            <div class="patient-header">
                                <h2><i class="fas fa-user-injured"></i> Medical Record for <?php echo $username; ?></h2>
                                <div class="patient-info">
                                    <div class="info-item">
                                        <i class="fas fa-envelope"></i>
                                        <span><?php echo $useremail; ?></span>
                                    </div>
                                    <div class="info-item">
                                        <i class="fas fa-id-card"></i>
                                        <span>ID: <?php echo $userid; ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Prescriptions Section -->
                            <div class="section-card">
                                <h3 class="section-title"><i class="fas fa-prescription"></i> Prescriptions</h3>
                                
                                <div class="records-list" id="prescriptionsList">
                                    <?php if (count($prescriptions) > 0): ?>
                                        <?php foreach ($prescriptions as $prescription): ?>
                                            <div class="record-item">
                                                <div class="record-header">
                                                    <span class="record-title"><?php echo htmlspecialchars($prescription['medication_name']); ?></span>
                                                    <span class="record-date"><?php echo date('d/m/Y', strtotime($prescription['prescription_date'])); ?></span>
                                                </div>
                                                
                                                <div class="record-details">
                                                    <div class="record-detail">
                                                        <span class="detail-label">Dosage:</span>
                                                        <span><?php echo htmlspecialchars($prescription['dosage']); ?></span>
                                                    </div>
                                                    <div class="record-detail">
                                                        <span class="detail-label">Frequency:</span>
                                                        <span><?php echo htmlspecialchars($prescription['frequency']); ?></span>
                                                    </div>
                                                    <div class="record-detail">
                                                        <span class="detail-label">Duration:</span>
                                                        <span><?php echo htmlspecialchars($prescription['duration']); ?></span>
                                                    </div>
                                                    <div class="record-detail">
                                                        <span class="detail-label">Instructions:</span>
                                                        <span><?php echo htmlspecialchars($prescription['instructions']); ?></span>
                                                    </div>
                                                </div>
                                                
                                                <div class="record-footer">
                                                    <div>
                                                        <span class="status-badge status-<?php echo $prescription['status']; ?>">
                                                            <?php echo $prescription['status'] === 'active' ? 'Active' : 'Completed'; ?>
                                                        </span>
                                                    </div>
                                                    <div>
                                                        Prescribed by Dr. <?php echo htmlspecialchars($prescription['docname']); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <i class="fas fa-prescription"></i>
                                            <p>No prescriptions recorded.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Medical Notes Section -->
                            <div class="section-card">
                                <h3 class="section-title"><i class="fas fa-notes-medical"></i> Notes Médicales</h3>
                                
                                <div class="records-list" id="notesList">
                                    <?php if (count($medical_notes) > 0): ?>
                                        <?php foreach ($medical_notes as $note): ?>
                                            <div class="record-item">
                                                <div class="record-header">
                                                    <div>
                                                        <span class="note-type-badge note-type-<?php echo $note['note_type']; ?>">
                                                            <?php 
                                                                switch($note['note_type']) {
                                                                    case 'diagnosis': echo 'Diagnosis'; break;
                                                                    case 'observation': echo 'Observation'; break;
                                                                    case 'treatment': echo 'Treatment'; break;
                                                                    case 'follow_up': echo 'Follow-up'; break;
                                                                    default: echo ucfirst(str_replace('_', ' ', $note['note_type']));
                                                                }
                                                            ?>
                                                        </span>
                                                        <span class="record-title">Medical Note</span>
                                                    </div>
                                                    <span class="record-date"><?php echo date('d/m/Y', strtotime($note['created_at'])); ?></span>
                                                </div>
                                                
                                                <div class="record-details">
                                                    <p><?php echo nl2br(htmlspecialchars($note['note_text'])); ?></p>
                                                </div>
                                                
                                                <div class="record-footer">
                                                    <span>Added by Dr. <?php echo htmlspecialchars($note['docname']); ?></span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div class="empty-state">
                                            <i class="fas fa-notes-medical"></i>
                                            <p>No medical notes recorded.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <script>
        // Add subtle animations to page elements
        document.addEventListener('DOMContentLoaded', function() {
            const recordItems = document.querySelectorAll('.record-item');
            recordItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.1}s`;
            });
        });
    </script>
</body>
</html>
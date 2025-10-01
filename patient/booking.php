<?php
session_start();

if(isset($_SESSION["user"])){
    if(($_SESSION["user"])=="" or $_SESSION['usertype']!='p'){
        header("location: ../login.php");
    } else {
        $useremail=$_SESSION["user"];
    }
} else {
    header("location: ../login.php");
}

// Import database connection
include("../connection.php");

// Get patient information
$sqlmain= "select * from patient where pemail=?";
$stmt = $database->prepare($sqlmain);
$stmt->bind_param("s",$useremail);
$stmt->execute();
$result = $stmt->get_result();
$userfetch=$result->fetch_assoc();
$userid= $userfetch["pid"];
$username=$userfetch["pname"];

// Check if schedule ID is provided
if(!isset($_GET['id']) || empty($_GET['id'])){
    header("location: schedule.php");
    exit();
}

$scheduleid = $_GET['id'];

// Get schedule details
$sql_schedule = "SELECT s.*, d.docname, d.specialties, spec.sname as specialty_name 
                 FROM schedule s 
                 JOIN doctor d ON s.docid = d.docid 
                 JOIN specialties spec ON d.specialties = spec.id 
                 WHERE s.scheduleid = ?";
$stmt = $database->prepare($sql_schedule);
$stmt->bind_param("i", $scheduleid);
$stmt->execute();
$schedule_result = $stmt->get_result();

if($schedule_result->num_rows == 0){
    header("location: schedule.php");
    exit();
}

$schedule = $schedule_result->fetch_assoc();

// Get available time slots for this schedule
$sql_slots = "SELECT 
                TIME_FORMAT(s.start_time, '%H:%i') as schedule_start,
                TIME_FORMAT(s.end_time, '%H:%i') as schedule_end,
                s.slot_duration,
                s.nop as total_slots,
                s.scheduledate,
                COUNT(a.appoid) as booked_slots,
                s.nop - COUNT(a.appoid) as available_slots
              FROM schedule s
              LEFT JOIN appointment a ON s.scheduleid = a.scheduleid AND a.appodate = s.scheduledate
              WHERE s.scheduleid = ?
              GROUP BY s.scheduleid";
$stmt = $database->prepare($sql_slots);
$stmt->bind_param("i", $scheduleid);
$stmt->execute();
$slots_result = $stmt->get_result();
$slots_info = $slots_result->fetch_assoc();

// Calculate available time slots
$available_slots = [];
$start_time = strtotime($slots_info['schedule_start']);
$end_time = strtotime($slots_info['schedule_end']);
$slot_duration = $slots_info['slot_duration'] * 60; // Convert to seconds

$current_time = $start_time;
while ($current_time + $slot_duration <= $end_time) {
    $slot_start = date('H:i:s', $current_time);
    $slot_end = date('H:i:s', $current_time + $slot_duration);
    
    // Check how many appointments already exist for this time slot
    $sql_count = "SELECT COUNT(*) as count FROM appointment 
                  WHERE scheduleid = ? AND appodate = ? AND start_time = ?";
    $stmt = $database->prepare($sql_count);
    $stmt->bind_param("iss", $scheduleid, $slots_info['scheduledate'], $slot_start);
    $stmt->execute();
    $count_result = $stmt->get_result();
    $count = $count_result->fetch_assoc()['count'];
    
    if ($count < $slots_info['total_slots']) {
        $available_slots[] = [
            'start' => $slot_start,
            'end' => $slot_end,
            'available' => $slots_info['total_slots'] - $count
        ];
    }
    
    $current_time += $slot_duration;
}

// Handle form submission
$booking_success = false;
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    $selected_time = $_POST['appointment_time'];
    
    // Validate selected time
    $valid_time = false;
    foreach ($available_slots as $slot) {
        if ($slot['start'] == $selected_time) {
            $valid_time = true;
            break;
        }
    }
    
    if (!$valid_time) {
        $error_message = "Veuillez sélectionner un créneau horaire valide.";
    } else {
        // Get next appointment number
        $sql_next_num = "SELECT COALESCE(MAX(apponum), 0) + 1 as next_num 
                         FROM appointment 
                         WHERE scheduleid = ? AND appodate = ?";
        $stmt = $database->prepare($sql_next_num);
        $stmt->bind_param("is", $scheduleid, $slots_info['scheduledate']);
        $stmt->execute();
        $next_num_result = $stmt->get_result();
        $next_num = $next_num_result->fetch_assoc()['next_num'];
        
        // Calculate end time
        $end_time = date('H:i:s', strtotime($selected_time) + ($slot_duration));
        
        // Insert appointment
        $sql_insert = "INSERT INTO appointment (pid, apponum, scheduleid, appodate, start_time, end_time, status) 
                       VALUES (?, ?, ?, ?, ?, ?, 'scheduled')";
        $stmt = $database->prepare($sql_insert);
        $stmt->bind_param("iiisss", $userid, $next_num, $scheduleid, $slots_info['scheduledate'], $selected_time, $end_time);
        
        if ($stmt->execute()) {
            $appointment_id = $database->insert_id;
            $booking_success = true;
            
            // Create notification
            $notification_msg = "Nouveau rendez-vous réservé avec Dr. " . $schedule['docname'] . " le " . $slots_info['scheduledate'] . " à " . substr($selected_time, 0, 5);
            $sql_notif = "INSERT INTO notifications (user_id, user_type, title, message, type, related_id, priority) 
                          VALUES (?, 'patient', 'Rendez-vous confirmé', ?, 'appointment', ?, 'medium')";
            $stmt = $database->prepare($sql_notif);
            $stmt->bind_param("isi", $userid, $notification_msg, $appointment_id);
            $stmt->execute();
        } else {
            $error_message = "Erreur lors de la réservation. Veuillez réessayer.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../css/animations.css">  
    <link rel="stylesheet" href="../css/main.css">  
    <link rel="stylesheet" href="../css/admin.css">
    <title>Réservation</title>
    <style>
        .popup {
            animation: transitionIn-Y-bottom 0.5s;
        }
        .time-slot {
            padding: 10px;
            margin: 5px;
            border: 1px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .time-slot:hover {
            background-color: #f0f8ff;
            border-color: #4a6bdf;
        }
        .time-slot.selected {
            background-color: #4a6bdf;
            color: white;
            border-color: #4a6bdf;
        }
        .time-slot.unavailable {
            background-color: #f8d7da;
            color: #721c24;
            cursor: not-allowed;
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
                            <td style="padding:0;margin:0;">
                                <p class="profile-title"><?php echo substr($username,0,13) ?>..</p>
                                <p class="profile-subtitle"><?php echo substr($useremail,0,22) ?></p>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="2">
                                <a href="../logout.php"><input type="button" value="Déconnexion" class="logout-btn btn-primary-soft btn"></a>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="menu-row">
                <td class="menu-btn menu-icon-home">
                    <a href="index.php" class="non-style-link-menu"><div><p class="menu-text">Accueil</p></div></a>
                </td>
            </tr>
            <tr class="menu-row">
                <td class="menu-btn menu-icon-doctor">
                    <a href="doctors.php" class="non-style-link-menu"><div><p class="menu-text">Tous les médecins</p></div></a>
                </td>
            </tr>
            <tr class="menu-row">
                <td class="menu-btn menu-icon-session">
                    <a href="schedule.php" class="non-style-link-menu"><div><p class="menu-text">Sessions programmées</p></div></a>
                </td>
            </tr>
            <tr class="menu-row">
                <td class="menu-btn menu-icon-appoinment menu-active menu-icon-appoinment-active">
                    <a href="appointment.php" class="non-style-link-menu non-style-link-menu-active"><div><p class="menu-text">Mes réservations</p></div></a>
                </td>
            </tr>
            <tr class="menu-row">
                <td class="menu-btn menu-icon-settings">
                    <a href="settings.php" class="non-style-link-menu"><div><p class="menu-text">Paramètres</p></div></a>
                </td>
            </tr>
        </table>
    </div>

    <div class="dash-body">
        <table border="0" width="100%" style="border-spacing:0;margin:0;padding:0;margin-top:25px;">
            <tr>
                <td width="13%">
                    <a href="schedule.php"><button class="login-btn btn-primary-soft btn btn-icon-back" style="padding:11px 0;margin-left:20px;width:125px">Retour</button></a>
                </td>
                <td>
                    <p style="font-size:23px;padding-left:12px;font-weight:600;">Réserver un rendez-vous</p>
                </td>
                <td width="15%">
                    <p style="font-size:14px;color:rgb(119,119,119);text-align:right;">Date du jour</p>
                    <p class="heading-sub12" style="padding:0;margin:0;"><?php echo date('Y-m-d'); ?></p>
                </td>
                <td width="10%">
                    <button class="btn-label" style="display:flex;justify-content:center;align-items:center;"><img src="../img/calendar.svg" width="100%"></button>
                </td>
            </tr>
            <tr>
                <td colspan="4" style="padding-top:10px;width:100%;">
                    <p class="heading-main12" style="margin-left:45px;font-size:18px;color:rgb(49,49,49)">Détails de la session</p>
                </td>
            </tr>
            <tr>
                <td colspan="4">
                    <center>
                        <div class="dashboard-items" style="width:80%;margin:20px;padding:20px;">
                            <?php if ($booking_success): ?>
                                <div class="popup" style="text-align:center;">
                                    <br><br>
                                    <h2 style="color:#28a745;">Réservation réussie !</h2>
                                    <p>Votre rendez-vous a été confirmé avec succès.</p>
                                    <p><strong>Médecin:</strong> Dr. <?php echo $schedule['docname']; ?> (<?php echo $schedule['specialty_name']; ?>)</p>
                                    <p><strong>Date:</strong> <?php echo $slots_info['scheduledate']; ?></p>
                                    <p><strong>Heure:</strong> <?php echo substr($selected_time, 0, 5); ?></p>
                                    <br>
                                    <a href="appointment.php" class="non-style-link">
                                        <button class="login-btn btn-primary btn" style="padding:10px 25px;">Voir mes rendez-vous</button>
                                    </a>
                                    <br><br>
                                </div>
                            <?php elseif (!empty($error_message)): ?>
                                <div class="popup" style="text-align:center;color:#dc3545;">
                                    <br><br>
                                    <h2>Erreur</h2>
                                    <p><?php echo $error_message; ?></p>
                                    <br>
                                    <a href="booking.php?id=<?php echo $scheduleid; ?>" class="non-style-link">
                                        <button class="login-btn btn-primary btn" style="padding:10px 25px;">Réessayer</button>
                                    </a>
                                    <br><br>
                                </div>
                            <?php else: ?>
                                <div style="text-align:left;">
                                    <h2><?php echo $schedule['title']; ?></h2>
                                    <p><strong>Médecin:</strong> Dr. <?php echo $schedule['docname']; ?> (<?php echo $schedule['specialty_name']; ?>)</p>
                                    <p><strong>Date:</strong> <?php echo $slots_info['scheduledate']; ?></p>
                                    <p><strong>Heure de début:</strong> <?php echo substr($slots_info['schedule_start'], 0, 5); ?></p>
                                    <p><strong>Heure de fin:</strong> <?php echo substr($slots_info['schedule_end'], 0, 5); ?></p>
                                    <p><strong>Durée des consultations:</strong> <?php echo $slots_info['slot_duration']; ?> minutes</p>
                                    
                                    <hr style="margin:20px 0;">
                                    
                                    <h3>Choisissez un créneau horaire:</h3>
                                    
                                    <form method="POST" action="">
                                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:10px;margin:20px 0;">
                                            <?php foreach ($available_slots as $slot): ?>
                                                <label class="time-slot <?php echo ($slot['available'] == 0) ? 'unavailable' : ''; ?>">
                                                    <input type="radio" name="appointment_time" value="<?php echo $slot['start']; ?>" 
                                                           <?php echo ($slot['available'] == 0) ? 'disabled' : 'required'; ?>>
                                                    <?php echo substr($slot['start'], 0, 5); ?><br>
                                                    <small><?php echo $slot['available']; ?> place(s) dispo</small>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        
                                        <?php if (count($available_slots) > 0): ?>
                                            <button type="submit" name="book_appointment" class="login-btn btn-primary btn" style="padding:15px 30px;font-size:16px;">
                                                Confirmer la réservation
                                            </button>
                                        <?php else: ?>
                                            <p style="color:#dc3545;text-align:center;padding:20px;">
                                                Aucun créneau disponible pour cette session.
                                            </p>
                                            <a href="schedule.php" class="non-style-link">
                                                <button type="button" class="login-btn btn-primary-soft btn" style="padding:15px 30px;">
                                                    Retour aux sessions
                                                </button>
                                            </a>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </center>
                </td>
            </tr>
        </table>
    </div>
</div>

<script>
// Add interactivity to time slots
document.addEventListener('DOMContentLoaded', function() {
    const timeSlots = document.querySelectorAll('.time-slot:not(.unavailable)');
    
    timeSlots.forEach(slot => {
        slot.addEventListener('click', function() {
            // Remove selected class from all slots
            timeSlots.forEach(s => s.classList.remove('selected'));
            
            // Add selected class to clicked slot
            this.classList.add('selected');
            
            // Check the radio button
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
            }
        });
    });
});
</script>
</body>
</html>
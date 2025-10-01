<?php
session_start();

if(isset($_SESSION["user"])){
    if(($_SESSION["user"])=="" or $_SESSION['usertype']!='d'){
        header("location: ../login.php");
        exit();
    }else{
        $useremail=$_SESSION["user"];
    }
}else{
    header("location: ../login.php");
    exit();
}

// Set timezone to Cameroon
date_default_timezone_set('Africa/Douala');
$currentDateTime = new DateTime();
$currentDate = $currentDateTime->format('Y-m-d');
$currentTime = $currentDateTime->format('H:i:s');

//import database
include("../connection.php");

// Get doctor info using prepared statement
$sqlmain = "SELECT * FROM doctor WHERE docemail = ?";
$stmt = $database->prepare($sqlmain);
$stmt->bind_param("s", $useremail);
$stmt->execute();
$userrow = $stmt->get_result();
$userfetch = $userrow->fetch_assoc();
$userid = $userfetch["docid"];
$username = $userfetch["docname"];
$stmt->close();

// Check for active appointments
$activeAppointment = false;
$activeAppointmentId = null;
$activeAppointmentData = null;
$callStarted = false;
$callStartTime = null;

$sqlmain = "SELECT appointment.appoid, schedule.scheduleid, schedule.title, doctor.docname, 
                  patient.pname, schedule.scheduledate, schedule.scheduletime, 
                  appointment.apponum, appointment.appodate, appointment.start_time, 
                  appointment.end_time, appointment.status, patient.pid as patient_id,
                  appointment.call_started, appointment.call_start_time
           FROM schedule 
           INNER JOIN appointment ON schedule.scheduleid=appointment.scheduleid 
           INNER JOIN patient ON patient.pid=appointment.pid 
           INNER JOIN doctor ON schedule.docid=doctor.docid  
           WHERE doctor.docid=? AND appointment.status = 'scheduled' AND schedule.scheduledate = ?";

$stmt = $database->prepare($sqlmain);
$stmt->bind_param("is", $userid, $currentDate);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $appointmentDate = $row['scheduledate'];
        $startTime = $row['start_time'];
        $endTime = $row['end_time'];
        
        // Check if current appointment is active (within time range)
        $appointmentStart = DateTime::createFromFormat('Y-m-d H:i:s', $appointmentDate . ' ' . $startTime);
        $appointmentEnd = DateTime::createFromFormat('Y-m-d H:i:s', $appointmentDate . ' ' . $endTime);
        
        // Allow call 5 minutes before and 30 minutes after scheduled time
        $earlyStart = clone $appointmentStart;
        $earlyStart->modify('-5 minutes');
        $lateEnd = clone $appointmentEnd;
        $lateEnd->modify('+30 minutes');
        
        if ($currentDateTime >= $earlyStart && $currentDateTime <= $lateEnd) {
            $activeAppointment = true;
            $activeAppointmentId = $row['appoid'];
            $activeAppointmentData = $row;
            $callStarted = $row['call_started'];
            $callStartTime = $row['call_start_time'];
            
            // Check if call is still valid (started within last 2 hours)
            if ($callStarted && $callStartTime) {
                $callStartDateTime = DateTime::createFromFormat('Y-m-d H:i:s', $callStartTime);
                $callEndTime = clone $callStartDateTime;
                $callEndTime->modify('+2 hours');
                
                if ($currentDateTime > $callEndTime) {
                    // Call has expired, reset status
                    $callStarted = false;
                    $sql_reset_call = "UPDATE appointment SET call_started = 0 WHERE appoid = ?";
                    $stmt_reset = $database->prepare($sql_reset_call);
                    $stmt_reset->bind_param("i", $activeAppointmentId);
                    $stmt_reset->execute();
                    $stmt_reset->close();
                }
            }
            break;
        }
    }
}
$stmt->close();

// Get total appointments count for display
$sql_count = "SELECT COUNT(*) as total FROM schedule 
              INNER JOIN appointment ON schedule.scheduleid=appointment.scheduleid 
              INNER JOIN patient ON patient.pid=appointment.pid 
              INNER JOIN doctor ON schedule.docid=doctor.docid  
              WHERE doctor.docid=?";
$stmt_count = $database->prepare($sql_count);
$stmt_count->bind_param("i", $userid);
$stmt_count->execute();
$count_result = $stmt_count->get_result();
$total_appointments = $count_result->fetch_assoc()['total'];
$stmt_count->close();

// Handle filter
$filter_date = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['filter']) && !empty($_POST['sheduledate'])) {
    $filter_date = filter_var($_POST['sheduledate'], FILTER_SANITIZE_STRING);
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        
    <title>Rendez-vous</title>
    <style>
        .popup{
            animation: transitionIn-Y-bottom 0.5s;
        }
        .sub-table{
            animation: transitionIn-Y-bottom 0.5s;
        }
        
        /* MiroTalk Integration Styles */
        .call-button-container {
            text-align: center;
            margin: 30px 0;
        }
        
        .call-button {
            padding: 15px 30px;
            background: #4a6bdf;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 18px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(74, 107, 223, 0.3);
        }
        
        .call-button:hover {
            background: #3a5bc7;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(74, 107, 223, 0.4);
        }
        
        .call-button:disabled {
            background: #cccccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .call-button i {
            margin-right: 10px;
        }
        
        .mirotalk-fullscreen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: white;
            z-index: 9999;
            display: none;
        }
        
        .mirotalk-header {
            background: #4a6bdf;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .mirotalk-title {
            font-size: 20px;
            font-weight: 600;
        }
        
        .close-call {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .close-call:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .mirotalk-frame {
            width: 100%;
            height: calc(100% - 60px);
            border: none;
        }
        
        .appointment-status {
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
            display: inline-block;
            margin-top: 5px;
        }
        
        .status-scheduled {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-in-progress {
            background-color: #d1ecf1;
            color: #0c5460;
        }
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        /* Prescription Button Styles */
        .btn-prescription {
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 8px 15px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        
        .btn-prescription:hover {
            background-color: #218838;
        }
        
        .btn-prescription:disabled {
            background-color: #6c757d;
            cursor: not-allowed;
        }
        
        /* Call Started Button Style */
        .call-started {
            background-color: #28a745 !important;
        }
        
        .call-started:hover {
            background-color: #218838 !important;
        }
        
        /* Notification Styles */
        #notifications {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 10000;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; transform: translateY(0); }
            to { opacity: 0; transform: translateY(-20px); }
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
                                <td width="30%" style="padding-left:20px" >
                                    <img src="../img/user.png" alt="" width="100%" style="border-radius:50%">
                                </td>
                                <td style="padding:0px;margin:0px;">
                                    <p class="profile-title"><?php echo substr($username,0,13)  ?>..</p>
                                    <p class="profile-subtitle"><?php echo substr($useremail,0,22)  ?></p>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <a href="../logout.php" ><input type="button" value="Se déconnecter" class="logout-btn btn-primary-soft btn"></a>
                                </td>
                            </tr>
                    </table>
                    </td>
                </tr>
                <tr class="menu-row" >
                    <td class="menu-btn menu-icon-dashbord " >
                        <a href="index.php" class="non-style-link-menu "><div><p class="menu-text">Tableau de bord</p></a></div></a>
                    </td>
                </tr>
                <tr class="menu-row">
                    <td class="menu-btn menu-icon-appoinment  menu-active menu-icon-appoinment-active">
                        <a href="appointment.php" class="non-style-link-menu non-style-link-menu-active"><div><p class="menu-text">Mes Rendez-vous</p></a></div>
                    </td>
                </tr>
                
                <tr class="menu-row" >
                    <td class="menu-btn menu-icon-session">
                        <a href="schedule.php" class="non-style-link-menu"><div><p class="menu-text">Mes Séances</p></div></a>
                    </td>
                </tr>
                <tr class="menu-row" >
                    <td class="menu-btn menu-icon-patient">
                        <a href="patient.php" class="non-style-link-menu"><div><p class="menu-text">Mes Patients</p></a></div>
                    </td>
                </tr>
                <tr class="menu-row" >
                    <td class="menu-btn menu-icon-settings">
                        <a href="settings.php" class="non-style-link-menu"><div><p class="menu-text">Paramètres</p></a></div>
                    </td>
                </tr>
                
            </table>
        </div>
        <div class="dash-body">
            <table border="0" width="100%" style=" border-spacing: 0;margin:0;padding:0;margin-top:25px; ">
                <tr >
                    <td width="13%" >
                    <a href="appointment.php" ><button  class="login-btn btn-primary-soft btn btn-icon-back"  style="padding-top:11px;padding-bottom:11px;margin-left:20px;width:125px"><font class="tn-in-text">Retour</font></button></a>
                    </td>
                    <td>
                        <p style="font-size: 23px;padding-left:12px;font-weight: 600;">Gestionnaire de Rendez-vous</p>
                                           
                    </td>
                    <td width="15%">
                        <p style="font-size: 14px;color: rgb(119, 119, 119);padding: 0;margin: 0;text-align: right;">
                            Date d'aujourd'hui
                        </p>
                        <p class="heading-sub12" style="padding: 0;margin: 0;">
                            <?php echo $currentDate; ?>
                        </p>
                    </td>
                    <td width="10%">
                        <button  class="btn-label"  style="display: flex;justify-content: center;align-items: center;"><img src="../img/calendar.svg" width="100%"></button>
                    </td>
                </tr>
               
                <tr>
                    <td colspan="4" style="padding-top:10px;width: 100%;" >
                    
                        <p class="heading-main12" style="margin-left: 45px;font-size:18px;color:rgb(49, 49, 49)">Mes Rendez-vous (<?php echo $total_appointments; ?>)</p>
                    </td>
                    
                </tr>
                <tr>
                    <td colspan="4" style="padding-top:0px;width: 100%;" >
                        <center>
                        <table class="filter-container" border="0" >
                        <tr>
                           <td width="10%"></td> 
                        <td width="5%" style="text-align: center;">
                        Date:
                        </td>
                        <td width="30%">
                        <form action="" method="post">
                            
                            <input type="date" name="sheduledate" id="date" class="input-text filter-container-items" style="margin: 0;width: 95%;" value="<?php echo htmlspecialchars($filter_date); ?>">

                        </td>
                        
                    <td width="12%">
                        <input type="submit"  name="filter" value=" Filtrer" class=" btn-primary-soft btn button-icon btn-filter"  style="padding: 15px; margin :0;width:100%">
                        </form>
                    </td>
                    <td width="12%">
                        <a href="appointment.php" class="non-style-link"><button  class="btn-primary-soft btn button-icon btn-filter"  style="padding: 15px; margin :0;width:100%">Réinitialiser</button></a>
                    </td>
                    </tr>
                            </table>

                        </center>
                    </td>
                    
                </tr>
                
                <!-- Call Button - Only show if there's an active appointment -->
                <?php if ($activeAppointment): ?>
                <tr>
                    <td colspan="4">
                        <div class="call-button-container">
                            <?php if ($callStarted): ?>
                                <button class="call-button call-started" id="video-call-button">
                                    <i class="fas fa-phone"></i> Rejoindre la consultation en cours
                                </button>
                                <p style="margin-top: 10px; color: #28a745;">
                                    <i class="fas fa-info-circle"></i> <?php echo htmlspecialchars($activeAppointmentData['pname']); ?> a déjà rejoint la consultation
                                </p>
                            <?php else: ?>
                                <button class="call-button" id="video-call-button">
                                    <i class="fas fa-video"></i> Démarrer la consultation
                                </button>
                                <p style="margin-top: 10px; color: #4a6bdf;">
                                    <i class="fas fa-info-circle"></i> Consultation avec <?php echo htmlspecialchars($activeAppointmentData['pname']); ?> disponible
                                </p>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php else: ?>
                <tr>
                    <td colspan="4">
                        <div class="call-button-container">
                            <button class="call-button" disabled>
                                <i class="fas fa-video"></i> Consultation non disponible
                            </button>
                            <p style="margin-top: 10px; color: #666;">
                                <i class="fas fa-info-circle"></i> L'appel vidéo sera disponible 5 minutes avant le rendez-vous
                            </p>
                        </div>
                    </td>
                </tr>
                <?php endif; ?>
                
                <?php
                    // Build the main query for appointments
                    $sqlmain = "SELECT appointment.appoid, schedule.scheduleid, schedule.title, doctor.docname, 
                               patient.pname, schedule.scheduledate, schedule.scheduletime, 
                               appointment.apponum, appointment.appodate, appointment.start_time, 
                               appointment.end_time, appointment.status, patient.pid as patient_id
                        FROM schedule 
                        INNER JOIN appointment ON schedule.scheduleid=appointment.scheduleid 
                        INNER JOIN patient ON patient.pid=appointment.pid 
                        INNER JOIN doctor ON schedule.docid=doctor.docid  
                        WHERE doctor.docid = ?";

                    if(!empty($filter_date)){
                        $sqlmain .= " AND schedule.scheduledate = ?";
                        $stmt_main = $database->prepare($sqlmain);
                        $stmt_main->bind_param("is", $userid, $filter_date);
                    } else {
                        $stmt_main = $database->prepare($sqlmain);
                        $stmt_main->bind_param("i", $userid);
                    }
                    
                    $stmt_main->execute();
                    $result = $stmt_main->get_result();
                ?>
                  
                <tr>
                   <td colspan="4">
                       <center>
                        <div class="abc scroll">
                        <table width="93%" class="sub-table scrolldown" border="0">
                        <thead>
                        <tr>
                                <th class="table-headin">
                                    Nom du patient
                                </th>
                                <th class="table-headin">
                                    Numéro de rendez-vous
                                </th>
                                <th class="table-headin">
                                    Titre de la séance
                                </th>
                                <th class="table-headin">
                                    Date et heure de la séance
                                </th>
                                <th class="table-headin">
                                    Date du rendez-vous
                                </th>
                                <th class="table-headin">
                                    Statut
                                </th>
                                <th class="table-headin">
                                    Actions
                                </th>
                        </tr>
                        </thead>
                        <tbody>
                        
                            <?php
                                if(!$result || $result->num_rows == 0){
                                    echo '<tr>
                                    <td colspan="7">
                                    <br><br><br><br>
                                    <center>
                                    <img src="../img/notfound.svg" width="25%">
                                    
                                    <br>
                                    <p class="heading-main12" style="margin-left: 45px;font-size:20px;color:rgb(49, 49, 49)">Nous n\'avons trouvé aucun résultat correspondant à vos mots-clés !</p>
                                    <a class="non-style-link" href="appointment.php"><button  class="login-btn btn-primary-soft btn"  style="display: flex;justify-content: center;align-items: center;margin-left:20px;">&nbsp; Afficher tous les rendez-vous &nbsp;</font></button>
                                    </a>
                                    </center>
                                    <br><br><br><br>
                                    </td>
                                    </tr>';
                                    
                                } else {
                                    while($row = $result->fetch_assoc()){
                                        $appoid = $row["appoid"];
                                        $scheduleid = $row["scheduleid"];
                                        $title = $row["title"];
                                        $docname = $row["docname"];
                                        $scheduledate = $row["scheduledate"];
                                        $scheduletime = $row["scheduletime"];
                                        $pname = $row["pname"];
                                        $apponum = $row["apponum"];
                                        $appodate = $row["appodate"];
                                        $start_time = $row["start_time"];
                                        $end_time = $row["end_time"];
                                        $status = $row["status"];
                                        $patient_id = $row["patient_id"];
                                        
                                        // Determine status class
                                        $status_class = "status-" . str_replace(' ', '-', $status);
                                        $status_text = ucfirst($status);
                                        
                                        echo '<tr >
                                            <td style="font-weight:600;"> &nbsp;'.
                                            
                                            htmlspecialchars(substr($pname,0,25))
                                            .'</td >
                                            <td style="text-align:center;font-size:23px;font-weight:500; color: var(--btnnicetext);">
                                            '.htmlspecialchars($apponum).'
                                            
                                            </td>
                                            <td>
                                            '.htmlspecialchars(substr($title,0,15)).'
                                            </td>
                                            <td style="text-align:center;;">
                                                '.htmlspecialchars(substr($scheduledate,0,10)).' @'.htmlspecialchars(substr($start_time,0,5)).'-'.htmlspecialchars(substr($end_time,0,5)).'
                                            </td>
                                            
                                            <td style="text-align:center;">
                                                '.htmlspecialchars($appodate).'
                                            </td>
                                            
                                            <td style="text-align:center;">
                                                <span class="appointment-status '.htmlspecialchars($status_class).'">'.htmlspecialchars($status_text).'</span>
                                            </td>

                                            <td>
                                            <div style="display:flex;justify-content: center;">';
                                            
                                            // Prescription button - shown for all statuses but only enabled for completed appointments
                                            $prescriptionDisabled = ($status != 'completed') ? 'disabled' : '';
                                            $prescriptionTitle = ($status != 'completed') ? 'Prescription disponible seulement pour les rendez-vous terminés' : 'Créer une prescription';
                                            
                                            echo '<a href="create_prescription.php?appoid='.$appoid.'&patient_id='.$patient_id.'&patient_name='.urlencode($pname).'" class="non-style-link" '.($status != 'completed' ? 'onclick="return false;"' : '').'>';
                                            echo '<button class="btn-prescription" '.$prescriptionDisabled.' title="'.$prescriptionTitle.'" style="padding: 8px 15px;">';
                                            echo '<i class="fas fa-file-medical"></i> Prescription';
                                            echo '</button>';
                                            echo '</a>';
                                            
                                            echo '</div>
                                            </td>
                                        </tr>';
                                    }
                                }
                                $stmt_main->close();
                            ?>
 
                            </tbody>

                        </table>
                        </div>
                        </center>
                   </td> 
                </tr>
                       
            </table>
            
            <!-- MiroTalk Full Screen Video Conference -->
            <div id="mirotalk-fullscreen" class="mirotalk-fullscreen">
                <div class="mirotalk-header">
                    <div class="mirotalk-title">Consultation avec <?php echo $activeAppointment ? htmlspecialchars($activeAppointmentData['pname']) : 'Patient'; ?></div>
                    <button class="close-call" id="close-call-button">
                        <i class="fas fa-times"></i> Terminer l'appel
                    </button>
                </div>
                <iframe 
                    id="mirotalk-frame"
                    class="mirotalk-frame"
                    allow="camera; microphone; display-capture; fullscreen; clipboard-read; clipboard-write; web-share; autoplay"
                    src=""
                ></iframe>
            </div>
            
        </div>
    </div>
    
    <!-- Notifications dynamiques -->
    <div id="notifications"></div>
    
    <script>
        // Check if the appointment time has arrived
        let currentActiveAppointmentId = <?php echo $activeAppointmentId ? $activeAppointmentId : 'null'; ?>;
        let currentCallStarted = <?php echo $callStarted ? 'true' : 'false'; ?>;
        let isInCall = false;

        function checkAppointmentTime() {
            fetch('check_appointment_time_doctor.php')
                .then(response => response.json())
                .then(data => {
                    console.log('Appointment time check:', data);
                    
                    // Only reload if there's a change in appointment status AND we're not in a call
                    if (data.active && data.appointmentId !== currentActiveAppointmentId && !isInCall) {
                        currentActiveAppointmentId = data.appointmentId;
                        window.location.reload();
                    } else if (!data.active && currentActiveAppointmentId !== null && !isInCall) {
                        // Appointment ended, reload to update UI
                        currentActiveAppointmentId = null;
                        window.location.reload();
                    }
                })
                .catch(err => console.error('Error checking appointment time:', err));
        }

        // Function to check if call has been started by the patient
        function checkCallStatus() {
            if (!currentActiveAppointmentId) return;
            
            fetch('check_call_status.php?appoid=' + currentActiveAppointmentId)
                .then(response => response.json())
                .then(data => {
                    if (data.call_started && !currentCallStarted && !isInCall) {
                        // Call has been started by the patient, reload to update UI
                        currentCallStarted = true;
                        window.location.reload();
                    } else if (!data.call_started && currentCallStarted && !isInCall) {
                        // Call has been ended, reload to update UI
                        currentCallStarted = false;
                        window.location.reload();
                    }
                })
                .catch(err => console.error('Error checking call status:', err));
        }

        // Notification system
        function showNotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.style.cssText = `
                padding: 15px 20px;
                margin-bottom: 10px;
                border-radius: 5px;
                color: white;
                font-weight: 500;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                animation: fadeIn 0.3s ease;
            `;
            
            if (type === 'success') {
                notification.style.background = '#4CAF50';
            } else if (type === 'error') {
                notification.style.background = '#F44336';
            } else {
                notification.style.background = '#2196F3';
            }
            
            notification.textContent = message;
            
            const notificationsContainer = document.getElementById('notifications');
            notificationsContainer.appendChild(notification);
            
            // Auto remove after 5 seconds
            setTimeout(() => {
                notification.style.animation = 'fadeOut 0.3s ease';
                setTimeout(() => {
                    notificationsContainer.removeChild(notification);
                }, 300);
            }, 5000);
        }

        // Update appointment status function
        function updateAppointmentStatus(status) {
            return fetch('update_appointment_status.php?appoid=<?php echo $activeAppointmentId; ?>&status=' + status)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        console.log('Appointment status updated to:', status);
                        return true;
                    } else {
                        console.error('Failed to update appointment status:', data.error);
                        showNotification('Erreur lors de la mise à jour du statut', 'error');
                        return false;
                    }
                })
                .catch(err => {
                    console.error('Error updating appointment status:', err);
                    showNotification('Erreur de connexion', 'error');
                    return false;
                });
        }

        // MiroTalk Video Call Functions
        function openVideoCall() {
            const fullscreenDiv = document.getElementById('mirotalk-fullscreen');
            const iframe = document.getElementById('mirotalk-frame');
            
            // Set the iframe source to the direct join URL
            iframe.src = 'https://c2c.mirotalk.com/join?room=consultation-<?php echo $activeAppointmentId; ?>&name=Dr.<?php echo urlencode($username); ?>';
            
            // Show the fullscreen container
            fullscreenDiv.style.display = 'block';
            
            // Prevent scrolling on the background page
            document.body.style.overflow = 'hidden';
            
            // Set flag to indicate we're in a call
            isInCall = true;
            
            // Update appointment status to in-progress and mark call as started
            updateAppointmentStatus('in-progress').then(success => {
                if (success) {
                    // Mark call as started in the database
                    fetch('update_call_status.php?appoid=<?php echo $activeAppointmentId; ?>&action=start')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                console.log('Call marked as started');
                            }
                        });
                }
            });
        }

        function closeVideoCall() {
            const fullscreenDiv = document.getElementById('mirotalk-fullscreen');
            const iframe = document.getElementById('mirotalk-frame');
            
            // Hide the fullscreen container
            fullscreenDiv.style.display = 'none';
            
            // Stop the video call by removing the iframe source
            iframe.src = '';
            
            // Re-enable scrolling on the background page
            document.body.style.overflow = 'auto';
            
            // Clear flag to indicate we're no longer in a call
            isInCall = false;
            
            // Update appointment status to completed and mark call as ended
            updateAppointmentStatus('completed').then(success => {
                if (success) {
                    // Mark call as ended in the database
                    fetch('update_call_status.php?appoid=<?php echo $activeAppointmentId; ?>&action=end')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                console.log('Call marked as ended');
                                showNotification('Consultation terminée avec succès. Le statut a été mis à jour.', 'success');
                                
                                // Reload the page to reflect the status change
                                setTimeout(() => {
                                    window.location.reload();
                                }, 2000);
                            }
                        });
                }
            });
        }

        // Listen for messages from the MiroTalk iframe
        window.addEventListener('message', function(event) {
            // Check if the message is from MiroTalk and indicates call end
            if (event.origin === 'https://c2c.mirotalk.com') {
                try {
                    const data = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
                    
                    if (data.type === 'mirotalk-disconnect' || data.action === 'hangup' || data.event === 'hangup') {
                        console.log('Call ended from MiroTalk interface');
                        closeVideoCall();
                    }
                    
                    // Also check for string messages that might indicate call end
                    if (typeof event.data === 'string' && (
                        event.data.includes('disconnect') || 
                        event.data.includes('hangup') || 
                        event.data.includes('end')
                    )) {
                        console.log('Call ended from MiroTalk (string message)');
                        closeVideoCall();
                    }
                } catch (e) {
                    // Not a JSON message, check if it's a string indicating call end
                    if (typeof event.data === 'string' && (
                        event.data.includes('disconnect') || 
                        event.data.includes('hangup') || 
                        event.data.includes('end')
                    )) {
                        console.log('Call ended from MiroTalk (string detection)');
                        closeVideoCall();
                    }
                }
            }
        });

        // Add event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const videoCallButton = document.getElementById('video-call-button');
            const closeCallButton = document.getElementById('close-call-button');
            
            if (videoCallButton) {
                videoCallButton.addEventListener('click', openVideoCall);
            }
            
            if (closeCallButton) {
                closeCallButton.addEventListener('click', closeVideoCall);
            }
            
            // Close the video call when pressing the Escape key
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    closeVideoCall();
                }
            });
        });

        // Check every minute if an appointment is about to start
        setInterval(checkAppointmentTime, 60000);

        // Check call status every 10 seconds
        setInterval(checkCallStatus, 10000);

        // Initial checks
        checkAppointmentTime();
        checkCallStatus();
    </script>
</body>
</html>
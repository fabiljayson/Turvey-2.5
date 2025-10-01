<?php
session_start();
include("../connection.php");

// Set timezone to Cameroon
date_default_timezone_set('Africa/Douala');
$currentDateTime = new DateTime();
$currentDate = $currentDateTime->format('Y-m-d');
$currentTime = $currentDateTime->format('H:i:s');

if(isset($_SESSION["user"]) && $_SESSION['usertype'] == 'd') {
    $useremail = $_SESSION["user"];
    
    // Get doctor ID
    $sqlmain = "SELECT docid FROM doctor WHERE docemail = ?";
    $stmt = $database->prepare($sqlmain);
    $stmt->bind_param("s", $useremail);
    $stmt->execute();
    $doctorrow = $stmt->get_result();
    $doctorfetch = $doctorrow->fetch_assoc();
    $doctorid = $doctorfetch["docid"];
    $stmt->close();
    
    // Check for active appointments
    $sql = "SELECT appointment.appoid, appointment.start_time, appointment.end_time, schedule.scheduledate 
            FROM appointment 
            INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid 
            WHERE schedule.docid = ? AND appointment.status = 'scheduled' AND schedule.scheduledate = ?";
    
    $stmt = $database->prepare($sql);
    $stmt->bind_param("is", $doctorid, $currentDate);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $activeAppointment = false;
    $appointmentId = null;
    
    while($row = $result->fetch_assoc()) {
        $appointmentStart = DateTime::createFromFormat('Y-m-d H:i:s', $currentDate . ' ' . $row['start_time']);
        $appointmentEnd = DateTime::createFromFormat('Y-m-d H:i:s', $currentDate . ' ' . $row['end_time']);
        
        // Allow call 5 minutes before and 30 minutes after scheduled time
        $earlyStart = clone $appointmentStart;
        $earlyStart->modify('-5 minutes');
        $lateEnd = clone $appointmentEnd;
        $lateEnd->modify('+30 minutes');
        
        if ($currentDateTime >= $earlyStart && $currentDateTime <= $lateEnd) {
            $activeAppointment = true;
            $appointmentId = $row['appoid'];
            break;
        }
    }
    
    $stmt->close();
    
    echo json_encode([
        'active' => $activeAppointment,
        'appointmentId' => $appointmentId
    ]);
} else {
    echo json_encode([
        'active' => false,
        'appointmentId' => null
    ]);
}
?>
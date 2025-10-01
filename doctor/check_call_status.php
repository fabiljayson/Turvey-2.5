<?php
session_start();
include("../connection.php");

// Check if user is authorized
if (!isset($_SESSION["user"]) || ($_SESSION["user"]) == "" || ($_SESSION['usertype'] != 'd' && $_SESSION['usertype'] != 'p')) {
    echo json_encode(['call_started' => false, 'error' => 'Unauthorized access']);
    exit();
}

if (isset($_GET['appoid'])) {
    $appoid = filter_var($_GET['appoid'], FILTER_VALIDATE_INT);
    
    if ($appoid === false) {
        echo json_encode(['call_started' => false, 'error' => 'Invalid appointment ID']);
        exit();
    }
    
    // Verify the user has access to this appointment
    $useremail = $_SESSION["user"];
    $usertype = $_SESSION['usertype'];
    
    if ($usertype == 'd') {
        $sql_check = "SELECT appointment.appoid 
                     FROM appointment 
                     INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid 
                     INNER JOIN doctor ON schedule.docid = doctor.docid 
                     WHERE appointment.appoid = ? AND doctor.docemail = ?";
    } else {
        $sql_check = "SELECT appointment.appoid 
                     FROM appointment 
                     INNER JOIN patient ON appointment.pid = patient.pid 
                     WHERE appointment.appoid = ? AND patient.pemail = ?";
    }
    
    $stmt_check = $database->prepare($sql_check);
    $stmt_check->bind_param("is", $appoid, $useremail);
    $stmt_check->execute();
    $check_result = $stmt_check->get_result();
    
    if ($check_result->num_rows == 0) {
        echo json_encode(['call_started' => false, 'error' => 'Unauthorized access to this appointment']);
        exit();
    }
    $stmt_check->close();
    
    $sql = "SELECT call_started, call_start_time FROM appointment WHERE appoid = ?";
    $stmt = $database->prepare($sql);
    $stmt->bind_param("i", $appoid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        
        // Check if call is still valid (started within last 2 hours)
        if ($data['call_started'] && $data['call_start_time']) {
            $callStartTime = new DateTime($data['call_start_time']);
            $callEndTime = clone $callStartTime;
            $callEndTime->modify('+2 hours');
            $now = new DateTime();
            
            if ($now > $callEndTime) {
                // Call has expired, reset status
                $sql_reset = "UPDATE appointment SET call_started = 0 WHERE appoid = ?";
                $stmt_reset = $database->prepare($sql_reset);
                $stmt_reset->bind_param("i", $appoid);
                $stmt_reset->execute();
                $stmt_reset->close();
                
                echo json_encode(['call_started' => false]);
            } else {
                echo json_encode(['call_started' => true]);
            }
        } else {
            echo json_encode(['call_started' => false]);
        }
    } else {
        echo json_encode(['call_started' => false]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['call_started' => false, 'error' => 'Missing appointment ID']);
}
?>
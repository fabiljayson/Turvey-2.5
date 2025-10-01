<?php
session_start();
include("../connection.php");

// Set timezone to Cameroon
date_default_timezone_set('Africa/Douala');

// Check if user is authorized
if (!isset($_SESSION["user"]) || ($_SESSION["user"]) == "" || $_SESSION['usertype'] != 'd') {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

if(isset($_GET['appoid']) && isset($_GET['status'])) {
    $appoid = filter_var($_GET['appoid'], FILTER_VALIDATE_INT);
    $status = filter_var($_GET['status'], FILTER_SANITIZE_STRING);
    
    if ($appoid === false || $status === false) {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
        exit();
    }
    
    // Verify the doctor has access to this appointment
    $useremail = $_SESSION["user"];
    $sql_check = "SELECT appointment.appoid 
                 FROM appointment 
                 INNER JOIN schedule ON appointment.scheduleid = schedule.scheduleid 
                 INNER JOIN doctor ON schedule.docid = doctor.docid 
                 WHERE appointment.appoid = ? AND doctor.docemail = ?";
    
    $stmt_check = $database->prepare($sql_check);
    $stmt_check->bind_param("is", $appoid, $useremail);
    $stmt_check->execute();
    $check_result = $stmt_check->get_result();
    
    if ($check_result->num_rows == 0) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized access to this appointment']);
        exit();
    }
    
    // Update appointment status
    $sql = "UPDATE appointment SET status = ? WHERE appoid = ?";
    $stmt = $database->prepare($sql);
    $stmt->bind_param("si", $status, $appoid);
    
    if($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        error_log("Database error: " . $database->error);
        echo json_encode(['success' => false, 'error' => 'Database update failed']);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
}
?>
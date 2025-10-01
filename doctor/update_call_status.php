<?php
session_start();
include("../connection.php");

// Check if user is logged in
if (!isset($_SESSION["user"]) || ($_SESSION["user"]) == "" || ($_SESSION['usertype'] != 'd' && $_SESSION['usertype'] != 'p')) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit();
}

if (isset($_GET['appoid']) && isset($_GET['action'])) {
    $appoid = filter_var($_GET['appoid'], FILTER_VALIDATE_INT);
    $action = filter_var($_GET['action'], FILTER_SANITIZE_STRING);
    
    if ($appoid === false || $action === false) {
        echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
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
        echo json_encode(['success' => false, 'error' => 'Unauthorized access to this appointment']);
        exit();
    }
    
    if ($action === 'start') {
        $sql = "UPDATE appointment SET call_started = 1, call_start_time = NOW() WHERE appoid = ?";
    } else if ($action === 'end') {
        $sql = "UPDATE appointment SET call_started = 0 WHERE appoid = ?";
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
        exit();
    }
    
    $stmt = $database->prepare($sql);
    $stmt->bind_param("i", $appoid);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        error_log("Database error: " . $database->error);
        echo json_encode(['success' => false, 'error' => 'Database update failed']);
    }
    
    $stmt->close();
    $stmt_check->close();
} else {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
}
?>
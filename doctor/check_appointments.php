<?php
// check_appointments.php
session_start();
include("../connection.php");

header('Content-Type: application/json');

if(isset($_SESSION["user"]) && $_SESSION['usertype']=='d'){
    $useremail = $_SESSION["user"];
    
    // Get doctor ID using prepared statement
    $sqlmain = "SELECT * FROM doctor WHERE docemail = ?";
    $stmt = $database->prepare($sqlmain);
    $stmt->bind_param("s", $useremail);
    $stmt->execute();
    $userrow = $stmt->get_result();
    
    if ($userrow && $userrow->num_rows > 0) {
        $userfetch = $userrow->fetch_assoc();
        $userid = $userfetch["docid"];
        
        $today = date('Y-m-d');
        $current_time = date('H:i:s');
        $thirty_min_later = date('H:i:s', strtotime('+30 minutes'));
        
        // Use prepared statement for the notification query
        $notification_query = $database->prepare("
            SELECT a.*, p.pname 
            FROM appointment a 
            INNER JOIN patient p ON a.pid = p.pid 
            WHERE a.docid = ? 
            AND a.appodate = ? 
            AND a.appotime BETWEEN ? AND ?
            AND a.status != 'Completed'
        ");
        
        $notification_query->bind_param("isss", $userid, $today, $current_time, $thirty_min_later);
        $notification_query->execute();
        $result = $notification_query->get_result();
        
        $notifications = array();
        while ($row = $result->fetch_assoc()) {
            $notifications[] = $row;
        }
        
        $stmt->close();
        $notification_query->close();
        
        echo json_encode([
            'success' => true,
            'appointments' => $notifications
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Doctor not found'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Not authorized'
    ]);
}
?>
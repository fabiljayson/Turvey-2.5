<?php
session_start();
include("connection.php");

header('Content-Type: application/json');

// Verify user is logged in
if(!isset($_SESSION["user"]) || !isset($_SESSION['usertype'])){
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $notification_id = isset($input['notification_id']) ? intval($input['notification_id']) : 0;
    
    if ($notification_id > 0) {
        // First verify the user has permission to mark this notification as read
        $useremail = $_SESSION["user"];
        $usertype = $_SESSION['usertype'];
        
        // Get user ID based on type
        if($usertype == 'p'){
            $sqlmain = "SELECT pid FROM patient WHERE pemail=?";
            $id_field = "pid";
            $user_type_db = "patient";
        } elseif($usertype == 'd'){
            $sqlmain = "SELECT docid FROM doctor WHERE docemail=?";
            $id_field = "docid";
            $user_type_db = "doctor";
        } elseif($usertype == 'a'){
            // Admin uses email as ID
            $user_id = $useremail;
            $user_type_db = "admin";
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid user type']);
            exit();
        }
        
        // For non-admin users, get the user ID
        if($usertype != 'a'){
            $stmt = $database->prepare($sqlmain);
            $stmt->bind_param("s", $useremail);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if($result->num_rows == 0){
                echo json_encode(['success' => false, 'message' => 'User not found']);
                exit();
            }
            
            $user = $result->fetch_assoc();
            $user_id = (string)$user[$id_field]; // Convert to string
        }
        
        // Check if the notification belongs to this user or is a general notification
        $check_stmt = $database->prepare("
            SELECT notification_id FROM notifications 
            WHERE notification_id = ? 
            AND ((user_id = ? AND user_type = ?) OR user_type = 'all')
        ");
        
        // For all user types, bind as strings
        $check_stmt->bind_param("iss", $notification_id, $user_id, $user_type_db);
        
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if($check_result->num_rows == 0){
            echo json_encode(['success' => false, 'message' => 'Notification not found or access denied']);
            $check_stmt->close();
            exit();
        }
        
        $check_stmt->close();
        
        // Update the notification as read
        $stmt = $database->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE notification_id = ?");
        $stmt->bind_param("i", $notification_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
        
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid notification ID']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$database->close();
?>
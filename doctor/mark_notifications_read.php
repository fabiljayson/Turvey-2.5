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
    $notification_ids = isset($input['notification_ids']) ? $input['notification_ids'] : [];
    
    // Validate that all IDs are integers
    $valid_ids = array_filter($notification_ids, 'is_numeric');
    if (count($valid_ids) !== count($notification_ids)) {
        echo json_encode(['success' => false, 'message' => 'Invalid notification IDs']);
        exit();
    }
    
    if (!empty($notification_ids)) {
        // First verify the user has permission to mark these notifications as read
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
        
        // Create placeholders for the prepared statement
        $placeholders = implode(',', array_fill(0, count($notification_ids), '?'));
        
        // Check if all notifications belong to this user or are general notifications
        $check_sql = "
            SELECT notification_id FROM notifications 
            WHERE notification_id IN ($placeholders)
            AND NOT ((user_id = ? AND user_type = ?) OR user_type = 'all')
        ";
        
        $check_stmt = $database->prepare($check_sql);
        
        // Build types string and parameters array
        $types = str_repeat('i', count($notification_ids)) . 'ss';
        $params = array_merge($notification_ids, [$user_id, $user_type_db]);
        
        $check_stmt->bind_param($types, ...$params);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if($check_result->num_rows > 0){
            echo json_encode(['success' => false, 'message' => 'Access denied to some notifications']);
            $check_stmt->close();
            exit();
        }
        
        $check_stmt->close();
        
        // Update the notifications as read
        $stmt = $database->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE notification_id IN ($placeholders)");
        
        // Bind parameters
        $types = str_repeat('i', count($notification_ids));
        $stmt->bind_param($types, ...$notification_ids);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database update failed']);
        }
        
        $stmt->close();
    } else {
        echo json_encode(['success' => false, 'message' => 'No notification IDs provided']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

$database->close();
?>
<?php
session_start();
include("../connection.php");

if(isset($_SESSION["user"]) && isset($_SESSION['usertype'])){
    $useremail = $_SESSION["user"];
    $usertype = $_SESSION['usertype'];
    
    // Determine which table to query based on user type
    if($usertype == 'd'){
        $sqlmain = "SELECT docid FROM doctor WHERE docemail=?";
        $id_field = "docid";
        $user_type_db = "doctor";
    } elseif($usertype == 'p'){
        $sqlmain = "SELECT pid FROM patient WHERE pemail=?";
        $id_field = "pid";
        $user_type_db = "patient";
    } elseif($usertype == 'a'){
        // Admin uses email as ID
        $user_id = $useremail;
        $user_type_db = "admin";
    } else {
        echo json_encode(['count' => 0]);
        exit();
    }
    
    // For non-admin users, get the user ID
    if($usertype != 'a'){
        $stmt = $database->prepare($sqlmain);
        $stmt->bind_param("s", $useremail);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows == 0){
            echo json_encode(['count' => 0]);
            exit();
        }
        
        $user = $result->fetch_assoc();
        $user_id = $user[$id_field];
    }
    
    // Count unread notifications for specific user and general notifications
    $stmt = $database->prepare("
        SELECT COUNT(*) as count FROM notifications 
        WHERE ((user_id = ? AND user_type = ?) OR (user_type = 'all')) 
        AND is_read = 0
        AND (expiry_date IS NULL OR expiry_date > NOW())
    ");
    
    // For admin, we need to handle the different parameter type (string vs int)
    if($usertype == 'a'){
        $stmt->bind_param("ss", $user_id, $user_type_db);
    } else {
        $stmt->bind_param("is", $user_id, $user_type_db);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result) {
        $row = $result->fetch_assoc();
        echo json_encode(['count' => $row['count']]);
    } else {
        echo json_encode(['count' => 0]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['count' => 0]);
}

$database->close();
?>
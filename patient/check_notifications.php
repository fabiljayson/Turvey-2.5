<?php
session_start();
include("../connection.php");

if(isset($_SESSION["user"]) && isset($_SESSION['usertype'])){
    $useremail = $_SESSION["user"];
    $usertype = $_SESSION['usertype'];
    
    // Determine which table to query based on user type
    if($usertype == 'p'){
        $sqlmain = "SELECT * FROM patient WHERE pemail=?";
        $id_field = "pid";
    } elseif($usertype == 'd'){
        $sqlmain = "SELECT * FROM doctor WHERE docemail=?";
        $id_field = "docid";
    } elseif($usertype == 'a'){
        $sqlmain = "SELECT * FROM admin WHERE aemail=?";
        $id_field = "aemail"; // Note: Admin table doesn't have an ID field, using email as ID
    } else {
        echo json_encode(['count' => 0]);
        exit();
    }
    
    $stmt = $database->prepare($sqlmain);
    $stmt->bind_param("s", $useremail);
    $stmt->execute();
    $userrow = $stmt->get_result();
    
    if($userrow->num_rows > 0){
        $userfetch = $userrow->fetch_assoc();
        
        // For admin, use email as ID since there's no admin ID field
        $userid = ($usertype == 'a') ? $useremail : $userfetch[$id_field];
        
        // Count unread notifications for specific user and general notifications
        $stmt = $database->prepare("
            SELECT COUNT(*) as count FROM notifications 
            WHERE ((user_id = ? AND user_type = ?) OR (user_type = 'all')) 
            AND is_read = 0
            AND (expiry_date IS NULL OR expiry_date > NOW())
        ");
        
        // For admin, we need to handle the different parameter type (string vs int)
        if($usertype == 'a'){
            $stmt->bind_param("ss", $userid, $usertype);
        } else {
            $stmt->bind_param("is", $userid, $usertype);
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        
        echo json_encode(['count' => $count]);
    } else {
        echo json_encode(['count' => 0]);
    }
} else {
    echo json_encode(['count' => 0]);
}
?>
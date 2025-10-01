<?php
session_start();
include("connection.php");

header('Content-Type: application/json');

// Verify user is logged in
if(!isset($_SESSION["user"]) || !isset($_SESSION['usertype'])){
    echo json_encode(['error' => 'Not authenticated']);
    exit();
}

// Get user ID and type from session for security
$useremail = $_SESSION["user"];
$usertype = $_SESSION['usertype'];

// Determine user ID based on type
if($usertype == 'p'){
    $sqlmain = "SELECT pid FROM patient WHERE pemail=?";
    $id_field = "pid";
} elseif($usertype == 'd'){
    $sqlmain = "SELECT docid FROM doctor WHERE docemail=?";
    $id_field = "docid";
} elseif($usertype == 'a'){
    // Admin uses email as ID
    $user_id = $useremail;
} else {
    echo json_encode(['error' => 'Invalid user type']);
    exit();
}

// For non-admin users, get the user ID
if($usertype != 'a'){
    $stmt = $database->prepare($sqlmain);
    $stmt->bind_param("s", $useremail);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if($result->num_rows == 0){
        echo json_encode(['error' => 'User not found']);
        exit();
    }
    
    $user = $result->fetch_assoc();
    $user_id = $user[$id_field];
}

// Fetch notifications from database for this user plus general notifications
$stmt = $database->prepare("
    SELECT * FROM notifications 
    WHERE (user_id = ? AND user_type = ?) OR (user_type = 'all')
    ORDER BY created_at DESC
");

// Bind parameters based on user type
if($usertype == 'a'){
    $stmt->bind_param("ss", $user_id, $usertype);
} else {
    $stmt->bind_param("is", $user_id, $usertype);
}

$stmt->execute();
$result = $stmt->get_result();

$notifications = [];
while($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

echo json_encode($notifications);
$stmt->close();
$database->close();
?>
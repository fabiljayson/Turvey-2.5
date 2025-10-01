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
    $user_id = (string)$user[$id_field]; // Convert to string to match VARCHAR field
}

// Debug: Check what values we have
error_log("User ID: " . $user_id . ", User Type: " . $user_type_db);

// Fetch notifications from database for this user plus general notifications
$stmt = $database->prepare("
    SELECT * FROM notifications 
    WHERE ((user_id = ? AND user_type = ?) OR (user_type = 'all'))
    AND (expiry_date IS NULL OR expiry_date > NOW())
    ORDER BY created_at DESC
");

// For all user types, bind as strings since user_id is now VARCHAR
$stmt->bind_param("ss", $user_id, $user_type_db);

$stmt->execute();
$result = $stmt->get_result();

// Check for errors
if (!$result) {
    error_log("Database error: " . $database->error);
    echo json_encode(['error' => 'Database query failed']);
    exit();
}

$notifications = [];
while($row = $result->fetch_assoc()) {
    $notifications[] = $row;
}

// Debug: Check what notifications we found
error_log("Found " . count($notifications) . " notifications");

// If no notifications found, return empty array instead of error
if (count($notifications) === 0) {
    echo json_encode([]);
} else {
    echo json_encode($notifications);
}

$stmt->close();
$database->close();
?>
<?php
session_start();
include("../connection.php");

if(!isset($_SESSION["user"]) || $_SESSION["usertype"] != 'd'){
    header('HTTP/1.1 403 Forbidden');
    echo json_encode(['error' => 'Access denied']);
    exit();
}

if(isset($_GET['patient_id']) && isset($_GET['doctor_id'])) {
    $patient_id = filter_var($_GET['patient_id'], FILTER_VALIDATE_INT);
    $doctor_id = filter_var($_GET['doctor_id'], FILTER_VALIDATE_INT);
    
    if ($patient_id === false || $doctor_id === false) {
        header('HTTP/1.1 400 Bad Request');
        echo json_encode(['error' => 'Invalid parameters']);
        exit();
    }
    
    // Use prepared statement
    $stmt = $database->prepare("
        SELECT a.*, s.title 
        FROM appointment a 
        LEFT JOIN schedule s ON a.scheduleid = s.scheduleid 
        WHERE a.pid = ? AND a.docid = ?
        ORDER BY a.appodate DESC
    ");
    
    $stmt->bind_param("ii", $patient_id, $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $appointments = [];
    while($row = $result->fetch_assoc()){
        $appointments[] = $row;
    }
    
    $stmt->close();
    
    header('Content-Type: application/json');
    echo json_encode($appointments);
    exit();
} else {
    header('HTTP/1.1 400 Bad Request');
    echo json_encode(['error' => 'Missing parameters']);
    exit();
}
?>
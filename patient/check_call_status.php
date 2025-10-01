<?php
include("../connection.php");

if (isset($_GET['appoid'])) {
    $appoid = $_GET['appoid'];
    
    $sql = "SELECT call_started, call_start_time FROM appointment WHERE appoid = ?";
    $stmt = $database->prepare($sql);
    $stmt->bind_param("i", $appoid);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $data = $result->fetch_assoc();
        
        // Check if call is still valid (started within last 2 hours)
        if ($data['call_started'] && $data['call_start_time']) {
            $callStartTime = new DateTime($data['call_start_time']);
            $callEndTime = clone $callStartTime;
            $callEndTime->modify('+2 hours');
            $now = new DateTime();
            
            if ($now > $callEndTime) {
                // Call has expired, reset status
                $sql_reset = "UPDATE appointment SET call_started = 0 WHERE appoid = ?";
                $stmt_reset = $database->prepare($sql_reset);
                $stmt_reset->bind_param("i", $appoid);
                $stmt_reset->execute();
                
                echo json_encode(['call_started' => false]);
            } else {
                echo json_encode(['call_started' => true]);
            }
        } else {
            echo json_encode(['call_started' => false]);
        }
    } else {
        echo json_encode(['call_started' => false]);
    }
} else {
    echo json_encode(['call_started' => false]);
}
?>
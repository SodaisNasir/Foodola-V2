<?php
header('Content-Type: application/json');
include("connection.php");

$db_name            = isset($_POST['db_name']) ? mysqli_real_escape_string($conn, $_POST['db_name']) : '';
$device             = isset($_POST['device']) ? $_POST['device'] : '';
$traffic_source_key = isset($_POST['traffic_source_key']) ? trim($_POST['traffic_source_key']) : 'direct';

if (!empty($db_name) && !empty($device)) {
    $column = "";
    
    // 1. Determine device click column (Traffic kahan gaya)
    if ($device === 'ios') {
        $column = 'ios_clicks';
    } elseif ($device === 'android') {
        $column = 'android_clicks';
    } elseif ($device === 'web') {
        $column = 'web_clicks';
    }

    if (!empty($column)) {
        // 2. Fetch existing traffic_source JSON from database
        $fetch_q = mysqli_query($conn, "SELECT `traffic_source` FROM `restaurants` WHERE `db_name` = '$db_name'");
        $row_data = mysqli_fetch_assoc($fetch_q);
        
        $traffic_json = [];
        if ($row_data && !empty($row_data['traffic_source'])) {
            $decoded = json_decode($row_data['traffic_source'], true);
            if (is_array($decoded)) {
                $traffic_json = $decoded;
            }
        }

        // 3. Structure: Source -> Date -> Count
        $today = date('Y-m-d'); 
        
        if (!isset($traffic_json[$traffic_source_key])) {
            $traffic_json[$traffic_source_key] = [];
        }
        if (!isset($traffic_json[$traffic_source_key][$today])) {
            $traffic_json[$traffic_source_key][$today] = 0;
        }
        
        // Count +1 increment kar dein
        $traffic_json[$traffic_source_key][$today] += 1;

        $new_traffic_json_encoded = mysqli_real_escape_string($conn, json_encode($traffic_json));

        // 4. Update Database (Device click + Traffic Source JSON)
        $sql = "UPDATE `restaurants` SET `$column` = `$column` + 1, `traffic_source` = '$new_traffic_json_encoded' WHERE `db_name` = '$db_name'";
        
        if (mysqli_query($conn, $sql)) {
            echo json_encode(["status" => "success", "message" => "Count & Traffic Source updated successfully"]);
        } else {
            echo json_encode(["status" => "error", "message" => mysqli_error($conn)]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid device type"]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Missing parameters"]);
}
?>
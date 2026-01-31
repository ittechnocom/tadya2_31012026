<?php
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "robotic_lawn_mower";

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data) {
        throw new Exception("Invalid JSON input");
    }

    $mower_id = isset($data['mower_id']) ? (int)$data['mower_id'] : 1;
    $session_id = isset($data['session_id']) ? (int)$data['session_id'] : 0;
    $distance_front = isset($data['distance_front']) ? (int)$data['distance_front'] : 0;
    $distance_back = isset($data['distance_back']) ? (int)$data['distance_back'] : 0;
    $distance_left = isset($data['distance_left']) ? (int)$data['distance_left'] : 0;
    $distance_right = isset($data['distance_right']) ? (int)$data['distance_right'] : 0;
    $battery_level = isset($data['battery_level']) ? (int)$data['battery_level'] : 0;
    $blade_height = isset($data['blade_height']) ? (int)$data['blade_height'] : 5;
    $temperature = isset($data['temperature']) ? (float)$data['temperature'] : 0.0;
    $humidity = isset($data['humidity']) ? (float)$data['humidity'] : 0.0;

    $stmt = $pdo->prepare("INSERT INTO tb_sensors (mower_id, session_id, distance_front, distance_back, distance_left, distance_right, battery_level, blade_height, temperature, humidity, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->execute([$mower_id, $session_id, $distance_front, $distance_back, $distance_left, $distance_right, $battery_level, $blade_height, $temperature, $humidity]);

    $response = ["status" => "success", "message" => "Sensor data saved"];
    error_log("Sensor data saved: " . json_encode($data));
} catch (Exception $e) {
    $response = ["status" => "error", "message" => $e->getMessage()];
    error_log("Sensor data error: " . $e->getMessage());
}

echo json_encode($response);
$pdo = null;
?>
<?php
// --- Configuration ---
$host = "localhost";
$username = "root";
$password = "";
$dbname = "robotic_lawn_mower";

// --- Headers ---
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// --- Error Handling ---
// We will catch all errors and exceptions to ensure a valid JSON is always returned
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors directly to the client

// --- Default Response Structure (used for errors or missing data) ---
$response = [
    'status' => 'error',
    'message' => 'An unknown error occurred.',
    'timestamp' => date('Y-m-d H:i:s'),
    'f' => 0, 'b' => 0, 'l' => 0, 'r' => 0, 's' => 1,
    'blade' => 0, 'blade_power' => 0, 'mode' => 'manual',
    'distance_front' => 0, 'distance_back' => 0, 'distance_left' => 0, 'distance_right' => 0,
    'battery_level' => 0,
    'front_threshold' => 15, 'back_threshold' => 15, 'left_threshold' => 35, 'right_threshold' => 35
];

try {
    // --- Database Connection ---
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // --- Mower ID (currently fixed to 1) ---
    $mowerId = 1;

    // --- 1. Fetch Control Data (The main source of truth for commands) ---
    $stmt = $pdo->prepare("SELECT * FROM tb_control WHERE control_id = 1 LIMIT 1");
    $stmt->execute();
    $controlRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$controlRow) {
        // This is a critical error, the control row is missing.
        $response['status'] = 'no_data';
        $response['message'] = 'Critical: Control row with control_id = 1 not found in tb_control.';
        throw new Exception($response['message']);
    }

    // --- 2. Fetch Latest Sensor Data ---
    $sensorStmt = $pdo->prepare("SELECT * FROM tb_sensors WHERE mower_id = :mower_id ORDER BY timestamp DESC LIMIT 1");
    $sensorStmt->execute([':mower_id' => $mowerId]);
    $sensorRow = $sensorStmt->fetch(PDO::FETCH_ASSOC);
    // Note: If no sensor data, it's not critical; values will default to 0.

    // --- 3. Fetch Sensor Thresholds ---
    $thFront = 15; $thBack = 15; $thLeft = 35; $thRight = 35; // Set default values first
    $thStmt = $pdo->prepare("SELECT front_threshold, back_threshold, left_threshold, right_threshold FROM sensor_settings WHERE mower_id = :mower_id LIMIT 1");
    $thStmt->execute([':mower_id' => $mowerId]);
    $thRow = $thStmt->fetch(PDO::FETCH_ASSOC);
    if ($thRow) {
        $thFront = (int)$thRow['front_threshold'];
        $thBack  = (int)$thRow['back_threshold'];
        $thLeft  = (int)$thRow['left_threshold'];
        $thRight = (int)$thRow['right_threshold'];
    }

    // --- 4. Build the final successful response ---
    $response = [
        'status' => 'success',
        'timestamp' => date('Y-m-d H:i:s'),
        'f' => (int)$controlRow['control_f'],
        'b' => (int)$controlRow['control_b'],
        'l' => (int)$controlRow['control_l'],
        'r' => (int)$controlRow['control_r'],
        's' => (int)$controlRow['control_s'],
        'blade' => (int)$controlRow['control_blade'],
        'blade_power' => isset($controlRow['control_blade_power']) ? (int)$controlRow['control_blade_power'] : 0,
        'mode' => ($controlRow['control_mode'] === 'automatic') ? 'auto' : 'manual',
        'distance_front' => $sensorRow ? (int)$sensorRow['distance_front'] : 0,
        'distance_back' => $sensorRow ? (int)$sensorRow['distance_back'] : 0,
        'distance_left' => $sensorRow ? (int)$sensorRow['distance_left'] : 0,
        'distance_right' => $sensorRow ? (int)$sensorRow['distance_right'] : 0,
        'battery_level' => $sensorRow ? (int)$sensorRow['battery_level'] : 0,
        'front_threshold' => $thFront,
        'back_threshold'  => $thBack,
        'left_threshold'  => $thLeft,
        'right_threshold' => $thRight
    ];

} catch (Exception $e) {
    // If any error occurred in the 'try' block, catch it.
    // The $response array is already pre-filled with default error values.
    $response['status'] = 'error';
    $response['message'] = 'Server Error: ' . $e->getMessage();
    // Log the detailed error to the server's error log for the developer to see
    error_log('json.php CRITICAL ERROR: ' . $e->getMessage());
}

// --- Final Output ---
// This ensures that a valid, parsable JSON string is always sent to the ESP32.
echo json_encode($response, JSON_UNESCAPED_UNICODE);
$pdo = null;
?>
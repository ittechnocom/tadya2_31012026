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

    // Ensure column control_blade_power exists
    try {
        $checkStmt = $pdo->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tb_control' AND COLUMN_NAME = 'control_blade_power'");
        $checkStmt->execute();
        if ($checkStmt->fetchColumn() === false) {
            $pdo->exec("ALTER TABLE tb_control ADD COLUMN control_blade_power TINYINT(1) NOT NULL DEFAULT 0 AFTER control_blade");
        }
    } catch (PDOException $e) {
        // Ignore if check fails, might be permission issue, but proceed.
    }

    $data = json_decode(file_get_contents("php://input"), true);
    if (!$data) {
        throw new Exception("Invalid JSON input");
    }

    $allowed_fields = [
        'control_f', 'control_b', 'control_l', 'control_r', 'control_s',
        'control_blade', 'control_blade_power', 'control_mode'
    ];
    
    $updates = [];
    $params = [];

    foreach ($allowed_fields as $field) {
        if (isset($data[$field])) {
            $updates[] = "$field = ?";
            
            // Sanitize and type-cast values
            if (in_array($field, ['control_f', 'control_b', 'control_l', 'control_r', 'control_s', 'control_blade', 'control_blade_power'])) {
                $params[] = (int)$data[$field];
            } elseif ($field === 'control_mode') {
                $params[] = ($data[$field] === 'auto' || $data[$field] === 'automatic') ? 'automatic' : 'manual';
            } else {
                 $params[] = $data[$field];
            }
        }
    }

    if (empty($updates)) {
        throw new Exception("No valid control data received");
    }

    $sql = "UPDATE tb_control SET " . implode(', ', $updates) . " WHERE control_id = 1";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $response = ["status" => "success", "message" => "Control updated successfully"];
    error_log("Control updated: " . json_encode($data));

} catch (Exception $e) {
    http_response_code(400); // Bad Request
    $response = ["status" => "error", "message" => $e->getMessage()];
    error_log("Control update error: " . $e->getMessage());
}

echo json_encode($response);
$pdo = null;
?>
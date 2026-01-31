<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$servername = "localhost";
$username = "root"; 
$password = ""; 
$dbname = "robotic_lawn_mower"; // ใช้ชื่อฐานข้อมูลให้ตรงกับระบบหลัก

$response = ["status" => "error", "message" => "unknown"];

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }

    // สร้างตารางตั้งค่าถ้ายังไม่มี
    $createTableSql = "CREATE TABLE IF NOT EXISTS sensor_settings (
        mower_id INT PRIMARY KEY,
        front_threshold INT NOT NULL DEFAULT 15,
        back_threshold INT NOT NULL DEFAULT 15,
        left_threshold INT NOT NULL DEFAULT 35,
        right_threshold INT NOT NULL DEFAULT 35,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    if (!$conn->query($createTableSql)) {
        throw new Exception("Create table failed: " . $conn->error);
    }

    // ฟังก์ชันอ่าน JSON จาก body
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);

    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST') {
        $mower_id = isset($data['mower_id']) ? intval($data['mower_id']) : 1;
        $front = isset($data['front_threshold']) ? max(1, intval($data['front_threshold'])) : null;
        $back  = isset($data['back_threshold']) ? max(1, intval($data['back_threshold'])) : null;
        $left  = isset($data['left_threshold']) ? max(1, intval($data['left_threshold'])) : null;
        $right = isset($data['right_threshold']) ? max(1, intval($data['right_threshold'])) : null;

        if ($front === null || $back === null || $left === null || $right === null) {
            throw new Exception('ข้อมูลไม่ครบถ้วน (ต้องมี front_threshold, back_threshold, left_threshold, right_threshold)');
        }

        $sql = "INSERT INTO sensor_settings (mower_id, front_threshold, back_threshold, left_threshold, right_threshold, updated_at)
                VALUES (?, ?, ?, ?, ?, NOW())
                ON DUPLICATE KEY UPDATE
                    front_threshold = VALUES(front_threshold),
                    back_threshold = VALUES(back_threshold),
                    left_threshold = VALUES(left_threshold),
                    right_threshold = VALUES(right_threshold),
                    updated_at = NOW()";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iiiii", $mower_id, $front, $back, $left, $right);
        if ($stmt->execute()) {
            $response = [
                'status' => 'success',
                'message' => 'บันทึกการตั้งค่าสำเร็จ',
                'data' => [
                    'front_threshold' => $front,
                    'back_threshold' => $back,
                    'left_threshold' => $left,
                    'right_threshold' => $right
                ]
            ];
        } else {
            throw new Exception('เกิดข้อผิดพลาดในการบันทึกข้อมูล');
        }
        $stmt->close();
    } elseif ($method === 'GET') {
        $mower_id = isset($_GET['mower_id']) ? intval($_GET['mower_id']) : 1;
        $sql = "SELECT mower_id, front_threshold, back_threshold, left_threshold, right_threshold FROM sensor_settings WHERE mower_id = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $mower_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result && $result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $response = [
                'status' => 'success',
                'data' => [
                    'front_threshold' => intval($row['front_threshold']),
                    'back_threshold' => intval($row['back_threshold']),
                    'left_threshold' => intval($row['left_threshold']),
                    'right_threshold' => intval($row['right_threshold'])
                ]
            ];
        } else {
            // กำหนดค่าเริ่มต้นเมื่อยังไม่มีข้อมูล
            $response = [
                'status' => 'success',
                'data' => [
                    'front_threshold' => 15,
                    'back_threshold' => 15,
                    'left_threshold' => 35,
                    'right_threshold' => 35
                ]
            ];
        }
        $stmt->close();
    } else {
        throw new Exception('วิธีการร้องขอไม่ถูกต้อง');
    }

    $conn->close();
} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'message' => $e->getMessage()
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);

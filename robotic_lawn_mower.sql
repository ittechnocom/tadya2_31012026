-- ===================================================================
-- Database for XAMPP (MySQL/MariaDB)
-- Robotic Lawn Mower System
-- ===================================================================

-- สร้างฐานข้อมูล
CREATE DATABASE IF NOT EXISTS `robotic_lawn_mower` 
DEFAULT CHARACTER SET utf8mb4 
COLLATE utf8mb4_general_ci;

USE `robotic_lawn_mower`;

-- ===================================================================
-- ตารางหลัก (Core Tables)
-- ===================================================================

-- ตารางควบคุมการทำงาน
CREATE TABLE IF NOT EXISTS `tb_control` (
  `control_id` int(11) NOT NULL AUTO_INCREMENT,
  `control_f` int(11) DEFAULT 0 COMMENT 'Forward control',
  `control_b` int(11) DEFAULT 0 COMMENT 'Backward control',
  `control_l` int(11) DEFAULT 0 COMMENT 'Left control',
  `control_r` int(11) DEFAULT 0 COMMENT 'Right control',
  `control_s` int(11) DEFAULT 1 COMMENT 'Stop control',
  `control_blade` int(11) DEFAULT 5 COMMENT 'Blade height (0-15 cm)',
  `control_blade_power` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Blade power on/off',
  `control_mode` varchar(20) DEFAULT 'manual' COMMENT 'Operation mode: manual/automatic',
  PRIMARY KEY (`control_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ข้อมูลเริ่มต้น
INSERT INTO `tb_control` 
(`control_id`, `control_f`, `control_b`, `control_l`, `control_r`, `control_s`, `control_blade`, `control_blade_power`, `control_mode`) 
VALUES 
(1, 0, 0, 0, 0, 1, 5, 0, 'manual');

-- ===================================================================

-- ตารางเซ็นเซอร์
CREATE TABLE IF NOT EXISTS `tb_sensors` (
  `sensor_id` int(11) NOT NULL AUTO_INCREMENT,
  `mower_id` int(11) NOT NULL DEFAULT 1,
  `session_id` int(11) DEFAULT 0,
  `distance_front` int(11) DEFAULT 0 COMMENT 'Distance in cm',
  `distance_back` int(11) DEFAULT 0 COMMENT 'Distance in cm',
  `distance_left` int(11) DEFAULT 0 COMMENT 'Distance in cm',
  `distance_right` int(11) DEFAULT 0 COMMENT 'Distance in cm',
  `battery_level` int(11) DEFAULT 0 COMMENT 'Battery percentage 0-100',
  `blade_height` int(11) DEFAULT 5 COMMENT 'Current blade height',
  `temperature` float DEFAULT 0 COMMENT 'Temperature in Celsius',
  `humidity` float DEFAULT 0 COMMENT 'Humidity percentage',
  `timestamp` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`sensor_id`),
  KEY `idx_mower_id` (`mower_id`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_session_id` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ===================================================================

-- ตารางการตั้งค่าเซ็นเซอร์
CREATE TABLE IF NOT EXISTS `sensor_settings` (
  `mower_id` int(11) NOT NULL,
  `front_threshold` int(11) NOT NULL DEFAULT 15 COMMENT 'Front obstacle threshold (cm)',
  `back_threshold` int(11) NOT NULL DEFAULT 15 COMMENT 'Back obstacle threshold (cm)',
  `left_threshold` int(11) NOT NULL DEFAULT 35 COMMENT 'Left obstacle threshold (cm)',
  `right_threshold` int(11) NOT NULL DEFAULT 35 COMMENT 'Right obstacle threshold (cm)',
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`mower_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ข้อมูลเริ่มต้น
INSERT INTO `sensor_settings` 
(`mower_id`, `front_threshold`, `back_threshold`, `left_threshold`, `right_threshold`) 
VALUES 
(1, 15, 15, 35, 35);

-- ===================================================================
-- Stored Procedures
-- ===================================================================

DELIMITER $$

-- Procedure: เริ่มเซสชันการทำงาน
DROP PROCEDURE IF EXISTS `StartMowerSession`$$
CREATE PROCEDURE `StartMowerSession`(
    IN p_mower_id INT, 
    IN p_user_id INT, 
    IN p_mode_type ENUM('manual','automatic'), 
    IN p_initial_battery INT, 
    OUT p_session_id INT
)
BEGIN
    -- บันทึกเซสชันใหม่
    INSERT INTO mower_sessions (mower_id, user_id, mode_type, initial_battery, status)
    VALUES (p_mower_id, p_user_id, p_mode_type, p_initial_battery, 'active');
    
    SET p_session_id = LAST_INSERT_ID();
END$$

-- Procedure: บันทึกข้อมูลเซ็นเซอร์
DROP PROCEDURE IF EXISTS `RecordSensorReading`$$
CREATE PROCEDURE `RecordSensorReading`(
    IN p_mower_id INT, 
    IN p_session_id INT, 
    IN p_distance_front INT, 
    IN p_distance_back INT, 
    IN p_distance_left INT, 
    IN p_distance_right INT, 
    IN p_battery_level INT, 
    IN p_blade_height INT, 
    IN p_temperature DECIMAL(5,2), 
    IN p_humidity DECIMAL(5,2)
)
BEGIN
    INSERT INTO tb_sensors (
        mower_id, session_id, distance_front, distance_back, 
        distance_left, distance_right, battery_level, blade_height,
        temperature, humidity
    ) VALUES (
        p_mower_id, p_session_id, p_distance_front, p_distance_back,
        p_distance_left, p_distance_right, p_battery_level, p_blade_height,
        p_temperature, p_humidity
    );
END$$

-- Procedure: ส่งคำสั่งควบคุม
DROP PROCEDURE IF EXISTS `SendCommand`$$
CREATE PROCEDURE `SendCommand`(
    IN p_session_id INT, 
    IN p_command_type ENUM('forward','backward','left','right','stop','power_on','power_off','blade_up','blade_down')
)
BEGIN
    INSERT INTO commands (session_id, command_type, execution_status)
    VALUES (p_session_id, p_command_type, 'sent');
END$$

-- Procedure: จบเซสชันการทำงาน
DROP PROCEDURE IF EXISTS `EndMowerSession`$$
CREATE PROCEDURE `EndMowerSession`(
    IN p_session_id INT, 
    IN p_final_battery INT, 
    IN p_area_covered DECIMAL(10,2), 
    IN p_notes TEXT
)
BEGIN
    DECLARE v_start_time TIMESTAMP;
    DECLARE v_runtime INT;
    
    -- คำนวณเวลาทำงาน
    SELECT session_start INTO v_start_time 
    FROM mower_sessions WHERE session_id = p_session_id;
    
    SET v_runtime = TIMESTAMPDIFF(MINUTE, v_start_time, NOW());
    
    -- อัพเดทข้อมูลเซสชัน
    UPDATE mower_sessions SET 
        session_end = NOW(),
        final_battery = p_final_battery,
        total_runtime = v_runtime,
        area_covered = p_area_covered,
        status = 'completed',
        notes = p_notes
    WHERE session_id = p_session_id;
END$$

DELIMITER ;

-- ===================================================================
-- Views สำหรับการดูข้อมูล
-- ===================================================================

-- View: ข้อมูลเซ็นเซอร์ล่าสุด
CREATE OR REPLACE VIEW `v_latest_sensor_data` AS
SELECT 
    s.sensor_id,
    s.mower_id,
    s.distance_front,
    s.distance_back,
    s.distance_left,
    s.distance_right,
    s.battery_level,
    s.blade_height,
    s.temperature,
    s.humidity,
    s.timestamp,
    CASE 
        WHEN s.distance_front < ss.front_threshold OR 
             s.distance_back < ss.back_threshold OR 
             s.distance_left < ss.left_threshold OR 
             s.distance_right < ss.right_threshold 
        THEN 'Warning' 
        ELSE 'Normal' 
    END as status
FROM tb_sensors s
LEFT JOIN sensor_settings ss ON s.mower_id = ss.mower_id
WHERE s.sensor_id = (SELECT MAX(sensor_id) FROM tb_sensors WHERE mower_id = s.mower_id);

-- View: สถานะควบคุมปัจจุบัน
CREATE OR REPLACE VIEW `v_current_control_status` AS
SELECT 
    control_id,
    CASE 
        WHEN control_f = 1 THEN 'Moving Forward'
        WHEN control_b = 1 THEN 'Moving Backward'
        WHEN control_l = 1 THEN 'Turning Left'
        WHEN control_r = 1 THEN 'Turning Right'
        WHEN control_s = 1 THEN 'Stopped'
        ELSE 'Unknown'
    END as movement_status,
    control_blade as blade_height,
    CASE 
        WHEN control_blade_power = 1 THEN 'Blade ON'
        ELSE 'Blade OFF'
    END as blade_status,
    control_mode as operation_mode
FROM tb_control
WHERE control_id = 1;

-- ===================================================================
-- สคริปต์ทดสอบและตัวอย่างการใช้งาน
-- ===================================================================

-- ตัวอย่างการเรียกใช้ Stored Procedures:

-- 1. บันทึกข้อมูลเซ็นเซอร์
-- CALL RecordSensorReading(1, 0, 50, 60, 40, 45, 85, 5, 28.5, 65.2);

-- 2. ดูข้อมูลล่าสุด
-- SELECT * FROM v_latest_sensor_data;

-- 3. ดูสถานะควบคุม
-- SELECT * FROM v_current_control_status;

-- 4. อัพเดทการควบคุม (เดินหน้า)
-- UPDATE tb_control SET control_f=1, control_b=0, control_l=0, control_r=0, control_s=0 WHERE control_id=1;

-- 5. หยุดเครื่อง
-- UPDATE tb_control SET control_f=0, control_b=0, control_l=0, control_r=0, control_s=1 WHERE control_id=1;

-- ===================================================================
-- จบสคริปต์
-- ===================================================================
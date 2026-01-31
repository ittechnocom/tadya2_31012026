<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "robotic_lawn_mower";

// เชื่อมต่อกับ MySQL
$conn = mysqli_connect($servername, $username, $password, $dbname);

// ตรวจสอบการเชื่อมต่อ
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

//echo "Connected successfully";
// ทำสิ่งที่คุณต้องการทำหลังจากเชื่อมต่อสำเร็จ

?>
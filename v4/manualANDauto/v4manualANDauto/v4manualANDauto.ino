#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

// --- WiFi & Server ---
const char* ssid = "IT-TECHNOCOM-FL1-2.4G";
const char* password = "0840844653";
const char* serverURL = "http://192.168.0.102/robotic_lawn_mower/json.php";
const int mowerId = 1;

// --- Relay/Motor Pins ---
#define RELAY_LEFT_FORWARD   23
#define RELAY_LEFT_BACKWARD  22
#define RELAY_RIGHT_FORWARD  21
#define RELAY_RIGHT_BACKWARD 19
#define RELAY_BLADE_UP       2
#define RELAY_BLADE_DOWN     4
#define RELAY_BLADE_POWER    26

// --- Blade Height (cm) ---
const int MIN_BLADE_CM = 0;
const int MAX_BLADE_CM = 6;
const int MS_PER_CM = 500;
volatile int currentBladeCm = MIN_BLADE_CM;
int currentBladePower = 0;

// --- Inter-board Communication (UART) ---
#define RXD2 16
#define TXD2 17

// --- Timers ---
unsigned long lastCommandCheck = 0;
const unsigned long commandInterval = 500;

// --- State ---
String currentMode = "manual";
String currentMove = "stop";
volatile bool blockF = false, blockB = false, blockL = false, blockR = false;

// --- 🔽 [โค้ดใหม่] ตัวแปรสำหรับโหมดอัตโนมัติ ---
enum AutoState {
  IDLE,
  MOVING_FORWARD,
  OBSTACLE_DETECTED,
  BACKING_UP,
  TURNING
};
AutoState autoState = IDLE;
unsigned long autoTimerStart = 0;
unsigned long backupDuration = 1500; // ถอยหลัง 1.5 วินาที
unsigned long turnDuration = 0;      // ระยะเวลาหมุน จะถูกสุ่มค่า

// --- Movement Functions (เหมือนเดิม) ---
void forward() {
  digitalWrite(RELAY_LEFT_FORWARD, HIGH); digitalWrite(RELAY_LEFT_BACKWARD, LOW);
  digitalWrite(RELAY_RIGHT_FORWARD, HIGH); digitalWrite(RELAY_RIGHT_BACKWARD, LOW);
}
void backward() {
  digitalWrite(RELAY_LEFT_FORWARD, LOW); digitalWrite(RELAY_LEFT_BACKWARD, HIGH);
  digitalWrite(RELAY_RIGHT_FORWARD, LOW); digitalWrite(RELAY_RIGHT_BACKWARD, HIGH);
}
void turnLeft() {
  digitalWrite(RELAY_LEFT_FORWARD, LOW); digitalWrite(RELAY_LEFT_BACKWARD, HIGH);
  digitalWrite(RELAY_RIGHT_FORWARD, HIGH); digitalWrite(RELAY_RIGHT_BACKWARD, LOW);
}
void turnRight() {
  digitalWrite(RELAY_LEFT_FORWARD, HIGH); digitalWrite(RELAY_LEFT_BACKWARD, LOW);
  digitalWrite(RELAY_RIGHT_FORWARD, LOW); digitalWrite(RELAY_RIGHT_BACKWARD, HIGH);
}
void stopMotors() {
  digitalWrite(RELAY_LEFT_FORWARD, LOW); digitalWrite(RELAY_LEFT_BACKWARD, LOW);
  digitalWrite(RELAY_RIGHT_FORWARD, LOW); digitalWrite(RELAY_RIGHT_BACKWARD, LOW);
}

// --- Blade Functions (เหมือนเดิม) ---
void stopBladeMotor() {
  digitalWrite(RELAY_BLADE_UP, LOW); digitalWrite(RELAY_BLADE_DOWN, LOW); delay(50);
}
void moveBladeToCm(int targetCm) {
  targetCm = constrain(targetCm, MIN_BLADE_CM, MAX_BLADE_CM);
  if (targetCm == currentBladeCm) return;
  int delta = targetCm - currentBladeCm;
  unsigned long moveTime = abs(delta) * MS_PER_CM;
  if (delta > 0) {
    digitalWrite(RELAY_BLADE_UP, LOW); digitalWrite(RELAY_BLADE_DOWN, HIGH); delay(moveTime);
  } else {
    digitalWrite(RELAY_BLADE_UP, HIGH); digitalWrite(RELAY_BLADE_DOWN, LOW); delay(moveTime);
  }
  stopBladeMotor();
  currentBladeCm = targetCm;
}

// --- Networking ---
void connectToWiFi() {
  Serial.print("Connecting to WiFi");
  WiFi.begin(ssid, password);
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 40) {
    delay(500); Serial.print("."); attempts++;
  }
  if (WiFi.status() == WL_CONNECTED){
    Serial.println("\nWiFi Connected. IP: " + WiFi.localIP().toString());
  } else {
    Serial.println(" Failed to connect.");
  }
}

// --- 🔽 [โค้ดแก้ไข] ฟังก์ชันนี้จะรับค่าโหมดและสถานะใบมีด แต่จะควบคุมการเคลื่อนที่เฉพาะโหมด Manual ---
void checkForCommands() {
  if (WiFi.status() != WL_CONNECTED) return;
  HTTPClient http;
  http.begin(serverURL);
  int httpCode = http.GET();
  if (httpCode == 200) {
    String payload = http.getString();
    DynamicJsonDocument doc(1024);
    DeserializationError err = deserializeJson(doc, payload);
    if (!err && doc["status"] == "success") {
      // อัปเดตค่าเหล่านี้เสมอ ไม่ว่าจะเป็นโหมดไหน
      currentMode = doc["mode"] | "manual";
      int bladeCm = doc["blade"] | currentBladeCm;
      if (bladeCm != currentBladeCm) moveBladeToCm(bladeCm);
      int bladePower = doc["blade_power"] | currentBladePower;
      if (bladePower != currentBladePower) {
        digitalWrite(RELAY_BLADE_POWER, bladePower ? HIGH : LOW);
        currentBladePower = bladePower;
      }

      // จะทำตามคำสั่งเคลื่อนที่ต่อเมื่ออยู่ในโหมด Manual เท่านั้น
      if (currentMode == "manual") {
        int f = doc["f"] | 0, b = doc["b"] | 0, l = doc["l"] | 0, r = doc["r"] | 0, s = doc["s"] | 1;
        if (s == 1) { stopMotors(); currentMove = "stop"; }
        else if (f == 1 && !blockF) { forward(); currentMove = "forward"; }
        else if (b == 1 && !blockB) { backward(); currentMove = "backward"; }
        else if (l == 1 && !blockL) { turnLeft(); currentMove = "left"; }
        else if (r == 1 && !blockR) { turnRight(); currentMove = "right"; }
        else { stopMotors(); currentMove = "stop"; }
      }
    }
  }
  http.end();
}

void checkSensorHub() {
  if (Serial2.available()) {
    char cmd = Serial2.read();
    blockF = false; blockB = false; blockL = false; blockR = false;
    if (cmd == 'F') blockF = true;
    if (cmd == 'B') blockB = true;
    if (cmd == 'L') blockL = true;
    if (cmd == 'R') blockR = true;
  }
}

// --- 🔽 [โค้ดใหม่] ฟังก์ชันสำหรับควบคุมโหมดอัตโนมัติ ---
void runAutoMode() {
  // ถ้าปุ่ม power ถูกเปิด ให้เปิดใบมีดด้วย
  if (currentBladePower == 1 && digitalRead(RELAY_BLADE_POWER) == LOW) {
    digitalWrite(RELAY_BLADE_POWER, HIGH);
  }
  
  // ถ้าปุ่ม Power ปิดอยู่ ให้หยุดทุกอย่าง
  if (currentBladePower == 0) {
    stopMotors();
    autoState = IDLE;
    return;
  }

  // State Machine สำหรับควบคุมการทำงานอัตโนมัติ
  switch (autoState) {
    case IDLE:
      Serial.println("Auto Mode: Starting...");
      autoState = MOVING_FORWARD;
      break;

    case MOVING_FORWARD:
      forward();
      currentMove = "forward";
      // ตรวจจับสิ่งกีดขวาง (ไม่สนใจด้านหลังตอนเดินหน้า)
      if (blockF || blockL || blockR) {
        Serial.println("Auto Mode: Obstacle detected!");
        autoState = OBSTACLE_DETECTED;
      }
      break;

    case OBSTACLE_DETECTED:
      stopMotors();
      currentMove = "stop";
      Serial.println("Auto Mode: Backing up.");
      autoTimerStart = millis(); // เริ่มจับเวลา
      autoState = BACKING_UP;
      break;

    case BACKING_UP:
      backward();
      currentMove = "backward";
      // เมื่อถอยครบตามเวลาที่กำหนด
      if (millis() - autoTimerStart >= backupDuration) {
        stopMotors();
        turnDuration = random(800, 2000); // สุ่มเวลาที่จะหมุน (0.8 - 2 วินาที)
        Serial.print("Auto Mode: Turning for ");
        Serial.print(turnDuration);
        Serial.println(" ms.");
        autoTimerStart = millis(); // เริ่มจับเวลาใหม่สำหรับการหมุน
        autoState = TURNING;
      }
      break;

    case TURNING:
      // หมุนหนีจากทิศที่เจอสิ่งกีดขวาง
      if (blockR) {
        turnLeft(); currentMove = "left";
      } else {
        turnRight(); currentMove = "right"; // ปกติให้เลี้ยวขวา
      }
      
      // เมื่อหมุนครบตามเวลาที่สุ่มไว้
      if (millis() - autoTimerStart >= turnDuration) {
        stopMotors();
        currentMove = "stop";
        Serial.println("Auto Mode: Resuming forward movement.");
        autoState = MOVING_FORWARD; // กลับไปเดินหน้า
      }
      break;
  }
}

// --- Setup (เหมือนเดิม) ---
void setup() {
  Serial.begin(115200);
  Serial2.begin(115200, SERIAL_8N1, RXD2, TXD2);
  pinMode(RELAY_LEFT_FORWARD, OUTPUT); pinMode(RELAY_LEFT_BACKWARD, OUTPUT);
  pinMode(RELAY_RIGHT_FORWARD, OUTPUT); pinMode(RELAY_RIGHT_BACKWARD, OUTPUT);
  pinMode(RELAY_BLADE_UP, OUTPUT); pinMode(RELAY_BLADE_DOWN, OUTPUT);
  pinMode(RELAY_BLADE_POWER, OUTPUT);
  stopMotors();
  stopBladeMotor();
  digitalWrite(RELAY_BLADE_POWER, LOW);
  connectToWiFi();
  Serial.println("ESP32 Drive Controller Ready (with Auto Mode)");
}

// --- 🔽 [โค้ดแก้ไข] Loop หลักจะคอยสลับระหว่างโหมด Manual และ Auto ---
void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    connectToWiFi();
    delay(1000);
    return;
  }
  
  checkSensorHub(); // เช็คข้อมูลจากบอร์ดเซ็นเซอร์เสมอ

  unsigned long now = millis();
  if (now - lastCommandCheck >= commandInterval) {
    checkForCommands(); // ดึงข้อมูลโหมดล่าสุดจาก Server
    lastCommandCheck = now;
  }

  //--- Logic การสลับโหมด ---
  if (currentMode == "auto") {
    runAutoMode(); // ถ้าเป็นโหมดออโต้ ให้เรียกฟังก์ชันอัตโนมัติ
  } else {
    // ถ้าเปลี่ยนกลับเป็น Manual ให้เคลียร์สถานะของโหมด Auto
    if (autoState != IDLE) {
      stopMotors();
      currentMove = "stop";
      autoState = IDLE;
      Serial.println("Switched to Manual Mode.");
    }
    // การควบคุมแบบ Manual จะถูกจัดการในฟังก์ชัน checkForCommands()
  }
  
  delay(20);
}
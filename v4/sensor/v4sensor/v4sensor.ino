#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

// --- WiFi & Server ---
const char* ssid = "IT-TECHNOCOM-FL1-2.4G";
const char* password = "0840844653";
const char* sensorURL = "http://192.168.0.107/robotic_lawn_mower/sensor.php";
const int mowerId = 1;

// --- Ultrasonic Sensor Pins ---
#define TRIG_FRONT  18
#define ECHO_FRONT  5
#define TRIG_BACK   19
#define ECHO_BACK   21
#define TRIG_LEFT   33
#define ECHO_LEFT   32
#define TRIG_RIGHT  27
#define ECHO_RIGHT  14

// --- Battery ADC Pin ---
#define BATTERY_PIN 34

// --- Inter-board Communication (UART) ---
#define RXD2 16 // ย้ายมาจาก ECHO_BACK
#define TXD2 17

// --- Thresholds (cm) ---
// ค่านี้จะถูกดึงมาจาก Server แต่มีค่าเริ่มต้นไว้ก่อน
volatile int frontThreshold = 15;
volatile int backThreshold  = 15;
volatile int leftThreshold  = 35;
volatile int rightThreshold = 35;

// --- Timers ---
unsigned long lastSensorSend = 0;
unsigned long lastSensorCheck = 0; // สำหรับเช็คสิ่งกีดขวางเพื่อส่งไป UART
const unsigned long sensorSendInterval = 2000; // ส่งข้อมูลขึ้น Server ทุก 2 วินาที
const unsigned long sensorCheckInterval = 250; // เช็คสิ่งกีดขวางและส่งไปบอร์ดควบคุมทุก 250ms

// --- Utility Functions ---
int readUltrasonic(int trigPin, int echoPin) {
  digitalWrite(trigPin, LOW); delayMicroseconds(2);
  digitalWrite(trigPin, HIGH); delayMicroseconds(10);
  digitalWrite(trigPin, LOW);
  long duration = pulseIn(echoPin, HIGH, 30000); // 30ms timeout
  if (duration == 0) return 999;
  return constrain((int)(duration * 0.034 / 2), 0, 400);
}

int readBatteryLevel() {
  int rawValue = analogRead(BATTERY_PIN);
  return constrain(map(rawValue, 0, 4095, 0, 100), 0, 100);
}

// --- Networking ---
void connectToWiFi() {
  Serial.print("Connecting to WiFi");
  WiFi.begin(ssid, password);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500); Serial.print(".");
    if (millis() > 20000) { // Timeout 20 วินาที
        Serial.println(" Failed to connect.");
        return;
    }
  }
  Serial.println("\nWiFi Connected. IP: " + WiFi.localIP().toString());
}

void sendSensorData() {
  if (WiFi.status() != WL_CONNECTED) return;
  
  DynamicJsonDocument doc(1024);
  doc["mower_id"] = mowerId;
  doc["distance_front"] = readUltrasonic(TRIG_FRONT, ECHO_FRONT);
  doc["distance_back"]  = readUltrasonic(TRIG_BACK, ECHO_BACK);
  doc["distance_left"]  = readUltrasonic(TRIG_LEFT, ECHO_LEFT);
  doc["distance_right"] = readUltrasonic(TRIG_RIGHT, ECHO_RIGHT);
  doc["battery_level"]  = readBatteryLevel();
  // บอร์ดนี้ไม่จำเป็นต้องส่ง blade_height เพราะไม่ได้ควบคุมโดยตรง
  
  String jsonString;
  serializeJson(doc, jsonString);

  HTTPClient http;
  http.begin(sensorURL);
  http.addHeader("Content-Type", "application/json");
  int httpCode = http.POST(jsonString);
  if (httpCode <= 0) {
    Serial.println("sendSensorData failed: " + String(http.errorToString(httpCode).c_str()));
  }
  http.end();
}

void checkAndSendObstacleStatus() {
  int frontDist = readUltrasonic(TRIG_FRONT, ECHO_FRONT);
  if (frontDist > 0 && frontDist < frontThreshold) {
    Serial2.write('F'); // Obstacle Front
    return;
  }

  int backDist  = readUltrasonic(TRIG_BACK,  ECHO_BACK);
  if (backDist > 0 && backDist < backThreshold) {
    Serial2.write('B'); // Obstacle Back
    return;
  }

  int leftDist  = readUltrasonic(TRIG_LEFT,  ECHO_LEFT);
  if (leftDist > 0 && leftDist < leftThreshold) {
    Serial2.write('L'); // Obstacle Left
    return;
  }

  int rightDist = readUltrasonic(TRIG_RIGHT, ECHO_RIGHT);
  if (rightDist > 0 && rightDist < rightThreshold) {
    Serial2.write('R'); // Obstacle Right
    return;
  }
  
  Serial2.write('C'); // Clear
}

void setup() {
  Serial.begin(115200);
  Serial2.begin(115200, SERIAL_8N1, RXD2, TXD2);
  
  pinMode(TRIG_FRONT, OUTPUT); pinMode(ECHO_FRONT, INPUT);
  pinMode(TRIG_BACK,  OUTPUT); pinMode(ECHO_BACK,  INPUT);
  pinMode(TRIG_LEFT,  OUTPUT); pinMode(ECHO_LEFT,  INPUT);
  pinMode(TRIG_RIGHT, OUTPUT); pinMode(ECHO_RIGHT, INPUT);
  pinMode(BATTERY_PIN, INPUT);

  connectToWiFi();
  Serial.println("ESP32 Sensor Hub Ready");
}

void loop() {
  if (WiFi.status() != WL_CONNECTED) {
    connectToWiFi();
    delay(1000);
    return;
  }

  unsigned long now = millis();
  
  if (now - lastSensorCheck >= sensorCheckInterval) {
    checkAndSendObstacleStatus();
    lastSensorCheck = now;
  }
  
  if (now - lastSensorSend >= sensorSendInterval) {
    sendSensorData();
    lastSensorSend = now;
  }

  delay(20);
}
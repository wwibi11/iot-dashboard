#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

#define ON_BOARD_LED 2

const char* ssid = "Semoga Jadi Kaya";
const char* password = "semogajadikaya";
const char* serverUrl = "http://10.173.247.221/iot_dashboard"; //IP Wifi atau alamat

void setup() {
  Serial.begin(115200);
  pinMode(ON_BOARD_LED, OUTPUT);
  
  // Connect to WiFi
  WiFi.begin(ssid, password);
  Serial.print("Connecting to WiFi");
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
    digitalWrite(ON_BOARD_LED, !digitalRead(ON_BOARD_LED));
  }
  Serial.println("\nConnected!");
  digitalWrite(ON_BOARD_LED, HIGH);
}

void loop() {
  if (WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    
    // Get devices data
    http.begin(String(serverUrl) + "/api/getdevices.php");
    int httpCode = http.GET();
    
    if (httpCode == 200) {
      String payload = http.getString();
      Serial.println("Received: " + payload);
      
      // Parse JSON
      DynamicJsonDocument doc(1024);
      deserializeJson(doc, payload);
      
      JsonArray devices = doc.as<JsonArray>();
      
      for (JsonObject device : devices) {
        String name = device["name"];
        String status = device["status"]; 
        String pinNumber = device["pin_number"];
        
        Serial.print("Device: " + name);
        Serial.print(" | Status: " + status);
        Serial.println(" | Pin: " + pinNumber);
        
        // Convert "D5" to GPIO number
        if (pinNumber.startsWith("D")) {
          int gpio = pinNumber.substring(1).toInt();
          
          // Set pin mode and control
          pinMode(gpio, OUTPUT);
          if (status == "ON") {
            digitalWrite(gpio, HIGH);
          } else {
            digitalWrite(gpio, LOW);
          }
        }
      }
    } else {
      Serial.println("HTTP Error: " + String(httpCode));
    }
    
    http.end();
  }
  
  delay(0); // Check every 5 seconds
}
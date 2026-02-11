#include <WiFi.h>
#include <HTTPClient.h>

// WiFi
const char* WIFI_SSID = "Redmi 9";
const char* WIFI_PASS = "770974603";

// الخادم والجهاز
const char* SERVER_URL = "http://192.168.181.18/ggg/gasafe_project3/gasafe_project3/api/esp_receive.php";
const char* DEVICE_UID = "GS-020-FGH";

// التوصيلات
const int GAS_ANALOG_PIN = 34; // MQ-2 إلى ADC (GPIO34)
const int BUZZER_PIN     = 2;  // البزر

// إعدادات
const int DANGER_THRESHOLD = 20;         // نفس عتبة النظام
const unsigned long SEND_EVERY_MS = 2000; // إرسال كل 3 ثوانٍ
unsigned long lastSend = 0;

// متغيرات للتشخيص
int lastSentValue = 0;
bool lastDangerState = false;

// وضع الاختبار (غيّر إلى true لاختبار الحساس فقط)
const bool TEST_MODE = false;

// تحويل قراءة ADC (0..4095) إلى نسبة 0..100

int adcToPercent(int adc) {
  // نفترض أن القيم الطبيعية من 200 إلى 800 تقريباً
  const int MIN_CLEAN_AIR = 200; // هواء نقي
  const int MAX_GAS_LEVEL = 800; // غاز كثيف

  // احسب النسبة بين الحدين
  int percent = map(adc, MIN_CLEAN_AIR, MAX_GAS_LEVEL, 0, 100);

  if (percent < 0) percent = 0;
  if (percent > 100) percent = 100;

  return percent;
}


void connectWiFi() {
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  Serial.print("Connecting to WiFi");
  unsigned long start = millis();
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
    if (millis() - start > 20000) {
      Serial.println("\nWiFi timeout, restarting...");
      ESP.restart();
    }
  }
  Serial.printf("\nWiFi connected. IP: %s\n", WiFi.localIP().toString().c_str());
}

void sendToServer(int gasPercent) {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi lost. Reconnecting...");
    connectWiFi();
    return;
  }

  String url = String(SERVER_URL) + "?device_uid=" + DEVICE_UID + "&value=" + String(gasPercent);
  HTTPClient http;
  http.setTimeout(5000);
  http.begin(url);
  
  int code = http.GET();
  if (code > 0) {
    String payload = http.getString();
    Serial.printf("HTTP %d: %s\n", code, payload.c_str());
    
    // تحقق من الاستجابة
    if (payload.indexOf("success") > -1) {
      Serial.println("✓ تم إرسال القراءة بنجاح");
    } else {
      Serial.println("✗ خطأ في الاستجابة");
    }
  } else {
    Serial.printf("HTTP error: %s\n", http.errorToString(code).c_str());
  }
  http.end();
}

void setup() {
  Serial.begin(115200);
  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, LOW);

  // دقة ADC على ESP32
  analogReadResolution(12); // 0..4095

  if (TEST_MODE) {
    Serial.println("=== وضع اختبار الحساس ===");
    Serial.println("💡 قرب الحساس من مصدر غاز للاختبار");
    Serial.println("💡 غيّر TEST_MODE إلى false للعمل العادي");
  } else {
    Serial.println("=== GASAFE ESP32 Gas Sensor ===");
    Serial.printf("Device UID: %s\n", DEVICE_UID);
    Serial.printf("Danger Threshold: %d%%\n", DANGER_THRESHOLD);
    Serial.printf("Server URL: %s\n", SERVER_URL);
    connectWiFi();
  }
}

void loop() {
  // قراءة الحساس مع تمهيد (5 عينات)
  int raw = 0;
  for (int i = 0; i < 5; i++) {
    raw += analogRead(GAS_ANALOG_PIN);
    delay(10);
  }
  raw /= 5;

  int percent = adcToPercent(raw);
  bool isDanger = percent > DANGER_THRESHOLD;

  if (TEST_MODE) {
    // وضع الاختبار - طباعة فقط
    Serial.printf("ADC: %d -> Gas: %d%% -> %s\n", 
                  raw, percent, isDanger ? "خطر" : "آمن");
    
    // إرشادات في وضع الاختبار
    if (percent < 10) {
      Serial.println("💡 نصائح: قرب الحساس من مصدر غاز للاختبار");
    } else if (percent > 40) {
      Serial.println("🚨 خطر: تم اكتشاف غاز!");
    }
    
    // إنذار صوتي في وضع الاختبار
    if (isDanger) {
      digitalWrite(BUZZER_PIN, HIGH);
    } else {
      digitalWrite(BUZZER_PIN, LOW);
    }
    
  } else {
    // وضع العمل العادي
    // طباعة معلومات مفصلة
    Serial.printf("ADC: %d -> Gas: %d%% -> %s\n", 
                  raw, percent, isDanger ? "خطر" : "آمن");

// إنذار محلي
    if (isDanger) {
      digitalWrite(BUZZER_PIN, HIGH);
      if (!lastDangerState) {
        Serial.println("🚨 تم اكتشاف تسرب غاز!");
      }
    } else {
      digitalWrite(BUZZER_PIN, LOW);
      if (lastDangerState) {
        Serial.println("✅ عادت الحالة إلى الآمن");
      }
    }
    
    lastDangerState = isDanger;

    // إرسال دوري
    unsigned long now = millis();
    if (now - lastSend >= SEND_EVERY_MS) {
      lastSend = now;

      // إرسال فقط إذا تغيرت القيمة أو في حالة خطر
      if (percent != lastSentValue || isDanger) {
        Serial.printf("📤 إرسال: %d%% (%s)\n", percent, isDanger ? "خطر" : "آمن");
        sendToServer(percent);
        lastSentValue = percent;
      } else {
        Serial.println("⏭️ تخطي الإرسال (نفس القيمة)");
      }
    }
  }

  delay(100);
}

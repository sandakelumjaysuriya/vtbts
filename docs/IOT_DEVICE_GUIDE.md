# VTBTS - IoT GPS Device Guide

How to build and connect a GSM-based GPS tracker to the VTBTS server.
Covers the hardware, the wire protocol, registering the device in the database,
and a working Arduino example with SIM800L.

---

## 1. What the device does

Every ~15 - 60 s the tracker:

1. Reads its GPS position (lat, lon, speed, heading).
2. Buffers a few points in memory.
3. Opens a GPRS/4G session and POSTs a small JSON batch to `/gps`.
4. Clears the buffer on a `200 OK`, retries on failure.

The server stores every accepted point in `gps_logs`, stamps the device's
`last_seen_at`, and the admin's **Live Tracking** page picks it up on the
next refresh.

---

## 2. Hardware - minimum bill of materials

| Part | Example | Notes |
|---|---|---|
| MCU | ESP32 (recommended) or Arduino Uno | ESP32 has Wi-Fi as a fallback, TLS, and more RAM for JSON |
| GSM modem | SIM800L (2G) or SIM7600 (4G LTE) | SIM7600 is slower to start but works where 2G is gone |
| GPS receiver | NEO-6M / NEO-M8N | NEO-M8N locks faster and works indoors near a window |
| Antenna | External GPS + GSM | Patch GPS antenna on the dashboard, helical GSM near a window |
| SIM | Any prepaid data SIM | Check the carrier still has 2G coverage if using SIM800L |
| Power | 12 V -> 5 V buck + 3.3 V LDO | SIM800L draws ~2 A in bursts; add a 1000 uF cap near the modem |

### Wiring (ESP32 + SIM800L + NEO-6M)

```
ESP32              SIM800L            NEO-6M (GPS)
---------         ---------          -------------
GPIO 16 (RX2) <-- TXD                 
GPIO 17 (TX2) --> RXD                 
GPIO 4        --> PWRKEY              
                                     
GPIO 26 (RX)  <------------- TX      
GPIO 27 (TX)  -------------> RX      
3V3           ------------->  VCC    
GND ----------  GND --------  GND    
                                     
VIN (5 V) --> SIM800L VCC (via buck, 4.0 - 4.4 V)
```

Keep the SIM800L power rail short and thick - it browns out otherwise.

---

## 3. API endpoint

### POST /gps

Primary endpoint. Use this when your modem supports HTTP POST.

| Header | Value |
|---|---|
| `Content-Type` | `application/json` |
| `X-API-Key` | your device's `api_key` (optional but recommended) |

Body (minimum):

```json
{
  "id":   "009BFEC1",
  "ts":   1786616856,
  "data": [
    { "ts": 1786616810, "la": 6.82924, "lo": 79.96832, "spd": 0.0,  "dir": 0 },
    { "ts": 1786616824, "la": 6.82925, "lo": 79.96833, "spd": 12.3, "dir": 87 }
  ]
}
```

| Field | Type | Meaning |
|---|---|---|
| `id` | string (hex) | Your device's unique id - must match `devices.mac_id` in the DB |
| `ts` | unix seconds | When the modem sent the batch (optional) |
| `data[].ts` | unix seconds | When this GPS fix was taken |
| `data[].la` | float | Latitude, decimal degrees, -90 to 90 |
| `data[].lo` | float | Longitude, decimal degrees, -180 to 180 |
| `data[].spd` | float | Speed in km/h |
| `data[].dir` | int | Heading in degrees, 0 - 360 |

Points with out-of-range lat/lon or `ts <= 0` are counted as `rejected`
but the whole request still returns `200 OK`.

### GET /gps?payload=&lt;url-encoded JSON&gt;

Fallback for GSM modules that only issue GETs. Same JSON, just
URL-encoded in the `payload` query parameter.

### Success response

```json
{ "status": "ok", "device": "009BFEC1", "accepted": 2, "rejected": 0, "batches": 2 }
```

### Error responses

| HTTP | `reason` | Fix |
|---|---|---|
| 400 | `empty_payload` | No body and no `payload` query - send something |
| 400 | `invalid_json` | JSON failed to parse or `id` missing |
| 401 | `bad_api_key` | Device has an `api_key` set and yours did not match |
| 403 | `device_inactive` | Row exists but `active = 0`, admin disabled it |
| 404 | `unknown_device` | `id` not in the `devices` table - register it first |

---

## 4. Registering a new device

Before the tracker can post anything, it needs a row in `devices`.
Pick a unique id (the MCU's MAC address works well), pick an API key,
and insert:

```sql
INSERT INTO devices (mac_id, vehicle_id, label, api_key, active)
VALUES ('A1B2C3D4', 1, 'ESP32 tracker - VBX-1234', 'my-secret-key-001', 1);
```

- `mac_id` - exactly what the device will send as `id` (uppercase in the
  server, but it normalises).
- `vehicle_id` - link it to a vehicle now, or set to `NULL` and link later.
- `api_key` - leave `NULL` during development; set a value before shipping.
- `active` - set to `0` to disable without deleting.

You can also add it through the admin UI at `/devices` once you log in as
Administrator.

---

## 5. Testing without hardware (curl)

Fastest way to confirm the endpoint works:

```bash
curl -X POST http://13.140.160.138:3011/gps \
  -H "Content-Type: application/json" \
  -d '{
    "id": "009BFEC1",
    "ts": 1786616856,
    "data": [
      {"ts":1786616810,"la":6.82924,"lo":79.96832,"spd":0.0,"dir":0}
    ]
  }'
```

Expected:

```json
{"status":"ok","device":"009BFEC1","accepted":1,"rejected":0,"batches":1}
```

Then open `/tracking` on the admin page - the marker should be there
within one refresh (default 15 s).

---

## 6. Arduino / ESP32 example (SIM800L + NEO-6M)

Minimal sketch using `TinyGSM` + `TinyGPSPlus` + `ArduinoHttpClient`.
Install those three libraries from the Library Manager.

```cpp
#define TINY_GSM_MODEM_SIM800
#include <TinyGsmClient.h>
#include <ArduinoHttpClient.h>
#include <TinyGPSPlus.h>
#include <HardwareSerial.h>

// ---- Config --------------------------------------------------------------
const char APN[]      = "dialogbb";              // your carrier APN
const char DEVICE_ID[] = "A1B2C3D4";             // matches devices.mac_id
const char API_KEY[]   = "my-secret-key-001";    // matches devices.api_key
const char SERVER[]    = "13.140.160.138";       // your VTBTS host
const int  PORT       = 3011;

// ---- Hardware ------------------------------------------------------------
HardwareSerial modemSerial(2);      // SIM800 on UART2
HardwareSerial gpsSerial(1);        // NEO-6M  on UART1
TinyGsm        modem(modemSerial);
TinyGsmClient  gsmClient(modem);
HttpClient     http(gsmClient, SERVER, PORT);
TinyGPSPlus    gps;

// small ring buffer of points we have not yet uploaded
struct Pt { uint32_t ts; float la, lo, spd; int dir; };
const int BUF_N = 20;
Pt buf[BUF_N];
int bufLen = 0;

unsigned long lastSample = 0;
unsigned long lastUpload = 0;

void setup() {
  Serial.begin(115200);
  modemSerial.begin(9600, SERIAL_8N1, 16, 17);
  gpsSerial.begin(9600,   SERIAL_8N1, 26, 27);

  // start the modem
  modem.restart();
  if (!modem.waitForNetwork()) Serial.println("no cell network");
  modem.gprsConnect(APN);
}

void loop() {
  // 1. feed GPS parser
  while (gpsSerial.available()) gps.encode(gpsSerial.read());

  // 2. sample a point every 15 s
  if (millis() - lastSample > 15000 && gps.location.isValid()) {
    if (bufLen < BUF_N) {
      buf[bufLen++] = {
        (uint32_t)(gps.time.value() ? gps.date.value() : 0),  // replace with real epoch
        (float)gps.location.lat(),
        (float)gps.location.lng(),
        (float)gps.speed.kmph(),
        (int)gps.course.deg()
      };
    }
    lastSample = millis();
  }

  // 3. upload every 60 s if we have at least one point
  if (millis() - lastUpload > 60000 && bufLen > 0) {
    if (uploadBatch()) bufLen = 0;    // only clear on 200 OK
    lastUpload = millis();
  }
}

bool uploadBatch() {
  // build JSON by hand to avoid a heavy JSON library
  String body = "{\"id\":\"";
  body += DEVICE_ID;
  body += "\",\"ts\":";
  body += (uint32_t)(millis() / 1000);
  body += ",\"data\":[";
  for (int i = 0; i < bufLen; i++) {
    if (i) body += ",";
    body += "{\"ts\":" + String(buf[i].ts) +
            ",\"la\":" + String(buf[i].la, 6) +
            ",\"lo\":" + String(buf[i].lo, 6) +
            ",\"spd\":" + String(buf[i].spd, 1) +
            ",\"dir\":" + String(buf[i].dir) + "}";
  }
  body += "]}";

  http.beginRequest();
  http.post("/gps");
  http.sendHeader("Content-Type", "application/json");
  http.sendHeader("X-API-Key", API_KEY);
  http.sendHeader("Content-Length", body.length());
  http.beginBody();
  http.print(body);
  http.endRequest();

  int code = http.responseStatusCode();
  String resp = http.responseBody();
  Serial.printf("POST /gps -> %d  %s\n", code, resp.c_str());
  return code == 200;
}
```

### Notes on the sketch

- Use a real epoch time for `ts`. Easiest: pull it from the GSM network
  (`modem.getNetworkTime(...)`) or from GPS (`gps.date` + `gps.time`) and
  convert yourself. The example uses a placeholder.
- Do not upload every sample - batch 2 to 10 points per POST, otherwise
  the SIM eats more data.
- Keep the buffer small (~20 points). If the modem is down for a long
  time, drop the oldest, don't block the loop.
- Watchdog timer: feed `esp_task_wdt_reset()` every loop or the ESP32
  will reset mid-HTTP.

---

## 7. Operating-mode tips

| Situation | Tip |
|---|---|
| Vehicle is parked | Drop the sample rate to 1 / 5 min or stop sending entirely until speed > 2 km/h |
| Patchy signal | Keep the buffer; don't delete points until the server returns 200 |
| Low battery | Put the modem to sleep between uploads, wake GPS only every 60 s |
| Device moved to another vehicle | Admin edits `devices.vehicle_id` - no device firmware change needed |
| Lost tracker | Set `devices.active = 0`; the endpoint will reject its posts with 403 |

---

## 8. Debugging

### Check what the server received

```bash
tail -f /var/www/sanda_msc/logs/gps.log
```

Every POST (including rejected ones) is appended as:

```
[2026-11-13T09:00:00+05:30] 192.0.2.5 {"id":"009BFEC1", ...}
```

### Confirm rows landed

```bash
mysql -u vtbts -p'YOUR_DB_PASSWORD' vtbts -e \
  "SELECT device_id, vehicle_id, gps_ts, lat, lon, speed_kmh
   FROM gps_logs ORDER BY gps_id DESC LIMIT 10;"
```

### Admin didn't see it on the map?

1. Is the device `active = 1`?
2. Is `vehicle_id` set? Points with `NULL` still save but the map labels
   by vehicle, not device.
3. Is the browser caching `/api/positions`? Hard-refresh the Tracking page.

---

## 9. Security checklist

- Always set an `api_key` on production devices. The code sends it in the
  `X-API-Key` header and the server verifies with constant-time compare.
- Put the server behind HTTPS before shipping. SIM800L supports TLS 1.2
  slowly; SIM7600 does it faster.
- Do not reuse the same `mac_id` across two devices - the second will
  overwrite the first's timestamps.
- The ingest endpoint is intentionally open (no login) so trackers can
  POST. The API key is the only gate - don't ship a device without one.

---

## 10. Next steps

- Add remote config (polling an `/api/device/config` endpoint for sample rate).
- Store a cache file on the SD card so points survive a reboot.
- Add a "panic" flag the driver can press; server flags the trip in red.

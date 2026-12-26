# AmanProjects CRM — Kotlin Android App

Native **Kotlin Android App** (`com.amanprojects.crm`) providing **100% of the Laravel Admin Panel features** on phones and tablets — controlled directly by server-side **Users, Roles & Permissions (`super-admin`, `admin`, `sales-manager`, `staff`)** with **SweetAlert2** confirmations.

## Features Included
- **Full Admin Panel Parity:** Leads, Collapsible Cards, Smart Filters, Single/Bulk Delete, Bulk Assign to Staff, Google Maps Profile, Digital Audit & PDF Downloads, Proposals, Call Reminders & Schedules, Team Users, Roles & Permissions, Content Management, Messages, API Tokens & Settings.
- **Role-Based Access Control:** Admin vs Manager vs Staff permissions are enforced by Laravel on every screen and API call.
- **Phone & Tablet Responsive:** Adaptive layout support (`orientation|screenSize|screenLayout|smallestScreenSize`), fixed `textZoom = 100` so system font scaling never breaks tables/cards, pull-to-refresh, and native mobile bottom navigation.
- **Native Android Integrations:**
  - `tel:` → Native Phone Dialer
  - `wa.me` / `whatsapp:` → Native WhatsApp App
  - `mailto:` → Native Email App
  - Google Maps links → Native Google Maps App
  - **File Uploads** (`onShowFileChooser`) → Camera/Gallery uploads work directly in admin forms
  - **PDF Downloads** (`DownloadManager` with session cookies) → Digital Audit PDFs save directly to Android `Downloads/`
  - **Notifications** (`POST_NOTIFICATIONS` on Android 13+) + JS Bridge `window.AndroidCRM`
  - **Server URL Switcher (`SetupActivity`)** → Switch between `https://amanprojects.com` and `http://10.0.2.2/AmanProjects` anytime
  - **Offline Error Screen** with Retry & Server URL setup button
  - **Hardware Back Navigation** + Material 3 Exit Confirmation dialog

## Build APK — Option 1: GitHub Actions (No Local Android Studio Needed!)
1. Push this repo to GitHub.
2. Open **GitHub → Actions → Build Android CRM APK**.
3. Run workflow (or push changes under `android_app/`).
4. Download **`AmanProjects-CRM-debug-apk`** artifact and install the `.apk` on any Android phone or tablet!

## Build APK — Option 2: Android Studio (Local)
1. Open **Android Studio** → **Open** → select `c:\xampp\htdocs\AmanProjects\android_app`.
2. Wait for Gradle Sync to complete (JDK 17 & Android SDK 35 auto-configured).
3. Click **Build → Build Bundle(s) / APK(s) → Build APK(s)**.
4. Find the APK inside `app/build/outputs/apk/debug/app-debug.apk`.

## JavaScript Bridge (`window.AndroidCRM`)
Available automatically inside the Android app:
- `window.AndroidCRM.showToast(message)`
- `window.AndroidCRM.showNotification(title, body, targetUrl)`
- `window.AndroidCRM.shareText(title, text)`
- `window.AndroidCRM.openExternal(url)`
- `window.AndroidCRM.openServerSetup()`
- `window.AndroidCRM.getAppVersion()`

---

## Website & API Integration Guide

### 1. Single Common Base URL (`AppConfig.kt`)
All website and API URLs are managed in **one single place** — never hardcode URLs in activities:
- Default production URL is configured in `app/build.gradle.kts`:
  ```kotlin
  buildConfigField("String", "DEFAULT_BASE_URL", "\"https://amanprojects.com\"")
  ```
- Runtime switcher inside the app (**Menu → Server URL Settings → `SetupActivity`**) lets you switch between:
  - **Live Site:** `AppConfig.DEFAULT_BASE_URL` (`https://amanprojects.com`)
  - **Local Emulator:** `AppConfig.EMULATOR_BASE_URL` (`http://10.0.2.2/AmanProjects`)
  - **Custom URL:** Any valid `http://` or `https://` server
- Helper methods exposed by `AppConfig`:
  - `AppConfig.adminUrl(context, "leads")` → `{baseUrl}/admin/leads`
  - `AppConfig.apiBaseUrl(context)` → `{baseUrl}/api/v1`
  - `AppConfig.apiUrl(context, AppConfig.API_PING)` → `{baseUrl}/api/v1/ping`
  - `AppConfig.pingServer(rawBaseUrl)` → Live connectivity test (`Pair<Boolean, String>`)

> **Local HTTP Note:** `res/xml/network_security_config.xml` allows HTTP only for `localhost`, `10.0.2.2`, `127.0.0.1`, and `192.168.0.1`. Production builds require HTTPS.

### 2. REST API v1 Endpoints (`routes/api.php`)

| Method | Endpoint | Auth | Purpose |
|---|---|---|---|
| `GET` | `/api/v1/ping` | Public | Lightweight health & connectivity test |
| `POST` | `/api/v1/auth/token` | Public (`throttle:5,1`) | Exchange email & password for Sanctum Bearer token |
| `GET` | `/api/v1/auth/me` | `auth:sanctum` | Verify token and fetch user profile/roles |
| `POST` | `/api/v1/auth/revoke` | `auth:sanctum` | Revoke current Bearer token |
| `GET` | `/api/v1/services` | `auth:sanctum` | Fetch active services & pricing plans |
| `POST` | `/api/v1/leads/sync` | `auth:sanctum` (`throttle:60,1`) | Idempotently sync 1–250 leads per batch |
| `GET` | `/api/v1/leads` | `auth:sanctum` | Paginated leads list (`status`, `category`, `search`, `per_page`) |
| `GET` | `/api/v1/leads/{id}` | `auth:sanctum` | Full lead dossier with contacts, analyses & proposals |
| `POST` | `/api/v1/leads/validate-contact` | `auth:sanctum` (`throttle:60,1`) | Batch validate 1–50 emails & phone numbers |
| `POST` | `/api/v1/leads/{id}/analyze` | `auth:sanctum` | Run Digital Opportunity Audit |
| `POST` | `/api/v1/leads/{id}/proposals` | `auth:sanctum` | Generate draft proposal (requires admin approval) |
| `POST` | `/api/v1/leads/{id}/opt-out` | `auth:sanctum` | Opt-out blacklist & PII scrub |

### 3. Kotlin API Call Example (Using `AppConfig`)
```kotlin
// Call from a background thread (never on the UI main thread)
fun fetchMe(context: Context, bearerToken: String): Pair<Int, String> {
    val url = AppConfig.apiUrl(context, AppConfig.API_AUTH_ME)
    val conn = (URL(url).openConnection() as HttpURLConnection).apply {
        requestMethod = "GET"
        connectTimeout = 8000
        readTimeout = 8000
        setRequestProperty("Accept", "application/json")
        setRequestProperty("Authorization", "Bearer $bearerToken")
        setRequestProperty("X-Client-Name", "AmanProjectsCRM-Android")
        setRequestProperty("X-Client-Version", BuildConfig.VERSION_NAME)
    }
    val code = conn.responseCode
    val stream = if (code in 200..299) conn.inputStream else conn.errorStream
    val body = stream?.bufferedReader()?.use { it.readText() }.orEmpty()
    conn.disconnect()
    return code to body
}
```

### 4. Safe Sync & Idempotency Rules
- Always send a fresh UUID v4 **`X-Idempotency-Key`** header on `POST /api/v1/leads/sync`.
- Send max **50 leads per chunk** (server limit is `250`).
- Only auto-retry transient gateway/network failures (`502`, `503`, `504`); **never auto-retry HTTP `500`**.
- Handle **`409 Conflict`** gracefully (`IDEMPOTENCY_CONFLICT` or `SYNC_IN_PROGRESS`).
- Handle **`401 Unauthorized`** by prompting re-authentication or renewing the token in **Admin → API Tokens**.

### 5. WebView Session Endpoints (Inside App)
All interactive Admin Panel actions inside `MainActivity` automatically use authenticated session cookies + CSRF:
- Call Reminders feed: `GET /admin/call-schedules/due-reminders` (triggers `window.AndroidCRM.showNotification`)
- Send email reminder: `POST /admin/call-schedules/{id}/send-email`
- Audit PDF download: `GET /admin/leads/{id}/audit/pdf?download=1` (saved to Android `Downloads/`)
- Bulk Assign / Delete: `POST /admin/leads/bulk-assign`, `DELETE /admin/leads/bulk-delete`
- Full API Reference: see [`../API_DOCUMENTATION.md`](../API_DOCUMENTATION.md) or visit **`{baseUrl}/api-docs`**.

## Project Structure
```text
android_app/
├── settings.gradle.kts
├── build.gradle.kts
├── gradle.properties
└── app/
    ├── build.gradle.kts
    └── src/main/
        ├── AndroidManifest.xml
        ├── java/com/amanprojects/crm/
        │   ├── AppConfig.kt
        │   ├── AndroidBridge.kt
        │   ├── MainActivity.kt
        │   └── SetupActivity.kt
        └── res/
            ├── layout/ (activity_main.xml, activity_setup.xml)
            ├── values/ (colors.xml, strings.xml, themes.xml)
            ├── drawable/ (adaptive launcher icons)
            ├── mipmap-anydpi-v26/
            └── xml/network_security_config.xml
```


## Static API URL & Token Configuration

Aap ek hi jagah se static **Base URL** aur **Sanctum Bearer `api_token`** configure kar sakte hain — recommended tareeka gitignored `android_app/local.properties` hai (taaki real token GitHub par commit na ho):

```properties
sdk.dir=C:\\Users\\YOUR_USER\\AppData\\Local\\Android\\Sdk
API_BASE_URL=https://amanprojects.com
API_TOKEN=1|your_sanctum_bearer_token_here
```

Build time par `app/build.gradle.kts` in values ko `BuildConfig.DEFAULT_BASE_URL` aur `BuildConfig.DEFAULT_API_TOKEN` mein inject karta hai, jo `AppConfig.kt` se pure app mein use hote hain.

- Agar `API_TOKEN` set hai, to app open hote hi `/api/v1/auth/me` se automatically authenticate ho jata hai.
- Logout karne par shared static token server se revoke nahi hota (sirf local session clear hoti hai).
- Aap app ke andar **Configure Server URL** (`SetupActivity`) screen se bhi Base URL aur API Token test/override kar sakte hain.


## Signed Release APK Build Steps

1. **Generate Release Keystore (sirf ek baar):**
   ```powershell
   & "C:\Program Files\Android\Android Studio\jbr\bin\keytool.exe" -genkeypair -v `
     -keystore "c:\xampp\htdocs\AmanProjects\android_app\amanprojects-release.jks" `
     -alias amanprojects_key -keyalg RSA -keysize 2048 -validity 10000
   ```
   *(Ye `.jks` file `.gitignore` mein safe hai — kabhi GitHub par push na karein.)*

2. **`android_app/local.properties` mein static API & signing details add karein:**
   ```properties
   API_BASE_URL=https://amanprojects.com
   API_TOKEN=
   KEYSTORE_FILE=c:/xampp/htdocs/AmanProjects/android_app/amanprojects-release.jks
   KEYSTORE_PASSWORD=YOUR_STORE_PASSWORD
   KEY_ALIAS=amanprojects_key
   KEY_PASSWORD=YOUR_KEY_PASSWORD
   ```

3. **Release APK build karein:**
   ```powershell
   $env:JAVA_HOME = "C:\Program Files\Android\Android Studio\jbr"
   $env:ANDROID_HOME = "C:\Users\Technical Aman\AppData\Local\Android\Sdk"
   $gradle = (Get-ChildItem "$env:USERPROFILE\.gradle\wrapper\dists\gradle-7.5-bin" -Recurse -Filter "gradle.bat" | Select-Object -First 1).FullName
   & $gradle -p "c:\xampp\htdocs\AmanProjects\android_app" clean assembleRelease --no-daemon
   ```

4. **Output APK path:**
   `android_app/app/build/outputs/apk/release/app-release.apk`

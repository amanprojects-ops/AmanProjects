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

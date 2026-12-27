import java.util.Properties

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

// Optional static overrides in gitignored local.properties:
//   API_BASE_URL=https://amanprojects.com
//   API_TOKEN=1|your_sanctum_bearer_token_here
val localProps = Properties().apply {
    val f = rootProject.file("local.properties")
    if (f.exists()) f.inputStream().use { load(it) }
}
val staticBaseUrl = (localProps.getProperty("API_BASE_URL") ?: "https://amanprojects.com").trim().trimEnd('/')
val staticApiToken = (localProps.getProperty("API_TOKEN") ?: "").trim()

android {
    namespace = "com.amanprojects.crm"
    compileSdk = 34
    buildToolsVersion = "30.0.3"

    defaultConfig {
        applicationId = "com.amanprojects.crm"
        minSdk = 24
        targetSdk = 34
        versionCode = 1
        versionName = "1.0.0"

        // Static API URL & optional Bearer API Token (set in local.properties or here)
        buildConfigField("String", "DEFAULT_BASE_URL", "\"${staticBaseUrl.replace("\"", "\\\"")}\"")
        buildConfigField("String", "DEFAULT_API_TOKEN", "\"${staticApiToken.replace("\"", "\\\"")}\"")
    }

    flavorDimensions += "edition"
    productFlavors {
        // Play Protect friendly APK for direct website download (uses official CallScreeningService;
        // excludes RECEIVE_SMS, READ_CALL_LOG, CALL_PHONE, READ_PHONE_STATE, and SYSTEM_ALERT_WINDOW).
        create("standard") {
            dimension = "edition"
            buildConfigField("boolean", "HAS_ADVANCED_TELEPHONY", "false")
            buildConfigField("String", "APP_EDITION", "\"standard\"")
        }
        // Full APK keeping all optional telephony features (SMS Caller ID, Call Log ID,
        // Direct 1-tap Call, and Floating Popup overlay) for internal/Play Store distribution.
        create("full") {
            dimension = "edition"
            buildConfigField("boolean", "HAS_ADVANCED_TELEPHONY", "true")
            buildConfigField("String", "APP_EDITION", "\"full\"")
        }
    }

    val keystoreFile = localProps.getProperty("KEYSTORE_FILE")?.trim()
    val keystorePassword = localProps.getProperty("KEYSTORE_PASSWORD")?.trim()
    val keyAliasName = localProps.getProperty("KEY_ALIAS")?.trim()
    val keyAliasPassword = localProps.getProperty("KEY_PASSWORD")?.trim()
    val resolvedKeystoreFile = keystoreFile?.takeIf { it.isNotEmpty() }?.let { path ->
        val candidate = file(path)
        if (candidate.exists()) candidate else rootProject.file(path)
    }
    val hasReleaseSigning = resolvedKeystoreFile != null &&
        resolvedKeystoreFile.exists() &&
        !keystorePassword.isNullOrEmpty() &&
        !keyAliasName.isNullOrEmpty() &&
        !keyAliasPassword.isNullOrEmpty()

    signingConfigs {
        if (hasReleaseSigning) {
            create("release") {
                storeFile = resolvedKeystoreFile
                storePassword = keystorePassword
                keyAlias = keyAliasName
                keyPassword = keyAliasPassword
                enableV1Signing = true
                enableV2Signing = true
            }
        }
    }

    // Prevent JDK 11 UnsupportedClassVersionError in AGP 7.4.2 lintVital
    // from AndroidX fragment-1.6.2 / activity-1.8.2 Java 17 lint checks.
    lint {
        checkReleaseBuilds = false
        abortOnError = false
    }

    buildTypes {
        release {
            isMinifyEnabled = true
            isShrinkResources = true
            if (hasReleaseSigning) {
                signingConfig = signingConfigs.getByName("release")
            }
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
        }
        debug {
            isMinifyEnabled = false
        }
    }

    buildFeatures {
        viewBinding = true
        buildConfig = true
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }

    kotlinOptions {
        jvmTarget = "11"
    }
}

dependencies {
    implementation("androidx.core:core-ktx:1.12.0")
    implementation("androidx.appcompat:appcompat:1.6.1")
    implementation("com.google.android.material:material:1.11.0")
    implementation("androidx.constraintlayout:constraintlayout:2.1.4")
    implementation("androidx.swiperefreshlayout:swiperefreshlayout:1.1.0")
    implementation("androidx.activity:activity-ktx:1.8.2")
    implementation("androidx.fragment:fragment-ktx:1.6.2")
    implementation("androidx.recyclerview:recyclerview:1.3.2")
    implementation("androidx.cardview:cardview:1.0.0")
}

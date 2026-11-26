plugins {
    id("com.android.application")
}

android {
    namespace = "site.byahengpabama.app"
    compileSdk = 35

    defaultConfig {
        // The app's ID on phones. Keep it: the site's assetlinks.json names it
        // (ANDROID_PACKAGE in .env, same value).
        applicationId = "site.byahengpabama.app"
        minSdk = 21
        targetSdk = 35
        // Raise both for every new APK you upload (2, "1.1"; 3, "1.2"; ...).
        versionCode = 1
        versionName = "1.0"
    }

    buildTypes {
        release {
            isMinifyEnabled = false
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
}

dependencies {
    // Google's Trusted Web Activity helper: opens the site in Chrome, full screen.
    implementation("com.google.androidbrowserhelper:androidbrowserhelper:2.5.0")
}

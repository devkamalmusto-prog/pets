import java.net.URI
import java.util.Base64
import java.util.Properties

plugins {
    id("com.android.application")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
}

/** What the app was built with, such as --dart-define=PETY_SITE=https://… */
val given = (findProperty("dart-defines") as String?).orEmpty().split(",").filter(String::isNotEmpty)
    .map { String(Base64.getDecoder().decode(it)) }
    .associate { it.substringBefore("=") to it.substringAfter("=") }
val site = URI(given["PETY_SITE"] ?: "https://pety.app")

/** The key that signs releases stays out of the repository: android/key.properties names it. */
val key = Properties().apply { rootProject.file("key.properties").takeIf { it.exists() }?.inputStream()?.use(::load) }

android {
    namespace = "app.pety.pety"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    defaultConfig {
        applicationId = "app.pety.pety"
        minSdk = flutter.minSdkVersion
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
        manifestPlaceholders["siteHost"] = site.host
        manifestPlaceholders["siteScheme"] = site.scheme
    }

    signingConfigs {
        if (!key.isEmpty) {
            create("release") {
                storeFile = rootProject.file(key.getProperty("storeFile"))
                storePassword = key.getProperty("storePassword")
                keyAlias = key.getProperty("keyAlias")
                keyPassword = key.getProperty("keyPassword")
            }
        }
    }

    buildTypes {
        release {
            // Without a key of its own the release still runs on a phone, but no store takes it.
            signingConfig = signingConfigs.findByName("release") ?: signingConfigs.getByName("debug")
        }
    }
}

kotlin {
    compilerOptions {
        jvmTarget = org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17
    }
}

flutter {
    source = "../.."
}

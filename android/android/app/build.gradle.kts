import java.util.Properties

plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
    id("dev.flutter.flutter-gradle-plugin")
}
val keyFile = rootProject.file("key.properties")
val signingValues = Properties().apply {
    if (keyFile.exists()) keyFile.inputStream().use { load(it) }
}
if (gradle.startParameter.taskNames.any { it.contains("Release", ignoreCase = true) } && !keyFile.exists()) {
    throw GradleException("Isi android/key.properties untuk menandatangani APK rilis.")
}
android {
    buildFeatures {
        resValues = true
    }
    namespace = "id.kotabaru.monitoring_petugas"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    defaultConfig {
        applicationId = "id.kotabaru.monitoring_petugas"
        minSdk = maxOf(24, flutter.minSdkVersion)
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }
    signingConfigs {
        create("bprRelease") {
            if (keyFile.exists()) {
                storeFile = file(signingValues.getProperty("storeFile"))
                storePassword = signingValues.getProperty("storePassword")
                keyAlias = signingValues.getProperty("keyAlias")
                keyPassword = signingValues.getProperty("keyPassword")
            }
        }
    }
    flavorDimensions += "lingkungan"
    productFlavors {
        create("pilot") {
            dimension = "lingkungan"
            applicationIdSuffix = ".pilot"
            resValue("string", "app_name", "Petugas BPR Pilot")
        }
        create("produksi") {
            dimension = "lingkungan"
            resValue("string", "app_name", "Petugas BPR")
        }
    }
    buildTypes { getByName("release") { signingConfig = signingConfigs.getByName("bprRelease") } }
}
kotlin {
    compilerOptions {
        jvmTarget.set(org.jetbrains.kotlin.gradle.dsl.JvmTarget.JVM_17)
    }
}
flutter { source = "../.." }

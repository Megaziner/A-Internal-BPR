package id.kotabaru.monitoring_petugas

import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine

class MainActivity : FlutterActivity() {
    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        flutterEngine.platformViewsController.registry.registerViewFactory(
            "kotabaru/monitoring-ui",
            MonitoringViewFactory(flutterEngine.dartExecutor.binaryMessenger)
        )
    }
}

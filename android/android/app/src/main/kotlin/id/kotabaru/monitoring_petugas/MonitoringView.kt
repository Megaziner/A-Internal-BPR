package id.kotabaru.monitoring_petugas

import android.content.Context
import android.view.View
import android.webkit.JavascriptInterface
import android.webkit.WebResourceRequest
import android.webkit.WebView
import android.webkit.WebViewClient
import io.flutter.plugin.common.BinaryMessenger
import io.flutter.plugin.common.MethodChannel
import io.flutter.plugin.common.StandardMessageCodec
import io.flutter.plugin.platform.PlatformView
import io.flutter.plugin.platform.PlatformViewFactory
import org.json.JSONObject

class MonitoringViewFactory(private val messenger: BinaryMessenger) :
    PlatformViewFactory(StandardMessageCodec.INSTANCE) {
    override fun create(context: Context, viewId: Int, args: Any?): PlatformView =
        MonitoringView(context, MethodChannel(messenger, "kotabaru/monitoring-ui/$viewId"))
}

private class MonitoringView(context: Context, private val channel: MethodChannel) : PlatformView {
    private val webView = WebView(context)
    private var disposed = false

    init {
        webView.setBackgroundColor(0xfff2f5f8.toInt())
        webView.settings.apply {
            javaScriptEnabled = true
            blockNetworkLoads = true
            allowFileAccess = false
            allowContentAccess = false
            javaScriptCanOpenWindowsAutomatically = false
            textZoom = 100
        }
        webView.webViewClient = object : WebViewClient() {
            override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean = true
        }
        webView.addJavascriptInterface(Bridge(), "Kotabaru")
        channel.setMethodCallHandler { call, result ->
            when (call.method) {
                "load" -> {
                    val html = call.arguments as String
                    webView.loadDataWithBaseURL("https://monitoring-ui.invalid/", html, "text/html", "UTF-8", null)
                    result.success(null)
                }
                "back" -> {
                    webView.evaluateJavascript("window.monitoringBack && window.monitoringBack()", null)
                    result.success(null)
                }
                else -> result.notImplemented()
            }
        }
    }

    private inner class Bridge {
        @JavascriptInterface
        fun postMessage(request: String) {
            if (request.length > 131072) return
            webView.post {
                if (disposed) return@post
                channel.invokeMethod("request", request, object : MethodChannel.Result {
                    override fun success(result: Any?) {
                        if (!disposed && result is String) {
                            webView.evaluateJavascript("window.monitoringReply(${JSONObject.quote(result)})", null)
                        }
                    }
                    override fun error(code: String, message: String?, details: Any?) = Unit
                    override fun notImplemented() = Unit
                })
            }
        }
    }

    override fun getView(): View = webView

    override fun dispose() {
        disposed = true
        channel.setMethodCallHandler(null)
        webView.removeJavascriptInterface("Kotabaru")
        webView.stopLoading()
        webView.destroy()
    }
}

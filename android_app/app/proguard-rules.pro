# Keep JS bridge methods for AndroidCRM WebView interface
-keepattributes JavascriptInterface
-keepclassmembers class com.amanprojects.crm.AndroidBridge {
    @android.webkit.JavascriptInterface <methods>;
}

# Keep JavaScript Bridge methods
-keepclassmembers class * {
    @android.webkit.JavascriptInterface <methods>;
}

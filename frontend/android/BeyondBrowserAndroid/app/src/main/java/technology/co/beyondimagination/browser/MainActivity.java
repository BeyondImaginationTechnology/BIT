package technology.co.beyondimagination.browser;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.net.Uri;
import android.os.Bundle;
import android.view.KeyEvent;
import android.view.View;
import android.view.inputmethod.EditorInfo;
import android.webkit.CookieManager;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.EditText;
import android.widget.ProgressBar;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;

public final class MainActivity extends Activity {
    private static final String HOME_URL = "https://www.google.com";
    private static final String VPN_PROXY_BASE = "https://host.beyondimagination.co.technology/api/vpn-proxy.php?url=";
    private static final String PREFS = "beyond_browser_prefs";
    private static final String KEY_VPN_ENABLED = "vpn_enabled";

    private SharedPreferences prefs;
    private WebView webView;
    private EditText urlInput;
    private ProgressBar progressBar;
    private Button btnVpn;
    private Button btnTabs;
    private Button btnIncognito;

    private boolean vpnEnabled = false;
    private boolean incognitoMode = false;
    private final List<String> openTabs = new ArrayList<>();
    private int activeTabIndex = 0;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);
        prefs = getSharedPreferences(PREFS, MODE_PRIVATE);
        vpnEnabled = prefs.getBoolean(KEY_VPN_ENABLED, false);

        webView = findViewById(R.id.webview);
        urlInput = findViewById(R.id.url_input);
        progressBar = findViewById(R.id.progress_bar);
        btnVpn = findViewById(R.id.btn_vpn);
        btnTabs = findViewById(R.id.btn_tabs);
        btnIncognito = findViewById(R.id.btn_incognito);

        configureChromiumWebView();
        bindControls();

        openTabs.add(HOME_URL);
        updateVpnUi();
        updateTabCounter();

        Uri initialData = getIntent() != null ? getIntent().getData() : null;
        if (initialData != null && ("http".equals(initialData.getScheme()) || "https".equals(initialData.getScheme()))) {
            navigateTo(initialData.toString());
        } else {
            navigateTo(HOME_URL);
        }
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        Uri data = intent != null ? intent.getData() : null;
        if (data != null && ("http".equals(data.getScheme()) || "https".equals(data.getScheme()))) {
            openTabs.add(data.toString());
            activeTabIndex = openTabs.size() - 1;
            updateTabCounter();
            navigateTo(data.toString());
        }
    }

    private void configureChromiumWebView() {
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setLoadWithOverviewMode(true);
        settings.setUseWideViewPort(true);
        settings.setBuiltInZoomControls(true);
        settings.setDisplayZoomControls(false);
        settings.setMixedContentMode(WebSettings.MIXED_CONTENT_NEVER_ALLOW);

        CookieManager.getInstance().setAcceptCookie(true);
        CookieManager.getInstance().setAcceptThirdPartyCookies(webView, false);

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public boolean shouldOverrideUrlLoading(WebView view, WebResourceRequest request) {
                String target = request.getUrl().toString();
                if (vpnEnabled && !target.startsWith(VPN_PROXY_BASE)) {
                    navigateTo(target);
                    return true;
                }
                return false;
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                String displayUrl = extractDisplayUrl(url);
                urlInput.setText(displayUrl);
                if (activeTabIndex >= 0 && activeTabIndex < openTabs.size()) {
                    openTabs.set(activeTabIndex, displayUrl);
                }
            }
        });

        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int newProgress) {
                if (newProgress >= 100) {
                    progressBar.setVisibility(View.GONE);
                } else {
                    progressBar.setVisibility(View.VISIBLE);
                    progressBar.setProgress(newProgress);
                }
            }
        });
    }

    private void bindControls() {
        urlInput.setOnEditorActionListener((v, actionId, event) -> {
            if (actionId == EditorInfo.IME_ACTION_GO
                    || (event != null && event.getKeyCode() == KeyEvent.KEYCODE_ENTER && event.getAction() == KeyEvent.ACTION_DOWN)) {
                navigateTo(urlInput.getText().toString());
                return true;
            }
            return false;
        });

        btnVpn.setOnClickListener(v -> {
            vpnEnabled = !vpnEnabled;
            prefs.edit().putBoolean(KEY_VPN_ENABLED, vpnEnabled).apply();
            updateVpnUi();
            String current = extractDisplayUrl(webView.getUrl());
            if (!current.isEmpty()) {
                navigateTo(current);
            }
        });

        btnTabs.setOnClickListener(v -> showTabsDialog());
        findViewById(R.id.btn_back).setOnClickListener(v -> {
            if (webView.canGoBack()) webView.goBack();
        });
        findViewById(R.id.btn_forward).setOnClickListener(v -> {
            if (webView.canGoForward()) webView.goForward();
        });
        findViewById(R.id.btn_home).setOnClickListener(v -> navigateTo(HOME_URL));
        findViewById(R.id.btn_reload).setOnClickListener(v -> webView.reload());
        btnIncognito.setOnClickListener(v -> toggleIncognito());
    }

    private void toggleIncognito() {
        incognitoMode = !incognitoMode;
        WebSettings settings = webView.getSettings();
        if (incognitoMode) {
            settings.setCacheMode(WebSettings.LOAD_NO_CACHE);
            CookieManager.getInstance().setAcceptCookie(false);
            btnIncognito.setBackgroundColor(Color.parseColor("#4C1D95"));
        } else {
            settings.setCacheMode(WebSettings.LOAD_DEFAULT);
            CookieManager.getInstance().setAcceptCookie(true);
            btnIncognito.setBackgroundColor(Color.TRANSPARENT);
        }
    }

    private void showTabsDialog() {
        String[] labels = new String[openTabs.size() + 1];
        for (int i = 0; i < openTabs.size(); i++) {
            labels[i] = (i == activeTabIndex ? "• " : "") + openTabs.get(i);
        }
        labels[openTabs.size()] = "+ New Tab";

        new AlertDialog.Builder(this)
                .setTitle("Beyond Browser Tabs")
                .setItems(labels, (dialog, which) -> {
                    if (which == openTabs.size()) {
                        openTabs.add(HOME_URL);
                        activeTabIndex = openTabs.size() - 1;
                        updateTabCounter();
                        navigateTo(HOME_URL);
                    } else {
                        activeTabIndex = which;
                        navigateTo(openTabs.get(which));
                    }
                })
                .show();
    }

    private void navigateTo(String raw) {
        String normalized = normalizeUrl(raw);
        if (activeTabIndex >= 0 && activeTabIndex < openTabs.size()) {
            openTabs.set(activeTabIndex, normalized);
        }
        urlInput.setText(normalized);

        if (vpnEnabled && !normalized.startsWith(VPN_PROXY_BASE)) {
            String proxied = VPN_PROXY_BASE + URLEncoder.encode(normalized, StandardCharsets.UTF_8);
            webView.loadUrl(proxied);
        } else {
            webView.loadUrl(normalized);
        }
    }

    private String normalizeUrl(String raw) {
        String trimmed = raw == null ? "" : raw.trim();
        if (trimmed.isEmpty()) return HOME_URL;
        if (trimmed.startsWith("http://") || trimmed.startsWith("https://")) {
            return trimmed;
        }
        if (trimmed.contains(".") && !trimmed.contains(" ")) {
            return "https://" + trimmed;
        }
        return "https://www.google.com/search?q=" + URLEncoder.encode(trimmed, StandardCharsets.UTF_8);
    }

    private String extractDisplayUrl(String url) {
        if (url == null) return "";
        if (url.startsWith(VPN_PROXY_BASE)) {
            Uri uri = Uri.parse(url);
            String inner = uri.getQueryParameter("url");
            return inner != null ? inner : url;
        }
        return url;
    }

    private void updateVpnUi() {
        if (vpnEnabled) {
            btnVpn.setText("VPN ON");
            btnVpn.setBackgroundColor(Color.parseColor("#065F46"));
            btnVpn.setTextColor(Color.parseColor("#6EE7B7"));
        } else {
            btnVpn.setText("VPN OFF");
            btnVpn.setBackgroundColor(Color.parseColor("#2A2044"));
            btnVpn.setTextColor(Color.parseColor("#D8CBBD"));
        }
    }

    private void updateTabCounter() {
        btnTabs.setText(String.valueOf(Math.max(1, openTabs.size())));
    }

    @Override
    public void onBackPressed() {
        if (webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }
}

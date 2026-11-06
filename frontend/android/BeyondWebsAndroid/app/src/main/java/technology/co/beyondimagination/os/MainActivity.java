package technology.co.beyondimagination.os;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.util.Base64;
import android.view.View;
import android.webkit.CookieManager;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.Spinner;
import android.widget.TextView;

import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.security.SecureRandom;
import java.util.UUID;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public final class MainActivity extends Activity {
    private static final String BASE_URL = "https://beyondimagination.co.technology";
    private static final String SESSION_API = BASE_URL + "/beyond-webs/api/session.php";
    private static final String AUDIENCE = "beyond-webs-android";
    private static final String SCHEME = "beyondwebsandroid";
    private static final String PREFS = "beyond_webs_prefs";

    private static final String[] FLAVOURS = {"Home", "Core", "Creator", "Academy", "Cyber", "Gaming", "Sentinel"};
    private static final String[] PROFILES = {"Launch", "Build", "Power"};
    private static final String[] WORK_MODES = {"developer", "creative", "gaming"};

    private final ExecutorService executor = Executors.newSingleThreadExecutor();
    private SharedPreferences prefs;

    private TextView authStatus;
    private TextView sessionStatus;
    private TextView sessionDetails;
    private Button btnAuth;
    private Button btnOpenDesktop;
    private Button btnStartVps;
    private Button btnStopVps;
    private Button btnSaveConfig;
    private Spinner spinnerFlavour;
    private Spinner spinnerProfile;
    private Spinner spinnerMode;
    private FrameLayout desktopContainer;
    private WebView desktopWebView;

    private String currentHourlyRate = "$1.25 CAD/hour";
    private String currentFlavour = "Home";

    @Override
    protected void onCreate(Bundle state) {
        super.onCreate(state);
        setContentView(R.layout.activity_main);
        prefs = getSharedPreferences(PREFS, MODE_PRIVATE);

        authStatus = findViewById(R.id.auth_status);
        sessionStatus = findViewById(R.id.session_status);
        sessionDetails = findViewById(R.id.session_details);
        btnAuth = findViewById(R.id.btn_auth);
        btnOpenDesktop = findViewById(R.id.btn_open_desktop);
        btnStartVps = findViewById(R.id.btn_start_vps);
        btnStopVps = findViewById(R.id.btn_stop_vps);
        btnSaveConfig = findViewById(R.id.btn_save_config);
        spinnerFlavour = findViewById(R.id.spinner_flavour);
        spinnerProfile = findViewById(R.id.spinner_profile);
        spinnerMode = findViewById(R.id.spinner_mode);
        desktopContainer = findViewById(R.id.desktop_container);
        desktopWebView = findViewById(R.id.desktop_webview);

        setupSpinners();
        setupWebView();

        btnAuth.setOnClickListener(v -> {
            if (getAccessToken() != null) {
                signOut();
            } else {
                startPkceSignIn();
            }
        });

        findViewById(R.id.btn_refresh).setOnClickListener(v -> fetchSessionState());
        btnSaveConfig.setOnClickListener(v -> saveConfiguration());
        btnStartVps.setOnClickListener(v -> confirmAndStartVps());
        btnStopVps.setOnClickListener(v -> confirmAndStopVps());
        btnOpenDesktop.setOnClickListener(v -> openRemoteDesktop());
        findViewById(R.id.btn_close_desktop).setOnClickListener(v -> closeRemoteDesktop());

        handleAuthIntent(getIntent());
        updateAuthUi();
        if (getAccessToken() != null) {
            fetchSessionState();
        }
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        handleAuthIntent(intent);
    }

    private void setupSpinners() {
        ArrayAdapter<String> flavourAdapter = new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, FLAVOURS);
        spinnerFlavour.setAdapter(flavourAdapter);

        ArrayAdapter<String> profileAdapter = new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, PROFILES);
        spinnerProfile.setAdapter(profileAdapter);
        spinnerProfile.setSelection(1);

        ArrayAdapter<String> modeAdapter = new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, WORK_MODES);
        spinnerMode.setAdapter(modeAdapter);
    }

    private void setupWebView() {
        WebSettings settings = desktopWebView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setUseWideViewPort(true);
        settings.setLoadWithOverviewMode(true);
        CookieManager.getInstance().setAcceptCookie(true);
        CookieManager.getInstance().setAcceptThirdPartyCookies(desktopWebView, true);
        desktopWebView.setWebViewClient(new WebViewClient());
    }

    private String getAccessToken() {
        return prefs.getString("access_token", null);
    }

    private void updateAuthUi() {
        String token = getAccessToken();
        if (token != null) {
            int uid = prefs.getInt("user_id", 0);
            authStatus.setText("Connected to Beyond ID" + (uid > 0 ? " (#" + uid + ")" : ""));
            btnAuth.setText("Sign Out of Beyond ID");
        } else {
            authStatus.setText("Sign in with Beyond ID to provision your personal BIT OS VPS.");
            btnAuth.setText("Sign in with Beyond ID");
            btnOpenDesktop.setVisibility(View.GONE);
            btnStartVps.setVisibility(View.GONE);
            btnStopVps.setVisibility(View.GONE);
        }
    }

    private void startPkceSignIn() {
        try {
            byte[] randomBytes = new byte[32];
            new SecureRandom().nextBytes(randomBytes);
            String verifier = Base64.encodeToString(randomBytes, Base64.URL_SAFE | Base64.NO_WRAP | Base64.NO_PADDING);
            prefs.edit().putString("pkce_verifier", verifier).apply();

            MessageDigest digest = MessageDigest.getInstance("SHA-256");
            byte[] hash = digest.digest(verifier.getBytes(StandardCharsets.UTF_8));
            String challenge = Base64.encodeToString(hash, Base64.URL_SAFE | Base64.NO_WRAP | Base64.NO_PADDING);

            String returnPath = "/beyond-id/auth/mobile-complete.php?scheme=" + SCHEME + "&code_challenge=" + Uri.encode(challenge);
            Uri loginUri = Uri.parse(BASE_URL + "/beyond-id/auth/login.php")
                    .buildUpon()
                    .appendQueryParameter("app", "beyond-webs")
                    .appendQueryParameter("return", returnPath)
                    .build();
            startActivity(new Intent(Intent.ACTION_VIEW, loginUri));
        } catch (Exception e) {
            sessionStatus.setText("Could not launch Beyond ID sign-in.");
        }
    }

    private void handleAuthIntent(Intent intent) {
        if (intent == null || intent.getData() == null) return;
        Uri data = intent.getData();
        if (!SCHEME.equalsIgnoreCase(data.getScheme())) return;
        String code = data.getQueryParameter("code");
        String verifier = prefs.getString("pkce_verifier", null);
        if (code == null || verifier == null) return;

        sessionStatus.setText("Completing Beyond ID sign-in…");
        executor.execute(() -> {
            try {
                JSONObject body = new JSONObject();
                body.put("code", code);
                body.put("code_verifier", verifier);
                body.put("device_id", getDeviceId());
                body.put("device_name", "Beyond Webs on " + Build.MODEL);
                body.put("token_version", "0.4");

                JSONObject resp = httpJson("POST", BASE_URL + "/beyond-id/api/mobile-token.php", null, body, 20000);
                String token = resp.optString("access_token", "");
                if (token.isEmpty()) {
                    runOnUiThread(() -> sessionStatus.setText(resp.optString("error", "Beyond ID sign-in failed.")));
                    return;
                }
                prefs.edit()
                        .putString("access_token", token)
                        .putString("refresh_token", resp.optString("refresh_token", ""))
                        .apply();
                runOnUiThread(this::updateAuthUi);
                fetchSessionState();
            } catch (Exception e) {
                runOnUiThread(() -> sessionStatus.setText("Beyond ID sign-in failed: " + e.getMessage()));
            }
        });
    }

    private void signOut() {
        prefs.edit().remove("access_token").remove("refresh_token").remove("user_id").apply();
        updateAuthUi();
        sessionStatus.setText("Signed out.");
        sessionDetails.setText("Sign in with Beyond ID to manage your BIT OS VPS.");
    }

    private void fetchSessionState() {
        String token = getAccessToken();
        if (token == null) return;
        sessionStatus.setText("Loading VPS session…");
        executor.execute(() -> {
            try {
                JSONObject resp = httpJson("GET", SESSION_API, token, null, 20000);
                JSONObject req = resp.optJSONObject("request");
                runOnUiThread(() -> renderRequest(req));
            } catch (Exception e) {
                runOnUiThread(() -> sessionStatus.setText("Status error: " + e.getMessage()));
            }
        });
    }

    private void saveConfiguration() {
        String token = getAccessToken();
        if (token == null) {
            startPkceSignIn();
            return;
        }
        String flavour = FLAVOURS[spinnerFlavour.getSelectedItemPosition()];
        String plan = PROFILES[spinnerProfile.getSelectedItemPosition()];
        String mode = WORK_MODES[spinnerMode.getSelectedItemPosition()];

        sessionStatus.setText("Saving " + flavour + " · " + plan + " configuration…");
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "save");
                payload.put("flavour", flavour);
                payload.put("plan", plan);
                payload.put("work_mode", mode);
                JSONObject resp = httpJson("POST", SESSION_API, token, payload, 30000);
                JSONObject req = resp.optJSONObject("request");
                runOnUiThread(() -> renderRequest(req));
            } catch (Exception e) {
                runOnUiThread(() -> sessionStatus.setText("Save failed: " + e.getMessage()));
            }
        });
    }

    private void confirmAndStartVps() {
        new AlertDialog.Builder(this)
                .setTitle("Start BIT OS VPS Session?")
                .setMessage("Start your " + currentFlavour + " VPS session at " + currentHourlyRate + "? Compute usage is metered by the hour.")
                .setPositiveButton("Start Session", (d, w) -> startVpsSession())
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void startVpsSession() {
        String token = getAccessToken();
        if (token == null) return;
        sessionStatus.setText("Provisioning your BIT OS VM on Google Cloud…");
        btnStartVps.setEnabled(false);
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "start");
                payload.put("accept_rate", currentHourlyRate);
                JSONObject resp = httpJson("POST", SESSION_API, token, payload, 275000);
                JSONObject req = resp.optJSONObject("request");
                runOnUiThread(() -> {
                    btnStartVps.setEnabled(true);
                    renderRequest(req);
                });
            } catch (Exception e) {
                runOnUiThread(() -> {
                    btnStartVps.setEnabled(true);
                    sessionStatus.setText("Start failed: " + e.getMessage());
                });
            }
        });
    }

    private void confirmAndStopVps() {
        new AlertDialog.Builder(this)
                .setTitle("Stop VPS Session?")
                .setMessage("Stop your running VPS session now? Your SSD data is retained for your next session.")
                .setPositiveButton("Stop VPS", (d, w) -> stopVpsSession())
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void stopVpsSession() {
        String token = getAccessToken();
        if (token == null) return;
        sessionStatus.setText("Stopping your VPS session…");
        btnStopVps.setEnabled(false);
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "stop");
                JSONObject resp = httpJson("POST", SESSION_API, token, payload, 120000);
                JSONObject req = resp.optJSONObject("request");
                runOnUiThread(() -> {
                    btnStopVps.setEnabled(true);
                    renderRequest(req);
                });
            } catch (Exception e) {
                runOnUiThread(() -> {
                    btnStopVps.setEnabled(true);
                    sessionStatus.setText("Stop failed: " + e.getMessage());
                });
            }
        });
    }

    private void openRemoteDesktop() {
        String token = getAccessToken();
        if (token == null) return;
        sessionStatus.setText("Authorizing BIT OS remote desktop…");
        executor.execute(() -> {
            try {
                JSONObject resp = httpJson("GET", SESSION_API + "?action=access-ticket", token, null, 20000);
                String playerUrl = resp.optString("player_url", "");
                String ticket = resp.optString("ticket", "");
                String gatewayOrigin = resp.optString("gateway_origin", "");
                if (playerUrl.isEmpty() && (ticket.isEmpty() || gatewayOrigin.isEmpty())) {
                    throw new RuntimeException(resp.optString("error", "Could not authorize desktop ticket."));
                }
                runOnUiThread(() -> {
                    desktopContainer.setVisibility(View.VISIBLE);
                    if (!playerUrl.isEmpty()) {
                        desktopWebView.loadUrl(playerUrl);
                    } else {
                        launchDesktopWebView(gatewayOrigin, ticket);
                    }
                });
            } catch (Exception e) {
                runOnUiThread(() -> sessionStatus.setText("Desktop error: " + e.getMessage()));
            }
        });
    }

    private void launchDesktopWebView(String gatewayOrigin, String ticket) {
        desktopContainer.setVisibility(View.VISIBLE);
        String html = "<!doctype html><html><head><meta charset='utf-8'><meta name='viewport' content='width=device-width,initial-scale=1'>"
                + "<style>body{margin:0;background:#080518;color:#fff;font-family:sans-serif;display:grid;place-items:center;height:100vh;}</style></head>"
                + "<body><div>Connecting to BIT OS " + currentFlavour + "…</div>"
                + "<form id='f' method='post' action='" + gatewayOrigin + "/auth/exchange'>"
                + "<input type='hidden' name='ticket' value='" + ticket + "'></form>"
                + "<script>document.getElementById('f').submit();</script></body></html>";
        desktopWebView.loadDataWithBaseURL("https://host.beyondimagination.co.technology", html, "text/html", "UTF-8", null);
    }

    private void closeRemoteDesktop() {
        desktopWebView.loadUrl("about:blank");
        desktopContainer.setVisibility(View.GONE);
        fetchSessionState();
    }

    private void renderRequest(JSONObject req) {
        if (req == null) {
            sessionStatus.setText("No VPS request saved yet");
            sessionDetails.setText("Choose one of the 7 BIT OS editions below and tap Save.");
            btnOpenDesktop.setVisibility(View.GONE);
            btnStartVps.setVisibility(View.GONE);
            btnStopVps.setVisibility(View.GONE);
            return;
        }
        String status = req.optString("status", "requested");
        String flavour = req.optString("flavour", "Home");
        String plan = req.optString("plan", "Build");
        String mode = req.optString("work_mode", "developer");
        String rate = req.optString("hourly_rate", "$1.25 CAD/hour");
        boolean accessReady = req.optBoolean("session_access_ready", false);
        int usageSeconds = req.optInt("usage_seconds_estimate", 0);

        currentFlavour = flavour;
        currentHourlyRate = rate;

        for (int i = 0; i < FLAVOURS.length; i++) {
            if (FLAVOURS[i].equalsIgnoreCase(flavour)) spinnerFlavour.setSelection(i);
        }
        for (int i = 0; i < PROFILES.length; i++) {
            if (PROFILES[i].equalsIgnoreCase(plan)) spinnerProfile.setSelection(i);
        }
        for (int i = 0; i < WORK_MODES.length; i++) {
            if (WORK_MODES[i].equalsIgnoreCase(mode)) spinnerMode.setSelection(i);
        }

        sessionStatus.setText("BIT OS " + flavour + " · " + status.toUpperCase());
        sessionDetails.setText("Profile: " + plan + " (" + mode + ")\nRate: " + rate
                + " · Usage: " + (usageSeconds / 3600) + "h " + ((usageSeconds % 3600) / 60) + "m"
                + "\nRequest ID: " + req.optString("request_id", "—"));

        btnOpenDesktop.setVisibility(("running".equals(status) && accessReady) ? View.VISIBLE : View.GONE);
        if ("requested".equals(status) || "stopped".equals(status)) {
            btnStartVps.setText("stopped".equals(status) ? "Resume VPS Session →" : "Start VPS Session →");
            btnStartVps.setVisibility(View.VISIBLE);
        } else {
            btnStartVps.setVisibility(View.GONE);
        }
        btnStopVps.setVisibility("running".equals(status) ? View.VISIBLE : View.GONE);
    }

    private String getDeviceId() {
        String existing = prefs.getString("device_id", null);
        if (existing != null) return existing;
        String created = UUID.randomUUID().toString();
        prefs.edit().putString("device_id", created).apply();
        return created;
    }

    private JSONObject httpJson(String method, String urlStr, String bearerToken, JSONObject body, int timeoutMs) throws Exception {
        HttpURLConnection conn = (HttpURLConnection) new URL(urlStr).openConnection();
        conn.setRequestMethod(method);
        conn.setConnectTimeout(10000);
        conn.setReadTimeout(timeoutMs);
        conn.setRequestProperty("Accept", "application/json");
        if (bearerToken != null) {
            conn.setRequestProperty("Authorization", "Bearer " + bearerToken);
            conn.setRequestProperty("X-Beyond-App", AUDIENCE);
        }
        if (body != null) {
            conn.setDoOutput(true);
            conn.setRequestProperty("Content-Type", "application/json; charset=utf-8");
            byte[] bytes = body.toString().getBytes(StandardCharsets.UTF_8);
            try (OutputStream os = conn.getOutputStream()) {
                os.write(bytes);
            }
        }
        int code = conn.getResponseCode();
        InputStream is = (code >= 200 && code < 400) ? conn.getInputStream() : conn.getErrorStream();
        String responseText = "";
        if (is != null) {
            ByteArrayOutputStream baos = new ByteArrayOutputStream();
            byte[] buf = new byte[4096];
            int n;
            while ((n = is.read(buf)) != -1) baos.write(buf, 0, n);
            responseText = baos.toString("UTF-8");
        }
        JSONObject json = responseText.isEmpty() ? new JSONObject() : new JSONObject(responseText);
        if (code < 200 || code >= 300) {
            throw new RuntimeException(json.optString("error", "HTTP " + code));
        }
        return json;
    }
}

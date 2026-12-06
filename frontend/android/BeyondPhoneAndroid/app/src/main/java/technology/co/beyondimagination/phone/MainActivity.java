package technology.co.beyondimagination.phone;

import android.app.Activity;
import android.content.Intent;
import android.content.SharedPreferences;
import android.media.AudioManager;
import android.media.ToneGenerator;
import android.net.Uri;
import android.os.Bundle;
import android.util.Base64;
import android.widget.ArrayAdapter;
import android.widget.AdapterView;
import android.widget.Button;
import android.widget.EditText;
import android.widget.Spinner;
import android.widget.TextView;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.ByteArrayOutputStream;
import java.io.InputStream;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.util.UUID;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public final class MainActivity extends Activity {
    private static final String BASE_URL = "https://beyondimagination.co.technology";
    private static final String VOICE_API = BASE_URL + "/beyond-phone/api/voice.php";
    private static final String AUDIENCE = "beyond-phone-android";
    private static final String SCHEME = "beyondphoneandroid";
    private static final String PREFS = "beyond_phone_prefs";

    private final ExecutorService executor = Executors.newSingleThreadExecutor();
    private SharedPreferences prefs;

    private TextView authStatus;
    private TextView switchboardDetails;
    private EditText inputDialTarget;
    private Spinner spinnerCountry;
    private Spinner spinnerAreaCode;
    private Button btnAuth;
    private String activeCallSid = "";
    private String primaryLineE164 = "+13105557810";

    @Override
    protected void onCreate(Bundle state) {
        super.onCreate(state);
        setContentView(R.layout.activity_main);
        prefs = getSharedPreferences(PREFS, MODE_PRIVATE);

        authStatus = findViewById(R.id.auth_status);
        switchboardDetails = findViewById(R.id.switchboard_details);
        inputDialTarget = findViewById(R.id.input_dial_target);
        spinnerCountry = findViewById(R.id.spinner_country);
        spinnerAreaCode = findViewById(R.id.spinner_area_code);
        btnAuth = findViewById(R.id.btn_auth);

        ArrayAdapter<String> countryAdapter = new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item,
                new String[]{"Canada", "United States"});
        spinnerCountry.setAdapter(countryAdapter);
        spinnerCountry.setSelection(0);
        spinnerCountry.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
            @Override public void onItemSelected(AdapterView<?> parent, android.view.View view, int position, long id) {
                updateAreaCodeOptions(position == 1);
            }
            @Override public void onNothingSelected(AdapterView<?> parent) {}
        });
        updateAreaCodeOptions(false);

        btnAuth.setOnClickListener(v -> {
            if (getAccessToken() != null) {
                prefs.edit().remove("access_token").apply();
                updateAuthUi();
            } else {
                startPkceSignIn();
            }
        });

        findViewById(R.id.btn_refresh).setOnClickListener(v -> fetchSwitchboardState());
        findViewById(R.id.btn_place_call).setOnClickListener(v -> placeCall());
        findViewById(R.id.btn_end_call).setOnClickListener(v -> endCall());
        findViewById(R.id.btn_generate_number).setOnClickListener(v -> generateNumber());
        findViewById(R.id.btn_provision_esim).setOnClickListener(v -> provisionEsim());

        handleAuthIntent(getIntent());
        updateAuthUi();
        fetchSwitchboardState();
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        handleAuthIntent(intent);
    }

    private String getAccessToken() {
        return prefs.getString("access_token", null);
    }

    private void updateAuthUi() {
        boolean signedIn = getAccessToken() != null;
        authStatus.setText(signedIn ? "Signed in with Beyond ID · Telnyx +1-310-269-1195" : "Guest Operator Session · Telnyx +1-310-269-1195");
        btnAuth.setText(signedIn ? "Sign Out" : "Sign in (Beyond ID)");
    }

    private void playTone() {
        try {
            ToneGenerator tg = new ToneGenerator(AudioManager.STREAM_DTMF, 80);
            tg.startTone(ToneGenerator.TONE_DTMF_1, 120);
        } catch (Throwable ignored) {}
    }

    private void fetchSwitchboardState() {
        executor.execute(() -> {
            try {
                JSONObject data = requestJson("GET", VOICE_API, null);
                JSONArray numbers = data.optJSONArray("numbers");
                JSONArray esims = data.optJSONArray("esims");
                JSONArray history = data.optJSONArray("call_history");

                StringBuilder sb = new StringBuilder();
                sb.append("=== GENERATED 10-DIGIT LINES ===\n");
                if (numbers != null) {
                    for (int i = 0; i < numbers.length(); i++) {
                        JSONObject n = numbers.getJSONObject(i);
                        if (i == 0) primaryLineE164 = n.optString("e164_number", primaryLineE164);
                        sb.append("• ").append(n.optString("formatted_number"))
                          .append(" [EXT ").append(n.optString("extension")).append("] — ")
                          .append(n.optString("label")).append("\n");
                    }
                }

                sb.append("\n=== MEGAESIM DATA PROFILES (BIT SANDBOX) ===\n");
                if (esims != null) {
                    for (int i = 0; i < esims.length(); i++) {
                        JSONObject e = esims.getJSONObject(i);
                        sb.append("• ").append(e.optString("plan_name"))
                          .append(" (").append(e.optDouble("data_gb", 5.0)).append(" GB)\n")
                          .append("  ICCID: ").append(e.optString("iccid")).append("\n")
                          .append("  LPA: ").append(e.optString("lpa_code")).append("\n");
                    }
                }

                sb.append("\n=== RECENT CALL HISTORY ===\n");
                if (history != null) {
                    for (int i = 0; i < Math.min(5, history.length()); i++) {
                        JSONObject c = history.getJSONObject(i);
                        sb.append("• ").append(c.optString("from_formatted"))
                          .append(" -> ").append(c.optString("to_formatted"))
                          .append(" [").append(c.optString("status")).append("]\n");
                    }
                }

                String summary = sb.toString();
                runOnUiThread(() -> switchboardDetails.setText(summary));
            } catch ( Exception e) {
                runOnUiThread(() -> switchboardDetails.setText("Telnyx Gateway +1 (310) 269-1195 Ready.\nStatus: " + e.getMessage()));
            }
        });
    }

    private void placeCall() {
        playTone();
        String target = inputDialTarget.getText().toString().trim();
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "start_call");
                payload.put("from_number", primaryLineE164);
                payload.put("to_number", target);
                JSONObject resp = requestJson("POST", VOICE_API, payload);
                JSONObject call = resp.optJSONObject("call");
                if (call != null) {
                    activeCallSid = call.optString("call_sid", "");
                }
                String msg = resp.optString("message", "Call connected.");
                runOnUiThread(() -> authStatus.setText(msg));
                fetchSwitchboardState();
            } catch (Exception e) {
                runOnUiThread(() -> authStatus.setText("Call error: " + e.getMessage()));
            }
        });
    }

    private void endCall() {
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "end_call");
                payload.put("call_sid", activeCallSid);
                payload.put("duration_seconds", 15);
                requestJson("POST", VOICE_API, payload);
                activeCallSid = "";
                runOnUiThread(() -> authStatus.setText("Call ended."));
                fetchSwitchboardState();
            } catch (Exception ignored) {}
        });
    }

    private void generateNumber() {
        String areaCode = String.valueOf(spinnerAreaCode.getSelectedItem());
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "generate_number");
                payload.put("area_code", areaCode);
                payload.put("label", "Android VoIP Line");
                JSONObject resp = requestJson("POST", VOICE_API, payload);
                String msg = resp.optString("message", "Generated new 10-digit line.");
                runOnUiThread(() -> authStatus.setText(msg));
                fetchSwitchboardState();
            } catch (Exception e) {
                runOnUiThread(() -> authStatus.setText("Provision error: " + e.getMessage()));
            }
        });
    }

    private void updateAreaCodeOptions(boolean unitedStates) {
        String[] areaCodes = unitedStates
                ? new String[]{"833", "310", "212", "415", "305"}
                : new String[]{"604", "236", "613", "250", "778", "416", "514", "403"};
        ArrayAdapter<String> adapter = new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, areaCodes);
        spinnerAreaCode.setAdapter(adapter);
    }

    private void provisionEsim() {
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "provision_esim");
                payload.put("plan_code", "mx_ca_us_5gb_30d");
                payload.put("linked_number", primaryLineE164);
                JSONObject resp = requestJson("POST", VOICE_API, payload);
                String msg = resp.optString("message", "Provisioned MegaEsim Data Plan.");
                runOnUiThread(() -> authStatus.setText(msg));
                fetchSwitchboardState();
            } catch (Exception e) {
                runOnUiThread(() -> authStatus.setText("eSIM error: " + e.getMessage()));
            }
        });
    }

    private void startPkceSignIn() {
        try {
            String verifier = (UUID.randomUUID().toString() + UUID.randomUUID().toString()).replace("-", "");
            prefs.edit().putString("pkce_verifier", verifier).apply();
            MessageDigest md = MessageDigest.getInstance("SHA-256");
            byte[] digest = md.digest(verifier.getBytes(StandardCharsets.UTF_8));
            String challenge = Base64.encodeToString(digest, Base64.URL_SAFE | Base64.NO_WRAP | Base64.NO_PADDING);
            String returnPath = "/beyond-id/auth/mobile-complete.php?scheme=" + SCHEME + "&code_challenge=" + challenge;
            Uri loginUri = Uri.parse(BASE_URL + "/beyond-id/auth/login.php")
                    .buildUpon()
                    .appendQueryParameter("app", "beyond-phone")
                    .appendQueryParameter("return", returnPath)
                    .build();
            startActivity(new Intent(Intent.ACTION_VIEW, loginUri));
        } catch (Exception ignored) {}
    }

    private void handleAuthIntent(Intent intent) {
        if (intent == null || intent.getData() == null) return;
        Uri data = intent.getData();
        if (!SCHEME.equals(data.getScheme())) return;
        String code = data.getQueryParameter("code");
        String verifier = prefs.getString("pkce_verifier", null);
        if (code == null || verifier == null) return;

        executor.execute(() -> {
            try {
                JSONObject body = new JSONObject();
                body.put("grant_type", "authorization_code");
                body.put("code", code);
                body.put("code_verifier", verifier);
                body.put("audience", AUDIENCE);
                JSONObject res = requestJson("POST", BASE_URL + "/beyond-id/api/mobile-token.php", body);
                String token = res.optString("access_token", "");
                if (!token.isEmpty()) {
                    prefs.edit().putString("access_token", token).apply();
                    runOnUiThread(this::updateAuthUi);
                    fetchSwitchboardState();
                }
            } catch (Exception ignored) {}
        });
    }

    private JSONObject requestJson(String method, String urlStr, JSONObject body) throws Exception {
        HttpURLConnection conn = (HttpURLConnection) new URL(urlStr).openConnection();
        conn.setRequestMethod(method);
        conn.setConnectTimeout(8000);
        conn.setReadTimeout(12000);
        conn.setRequestProperty("Accept", "application/json");
        conn.setRequestProperty("X-Beyond-App", AUDIENCE);
        String token = getAccessToken();
        if (token != null && !token.isEmpty()) {
            conn.setRequestProperty("Authorization", "Bearer " + token);
        }
        if (body != null) {
            conn.setDoOutput(true);
            conn.setRequestProperty("Content-Type", "application/json");
            byte[] bytes = body.toString().getBytes(StandardCharsets.UTF_8);
            try (OutputStream os = conn.getOutputStream()) {
                os.write(bytes);
            }
        }
        int status = conn.getResponseCode();
        InputStream is = (status >= 200 && status < 300) ? conn.getInputStream() : conn.getErrorStream();
        ByteArrayOutputStream baos = new ByteArrayOutputStream();
        if (is != null) {
            byte[] buf = new byte[4096];
            int r;
            while ((r = is.read(buf)) != -1) baos.write(buf, 0, r);
            is.close();
        }
        return new JSONObject(baos.toString("UTF-8"));
    }
}

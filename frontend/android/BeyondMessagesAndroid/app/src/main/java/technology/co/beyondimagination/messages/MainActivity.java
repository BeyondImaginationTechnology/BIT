package technology.co.beyondimagination.messages;

import android.app.Activity;
import android.content.Intent;
import android.content.SharedPreferences;
import android.net.Uri;
import android.os.Bundle;
import android.util.Base64;
import android.widget.Button;
import android.widget.EditText;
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
    private static final String MESSAGES_API = BASE_URL + "/beyond-messages/api/messages.php";
    private static final String AUDIENCE = "beyond-messages-android";
    private static final String SCHEME = "beyondmessagesandroid";
    private static final String PREFS = "beyond_messages_prefs";

    private final ExecutorService executor = Executors.newSingleThreadExecutor();
    private SharedPreferences prefs;

    private TextView authStatus;
    private TextView inboxDetails;
    private EditText inputRecipient;
    private EditText inputBody;
    private Button btnAuth;
    private String primaryLineE164 = "+13105557810";
    private String primaryExt = "7810";

    @Override
    protected void onCreate(Bundle state) {
        super.onCreate(state);
        setContentView(R.layout.activity_main);
        prefs = getSharedPreferences(PREFS, MODE_PRIVATE);

        authStatus = findViewById(R.id.auth_status);
        inboxDetails = findViewById(R.id.inbox_details);
        inputRecipient = findViewById(R.id.input_sms_recipient);
        inputBody = findViewById(R.id.input_sms_body);
        btnAuth = findViewById(R.id.btn_auth);

        btnAuth.setOnClickListener(v -> {
            if (getAccessToken() != null) {
                prefs.edit().remove("access_token").apply();
                updateAuthUi();
            } else {
                startPkceSignIn();
            }
        });

        findViewById(R.id.btn_refresh).setOnClickListener(v -> fetchInboxState());
        findViewById(R.id.btn_send_sms).setOnClickListener(v -> sendSms());
        findViewById(R.id.btn_simulate_gateway_sms).setOnClickListener(v -> simulateIncomingSms());

        handleAuthIntent(getIntent());
        updateAuthUi();
        fetchInboxState();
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
        authStatus.setText(signedIn ? "Signed in with Beyond ID · Telnyx +1-310-269-1195" : "Guest SMS Session · Telnyx +1-310-269-1195");
        btnAuth.setText(signedIn ? "Sign Out" : "Sign in (Beyond ID)");
    }

    private void fetchInboxState() {
        executor.execute(() -> {
            try {
                JSONObject data = requestJson("GET", MESSAGES_API, null);
                JSONArray numbers = data.optJSONArray("numbers");
                JSONArray threads = data.optJSONArray("threads");
                JSONArray messages = data.optJSONArray("messages");

                StringBuilder sb = new StringBuilder();
                sb.append("=== ACTIVE VIRTUAL SMS LINES ===\n");
                if (numbers != null) {
                    for (int i = 0; i < numbers.length(); i++) {
                        JSONObject n = numbers.getJSONObject(i);
                        if (i == 0) {
                            primaryLineE164 = n.optString("e164_number", primaryLineE164);
                            primaryExt = n.optString("extension", primaryExt);
                        }
                        sb.append("• ").append(n.optString("formatted_number"))
                          .append(" [EXT ").append(n.optString("extension")).append("]\n");
                    }
                }

                sb.append("\n=== CONVERSATION THREADS ===\n");
                if (threads != null) {
                    for (int i = 0; i < threads.length(); i++) {
                        JSONObject t = threads.getJSONObject(i);
                        sb.append("• ").append(t.optString("peer_formatted"))
                          .append(" (EXT ").append(t.optString("my_extension")).append("): ")
                          .append(t.optString("last_message")).append("\n\n");
                    }
                }

                sb.append("=== LATEST MESSAGES ===\n");
                if (messages != null) {
                    int start = Math.max(0, messages.length() - 6);
                    for (int i = start; i < messages.length(); i++) {
                        JSONObject m = messages.getJSONObject(i);
                        sb.append("[").append(m.optString("direction").toUpperCase()).append("] ")
                          .append(m.optString("from_formatted")).append(" -> ")
                          .append(m.optString("to_formatted")).append(":\n")
                          .append(m.optString("body")).append("\n\n");
                    }
                }

                String summary = sb.toString();
                runOnUiThread(() -> inboxDetails.setText(summary));
            } catch (Exception e) {
                runOnUiThread(() -> inboxDetails.setText("Telnyx SMS Gateway +1 (310) 269-1195 Ready.\nStatus: " + e.getMessage()));
            }
        });
    }

    private void sendSms() {
        String recipient = inputRecipient.getText().toString().trim();
        String body = inputBody.getText().toString().trim();
        if (recipient.isEmpty() || body.isEmpty()) return;

        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "send_sms");
                payload.put("from_number", primaryLineE164);
                payload.put("to_number", recipient);
                payload.put("body", body);
                JSONObject resp = requestJson("POST", MESSAGES_API, payload);
                String msg = resp.optString("message", "SMS delivered.");
                runOnUiThread(() -> {
                    inputBody.setText("");
                    authStatus.setText(msg);
                });
                fetchInboxState();
            } catch (Exception e) {
                runOnUiThread(() -> authStatus.setText("SMS error: " + e.getMessage()));
            }
        });
    }

    private void simulateIncomingSms() {
        executor.execute(() -> {
            try {
                JSONObject payload = new JSONObject();
                payload.put("action", "simulate_incoming_sms");
                payload.put("external_sender", "+14165558290");
                payload.put("body", "@" + primaryExt + " Incoming SMS routed via Telnyx Gateway +1-310-269-1195!");
                JSONObject resp = requestJson("POST", MESSAGES_API, payload);
                String msg = resp.optString("message", "Simulated incoming Gateway SMS.");
                runOnUiThread(() -> authStatus.setText(msg));
                fetchInboxState();
            } catch (Exception e) {
                runOnUiThread(() -> authStatus.setText("Simulation error: " + e.getMessage()));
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
                    .appendQueryParameter("app", "beyond-messages")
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
                    fetchInboxState();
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

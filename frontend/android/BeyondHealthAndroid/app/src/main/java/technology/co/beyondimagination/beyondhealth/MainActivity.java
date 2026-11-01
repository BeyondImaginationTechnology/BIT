package technology.co.beyondimagination.beyondhealth;

import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.content.ClipData;
import android.content.ClipboardManager;
import android.content.ContentResolver;
import android.content.ContentValues;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Bitmap;
import android.hardware.Sensor;
import android.hardware.SensorEvent;
import android.hardware.SensorEventListener;
import android.hardware.SensorManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.os.Vibrator;
import android.provider.CalendarContract;
import android.util.Log;
import android.view.View;
import android.webkit.CookieManager;
import android.webkit.JavascriptInterface;
import android.webkit.ValueCallback;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceError;
import android.webkit.WebResourceRequest;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
import android.widget.Button;
import android.widget.ProgressBar;
import android.widget.Toast;

import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.Calendar;
import java.util.TimeZone;

public final class MainActivity extends Activity implements SensorEventListener {
    private static final String TAG = "BeyondHealth";
    private static final String HOME_URL = "https://beyondimagination.co.technology/beyond-health/";
    private static final int PERMISSION_REQUEST_ACTIVITY = 1001;
    private static final int PERMISSION_REQUEST_CALENDAR = 1002;
    private static final int FILE_CHOOSER_REQUEST = 2001;

    private WebView webView;
    private ProgressBar progress;
    private View errorPanel;

    private SensorManager sensorManager;
    private Sensor stepCounterSensor;
    private int initialStepOffset = -1;
    private int currentStepsToday = 0;

    private ValueCallback<Uri[]> fileUploadCallback;

    @Override
    @SuppressLint("SetJavaScriptEnabled")
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        webView = findViewById(R.id.web_view);
        progress = findViewById(R.id.progress);
        errorPanel = findViewById(R.id.error_panel);
        Button retry = findViewById(R.id.retry_button);
        retry.setOnClickListener(v -> loadHome());

        CookieManager.getInstance().setAcceptCookie(true);
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.LOLLIPOP) {
            CookieManager.getInstance().setAcceptThirdPartyCookies(webView, true);
        }

        configureWebView();
        setupHardwareStepSensor();
        requestActivityRecognitionPermission();

        if (savedInstanceState == null) {
            loadHome();
        } else {
            webView.restoreState(savedInstanceState);
        }
    }

    private void configureWebView() {
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setDatabaseEnabled(true);
        settings.setCacheMode(WebSettings.LOAD_DEFAULT);
        settings.setAllowFileAccess(true);
        settings.setMediaPlaybackRequiresUserGesture(false);

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.LOLLIPOP) {
            settings.setMixedContentMode(WebSettings.MIXED_CONTENT_COMPATIBILITY_MODE);
        }

        webView.addJavascriptInterface(new BeyondHealthNativeBridge(), "BeyondHealthAndroid");

        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onProgressChanged(WebView view, int newProgress) {
                if (newProgress < 100) {
                    progress.setVisibility(View.VISIBLE);
                    progress.setProgress(newProgress);
                } else {
                    progress.setVisibility(View.GONE);
                }
            }

            @Override
            public boolean onShowFileChooser(WebView webView, ValueCallback<Uri[]> filePathCallback, FileChooserParams fileChooserParams) {
                if (fileUploadCallback != null) {
                    fileUploadCallback.onReceiveValue(null);
                }
                fileUploadCallback = filePathCallback;

                Intent intent = fileChooserParams.createIntent();
                try {
                    startActivityForResult(intent, FILE_CHOOSER_REQUEST);
                } catch (Exception e) {
                    fileUploadCallback = null;
                    return false;
                }
                return true;
            }
        });

        webView.setWebViewClient(new WebViewClient() {
            @Override
            public void onPageStarted(WebView view, String url, Bitmap favicon) {
                errorPanel.setVisibility(View.GONE);
            }

            @Override
            public void onReceivedError(WebView view, WebResourceRequest request, WebResourceError error) {
                if (request.isForMainFrame()) {
                    webView.setVisibility(View.GONE);
                    errorPanel.setVisibility(View.VISIBLE);
                }
            }

            @Override
            public void onPageFinished(WebView view, String url) {
                webView.setVisibility(View.VISIBLE);
                injectStepDataToWeb();
            }
        });
    }

    private void loadHome() {
        errorPanel.setVisibility(View.GONE);
        webView.setVisibility(View.VISIBLE);
        webView.loadUrl(HOME_URL);
    }

    // --- Onboard Hardware Step Counter (No Watch Required) ---
    private void setupHardwareStepSensor() {
        sensorManager = (SensorManager) getSystemService(Context.SENSOR_SERVICE);
        if (sensorManager != null) {
            stepCounterSensor = sensorManager.getDefaultSensor(Sensor.TYPE_STEP_COUNTER);
            if (stepCounterSensor == null) {
                stepCounterSensor = sensorManager.getDefaultSensor(Sensor.TYPE_STEP_DETECTOR);
            }
        }
    }

    private void requestActivityRecognitionPermission() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            if (ContextCompat.checkSelfPermission(this, Manifest.permission.ACTIVITY_RECOGNITION) != PackageManager.PERMISSION_GRANTED) {
                ActivityCompat.requestPermissions(this, new String[]{Manifest.permission.ACTIVITY_RECOGNITION}, PERMISSION_REQUEST_ACTIVITY);
            }
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (sensorManager != null && stepCounterSensor != null) {
            sensorManager.registerListener(this, stepCounterSensor, SensorManager.SENSOR_DELAY_UI);
        }
    }

    @Override
    protected void onPause() {
        super.onPause();
        if (sensorManager != null) {
            sensorManager.unregisterListener(this);
        }
    }

    @Override
    public void onSensorChanged(SensorEvent event) {
        if (event.sensor.getType() == Sensor.TYPE_STEP_COUNTER) {
            int total = (int) event.values[0];
            if (initialStepOffset < 0) {
                initialStepOffset = total;
            }
            currentStepsToday = Math.max(0, total - initialStepOffset);
            injectStepDataToWeb();
        } else if (event.sensor.getType() == Sensor.TYPE_STEP_DETECTOR) {
            currentStepsToday++;
            injectStepDataToWeb();
        }
    }

    @Override
    public void onAccuracyChanged(Sensor sensor, int accuracy) {}

    private void injectStepDataToWeb() {
        if (currentStepsToday > 0) {
            runOnUiThread(() -> {
                String js = "if (typeof window.addSteps === 'function' && typeof getTodayStepRecord === 'function') { " +
                        "  var cur = getTodayStepRecord(); " +
                        "  if (" + currentStepsToday + " > cur.steps) { " +
                        "    window.addSteps(" + currentStepsToday + " - cur.steps); " +
                        "  } " +
                        "}";
                webView.evaluateJavascript(js, null);
            });
        }
    }

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        if (requestCode == FILE_CHOOSER_REQUEST) {
            if (fileUploadCallback != null) {
                Uri[] results = null;
                if (resultCode == RESULT_OK && data != null) {
                    if (data.getData() != null) {
                        results = new Uri[]{data.getData()};
                    } else if (data.getClipData() != null) {
                        int count = data.getClipData().getItemCount();
                        results = new Uri[count];
                        for (int i = 0; i < count; i++) {
                            results[i] = data.getClipData().getItemAt(i).getUri();
                        }
                    }
                }
                fileUploadCallback.onReceiveValue(results);
                fileUploadCallback = null;
            }
        } else {
            super.onActivityResult(requestCode, resultCode, data);
        }
    }

    @Override
    public void onBackPressed() {
        if (webView.canGoBack()) {
            webView.goBack();
        } else {
            super.onBackPressed();
        }
    }

    // --- JavaScript Bridge for Android ---
    public final class BeyondHealthNativeBridge {

        @JavascriptInterface
        public int getDeviceSteps() {
            return currentStepsToday;
        }

        @JavascriptInterface
        public boolean isStepSensorAvailable() {
            return stepCounterSensor != null;
        }

        @JavascriptInterface
        public void copyToClipboard(String text) {
            runOnUiThread(() -> {
                ClipboardManager clipboard = (ClipboardManager) getSystemService(Context.CLIPBOARD_SERVICE);
                ClipData clip = ClipData.newPlainText("Beyond Health", text);
                clipboard.setPrimaryClip(clip);
                Toast.makeText(MainActivity.this, "Copied to clipboard", Toast.LENGTH_SHORT).show();
            });
        }

        @JavascriptInterface
        public void shareClinicalDossier(String dossierText) {
            runOnUiThread(() -> {
                Intent sendIntent = new Intent();
                sendIntent.setAction(Intent.ACTION_SEND);
                sendIntent.putExtra(Intent.EXTRA_TEXT, dossierText);
                sendIntent.putExtra(Intent.EXTRA_SUBJECT, "Beyond Health Clinical Dossier (Nanaimo BC)");
                sendIntent.setType("text/plain");

                Intent shareIntent = Intent.createChooser(sendIntent, "Share Clinical Intake Dossier");
                startActivity(shareIntent);
            });
        }

        @JavascriptInterface
        public void vibratePhone(long ms) {
            runOnUiThread(() -> {
                Vibrator v = (Vibrator) getSystemService(Context.VIBRATOR_SERVICE);
                if (v != null) {
                    v.vibrate(ms);
                }
            });
        }

        @JavascriptInterface
        public void syncCalendarAlarms() {
            runOnUiThread(() -> {
                if (ContextCompat.checkSelfPermission(MainActivity.this, Manifest.permission.WRITE_CALENDAR) != PackageManager.PERMISSION_GRANTED) {
                    ActivityCompat.requestPermissions(MainActivity.this, new String[]{Manifest.permission.WRITE_CALENDAR, Manifest.permission.READ_CALENDAR}, PERMISSION_REQUEST_CALENDAR);
                    return;
                }
                insertDailyHealthAlarms();
            });
        }
    }

    private void insertDailyHealthAlarms() {
        try {
            ContentResolver cr = getContentResolver();
            Uri calendarUri = CalendarContract.Calendars.CONTENT_URI;

            // Milestones to insert
            String[][] milestones = {
                    {"05:45", "Wake Up & Isaiah 26:3 Daily Breath", "Morning prayer and Daily Breath devotion."},
                    {"06:00", "First Water (8 oz Gatorade Bottle)", "Hydrate with first 8 oz from 32 oz bottle."},
                    {"07:00", "Morning Movement & Step Kickoff", "Start moving towards 10,000 steps."},
                    {"15:45", "VIU Campus Pack Up Alert", "Pack up at VIU campus for 4:00 PM bus."},
                    {"16:00", "Bus #40 Departure to 19 Nicol St", "Board bus #40 to arrive home for 4:30 - 5:00 PM."},
                    {"17:00", "Dinner Anchor at 5:00 PM", "Core evening dinner baseline at 19 Nicol St."},
                    {"21:30", "Night Teeth Brushing & Floss", "Oral hygiene check & dental streak."},
                    {"22:00", "Wind Down & Restorative Sleep", "Quiet reflection and sleep preparation."}
            };

            for (String[] m : milestones) {
                String[] parts = m[0].split(":");
                int hour = Integer.parseInt(parts[0]);
                int minute = Integer.parseInt(parts[1]);

                Calendar startTime = Calendar.getInstance(TimeZone.getTimeZone("America/Vancouver"));
                startTime.set(Calendar.HOUR_OF_DAY, hour);
                startTime.set(Calendar.MINUTE, minute);
                startTime.set(Calendar.SECOND, 0);

                Calendar endTime = (Calendar) startTime.clone();
                endTime.add(Calendar.MINUTE, 15);

                ContentValues event = new ContentValues();
                event.put(CalendarContract.Events.CALENDAR_ID, 1);
                event.put(CalendarContract.Events.TITLE, m[1]);
                event.put(CalendarContract.Events.DESCRIPTION, m[2]);
                event.put(CalendarContract.Events.DTSTART, startTime.getTimeInMillis());
                event.put(CalendarContract.Events.DTEND, endTime.getTimeInMillis());
                event.put(CalendarContract.Events.EVENT_TIMEZONE, "America/Vancouver");
                event.put(CalendarContract.Events.RRULE, "FREQ=DAILY");
                event.put(CalendarContract.Events.HAS_ALARM, 1);

                Uri eventUri = cr.insert(CalendarContract.Events.CONTENT_URI, event);
                if (eventUri != null) {
                    long eventId = Long.parseLong(eventUri.getLastPathSegment());
                    ContentValues reminder = new ContentValues();
                    reminder.put(CalendarContract.Reminders.EVENT_ID, eventId);
                    reminder.put(CalendarContract.Reminders.METHOD, CalendarContract.Reminders.METHOD_ALERT);
                    reminder.put(CalendarContract.Reminders.MINUTES, 0);
                    cr.insert(CalendarContract.Reminders.CONTENT_URI, reminder);
                }
            }
            Toast.makeText(this, "Beyond Health alarms added to Android Calendar!", Toast.LENGTH_LONG).show();
        } catch (Exception e) {
            Log.e(TAG, "Error inserting calendar alarms", e);
            Toast.makeText(this, "Could not insert calendar alarms: " + e.getMessage(), Toast.LENGTH_SHORT).show();
        }
    }
}

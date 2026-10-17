package technology.co.beyondimagination.beyondkitchen;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.BitmapFactory;
import android.graphics.Color;
import android.graphics.Insets;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.text.Editable;
import android.text.InputFilter;
import android.text.TextWatcher;
import android.util.Log;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowInsets;
import android.widget.Button;
import android.widget.EditText;
import android.widget.HorizontalScrollView;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.text.DecimalFormat;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.Arrays;
import java.util.Collections;
import java.util.Comparator;
import java.util.HashMap;
import java.util.HashSet;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Set;

public final class MainActivity extends Activity {
    private static final String DINNER_ENDPOINT = "https://recipe.beyondimagination.co.technology/api/dinner.php";
    private static final int PAPER = Color.rgb(246, 245, 239);
    private static final int CARD = Color.rgb(255, 254, 250);
    private static final int INK = Color.rgb(40, 49, 38);
    private static final int MUTED = Color.rgb(119, 122, 110);
    private static final int GREEN = Color.rgb(64, 91, 66);
    private static final int GOLD = Color.rgb(219, 189, 117);
    private static final int SAGE = Color.rgb(231, 236, 223);

    private static final String[][] PAY_CYCLES = {
        {"biweekly", "Biweekly (14d)"},
        {"weekly", "Weekly (7d)"},
        {"single", "Single meal"}
    };

    private static final String[][] SCHEDULE_SLOTS = {
        {"asap", "ASAP · Today", "1", "1"},
        {"tomorrow", "Tomorrow", "1", "1"},
        {"weekend", "This Weekend", "1", "1"},
        {"weekly", "Every Week", "1", "2"},
        {"biweekly", "Every 2 Weeks", "1", "1"},
        {"twice-weekly", "2× Weekly", "2", "4"}
    };

    private static final String[][] DELIVERY_SERVICES = {
        {"in-store", "In-Store", "1.0", "0.0", "$0 fee · shelf prices"},
        {"curbside", "Curbside Pickup", "1.0", "0.0", "Free pickup · shelf"},
        {"store-delivery", "Store Delivery", "1.0", "5.95", "Shelf + $5.95 fee"},
        {"instacart", "Instacart", "1.08", "3.99", "~8% markup + $3.99"},
        {"ubereats", "Uber Eats", "1.10", "4.49", "~10% markup + $4.49"},
        {"doordash", "DoorDash", "1.09", "3.99", "~9% markup + $3.99"}
    };

    private static final Map<String, Double> THRIFTY_FACTORS = new HashMap<>();
    private static final Map<String, String> THRIFTY_NAMES = new HashMap<>();
    static {
        putSwap("Salmon fillets", "Frozen wild pink salmon fillets", 0.62);
        putSwap("Beef chuck or stew meat, cubed", "Value braising beef", 0.68);
        putSwap("Pork shoulder, cut into chunks", "Picnic pork shoulder (cubed at home)", 0.70);
        putSwap("Boneless chicken thighs", "Family-pack bone-in chicken thighs", 0.70);
        putSwap("Chicken thighs", "Value-pack dark meat chicken", 0.72);
        putSwap("Dried djon djon mushrooms", "Half djon djon + dark mushroom broth", 0.55);
        putSwap("Cherry tomatoes", "Diced Roma tomatoes", 0.55);
        putSwap("Fresh dill, chopped", "Pantry dried dill", 0.25);
        putSwap("Fresh parsley", "Pantry dried parsley", 0.25);
        putSwap("Fresh chives", "Green onion tops", 0.40);
        putSwap("Olive oil", "Pantry cooking oil", 0.35);
        putSwap("Plain Greek yogurt", "Store-brand plain yogurt", 0.70);
        putSwap("Vanilla yogurt, to serve", "Optional topping / splash of milk", 0.30);
        putSwap("Ripe peaches, sliced", "Frozen peach slices or bagged apples", 0.65);
        putSwap("Cottage cheese", "Store-brand cottage cheese", 0.65);
        putSwap("Baby spinach", "Frozen chopped spinach", 0.55);
        putSwap("Haitian epis seasoning", "Homemade bulk epis blend", 0.50);
        putSwap("Pikliz", "Homemade cabbage & carrot pikliz", 0.45);
        putSwap("Pikliz, to serve", "Homemade cabbage & carrot pikliz", 0.45);
        putSwap("Ripe avocado", "Bagged small avocado", 0.65);
    }

    private static void putSwap(String ingredient, String swapName, double factor) {
        THRIFTY_NAMES.put(ingredient, swapName);
        THRIFTY_FACTORS.put(ingredient, factor);
    }

    private final List<Recipe> recipes = new ArrayList<>();
    private final Map<String, Double> unitCosts = new HashMap<>();
    private final List<TextView> filterChips = new ArrayList<>();
    private final Set<String> favorites = new HashSet<>();
    private final Map<String, String> scheduledPlan = new LinkedHashMap<>();
    private final Set<String> pantryOwned = new HashSet<>();

    private String payCycle = "biweekly";
    private double payPeriodBudget = 140.0;
    private double mealBudget = 18.0;
    private boolean thriftyMode = false;
    private String whenSlot = "asap";
    private String deliveryServiceId = "in-store";
    private String cravingQuery = "";

    private LinearLayout recipeList;
    private LinearLayout accommodatedBox;
    private LinearLayout scheduleCartBox;
    private TextView budgetMeterLabel;
    private EditText searchInput;
    private TextView savedButton;
    private TextView sectionTitle;
    private String filter = "All";
    private boolean savedOnly;
    private String loadError;

    @Override
    public void onCreate(Bundle state) {
        super.onCreate(state);
        getWindow().setStatusBarColor(PAPER);
        getWindow().setNavigationBarColor(PAPER);
        getWindow().getDecorView().setSystemUiVisibility(View.SYSTEM_UI_FLAG_LIGHT_STATUS_BAR | View.SYSTEM_UI_FLAG_LIGHT_NAVIGATION_BAR);

        SharedPreferences prefs = getSharedPreferences("beyond-kitchen", MODE_PRIVATE);
        favorites.addAll(prefs.getStringSet("favorites", Collections.emptySet()));
        pantryOwned.addAll(prefs.getStringSet("pantryOwned", Collections.emptySet()));
        payCycle = prefs.getString("payCycle", "biweekly");
        payPeriodBudget = prefs.getFloat("payPeriodBudget", 140f);
        mealBudget = prefs.getFloat("mealBudget", 18f);
        thriftyMode = prefs.getBoolean("thriftyMode", false);
        whenSlot = prefs.getString("whenSlot", "asap");
        deliveryServiceId = prefs.getString("deliveryServiceId", "in-store");
        loadScheduledPlan(prefs.getString("scheduledPlan", ""));

        loadRecipesAndBudget();
        buildScreen();
        refreshPlannerAndRecipes();
    }

    private void loadScheduledPlan(String raw) {
        scheduledPlan.clear();
        if (raw == null || raw.isEmpty()) return;
        for (String pair : raw.split(",")) {
            String[] parts = pair.split(":");
            if (parts.length == 2 && !parts[0].isEmpty()) {
                scheduledPlan.put(parts[0], parts[1]);
            }
        }
    }

    private void saveState() {
        StringBuilder planRaw = new StringBuilder();
        for (Map.Entry<String, String> entry : scheduledPlan.entrySet()) {
            if (planRaw.length() > 0) planRaw.append(',');
            planRaw.append(entry.getKey()).append(':').append(entry.getValue());
        }
        getSharedPreferences("beyond-kitchen", MODE_PRIVATE).edit()
                .putStringSet("favorites", new HashSet<>(favorites))
                .putStringSet("pantryOwned", new HashSet<>(pantryOwned))
                .putString("payCycle", payCycle)
                .putFloat("payPeriodBudget", (float) payPeriodBudget)
                .putFloat("mealBudget", (float) mealBudget)
                .putBoolean("thriftyMode", thriftyMode)
                .putString("whenSlot", whenSlot)
                .putString("deliveryServiceId", deliveryServiceId)
                .putString("scheduledPlan", planRaw.toString())
                .apply();
    }

    private void loadRecipesAndBudget() {
        try (InputStream input = getAssets().open("recipes.json");
             BufferedReader reader = new BufferedReader(new InputStreamReader(input, StandardCharsets.UTF_8))) {
            StringBuilder json = new StringBuilder();
            String line;
            while ((line = reader.readLine()) != null) json.append(line);
            JSONArray rows = new JSONArray(json.toString());
            for (int i = 0; i < rows.length(); i++) {
                Recipe recipe = new Recipe(rows.getJSONObject(i));
                if (!recipe.id.isEmpty() && !recipe.name.isEmpty() && !recipe.ingredients.isEmpty() && !recipe.steps.isEmpty()) {
                    recipes.add(recipe);
                }
            }
            if (recipes.isEmpty()) loadError = "The recipe library is empty.";
        } catch (IOException | JSONException error) {
            loadError = "Recipes could not be loaded. Please try again later.";
            Log.e("BeyondKitchen", "Unable to load the bundled recipe catalog.", error);
        }

        try (InputStream input = getAssets().open("budget-estimates.json");
             BufferedReader reader = new BufferedReader(new InputStreamReader(input, StandardCharsets.UTF_8))) {
            StringBuilder json = new StringBuilder();
            String line;
            while ((line = reader.readLine()) != null) json.append(line);
            JSONObject root = new JSONObject(json.toString());
            JSONObject costs = root.optJSONObject("ingredientUnitCosts");
            if (costs != null) {
                JSONArray names = costs.names();
                if (names != null) {
                    for (int i = 0; i < names.length(); i++) {
                        String key = names.getString(i);
                        unitCosts.put(key, costs.optDouble(key, 1.0));
                    }
                }
            }
        } catch (Exception ignored) {
            // Fallback unit costs handled below if missing
        }
    }

    private double getIngredientUnitCost(String name) {
        Double val = unitCosts.get(name);
        return val != null ? val : 1.25;
    }

    private String[] getDeliveryService(String id) {
        for (String[] svc : DELIVERY_SERVICES) {
            if (svc[0].equals(id)) return svc;
        }
        return DELIVERY_SERVICES[0];
    }

    private String[] getScheduleSlot(String id) {
        for (String[] slot : SCHEDULE_SLOTS) {
            if (slot[0].equals(id)) return slot;
        }
        return SCHEDULE_SLOTS[0];
    }

    private int occurrencesInCycle(String slotId) {
        if ("single".equals(payCycle)) return 1;
        String[] slot = getScheduleSlot(slotId);
        return Integer.parseInt("weekly".equals(payCycle) ? slot[2] : slot[3]);
    }

    private double estimateRecipeCost(Recipe recipe, int servings, boolean thrifty) {
        String[] delivery = getDeliveryService(deliveryServiceId);
        double markup = Double.parseDouble(delivery[2]);
        double scale = ((double) servings / Math.max(1, recipe.servings)) * 1.04 * markup;
        double sum = 0.0;
        for (Recipe.Ingredient item : recipe.ingredients) {
            if (pantryOwned.contains(item.name)) continue;
            double unitCost = getIngredientUnitCost(item.name);
            double swapFactor = thrifty && THRIFTY_FACTORS.containsKey(item.name) ? THRIFTY_FACTORS.get(item.name) : 1.0;
            sum += item.amount * unitCost * scale * swapFactor;
        }
        return sum;
    }

    private void buildScreen() {
        ScrollView scroll = new ScrollView(this);
        scroll.setFillViewport(true);
        LinearLayout page = column();
        page.setPadding(dp(20), dp(12), dp(20), dp(30));
        scroll.addView(page);
        scroll.setOnApplyWindowInsetsListener((view, insets) -> {
            if (Build.VERSION.SDK_INT >= 30) {
                Insets bars = insets.getInsets(WindowInsets.Type.systemBars());
                page.setPadding(dp(20), bars.top + dp(12), dp(20), bars.bottom + dp(18));
            }
            return insets;
        });

        LinearLayout top = row();
        TextView brand = text("Beyond Kitchen", 19, INK, true);
        top.addView(brand, new LinearLayout.LayoutParams(0, dp(46), 1));
        savedButton = text("♡ Saved", 13, GREEN, true);
        savedButton.setGravity(Gravity.CENTER);
        savedButton.setPadding(dp(14), 0, dp(14), 0);
        savedButton.setBackground(shape(CARD, 24, 0xffe5e4da));
        savedButton.setOnClickListener(view -> toggleSavedOnly());
        top.addView(savedButton, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(40)));
        page.addView(top);

        TextView eyebrow = text("MONEY FIRST · WEEKLY & BIWEEKLY PAY PLANNER", 10, GREEN, true);
        eyebrow.setLetterSpacing(0.14f);
        page.addView(eyebrow, params(0, 0, 0, 18));
        page.addView(text("Eat well on\nyour paycheck.", 35, INK, false), params(0, 0, 0, 8));
        page.addView(text("Tell us how much money you have and what you want to eat. We accommodate recipes to fit your budget and schedule.", 13, MUTED, false), params(0, 0, 0, 18));

        if (loadError != null) {
            TextView error = text(loadError, 14, MUTED, false);
            error.setPadding(dp(18), dp(18), dp(18), dp(18));
            error.setBackground(shape(CARD, 17, 0xffe5e4da));
            page.addView(error);
            setContentView(scroll);
            return;
        }

        page.addView(budgetFirstPlannerSection(), params(0, 0, 0, 24));
        Recipe featured = dailyRecipe();
        page.addView(featuredCard(featured), params(0, 0, 0, 23));
        page.addView(dinnerPlanner(), params(0, 0, 0, 24));
        page.addView(text("TODAY'S CAROUSEL", 10, GREEN, true), params(0, 0, 0, 8));
        page.addView(text("From ingredients to the finished plate", 20, INK, false), params(0, 0, 0, 12));
        page.addView(dailyCarousel(featured), params(0, 0, 0, 24));

        searchInput = new EditText(this);
        searchInput.setSingleLine(true);
        searchInput.setTextSize(13);
        searchInput.setTextColor(INK);
        searchInput.setHintTextColor(0xff929587);
        searchInput.setHint("Search recipes or ingredients");
        searchInput.setPadding(dp(15), 0, dp(15), 0);
        searchInput.setBackground(shape(CARD, 12, 0xffe5e4da));
        page.addView(searchInput, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(46)));
        searchInput.addTextChangedListener(new TextWatcher() {
            @Override public void beforeTextChanged(CharSequence value, int start, int count, int after) {}
            @Override public void onTextChanged(CharSequence value, int start, int before, int count) { renderRecipes(); }
            @Override public void afterTextChanged(Editable value) {}
        });

        HorizontalScrollView filterScroll = new HorizontalScrollView(this);
        filterScroll.setHorizontalScrollBarEnabled(false);
        LinearLayout filters = row();
        String[] choices = {"All", "Quick", "Vegetarian", "Dinner", "Haitian"};
        for (String choice : choices) {
            TextView chip = text(choice, 11, GREEN, true);
            chip.setGravity(Gravity.CENTER);
            chip.setPadding(dp(13), 0, dp(13), 0);
            chip.setBackground(shape(SAGE, 20, 0x00ffffff));
            chip.setOnClickListener(view -> {
                filter = choice;
                refreshFilterChips();
                renderRecipes();
            });
            LinearLayout.LayoutParams chipParams = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(36));
            chipParams.setMargins(0, 0, dp(8), 0);
            filters.addView(chip, chipParams);
            filterChips.add(chip);
        }
        refreshFilterChips();
        filterScroll.addView(filters);
        page.addView(filterScroll, params(0, 16, 0, 9));

        sectionTitle = text("Find your next favourite", 24, INK, false);
        page.addView(sectionTitle, params(0, 6, 0, 12));
        recipeList = column();
        page.addView(recipeList);
        setContentView(scroll);
    }

    private View budgetFirstPlannerSection() {
        LinearLayout panel = column();
        panel.setPadding(dp(18), dp(18), dp(18), dp(18));
        panel.setBackground(shape(0xffedf1e8, 20, 0xffdce4d7));

        panel.addView(text("STEP 1 · MONEY FIRST & PAY SCHEDULE", 10, GREEN, true), params(0, 0, 0, 6));
        panel.addView(text("How much money do you have, and what do you want to eat?", 22, INK, false), params(0, 0, 0, 10));

        // Pay cycle selector
        HorizontalScrollView cycleScroll = new HorizontalScrollView(this);
        cycleScroll.setHorizontalScrollBarEnabled(false);
        LinearLayout cycleRow = row();
        final List<TextView> cycleButtons = new ArrayList<>();
        for (String[] item : PAY_CYCLES) {
            TextView btn = text(item[1], 11, GREEN, true);
            btn.setTag(item[0]);
            btn.setGravity(Gravity.CENTER);
            btn.setPadding(dp(12), 0, dp(12), 0);
            btn.setOnClickListener(v -> {
                payCycle = item[0];
                if ("weekly".equals(payCycle) && payPeriodBudget > 100) payPeriodBudget = 75;
                if ("biweekly".equals(payCycle) && payPeriodBudget < 90) payPeriodBudget = 140;
                saveState();
                refreshPlannerAndRecipes();
                updateTagChips(cycleButtons, payCycle);
            });
            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(34));
            lp.setMargins(0, 0, dp(7), 0);
            cycleRow.addView(btn, lp);
            cycleButtons.add(btn);
        }
        updateTagChips(cycleButtons, payCycle);
        cycleScroll.addView(cycleRow);
        panel.addView(cycleScroll, params(0, 0, 0, 10));

        // Quick meal dollar limits
        panel.addView(text("Max budget per recipe / meal:", 11, GREEN, true), params(0, 0, 0, 6));
        HorizontalScrollView moneyScroll = new HorizontalScrollView(this);
        moneyScroll.setHorizontalScrollBarEnabled(false);
        LinearLayout moneyRow = row();
        final List<TextView> moneyButtons = new ArrayList<>();
        int[] caps = {10, 14, 18, 25, 35};
        for (int cap : caps) {
            TextView btn = text("Under $" + cap, 11, GREEN, true);
            btn.setTag(String.valueOf(cap));
            btn.setGravity(Gravity.CENTER);
            btn.setPadding(dp(11), 0, dp(11), 0);
            btn.setOnClickListener(v -> {
                mealBudget = cap;
                saveState();
                refreshPlannerAndRecipes();
                updateTagChips(moneyButtons, String.valueOf((int) mealBudget));
            });
            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(32));
            lp.setMargins(0, 0, dp(6), 0);
            moneyRow.addView(btn, lp);
            moneyButtons.add(btn);
        }
        updateTagChips(moneyButtons, String.valueOf((int) mealBudget));
        moneyScroll.addView(moneyRow);
        panel.addView(moneyScroll, params(0, 0, 0, 10));

        // Thrifty Swaps toggle button
        final TextView thriftyBtn = text("", 11, GREEN, true);
        thriftyBtn.setGravity(Gravity.CENTER_VERTICAL);
        thriftyBtn.setPadding(dp(12), dp(9), dp(12), dp(9));
        Runnable refreshThriftyLabel = () -> {
            thriftyBtn.setText((thriftyMode ? "✓ " : "○ ") + "Stretch my budget (Thrifty Swaps: pantry & value proteins)");
            thriftyBtn.setTextColor(thriftyMode ? Color.WHITE : INK);
            thriftyBtn.setBackground(shape(thriftyMode ? GREEN : CARD, 12, 0xffcfd9ca));
        };
        refreshThriftyLabel.run();
        thriftyBtn.setOnClickListener(v -> {
            thriftyMode = !thriftyMode;
            refreshThriftyLabel.run();
            saveState();
            refreshPlannerAndRecipes();
        });
        panel.addView(thriftyBtn, params(0, 0, 0, 12));

        // Step 2: What do you want to eat?
        panel.addView(text("STEP 2 · WHAT DO YOU WANT TO EAT?", 10, GREEN, true), params(0, 0, 0, 6));
        EditText cravingInput = new EditText(this);
        cravingInput.setSingleLine(true);
        cravingInput.setTextSize(13);
        cravingInput.setTextColor(INK);
        cravingInput.setHintTextColor(MUTED);
        cravingInput.setHint("e.g. chicken, Haitian griot, vegetarian, salmon…");
        cravingInput.setPadding(dp(13), dp(9), dp(13), dp(9));
        cravingInput.setBackground(shape(CARD, 12, 0xffcfd9ca));
        cravingInput.addTextChangedListener(new TextWatcher() {
            @Override public void beforeTextChanged(CharSequence s, int start, int count, int after) {}
            @Override public void onTextChanged(CharSequence s, int start, int before, int count) {
                cravingQuery = s.toString().trim();
                refreshPlannerAndRecipes();
            }
            @Override public void afterTextChanged(Editable s) {}
        });
        panel.addView(cravingInput, params(0, 0, 0, 12));

        // Step 3: When are we planning this recipe?
        panel.addView(text("STEP 3 · WHEN ARE WE PLANNING THIS RECIPE?", 10, GREEN, true), params(0, 0, 0, 6));
        HorizontalScrollView whenScroll = new HorizontalScrollView(this);
        whenScroll.setHorizontalScrollBarEnabled(false);
        LinearLayout whenRow = row();
        final List<TextView> whenButtons = new ArrayList<>();
        for (String[] slot : SCHEDULE_SLOTS) {
            TextView btn = text(slot[1], 11, GREEN, true);
            btn.setTag(slot[0]);
            btn.setGravity(Gravity.CENTER);
            btn.setPadding(dp(11), 0, dp(11), 0);
            btn.setOnClickListener(v -> {
                whenSlot = slot[0];
                saveState();
                refreshPlannerAndRecipes();
                updateTagChips(whenButtons, whenSlot);
            });
            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(33));
            lp.setMargins(0, 0, dp(6), 0);
            whenRow.addView(btn, lp);
            whenButtons.add(btn);
        }
        updateTagChips(whenButtons, whenSlot);
        whenScroll.addView(whenRow);
        panel.addView(whenScroll, params(0, 0, 0, 12));

        // Grocery Delivery Service selector
        panel.addView(text("SHOPPING / GROCERY DELIVERY SERVICE", 10, GREEN, true), params(0, 0, 0, 6));
        HorizontalScrollView delScroll = new HorizontalScrollView(this);
        delScroll.setHorizontalScrollBarEnabled(false);
        LinearLayout delRow = row();
        final List<TextView> delButtons = new ArrayList<>();
        for (String[] svc : DELIVERY_SERVICES) {
            TextView btn = text(svc[1], 11, GREEN, true);
            btn.setTag(svc[0]);
            btn.setGravity(Gravity.CENTER);
            btn.setPadding(dp(11), 0, dp(11), 0);
            btn.setOnClickListener(v -> {
                deliveryServiceId = svc[0];
                saveState();
                refreshPlannerAndRecipes();
                updateTagChips(delButtons, deliveryServiceId);
            });
            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(32));
            lp.setMargins(0, 0, dp(6), 0);
            delRow.addView(btn, lp);
            delButtons.add(btn);
        }
        updateTagChips(delButtons, deliveryServiceId);
        delScroll.addView(delRow);
        panel.addView(delScroll, params(0, 0, 0, 14));

        budgetMeterLabel = text("", 12, INK, true);
        budgetMeterLabel.setPadding(dp(13), dp(11), dp(13), dp(11));
        budgetMeterLabel.setBackground(shape(CARD, 13, 0xffced9c8));
        panel.addView(budgetMeterLabel, params(0, 0, 0, 14));

        panel.addView(text("RECIPES ACCOMMODATED TO YOUR BUDGET", 10, GREEN, true), params(0, 0, 0, 8));
        accommodatedBox = column();
        panel.addView(accommodatedBox, params(0, 0, 0, 14));

        scheduleCartBox = column();
        panel.addView(scheduleCartBox);

        return panel;
    }

    private void updateTagChips(List<TextView> buttons, String activeTag) {
        for (TextView btn : buttons) {
            boolean active = activeTag.equals(btn.getTag());
            btn.setTextColor(active ? Color.WHITE : GREEN);
            btn.setBackground(shape(active ? GREEN : CARD, 18, 0xffcfd9ca));
        }
    }

    private void refreshPlannerAndRecipes() {
        renderAccommodatedMatches();
        renderScheduleAndCart();
        renderRecipes();
    }

    private void renderAccommodatedMatches() {
        if (accommodatedBox == null || recipes.isEmpty()) return;
        accommodatedBox.removeAllViews();

        String q = cravingQuery.toLowerCase(Locale.ROOT);
        List<Recipe> pool = new ArrayList<>();
        for (Recipe r : recipes) {
            if (q.isEmpty() || searchText(r).contains(q)) pool.add(r);
        }
        if (pool.isEmpty()) pool.addAll(recipes);

        pool.sort(Comparator.comparingDouble(r -> estimateRecipeCost(r, r.servings, thriftyMode)));

        int limit = Math.min(3, pool.size());
        DecimalFormat fmt = new DecimalFormat("0.00");
        for (int i = 0; i < limit; i++) {
            Recipe recipe = pool.get(i);
            double cost = estimateRecipeCost(recipe, recipe.servings, thriftyMode);
            double swapCost = estimateRecipeCost(recipe, recipe.servings, true);
            boolean fitsNow = cost <= mealBudget;
            boolean fitsSwaps = !fitsNow && swapCost <= mealBudget;
            boolean isScheduled = scheduledPlan.containsKey(recipe.id);

            LinearLayout card = column();
            card.setPadding(dp(13), dp(12), dp(13), dp(12));
            card.setBackground(shape(CARD, 14, isScheduled ? GREEN : 0xffe5e4da));

            String statusText = fitsNow
                    ? "✓ Fits your $" + (int) mealBudget + " budget"
                    : (fitsSwaps ? "✦ Fits with Thrifty Swaps (≈ $" + fmt.format(swapCost) + ")" : "Closest budget match");
            card.addView(text(statusText, 10, GREEN, true), params(0, 0, 0, 4));
            card.addView(text(recipe.name + "  ·  ≈ $" + fmt.format(cost) + " CAD", 16, INK, true), params(0, 0, 0, 4));
            card.addView(text(recipe.servings + " servings (≈ $" + fmt.format(cost / recipe.servings) + "/srv) · " + recipe.timeMinutes + " min", 11, MUTED, false), params(0, 0, 0, 8));

            LinearLayout actions = row();
            TextView openBtn = text("View Recipe →", 11, GREEN, true);
            openBtn.setPadding(0, dp(6), dp(14), dp(6));
            openBtn.setOnClickListener(v -> showRecipe(recipe));
            actions.addView(openBtn);

            String slotLabel = getScheduleSlot(scheduledPlan.getOrDefault(recipe.id, whenSlot))[1];
            TextView schedBtn = text(isScheduled ? "Scheduled (" + slotLabel + ") ✓" : "Schedule (" + getScheduleSlot(whenSlot)[1] + ") +", 11, Color.WHITE, true);
            schedBtn.setPadding(dp(12), dp(6), dp(12), dp(6));
            schedBtn.setBackground(shape(GREEN, 16, 0x00000000));
            schedBtn.setOnClickListener(v -> {
                if (scheduledPlan.containsKey(recipe.id)) {
                    scheduledPlan.remove(recipe.id);
                } else {
                    scheduledPlan.put(recipe.id, whenSlot);
                }
                saveState();
                refreshPlannerAndRecipes();
            });
            actions.addView(schedBtn);
            card.addView(actions);
            accommodatedBox.addView(card, params(0, 0, 0, 8));
        }
    }

    private void renderScheduleAndCart() {
        if (scheduleCartBox == null) return;
        scheduleCartBox.removeAllViews();

        DecimalFormat fmt = new DecimalFormat("0.00");
        double itemsTotal = 0.0;
        int cookEvents = 0;
        Set<String> cartIngredients = new HashSet<>();

        for (Map.Entry<String, String> entry : scheduledPlan.entrySet()) {
            Recipe r = null;
            for (Recipe candidate : recipes) {
                if (candidate.id.equals(entry.getKey())) { r = candidate; break; }
            }
            if (r == null) continue;
            int occ = occurrencesInCycle(entry.getValue());
            cookEvents += occ;
            itemsTotal += estimateRecipeCost(r, r.servings, thriftyMode) * occ;
            for (Recipe.Ingredient ing : r.ingredients) cartIngredients.add(ing.name);
        }

        String[] delivery = getDeliveryService(deliveryServiceId);
        double fee = scheduledPlan.isEmpty() ? 0.0 : Double.parseDouble(delivery[3]);
        double grandTotal = itemsTotal + fee;
        double cap = "single".equals(payCycle) ? mealBudget : payPeriodBudget;
        double remaining = cap - grandTotal;

        if (budgetMeterLabel != null) {
            String meterText = (remaining >= 0
                    ? "$" + fmt.format(remaining) + " CAD left in " + payCycle + " budget"
                    : "Over budget by $" + fmt.format(Math.abs(remaining)) + " CAD")
                    + "\nPlanned: " + cookEvents + " cooks · Total: ≈ $" + fmt.format(grandTotal)
                    + " of $" + (int) cap + " (" + delivery[1] + ")";
            budgetMeterLabel.setText(meterText);
        }

        if (scheduledPlan.isEmpty()) return;

        scheduleCartBox.addView(text("SCHEDULED MEALS & IN-APP GROCERY CART", 10, GREEN, true), params(0, 4, 0, 6));
        for (Map.Entry<String, String> entry : new ArrayList<>(scheduledPlan.entrySet())) {
            Recipe r = null;
            for (Recipe candidate : recipes) {
                if (candidate.id.equals(entry.getKey())) { r = candidate; break; }
            }
            if (r == null) continue;
            int occ = occurrencesInCycle(entry.getValue());
            double cost = estimateRecipeCost(r, r.servings, thriftyMode) * occ;
            String slotLabel = getScheduleSlot(entry.getValue())[1];

            LinearLayout row = row();
            row.setGravity(Gravity.CENTER_VERTICAL);
            row.setPadding(dp(11), dp(9), dp(11), dp(9));
            row.setBackground(shape(CARD, 12, 0xffe5e4da));
            TextView info = text(r.name + " · " + slotLabel + " (" + occ + "×) ≈ $" + fmt.format(cost), 12, INK, true);
            row.addView(info, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1));
            TextView remove = text("✕", 13, MUTED, true);
            remove.setPadding(dp(8), dp(4), dp(4), dp(4));
            remove.setOnClickListener(v -> {
                scheduledPlan.remove(entry.getKey());
                saveState();
                refreshPlannerAndRecipes();
            });
            row.addView(remove);
            scheduleCartBox.addView(row, params(0, 0, 0, 6));
        }

        Button orderBtn = new Button(this);
        orderBtn.setText("Shop / Order via " + delivery[1] + " (≈ $" + fmt.format(grandTotal) + ")  ↗");
        orderBtn.setTextAllCaps(false);
        orderBtn.setTextSize(12);
        orderBtn.setTextColor(Color.WHITE);
        orderBtn.setBackground(shape(GREEN, 22, 0x00000000));
        orderBtn.setOnClickListener(v -> {
            String query = String.join(" ", new ArrayList<>(cartIngredients).subList(0, Math.min(4, cartIngredients.size())));
            Uri uri;
            if ("instacart".equals(deliveryServiceId)) {
                uri = Uri.parse("https://www.instacart.com/store/s").buildUpon().appendQueryParameter("k", query).build();
            } else if ("ubereats".equals(deliveryServiceId)) {
                uri = Uri.parse("https://www.ubereats.com/search").buildUpon().appendQueryParameter("q", "grocery " + query).build();
            } else if ("doordash".equals(deliveryServiceId)) {
                uri = Uri.parse("https://www.google.com/search").buildUpon().appendQueryParameter("q", "DoorDash grocery " + query).build();
            } else {
                uri = Uri.parse("https://www.walmart.ca/en/grocery");
            }
            startActivity(new Intent(Intent.ACTION_VIEW, uri));
        });
        scheduleCartBox.addView(orderBtn, params(0, 6, 0, 0));
    }

    private Recipe dailyRecipe() {
        return recipes.get(Math.floorMod((int) LocalDate.now().toEpochDay(), recipes.size()));
    }

    private View featuredCard(Recipe recipe) {
        LinearLayout card = column();
        card.setPadding(dp(21), dp(21), dp(21), dp(21));
        card.setBackground(shape(GREEN, 21, 0x00405b42));
        TextView kicker = text("✳  TODAY'S RECIPE", 10, GOLD, true);
        kicker.setLetterSpacing(0.12f);
        card.addView(kicker, params(0, 0, 0, 12));
        card.addView(text(recipe.name, 28, Color.WHITE, false), params(0, 0, 0, 8));
        TextView description = text(recipe.description, 12, 0xffe4e8dc, false);
        description.setLineSpacing(dp(3), 1f);
        card.addView(description, params(0, 0, 0, 15));
        card.addView(text("◷  " + recipe.timeMinutes + " min     ·     " + recipe.difficulty, 11, Color.WHITE, true), params(0, 0, 0, 18));
        Button cook = new Button(this);
        cook.setText("Get cooking   →");
        cook.setTextAllCaps(false);
        cook.setTextSize(12);
        cook.setTextColor(GREEN);
        cook.setTypeface(Typeface.DEFAULT, Typeface.BOLD);
        cook.setBackground(shape(0xfff4d989, 22, 0x00ffffff));
        cook.setOnClickListener(view -> showRecipe(recipe));
        card.addView(cook, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(43)));
        return card;
    }

    private View dinnerPlanner() {
        LinearLayout panel = column();
        panel.setPadding(dp(18), dp(20), dp(18), dp(20));
        panel.setBackground(shape(0xffeef2e9, 19, 0xffdce4d7));
        panel.addView(text("DINNER GUIDE · BETA 0.0.2", 10, GREEN, true), params(0, 0, 0, 8));
        panel.addView(text("Cook vs. takeout tonight?", 26, INK, false), params(0, 0, 0, 7));
        panel.addView(text("Tell us your mood, time, budget, or what's in the fridge.", 12, MUTED, false), params(0, 0, 0, 12));
        EditText prompt = new EditText(this);
        prompt.setHint("I'm tired, want something spicy, and have about $25…");
        prompt.setTextSize(13);
        prompt.setTextColor(INK);
        prompt.setHintTextColor(MUTED);
        prompt.setMinLines(2);
        prompt.setMaxLines(3);
        prompt.setFilters(new InputFilter[]{new InputFilter.LengthFilter(400)});
        prompt.setPadding(dp(13), dp(10), dp(13), dp(10));
        prompt.setBackground(shape(CARD, 13, 0xffcfd9ca));
        panel.addView(prompt, params(0, 0, 0, 11));
        HorizontalScrollView hintScroll = new HorizontalScrollView(this);
        hintScroll.setHorizontalScrollBarEnabled(false);
        LinearLayout hints = row();
        String[][] choices = {{"20 min", "under 20 minutes"}, {"Under $25", "under $25"}, {"Low energy", "low energy"}, {"Spicy", "spicy"}, {"Vegetarian", "vegetarian"}};
        for (String[] choice : choices) {
            TextView hint = text(choice[0], 11, GREEN, true);
            hint.setGravity(Gravity.CENTER);
            hint.setPadding(dp(11), 0, dp(11), 0);
            hint.setBackground(shape(CARD, 18, 0xffcbd7c5));
            hint.setOnClickListener(view -> {
                String current = prompt.getText().toString().trim();
                prompt.setText(current + (current.isEmpty() ? "" : ", ") + choice[1]);
                prompt.setSelection(prompt.length());
            });
            LinearLayout.LayoutParams hintParams = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(32));
            hintParams.setMargins(0, 0, dp(7), 0);
            hints.addView(hint, hintParams);
        }
        hintScroll.addView(hints);
        panel.addView(hintScroll, params(0, 0, 0, 12));
        Button submit = new Button(this);
        submit.setText("Find dinner ideas  →");
        submit.setTextAllCaps(false);
        submit.setTextColor(Color.WHITE);
        submit.setTextSize(12);
        submit.setBackground(shape(GREEN, 22, 0x00000000));
        panel.addView(submit, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, dp(43)));
        panel.addView(text("Pickup and delivery are dish ideas. Check nearby menus and availability.", 10, MUTED, false), params(0, 10, 0, 0));
        LinearLayout results = column();
        panel.addView(results, params(0, 15, 0, 0));
        submit.setOnClickListener(view -> {
            String requestPrompt = prompt.getText().toString().trim();
            if (requestPrompt.isEmpty()) requestPrompt = "Surprise me with a good dinner tonight.";
            submit.setEnabled(false);
            submit.setText("Finding ideas…");
            results.removeAllViews();
            results.addView(text("Putting a few dinner ideas together…", 12, GREEN, false));
            String finalPrompt = requestPrompt;
            new Thread(() -> {
                try {
                    JSONObject answer = fetchDinnerIdeas(finalPrompt);
                    runOnUiThread(() -> renderDinnerIdeas(results, answer));
                } catch (Exception error) {
                    Log.e("BeyondKitchen", "Dinner ideas unavailable.", error);
                    runOnUiThread(() -> renderDinnerUnavailable(results));
                } finally {
                    runOnUiThread(() -> {
                        submit.setEnabled(true);
                        submit.setText("Find dinner ideas  →");
                    });
                }
            }).start();
        });
        return panel;
    }

    private JSONObject fetchDinnerIdeas(String prompt) throws Exception {
        HttpURLConnection connection = (HttpURLConnection) new URL(DINNER_ENDPOINT).openConnection();
        try {
            connection.setRequestMethod("POST");
            connection.setConnectTimeout(8000);
            connection.setReadTimeout(35000);
            connection.setDoOutput(true);
            connection.setRequestProperty("Content-Type", "application/json; charset=utf-8");
            byte[] body = new JSONObject().put("prompt", prompt).toString().getBytes(StandardCharsets.UTF_8);
            try (OutputStream output = connection.getOutputStream()) { output.write(body); }
            InputStream stream = connection.getResponseCode() < 400 ? connection.getInputStream() : connection.getErrorStream();
            if (stream == null) throw new IOException("Dinner service did not respond.");
            StringBuilder response = new StringBuilder();
            try (BufferedReader reader = new BufferedReader(new InputStreamReader(stream, StandardCharsets.UTF_8))) {
                String line;
                while ((line = reader.readLine()) != null) response.append(line);
            }
            JSONObject result = new JSONObject(response.toString());
            if (connection.getResponseCode() >= 400 || !result.optBoolean("ok")) throw new IOException(result.optString("error", "AI dinner ideas are unavailable."));
            return result;
        } finally {
            connection.disconnect();
        }
    }

    private void renderDinnerIdeas(LinearLayout results, JSONObject answer) {
        results.removeAllViews();
        JSONObject cook = answer.optJSONObject("cook");
        JSONObject pickup = answer.optJSONObject("pickup");
        JSONObject delivery = answer.optJSONObject("delivery");
        if (cook == null || pickup == null || delivery == null) {
            renderDinnerUnavailable(results);
            return;
        }
        Recipe chosen = dailyRecipe();
        for (Recipe recipe : recipes) if (recipe.id.equals(cook.optString("recipeId"))) chosen = recipe;
        Recipe cookRecipe = chosen;
        results.addView(dinnerIdeaCard("COOK", chosen.name, cook.optString("why"), "Open recipe  →", () -> showRecipe(cookRecipe)), params(0, 0, 0, 9));
        String pickupDish = pickup.optString("dish");
        Uri pickupUrl = Uri.parse("https://www.google.com/maps/search/").buildUpon().appendQueryParameter("api", "1").appendQueryParameter("query", pickupDish + " pickup near me").build();
        results.addView(dinnerIdeaCard("PICK UP", pickupDish, pickup.optString("why"), "Search nearby pickup  →", () -> startActivity(new Intent(Intent.ACTION_VIEW, pickupUrl))), params(0, 0, 0, 9));
        String deliveryDish = delivery.optString("dish");
        Uri deliveryUrl = Uri.parse("https://www.google.com/search").buildUpon().appendQueryParameter("q", deliveryDish + " delivery near me").build();
        results.addView(dinnerIdeaCard("DELIVER", deliveryDish, delivery.optString("why"), "Search delivery  →", () -> startActivity(new Intent(Intent.ACTION_VIEW, deliveryUrl))));
    }

    private void renderDinnerUnavailable(LinearLayout results) {
        results.removeAllViews();
        results.addView(text("AI dinner ideas are unavailable right now. Here's today's recipe.", 12, MUTED, false), params(0, 0, 0, 10));
        Recipe recipe = dailyRecipe();
        results.addView(dinnerIdeaCard("A RECIPE FOR NOW", recipe.name, recipe.description, "Open recipe  →", () -> showRecipe(recipe)));
    }

    private View dinnerIdeaCard(String label, String title, String why, String action, Runnable onAction) {
        LinearLayout card = column();
        card.setPadding(dp(15), dp(15), dp(15), dp(15));
        card.setBackground(shape(CARD, 15, 0xffe5e4da));
        card.addView(text(label, 10, GREEN, true), params(0, 0, 0, 6));
        card.addView(text(title, 20, INK, true), params(0, 0, 0, 7));
        card.addView(text(why, 12, MUTED, false), params(0, 0, 0, 9));
        TextView link = text(action, 12, GREEN, true);
        card.addView(link);
        card.setOnClickListener(view -> onAction.run());
        return card;
    }

    private View dailyCarousel(Recipe recipe) {
        List<String> labels = Arrays.asList("TODAY'S RECIPE", "WHAT YOU'LL NEED", "LET'S MAKE IT · 1", "LET'S MAKE IT · 2", "MAKE IT YOUR OWN");
        List<String> titles = Arrays.asList(recipe.name, "The ingredients", "Get started", "Bring it together", "Ready to enjoy");
        DecimalFormat format = new DecimalFormat("#.#");
        StringBuilder ingredients = new StringBuilder();
        for (Recipe.Ingredient item : recipe.ingredients) {
            if (ingredients.length() > 0) ingredients.append('\n');
            ingredients.append("• ").append(format.format(item.amount)).append(' ');
            if (!item.unit.isEmpty()) ingredients.append(item.unit).append(' ');
            ingredients.append(item.name);
        }
        String remainingSteps = String.join("\n\n", recipe.steps.subList(1, recipe.steps.size()));
        List<String> bodies = Arrays.asList(recipe.description, ingredients.toString(), recipe.steps.get(0), remainingSteps,
                "Save this recipe for later. Find the full method in Beyond Kitchen.");
        HorizontalScrollView scroller = new HorizontalScrollView(this);
        scroller.setHorizontalScrollBarEnabled(false);
        LinearLayout cards = row();
        for (int i = 0; i < labels.size(); i++) {
            LinearLayout card = column();
            card.setPadding(dp(18), dp(18), dp(18), dp(16));
            card.setBackground(shape(i == 0 || i == 4 ? GREEN : CARD, 19, 0xffe5e4da));
            int color = i == 0 || i == 4 ? Color.WHITE : INK;
            if (i == 0 || i == 4) {
                ImageView photo = recipePhoto(recipe);
                card.addView(photo, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, dp(150)));
            }
            TextView label = text(labels.get(i), 10, i == 0 || i == 4 ? GOLD : GREEN, true);
            card.addView(label, params(0, 16, 0, 9));
            card.addView(text(titles.get(i), 23, color, true), params(0, 0, 0, 12));
            TextView body = text(bodies.get(i), i == 1 ? 12 : 13, color, false);
            body.setLineSpacing(dp(4), 1f);
            card.addView(body, new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1));
            card.addView(text((i + 1) + " / 5  ·  Tap for full recipe", 10, color, true), params(0, 12, 0, 0));
            card.setOnClickListener(view -> showRecipe(recipe));
            LinearLayout.LayoutParams cardParams = new LinearLayout.LayoutParams(dp(265), dp(420));
            cardParams.setMargins(0, 0, dp(12), 0);
            cards.addView(card, cardParams);
        }
        scroller.addView(cards);
        return scroller;
    }

    private ImageView recipePhoto(Recipe recipe) {
        ImageView image = new ImageView(this);
        image.setScaleType(ImageView.ScaleType.CENTER_CROP);
        String fileName = recipe.image.substring(recipe.image.lastIndexOf('/') + 1);
        BitmapFactory.Options options = new BitmapFactory.Options();
        options.inSampleSize = 4;
        try (InputStream source = getAssets().open(fileName)) {
            image.setImageBitmap(BitmapFactory.decodeStream(source, null, options));
        } catch (IOException error) {
            image.setBackgroundColor(SAGE);
            Log.e("BeyondKitchen", "Unable to load bundled recipe photo: " + fileName, error);
        }
        return image;
    }

    private void renderRecipes() {
        if (recipeList == null || searchInput == null) return;
        recipeList.removeAllViews();
        String query = searchInput.getText().toString().trim().toLowerCase(Locale.ROOT);
        int count = 0;
        for (Recipe recipe : recipes) {
            if (savedOnly && !favorites.contains(recipe.id)) continue;
            if (!matchesFilter(recipe)) continue;
            if (!query.isEmpty() && !searchText(recipe).contains(query)) continue;
            recipeList.addView(recipeCard(recipe), params(0, 0, 0, 10));
            count++;
        }
        if (count == 0) {
            String message = savedOnly ? "Save a recipe to keep it close." : "No recipes match. Try another search.";
            recipeList.addView(text(message, 13, MUTED, false), params(0, 12, 0, 15));
        }
        sectionTitle.setText(savedOnly ? "Your saved recipes" : "Find your next favourite");
        savedButton.setText(savedOnly ? "All recipes" : "♡ Saved  " + favorites.size());
        savedButton.setTextColor(savedOnly ? Color.WHITE : GREEN);
        savedButton.setBackground(shape(savedOnly ? GREEN : CARD, 24, 0xffe5e4da));
    }

    private void refreshFilterChips() {
        for (TextView chip : filterChips) {
            boolean selected = chip.getText().toString().equals(filter);
            chip.setTextColor(selected ? Color.WHITE : GREEN);
            chip.setBackground(shape(selected ? GREEN : SAGE, 20, 0x00ffffff));
        }
    }

    private boolean matchesFilter(Recipe recipe) {
        if ("All".equals(filter)) return true;
        if ("Quick".equals(filter)) return recipe.timeMinutes < 30;
        if ("Vegetarian".equals(filter)) return recipe.tags.contains("Vegetarian");
        if ("Haitian".equals(filter)) return recipe.tags.contains("Haitian");
        return recipe.category.equals(filter);
    }

    private String searchText(Recipe recipe) {
        StringBuilder value = new StringBuilder(recipe.name).append(' ').append(recipe.description).append(' ').append(recipe.category);
        for (String tag : recipe.tags) value.append(' ').append(tag);
        for (Recipe.Ingredient ingredient : recipe.ingredients) value.append(' ').append(ingredient.name);
        return value.toString().toLowerCase(Locale.ROOT);
    }

    private View recipeCard(Recipe recipe) {
        DecimalFormat fmt = new DecimalFormat("0.00");
        double cost = estimateRecipeCost(recipe, recipe.servings, thriftyMode);
        LinearLayout card = row();
        card.setGravity(Gravity.CENTER_VERTICAL);
        card.setPadding(dp(13), dp(12), dp(9), dp(12));
        card.setBackground(shape(CARD, 17, 0xffe5e4da));
        LinearLayout copy = column();
        copy.addView(text(recipe.category.toUpperCase(Locale.ROOT) + "  ·  ≈ $" + fmt.format(cost) + " CAD", 9, GREEN, true), params(0, 0, 0, 4));
        copy.addView(text(recipe.name, 18, INK, false), params(0, 0, 0, 5));
        copy.addView(text(recipe.timeMinutes + " min  ·  " + (recipe.tags.isEmpty() ? recipe.difficulty : recipe.tags.get(0)), 10, MUTED, false));
        card.addView(copy, new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1));
        TextView heart = text(favorites.contains(recipe.id) ? "♥" : "♡", 23, favorites.contains(recipe.id) ? 0xffa0463f : MUTED, false);
        heart.setGravity(Gravity.CENTER);
        card.addView(heart, new LinearLayout.LayoutParams(dp(42), dp(48)));
        heart.setOnClickListener(view -> toggleFavorite(recipe));
        card.setOnClickListener(view -> showRecipe(recipe));
        return card;
    }

    private void showRecipe(Recipe recipe) {
        final int[] servings = {recipe.servings};
        LinearLayout detail = column();
        detail.setPadding(dp(22), dp(12), dp(22), dp(6));
        TextView title = text(recipe.name, 27, INK, false);
        detail.addView(title, params(0, 0, 0, 8));
        detail.addView(text(recipe.description, 13, MUTED, false), params(0, 0, 0, 10));
        final TextView metaBudget = text("", 11, GREEN, true);
        detail.addView(metaBudget, params(0, 0, 0, 18));
        detail.addView(text("WHAT YOU'LL NEED", 10, GREEN, true), params(0, 0, 0, 6));

        LinearLayout servingsRow = row();
        servingsRow.setGravity(Gravity.CENTER_VERTICAL);
        servingsRow.addView(text("Servings", 12, MUTED, true), new LinearLayout.LayoutParams(0, dp(39), 1));
        TextView quantity = text(String.valueOf(servings[0]), 13, INK, true);
        TextView minus = text("−", 22, GREEN, true);
        TextView plus = text("+", 22, GREEN, true);
        minus.setGravity(Gravity.CENTER);
        plus.setGravity(Gravity.CENTER);
        servingsRow.addView(minus, new LinearLayout.LayoutParams(dp(38), dp(38)));
        servingsRow.addView(quantity, new LinearLayout.LayoutParams(dp(30), dp(38)));
        servingsRow.addView(plus, new LinearLayout.LayoutParams(dp(38), dp(38)));
        detail.addView(servingsRow);

        LinearLayout ingredientList = column();
        detail.addView(ingredientList);
        DecimalFormat moneyFmt = new DecimalFormat("0.00");
        Runnable updateIngredients = () -> {
            quantity.setText(String.valueOf(servings[0]));
            double est = estimateRecipeCost(recipe, servings[0], thriftyMode);
            metaBudget.setText(recipe.timeMinutes + " min  ·  " + recipe.difficulty + "  ·  ≈ $" + moneyFmt.format(est) + " CAD");
            ingredientList.removeAllViews();
            DecimalFormat format = new DecimalFormat("#.#");
            for (Recipe.Ingredient ingredient : recipe.ingredients) {
                String amount = Double.isNaN(ingredient.amount) ? "" : format.format(ingredient.amount * servings[0] / recipe.servings);
                String displayName = thriftyMode && THRIFTY_NAMES.containsKey(ingredient.name) ? THRIFTY_NAMES.get(ingredient.name) : ingredient.name;
                String line = displayName + (amount.isEmpty() ? "" : "   " + amount + (ingredient.unit.isEmpty() ? "" : " " + ingredient.unit));
                TextView item = text(line, 12, MUTED, false);
                item.setPadding(0, dp(8), 0, dp(8));
                ingredientList.addView(item);
            }
        };
        updateIngredients.run();
        minus.setOnClickListener(view -> { servings[0] = Math.max(1, servings[0] - 1); updateIngredients.run(); });
        plus.setOnClickListener(view -> { servings[0] = Math.min(12, servings[0] + 1); updateIngredients.run(); });

        detail.addView(text("LET'S MAKE IT", 10, GREEN, true), params(0, 20, 0, 8));
        for (int i = 0; i < recipe.steps.size(); i++) {
            TextView step = text(String.format(Locale.ROOT, "%02d   %s", i + 1, recipe.steps.get(i)), 12, MUTED, false);
            step.setLineSpacing(dp(3), 1f);
            detail.addView(step, params(0, 0, 0, 14));
        }

        ScrollView content = new ScrollView(this);
        content.addView(detail);
        AlertDialog dialog = new AlertDialog.Builder(this)
                .setView(content)
                .setNegativeButton("Close", null)
                .setNeutralButton(scheduledPlan.containsKey(recipe.id) ? "Unschedule" : "Schedule (" + getScheduleSlot(whenSlot)[1] + ")", (ignored, which) -> {
                    if (scheduledPlan.containsKey(recipe.id)) scheduledPlan.remove(recipe.id);
                    else scheduledPlan.put(recipe.id, whenSlot);
                    saveState();
                    refreshPlannerAndRecipes();
                })
                .setPositiveButton(favorites.contains(recipe.id) ? "Remove saved" : "Save recipe", (ignored, which) -> toggleFavorite(recipe))
                .create();
        dialog.show();
    }

    private void toggleFavorite(Recipe recipe) {
        if (!favorites.add(recipe.id)) favorites.remove(recipe.id);
        saveState();
        renderRecipes();
    }

    private void toggleSavedOnly() {
        savedOnly = !savedOnly;
        renderRecipes();
    }

    private LinearLayout column() {
        LinearLayout layout = new LinearLayout(this);
        layout.setOrientation(LinearLayout.VERTICAL);
        return layout;
    }

    private LinearLayout row() {
        LinearLayout layout = new LinearLayout(this);
        layout.setOrientation(LinearLayout.HORIZONTAL);
        return layout;
    }

    private TextView text(String value, float size, int color, boolean bold) {
        TextView view = new TextView(this);
        view.setText(value);
        view.setTextSize(size);
        view.setTextColor(color);
        view.setTypeface(Typeface.create("sans-serif", bold ? Typeface.BOLD : Typeface.NORMAL));
        return view;
    }

    private GradientDrawable shape(int fill, int radius, int stroke) {
        GradientDrawable shape = new GradientDrawable();
        shape.setColor(fill);
        shape.setCornerRadius(dp(radius));
        if (Color.alpha(stroke) != 0) shape.setStroke(dp(1), stroke);
        return shape;
    }

    private LinearLayout.LayoutParams params(int left, int top, int right, int bottom) {
        LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        params.setMargins(dp(left), dp(top), dp(right), dp(bottom));
        return params;
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }
}

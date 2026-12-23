<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/ecosystem.php';

$recipesPath = __DIR__ . '/data/recipes.json';
$recipesJson = file_get_contents($recipesPath);
if ($recipesJson === false) {
    throw new RuntimeException('Beyond Kitchen recipe data could not be loaded.');
}
$recipes = json_decode($recipesJson, true, 512, JSON_THROW_ON_ERROR);
if (!is_array($recipes) || !array_is_list($recipes) || $recipes === []) {
    throw new RuntimeException('Beyond Kitchen recipe data must be a non-empty list.');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#f6f5ef">
  <meta name="description" content="A budget-first weekly and biweekly pay schedule recipe planner with thrifty swaps, grocery delivery comparisons, and in-app shopping.">
  <title>Beyond Kitchen | Budget-first pay schedule planner &amp; recipes</title>
  <link rel="canonical" href="https://recipe.beyondimagination.co.technology/">
  <link rel="manifest" href="./manifest.webmanifest">
  <link rel="icon" href="./assets/kitchen-mark.svg" type="image/svg+xml">
  <link rel="stylesheet" href="./assets/css/app.css?v=0.2.2">
</head>
<body>
  <div class="app-shell">
    <header class="topbar">
      <a class="brand" href="./" aria-label="Beyond Kitchen home">
        <span class="brand-mark" aria-hidden="true">b</span>
        <span>Beyond <strong>Kitchen</strong></span>
      </a>
      <nav class="top-actions" aria-label="Main navigation">
        <a href="#budget">Budget planner</a>
        <a href="#flashfood">Flashfood deals</a>
        <a href="#shoppingList">Schedule &amp; cart</a>
        <a href="#dinner">AI dinner</a>
        <a href="#recipes">Recipes</a>
        <button class="favorite-nav" id="favoritesToggle" type="button" aria-pressed="false">
          <span aria-hidden="true">♡</span> <span>Saved</span> <span class="saved-count" id="savedCount">0</span>
        </button>
      </nav>
    </header>

    <main>
      <section class="welcome" aria-labelledby="welcomeTitle">
        <div class="welcome-copy">
          <p class="eyebrow"><span class="eyebrow-dot"></span> Money first · Weekly &amp; biweekly pay planner</p>
          <h1 id="welcomeTitle">Eat well on <em>your</em> paycheck.</h1>
          <p class="welcome-description">Tell us how much money you have and what you want to eat. We accommodate recipes to fit your budget with smart store picks, thrifty swaps, pay-schedule planning, and grocery delivery.</p>
          <div class="welcome-note"><span aria-hidden="true">✳</span><span>Start with your dollar limit · Plan ASAP, tomorrow, weekly, or biweekly.</span></div>
        </div>
        <div class="welcome-stamp" aria-label="Good things are cooking">
          <span class="stamp-leaves" aria-hidden="true">✳</span>
          <span>BUDGET FIRST<br>EVERY PAYDAY</span>
          <span class="stamp-small">GOOD THINGS ARE COOKING</span>
        </div>
      </section>

      <section class="budget-section" id="budget" aria-labelledby="budgetHeading">
        <div class="section-heading">
          <div>
            <p class="eyebrow">Budget-first recipe finder &amp; pay schedule planner</p>
            <h2 id="budgetHeading">How much money do you have, and what do you want to eat?</h2>
          </div>
        </div>
        <p class="budget-intro">Set your pay schedule and available food money first—or sync your <strong>Scotiabank</strong> and <strong>TD Canada Trust</strong> balances from Beyond Pay Wallet to automatically size your grocery budget and generate a complete cart.</p>

        <div class="bank-sync-banner" id="bankSyncBanner" aria-live="polite"></div>
        <div class="bridge-plan-card" id="bridgePlanCard" aria-live="polite"></div>

        <div class="planner-grid">
          <div class="planner-step-card">
            <div class="step-header">
              <span class="step-badge">1</span>
              <div>
                <h3>Money first · Your pay schedule &amp; budget</h3>
                <p>Choose your pay cycle and how much you want to spend.</p>
              </div>
            </div>

            <div class="pay-cycle-group" role="group" aria-label="Pay schedule cycle">
              <button type="button" class="cycle-pill active" data-pay-cycle="biweekly" aria-pressed="true">Biweekly pay (14 days)</button>
              <button type="button" class="cycle-pill" data-pay-cycle="weekly" aria-pressed="false">Weekly pay (7 days)</button>
              <button type="button" class="cycle-pill" data-pay-cycle="single" aria-pressed="false">Single meal</button>
            </div>

            <div class="money-inputs-row">
              <label class="money-field">
                <span id="payBudgetLabel">Pay-period grocery budget</span>
                <div class="currency-input-wrap">
                  <span class="currency-prefix" id="currencyPrefix">$</span>
                  <input id="payPeriodBudget" type="number" min="5" max="2000" step="1" value="140" inputmode="decimal">
                  <span class="currency-code" id="currencyCodeLabel">CAD</span>
                </div>
              </label>

              <label class="money-field" id="mealCapField">
                <span>Max budget per recipe / meal</span>
                <div class="currency-input-wrap">
                  <span class="currency-prefix">$</span>
                  <input id="mealBudgetInput" type="number" min="4" max="250" step="1" value="18" inputmode="decimal">
                  <span class="currency-code" id="mealCurrencyCode">CAD</span>
                </div>
              </label>
            </div>

            <div class="quick-money-chips" aria-label="Quick meal budget amounts">
              <span>Quick meal limit:</span>
              <button type="button" data-meal-budget="10">Under $10</button>
              <button type="button" data-meal-budget="14">Under $14</button>
              <button type="button" data-meal-budget="18" class="active">Under $18</button>
              <button type="button" data-meal-budget="25">Under $25</button>
              <button type="button" data-meal-budget="35">Under $35</button>
            </div>

            <label class="thrifty-toggle-row" for="thriftyToggle">
              <input type="checkbox" id="thriftyToggle">
              <span>
                <strong>Stretch my budget (Thrifty Swaps)</strong>
                <small>Automatically swap pricey proteins &amp; fresh herbs for lower-cost value &amp; pantry alternatives</small>
              </span>
            </label>
          </div>

          <div class="planner-step-card">
            <div class="step-header">
              <span class="step-badge">2</span>
              <div>
                <h3>What do you want to eat &amp; when?</h3>
                <p>Tell us your craving and when you're planning to cook it.</p>
              </div>
            </div>

            <label class="craving-field" for="cravingInput">
              <span>What sounds good to eat?</span>
              <input id="cravingInput" type="search" placeholder="e.g. chicken, Haitian griot, vegetarian beans, salmon, quick lunch…" autocomplete="off">
            </label>

            <div class="craving-chips" role="group" aria-label="Quick food cravings">
              <button type="button" class="active" data-craving="">Anything that fits</button>
              <button type="button" data-craving="chicken">Chicken</button>
              <button type="button" data-craving="Vegetarian">Vegetarian</button>
              <button type="button" data-craving="Haitian">Haitian</button>
              <button type="button" data-craving="High protein">High protein</button>
              <button type="button" data-craving="Comfort food">Comfort food</button>
              <button type="button" data-craving="salmon">Salmon</button>
            </div>

            <div class="when-selector-block">
              <span class="when-label">Step 3 · When are we planning this recipe?</span>
              <div class="when-pills" id="whenPills" role="group" aria-label="When are we planning this recipe">
                <button type="button" class="when-pill active" data-when-slot="asap" aria-pressed="true">⚡ ASAP (Today)</button>
                <button type="button" class="when-pill" data-when-slot="tomorrow" aria-pressed="false">☀️ Tomorrow</button>
                <button type="button" class="when-pill" data-when-slot="weekend" aria-pressed="false">🗓️ This Weekend</button>
                <button type="button" class="when-pill" data-when-slot="weekly" aria-pressed="false">🔁 Recurring Weekly</button>
                <button type="button" class="when-pill" data-when-slot="biweekly" aria-pressed="false">💵 Recurring Biweekly</button>
                <button type="button" class="when-pill" data-when-slot="twice-weekly" aria-pressed="false">🍱 2× Weekly Prep</button>
              </div>
            </div>
          </div>
        </div>

        <div class="budget-controls" aria-label="Region, store, and grocery delivery settings">
          <label>Region <select id="budgetRegion" aria-label="Region for budget"></select></label>
          <label>Store <select id="budgetStore" aria-label="Preferred store"></select></label>
          <label>Shopping / Delivery Service <select id="budgetDelivery" aria-label="Grocery shopping or delivery service"></select></label>
          <label>Inspect Recipe <select id="budgetRecipe" aria-label="Recipe to compare"></select></label>
        </div>

        <div class="pay-budget-meter" id="payBudgetMeter" aria-live="polite"></div>

        <div class="accommodated-section">
          <div class="accommodated-header">
            <div>
              <p class="eyebrow">Accommodated to your budget</p>
              <h3 id="accommodatedHeading">Recipes matched to your money &amp; craving</h3>
            </div>
            <button class="secondary-button" id="autoCheapestStoreBtn" type="button">Use lowest-price local store</button>
          </div>
          <div class="accommodated-grid" id="accommodatedGrid" aria-live="polite"></div>
        </div>

        <section class="flashfood-section" id="flashfood" aria-labelledby="flashfoodHeading">
          <div class="flashfood-header">
            <div>
              <p class="eyebrow">Flashfood surplus rescue · 50%+ off</p>
              <h3 id="flashfoodHeading">Today's surplus food boxes &amp; markdowns</h3>
              <p class="flashfood-intro">Rescue near-best-before produce, meat, and bakery items at steep discounts for same-day pickup. Claimed deals automatically deduct matched ingredients from your recipe cart.</p>
            </div>
            <div class="flashfood-header-actions">
              <a class="secondary-button" href="https://www.flashfood.com/en/locations" target="_blank" rel="noopener noreferrer">Find nearby Flashfood zones ↗</a>
            </div>
          </div>
          <div class="flashfood-summary" id="flashfoodSummary" aria-live="polite"></div>
          <div class="flashfood-filters" role="group" aria-label="Filter Flashfood surplus deals">
            <button type="button" class="filter-chip active" data-flashfood-filter="All">All deals</button>
            <button type="button" class="filter-chip" data-flashfood-filter="Produce">Produce boxes</button>
            <button type="button" class="filter-chip" data-flashfood-filter="Meat & Seafood">Meat &amp; seafood</button>
            <button type="button" class="filter-chip" data-flashfood-filter="Dairy & Bakery">Dairy &amp; bakery</button>
            <button type="button" class="filter-chip" data-flashfood-filter="Claimed">Claimed</button>
          </div>
          <div class="flashfood-grid" id="flashfoodGrid" aria-live="polite"></div>
        </section>

        <div class="budget-result" id="budgetResult" aria-live="polite">Loading recipe budgets…</div>
        <section class="shopping-list" id="shoppingList" aria-labelledby="shoppingListHeading" aria-live="polite"></section>
        <p class="budget-note">Illustrative ingredient-use and delivery service estimates seeded September 2026, including small pantry portions. Regional, store, and delivery fees/markups are planning assumptions, not live shelf prices or binding quotes. Package sizes, sales, tips, tax, and availability can change your checkout total. <a href="https://www150.statcan.gc.ca/t1/tbl1/en/tv.action?pid=1810024502" target="_blank" rel="noopener noreferrer">Canadian food prices ↗</a> · <a href="https://www.ers.usda.gov/data-products/food-price-outlook/" target="_blank" rel="noopener noreferrer">U.S. food price outlook ↗</a></p>
      </section>

      <section class="dinner-section" id="dinner" aria-labelledby="dinnerHeading">
        <div class="dinner-intro">
          <p class="eyebrow">Dinner guide · beta 0.0.2</p>
          <h2 id="dinnerHeading">Cook vs. takeout tonight?</h2>
          <p>Tell us your mood, time, budget, or what's in the fridge. Get one idea to cook, one to pick up, and one to have delivered.</p>
        </div>
        <form id="dinnerForm" class="dinner-form">
          <label for="dinnerPrompt">What sounds good tonight?</label>
          <textarea id="dinnerPrompt" rows="3" maxlength="400" placeholder="I'm tired, want something spicy, and have about $25…"></textarea>
          <div class="dinner-hints" aria-label="Quick dinner preferences">
            <button type="button" data-dinner-hint="under 20 minutes">20 min</button>
            <button type="button" data-dinner-hint="under $25">Under $25</button>
            <button type="button" data-dinner-hint="low energy">Low energy</button>
            <button type="button" data-dinner-hint="spicy">Spicy</button>
            <button type="button" data-dinner-hint="vegetarian">Vegetarian</button>
          </div>
          <button class="primary-button" id="dinnerSubmit" type="submit">Find dinner ideas <span aria-hidden="true">→</span></button>
          <p class="dinner-fineprint">Pickup and delivery are dish ideas. Check nearby menus, prices, and availability before ordering.</p>
        </form>
        <div class="dinner-results" id="dinnerResults" aria-live="polite" hidden></div>
      </section>

      <section class="daily-section" aria-labelledby="dailyHeading">
        <div class="section-heading">
          <div>
            <p class="eyebrow">Your daily inspiration</p>
            <h2 id="dailyHeading">Today's recipe</h2>
          </div>
          <time id="todayDate"></time>
        </div>
        <article class="daily-card" id="dailyRecipe" aria-live="polite"></article>
      </section>

      <section class="carousel-section" aria-labelledby="carouselHeading">
        <div class="carousel-copy">
          <p class="eyebrow">Today's recipe carousel</p>
          <h2 id="carouselHeading">A little inspiration for today</h2>
          <p id="carouselDescription">Swipe through today's recipe, from ingredients to the finished plate.</p>
          <button class="primary-button" id="carouselRecipeButton" type="button" hidden>Make this recipe <span aria-hidden="true">→</span></button>
          <button class="secondary-button" id="carouselCaption" type="button" hidden>Copy post caption</button>
          <a class="photo-credit" id="carouselDownload" hidden download>Download current slide</a>
        </div>
        <div class="carousel-viewer" id="recipeCarousel" role="region" aria-roledescription="carousel" aria-label="Today's recipe carousel">
          <div class="carousel-track" id="carouselTrack" tabindex="0"></div>
          <div class="carousel-controls">
            <button class="carousel-arrow" id="carouselPrevious" type="button" aria-label="Previous slide">←</button>
            <div class="carousel-dots" id="carouselDots" role="group" aria-label="Choose a recipe slide"></div>
            <span class="carousel-count" id="carouselCount" aria-live="polite">1 / 5</span>
            <button class="carousel-arrow" id="carouselNext" type="button" aria-label="Next slide">→</button>
          </div>
        </div>
      </section>

      <section class="recipe-section" id="recipes" aria-labelledby="recipesHeading">
        <div class="section-heading recipe-heading">
          <div>
            <p class="eyebrow">A good place to start</p>
            <h2 id="recipesHeading">Find your next favourite</h2>
          </div>
          <p class="recipe-count" id="recipeCount" aria-live="polite"></p>
        </div>
        <div class="discovery-controls">
          <label class="search-box">
            <span aria-hidden="true">⌕</span>
            <span class="visually-hidden">Search recipes</span>
            <input id="recipeSearch" type="search" placeholder="Search recipes or ingredients" autocomplete="off">
            <kbd>/</kbd>
          </label>
          <div class="filter-list" role="group" aria-label="Filter recipes">
            <button class="filter-chip active" type="button" data-filter="All">All recipes</button>
            <button class="filter-chip" type="button" data-filter="Quick">Under 30 min</button>
            <button class="filter-chip" type="button" data-filter="Vegetarian">Vegetarian</button>
            <button class="filter-chip" type="button" data-filter="Dinner">Dinner</button>
            <button class="filter-chip" type="button" data-filter="Haitian">Haitian</button>
          </div>
        </div>
        <div class="recipe-grid" id="recipeGrid" aria-live="polite"></div>
        <p class="empty-state" id="emptyState" hidden>No recipes match just yet. Try another search or filter.</p>
      </section>

      <section class="closing-note" aria-label="A note about cooking">
        <span aria-hidden="true">✳</span>
        <p>Cooking is better when it feels like yours.<br><strong>Start with a recipe. Finish with your own touch.</strong></p>
      </section>
    </main>

    <footer class="site-footer">
      <a href="https://beyondimagination.co.technology/">← Beyond Imagination Technology</a>
      <span>Beyond Kitchen · 0.0.3</span>
      <nav class="app-legal-links" aria-label="Beyond Kitchen legal information"><a href="/legal/privacy.php?app=Beyond%20Kitchen">Privacy</a><a href="/legal/terms.php?app=Beyond%20Kitchen">Terms</a></nav>
    </footer>
  </div>

  <dialog class="recipe-dialog" id="recipeDialog" aria-labelledby="dialogTitle">
    <button class="dialog-close" id="dialogClose" type="button" aria-label="Close recipe">×</button>
    <div id="recipeDetails"></div>
  </dialog>
  <p class="sr-status" id="statusMessage" role="status" aria-live="polite"></p>

  <script src="./assets/js/recipe-library.js?v=0.2.2" defer></script>
  <script src="./assets/js/app.js?v=0.2.2" defer></script>
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => navigator.serviceWorker.register('./service-worker.js'));
    }
  </script>
</body>
</html>

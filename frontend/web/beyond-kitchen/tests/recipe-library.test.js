const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const recipes = require('../data/recipes.json');
const budgetData = require('../data/budget-estimates.json');
const flashfoodDeals = require('../data/flashfood-deals.json');
const library = require('../assets/js/recipe-library.js');

test('the recipe catalog has unique, complete recipe records', () => {
  assert.ok(recipes.length >= 6);
  assert.equal(new Set(recipes.map((recipe) => recipe.id)).size, recipes.length);
  for (const recipe of recipes) {
    assert.ok(recipe.name && recipe.description && recipe.imageAlt);
    assert.ok(recipe.timeMinutes > 0 && recipe.servings > 0);
    assert.ok(recipe.ingredients.length >= 3 && recipe.steps.length >= 2);
    assert.ok(recipe.ingredients.every((ingredient) => Number.isFinite(ingredient.amount)));
  }
});

test('the featured recipe is stable for a date and advances daily', () => {
  const first = library.featuredRecipe(recipes, '2026-09-28');
  assert.equal(library.featuredRecipe(recipes, '2026-09-28').id, first.id);
  assert.notEqual(library.featuredRecipe(recipes, '2026-09-29').id, first.id);
});

test('recipe filtering searches ingredients, natural language cravings, and discovery filters', () => {
  assert.deepEqual(library.filterRecipes(recipes, { query: 'chickpeas' }).map((recipe) => recipe.id), ['lemon-chickpea-bowls']);
  assert.ok(library.filterRecipes(recipes, { query: 'I want to eat salmon tonight' }).some((recipe) => recipe.id === 'ginger-salmon-tray'));
  assert.ok(library.filterRecipes(recipes, { filter: 'Vegetarian' }).every((recipe) => recipe.tags.includes('Vegetarian')));
  assert.ok(library.filterRecipes(recipes, { filter: 'Quick' }).every((recipe) => recipe.timeMinutes < 30));
  assert.deepEqual(library.filterRecipes(recipes, { filter: 'Dinner' }).map((recipe) => recipe.category), Array(6).fill('Dinner'));
});

test('saved recipe filtering and serving scaling remain local and predictable', () => {
  const saved = new Set(['green-goddess-toast']);
  assert.deepEqual(library.filterRecipes(recipes, { favoritesOnly: true, favorites: saved }).map((recipe) => recipe.id), ['green-goddess-toast']);
  assert.equal(library.scaledAmount(1.5, 4, 2), 3);
  assert.throws(() => library.scaledAmount(1, 2, 0), TypeError);
});

test('pay-schedule occurrences scale properly for ASAP, tomorrow, weekly, and biweekly schedules', () => {
  assert.equal(library.occurrencesInCycle('asap', 'biweekly'), 1);
  assert.equal(library.occurrencesInCycle('tomorrow', 'weekly'), 1);
  assert.equal(library.occurrencesInCycle('weekly', 'biweekly'), 2);
  assert.equal(library.occurrencesInCycle('weekly', 'weekly'), 1);
  assert.equal(library.occurrencesInCycle('biweekly', 'biweekly'), 1);
  assert.equal(library.occurrencesInCycle('twice-weekly', 'biweekly'), 4);
});

test('budget accommodation engine computes costs, thrifty swaps, pantry deductions, and delivery fees', () => {
  const salmon = recipes.find((r) => r.id === 'ginger-salmon-tray');
  const standard = library.computeRecipeCost(salmon, {
    budgetData,
    regionId: 'ca-bc',
    storeId: 'walmart-ca',
    thrifty: false,
    deliveryServiceId: 'in-store'
  });
  const thrifty = library.computeRecipeCost(salmon, {
    budgetData,
    regionId: 'ca-bc',
    storeId: 'walmart-ca',
    thrifty: true,
    deliveryServiceId: 'in-store'
  });
  const instacart = library.computeRecipeCost(salmon, {
    budgetData,
    regionId: 'ca-bc',
    storeId: 'walmart-ca',
    thrifty: false,
    deliveryServiceId: 'instacart'
  });
  const withPantry = library.computeRecipeCost(salmon, {
    budgetData,
    regionId: 'ca-bc',
    storeId: 'walmart-ca',
    thrifty: false,
    deliveryServiceId: 'in-store',
    pantryOwned: new Set(['Salmon fillets'])
  });

  assert.ok(standard && thrifty && instacart && withPantry);
  assert.ok(thrifty.ingredientsSubtotal < standard.ingredientsSubtotal, 'Thrifty swaps should lower total ingredient cost');
  assert.ok(thrifty.swapSavings > 0, 'Swap savings should be positive');
  assert.ok(instacart.totalWithDelivery > standard.totalWithDelivery, 'Instacart delivery should include markup and fee');
  assert.ok(withPantry.ingredientsSubtotal < standard.ingredientsSubtotal, 'Pantry owned items should reduce checkout total');

  const tightAccommodation = library.accommodateRecipe(salmon, {
    budgetData,
    regionId: 'ca-bc',
    storeId: 'save-on-foods',
    mealBudget: Math.ceil(thrifty.ingredientsSubtotal),
    thrifty: false
  });
  assert.ok(tightAccommodation.recommendation, 'Should recommend an accommodation when standard price exceeds meal budget');

  const ranked = library.rankRecipesByBudget(recipes, {
    query: 'chicken',
    budgetData,
    regionId: 'ca-bc',
    mealBudget: 15
  });
  assert.equal(ranked.length, 2);
  assert.ok(ranked.every((item) => item.matchesCraving));
});

test('the lemon chickpea carousel photos are bundled and precached for offline visits', () => {
  const relativePaths = Array.from({ length: 5 }, (_, index) =>
    `assets/images/lemon-chickpea-carousel/slide-${String(index + 1).padStart(2, '0')}.jpg`);
  const serviceWorker = fs.readFileSync(path.join(__dirname, '..', 'service-worker.js'), 'utf8');

  for (const relativePath of relativePaths) {
    assert.ok(fs.existsSync(path.join(__dirname, '..', relativePath)), `${relativePath} should exist`);
    assert.ok(serviceWorker.includes(`'./${relativePath}'`), `${relativePath} should be precached`);
  }
});


test('flashfood surplus deals enrich regional pricing, match recipes, and deduct covered ingredients', () => {
  assert.ok(Array.isArray(flashfoodDeals) && flashfoodDeals.length >= 6);
  const enriched = library.getFlashfoodDealsForRegion(flashfoodDeals, budgetData, 'ca-bc', 'no-frills');
  assert.equal(enriched.length, flashfoodDeals.length);
  assert.equal(enriched[0].currency, 'CAD');
  assert.equal(enriched[0].storeName, 'No Frills');
  assert.ok(enriched[0].savingsAmount > 0);
  assert.ok(enriched[0].discountPercent >= 50);

  const salmonDeal = enriched.find((d) => d.id === 'ff-salmon-fillets');
  assert.ok(salmonDeal);
  const matched = library.matchRecipesToFlashfoodDeal(salmonDeal, recipes);
  assert.ok(matched.some((r) => r.id === 'ginger-salmon-tray'));

  const summary = library.computeFlashfoodCartSummary(flashfoodDeals, new Set(['ff-salmon-fillets']), budgetData, 'ca-bc', 'no-frills');
  assert.equal(summary.claimedDeals.length, 1);
  assert.ok(summary.totalDealSavings > 0);
  assert.ok(summary.coveredIngredients.has('Salmon fillets'));

  const salmon = recipes.find((r) => r.id === 'ginger-salmon-tray');
  const fullCost = library.computeRecipeCost(salmon, {
    budgetData,
    regionId: 'ca-bc',
    storeId: 'no-frills'
  });
  const withFlashfood = library.computeRecipeCost(salmon, {
    budgetData,
    regionId: 'ca-bc',
    storeId: 'no-frills',
    flashfoodCovered: summary.coveredIngredients
  });
  assert.ok(withFlashfood.ingredientsSubtotal < fullCost.ingredientsSubtotal);
  assert.equal(withFlashfood.rows.find((row) => row.name === 'Salmon fillets').isFlashfoodCovered, true);
  assert.equal(withFlashfood.rows.find((row) => row.name === 'Salmon fillets').cost, 0);

  const serviceWorker = fs.readFileSync(path.join(__dirname, '..', 'service-worker.js'), 'utf8');
  assert.ok(serviceWorker.includes("'./data/flashfood-deals.json'"));
});


test('signed-in bridge budget computes remaining Jan 6 buffer and automatic cap rollovers', () => {
  const baseSummary = library.computeBridgePlanSummary(library.DEFAULT_BRIDGE_PLAN);
  assert.equal(baseSummary.runningBalance, 445.97);
  assert.equal(baseSummary.totalCap, 389.55);
  assert.equal(baseSummary.remainingBuffer, 56.42);
  assert.equal(baseSummary.isOver, false);

  const rolledPlan = JSON.parse(JSON.stringify(library.DEFAULT_BRIDGE_PLAN));
  rolledPlan.envelopes.find((e) => e.id === 'pre-move').actual = 15;
  rolledPlan.envelopes.find((e) => e.id === 'ferry').actual = 15;
  rolledPlan.envelopes.find((e) => e.id === 'uber-home').actual = 42;
  const rolledSummary = library.computeBridgePlanSummary(rolledPlan);
  assert.equal(rolledSummary.rolledOver, 28);
  assert.equal(rolledSummary.remainingBuffer, 84.42);
});

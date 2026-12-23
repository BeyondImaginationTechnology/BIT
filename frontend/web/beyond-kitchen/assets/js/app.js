(() => {
  'use strict';

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

  const state = {
    recipes: [],
    filter: 'All',
    favoritesOnly: false,
    favorites: new Set(),
    activeRecipe: null,
    servings: 2,
    budget: null,
    regionId: 'ca-bc',
    storeId: '',
    deliveryServiceId: 'in-store',
    payCycle: 'biweekly',
    payPeriodBudget: 140,
    mealBudget: 18,
    thrifty: false,
    cravingQuery: '',
    whenSlot: 'asap',
    budgetRecipeId: '',
    shoppingRecipeIds: new Set(),
    scheduledPlan: new Map(), // recipeId -> { slotId, servings, thrifty }
    pantryOwned: new Set(),
    flashfoodDeals: [],
    claimedFlashfoodIds: new Set(),
    flashfoodCategory: 'All',
    bridgePlan: null,
    bridgeActivePass: 'run-1',
    walletSync: {
      loaded: false,
      authenticated: false,
      syncing: false,
      editingInst: null,
      sourceMode: 'combined',
      allocationPercent: 15,
      autoSync: true,
      bankAccounts: [
        { institution: 'scotiabank', institution_name: 'Scotiabank', institution_number: '002', account_name: 'Momentum Plus Chequing', masked_number: '•••• 4802', currency: 'CAD', available_balance: 0, connected: false, last_synced_at: null },
        { institution: 'td', institution_name: 'TD Canada Trust', institution_number: '004', account_name: 'TD All-Inclusive Banking', masked_number: '•••• 7104', currency: 'CAD', available_balance: 0, connected: false, last_synced_at: null }
      ]
    }
  };

  const favoritesKey = 'beyond-kitchen-favorites-v1';
  const budgetPreferencesKey = 'beyond-kitchen-budget-v2';
  const shoppingListKey = 'beyond-kitchen-shopping-v1';
  const schedulePlanKey = 'beyond-kitchen-schedule-plan-v1';
  const pantryOwnedKey = 'beyond-kitchen-pantry-v1';
  const flashfoodClaimedKey = 'beyond-kitchen-flashfood-v1';
  const bridgePlanKey = 'beyond-kitchen-bridge-plan-v1';
  const localBanksKey = 'beyond-kitchen-local-banks-v1';

  const grid = $('#recipeGrid');
  const daily = $('#dailyRecipe');
  const dialog = $('#recipeDialog');
  const details = $('#recipeDetails');
  const status = $('#statusMessage');
  const search = $('#recipeSearch');
  const dinnerPrompt = $('#dinnerPrompt');
  const dinnerResults = $('#dinnerResults');
  const carouselTrack = $('#carouselTrack');
  const budgetRegion = $('#budgetRegion');
  const budgetStore = $('#budgetStore');
  const budgetDelivery = $('#budgetDelivery');
  const budgetRecipe = $('#budgetRecipe');
  const budgetResult = $('#budgetResult');
  const shoppingList = $('#shoppingList');
  const payBudgetMeter = $('#payBudgetMeter');
  const accommodatedGrid = $('#accommodatedGrid');
  const flashfoodSummary = $('#flashfoodSummary');
  const flashfoodGrid = $('#flashfoodGrid');
  const payPeriodInput = $('#payPeriodBudget');
  const mealBudgetInput = $('#mealBudgetInput');
  const thriftyToggle = $('#thriftyToggle');
  const cravingInput = $('#cravingInput');
  const bankSyncBanner = $('#bankSyncBanner');
  const bridgePlanCard = $('#bridgePlanCard');

  let carouselSlides = [];
  let carouselDots = [];
  let carouselImages = [];
  let carouselCaption = '';

  const fmt = new Intl.NumberFormat(undefined, { maximumFractionDigits: 1 });
  const recipesApi = window.BeyondKitchenRecipes;
  const escapeHtml = (value) => String(value).replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  })[char]);

  function selectedRegion() {
    return state.budget?.regions.find((region) => region.id === state.regionId) || state.budget?.regions[0] || null;
  }

  function selectedStore() {
    const region = selectedRegion();
    return region?.stores.find((store) => store.id === state.storeId) || region?.stores[0] || null;
  }

  function selectedDelivery() {
    return recipesApi.getDeliveryService(state.deliveryServiceId);
  }

  function cheapestRegionStore() {
    const region = selectedRegion();
    if (!region || !region.stores.length) return null;
    return [...region.stores].sort((a, b) => a.factor - b.factor)[0];
  }

  function flashfoodCoveredSet() {
    return recipesApi.getFlashfoodCoveredIngredients(state.flashfoodDeals, state.claimedFlashfoodIds);
  }

  function saveClaimedFlashfood() {
    try {
      localStorage.setItem(flashfoodClaimedKey, JSON.stringify([...state.claimedFlashfoodIds]));
    } catch (error) {
      // Ignore storage failures in private browsing.
    }
  }

  function calcRecipeCost(recipe, servings = recipe.servings, store = selectedStore(), thrifty = state.thrifty, deliveryServiceId = state.deliveryServiceId) {
    if (!state.budget || !recipe) return null;
    return recipesApi.computeRecipeCost(recipe, {
      budgetData: state.budget,
      regionId: state.regionId,
      storeId: store?.id || state.storeId,
      servings,
      thrifty,
      deliveryServiceId,
      pantryOwned: state.pantryOwned,
      flashfoodCovered: flashfoodCoveredSet()
    });
  }

  function ingredientCostRows(recipe, servings = recipe.servings, store = selectedStore(), thrifty = state.thrifty) {
    const calc = calcRecipeCost(recipe, servings, store, thrifty);
    return calc ? calc.rows : null;
  }

  function estimatedCost(recipe, servings = recipe.servings, store = selectedStore(), thrifty = state.thrifty) {
    const calc = calcRecipeCost(recipe, servings, store, thrifty);
    return calc ? calc.ingredientsSubtotal : null;
  }

  function money(amount, digits = 0) {
    const currency = selectedRegion()?.currency || 'CAD';
    return new Intl.NumberFormat('en-CA', {
      style: 'currency',
      currency,
      currencyDisplay: 'narrowSymbol',
      minimumFractionDigits: digits,
      maximumFractionDigits: digits
    }).format(amount);
  }

  function budgetLine(recipe, servings = recipe.servings) {
    const cost = estimatedCost(recipe, servings);
    if (cost === null) return '';
    const fits = cost <= state.mealBudget;
    return `<span class="budget-chip${fits ? ' fits' : ''}">≈ ${money(cost, cost < 10 ? 2 : 0)} · ${escapeHtml(selectedRegion().currency)}${state.thrifty ? ' · Thrifty' : ''}</span>`;
  }

  function storeComparison(recipe, servings) {
    const region = selectedRegion();
    if (!region) return '';
    return `<div class="store-comparison" role="list">${region.stores.map((store) => {
      const cost = estimatedCost(recipe, servings, store, state.thrifty);
      return `<div class="store-comparison-row${store.id === selectedStore().id ? ' selected' : ''}" role="listitem">
        <button type="button" data-budget-store="${escapeHtml(store.id)}" aria-pressed="${store.id === selectedStore().id}">${escapeHtml(store.name)}</button>
        <strong>${cost === null ? 'Unavailable' : `≈ ${money(cost, 2)}`}</strong>
        ${store.url ? `<a href="${escapeHtml(store.url)}" target="_blank" rel="noopener noreferrer" aria-label="Check current prices at ${escapeHtml(store.name)}">Shop store ↗</a>` : '<span class="budget-shop-note">Local store</span>'}
      </div>`;
    }).join('')}</div>`;
  }

  function deliveryComparison(recipe, servings) {
    const store = selectedStore();
    if (!store) return '';
    return `<div class="delivery-comparison" role="list">${recipesApi.DELIVERY_SERVICES.map((service) => {
      const calc = calcRecipeCost(recipe, servings, store, state.thrifty, service.id);
      const isSelected = service.id === state.deliveryServiceId;
      const url = service.buildUrl(store, recipe.name);
      return `<div class="store-comparison-row${isSelected ? ' selected' : ''}" role="listitem">
        <div>
          <button type="button" data-delivery-service="${escapeHtml(service.id)}" aria-pressed="${isSelected}">${escapeHtml(service.name)}</button>
          <span class="delivery-badge-sub">${escapeHtml(service.badge)}</span>
        </div>
        <strong>${calc === null ? 'Unavailable' : `≈ ${money(calc.totalWithDelivery, 2)}`}</strong>
        <a href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">Order / check ↗</a>
      </div>`;
    }).join('')}</div>`;
  }

  function syncPlanWithShoppingSet() {
    for (const id of state.shoppingRecipeIds) {
      if (!state.scheduledPlan.has(id)) {
        const recipe = state.recipes.find((r) => r.id === id);
        if (recipe) {
          state.scheduledPlan.set(id, {
            slotId: state.whenSlot || 'asap',
            servings: recipe.servings,
            thrifty: state.thrifty
          });
        }
      }
    }
    for (const id of [...state.scheduledPlan.keys()]) {
      if (!state.shoppingRecipeIds.has(id)) {
        state.scheduledPlan.delete(id);
      }
    }
  }

  function saveBudgetPreferences() {
    try {
      localStorage.setItem(budgetPreferencesKey, JSON.stringify({
        regionId: state.regionId,
        storeId: state.storeId,
        deliveryServiceId: state.deliveryServiceId,
        payCycle: state.payCycle,
        payPeriodBudget: state.payPeriodBudget,
        mealBudget: state.mealBudget,
        thrifty: state.thrifty,
        whenSlot: state.whenSlot
      }));
    } catch (error) {
      // Continues to work for this visit when storage is blocked.
    }
  }

  function saveShoppingList() {
    try {
      localStorage.setItem(shoppingListKey, JSON.stringify([...state.shoppingRecipeIds]));
      const planObj = {};
      for (const [id, entry] of state.scheduledPlan.entries()) {
        planObj[id] = entry;
      }
      localStorage.setItem(schedulePlanKey, JSON.stringify(planObj));
      localStorage.setItem(pantryOwnedKey, JSON.stringify([...state.pantryOwned]));
    } catch (error) {
      // Remains usable during this visit when storage is blocked.
    }
  }

  function computePayScheduleTotals() {
    syncPlanWithShoppingSet();
    const entries = [];
    let ingredientsTotal = 0;
    let standardTotal = 0;
    let totalCookEvents = 0;
    let totalServings = 0;

    for (const [id, plan] of state.scheduledPlan.entries()) {
      const recipe = state.recipes.find((r) => r.id === id);
      if (!recipe) continue;
      const occurrences = recipesApi.occurrencesInCycle(plan.slotId, state.payCycle);
      const useThrifty = Boolean(plan.thrifty || state.thrifty);
      const calc = calcRecipeCost(recipe, plan.servings, selectedStore(), useThrifty, state.deliveryServiceId);
      const singleCost = calc ? calc.ingredientsSubtotal : 0;
      const singleStandard = calc ? calc.standardSubtotal : 0;
      const cycleCost = singleCost * occurrences;
      const cycleStandard = singleStandard * occurrences;

      ingredientsTotal += cycleCost;
      standardTotal += cycleStandard;
      totalCookEvents += occurrences;
      totalServings += plan.servings * occurrences;

      entries.push({
        recipe,
        plan,
        slot: recipesApi.getScheduleSlot(plan.slotId),
        occurrences,
        useThrifty,
        calc,
        singleCost,
        cycleCost,
        cycleSaved: Math.max(0, cycleStandard - cycleCost)
      });
    }

    const delivery = selectedDelivery();
    const flashfoodSummary = recipesApi.computeFlashfoodCartSummary(
      state.flashfoodDeals,
      state.claimedFlashfoodIds,
      state.budget,
      state.regionId,
      state.storeId
    );
    const deliveryFee = entries.length > 0 ? delivery.fee : 0;
    const grandTotal = ingredientsTotal + flashfoodSummary.totalDealCost + deliveryFee;
    const activeBudgetCap = state.payCycle === 'single' ? state.mealBudget : state.payPeriodBudget;
    const remaining = activeBudgetCap - grandTotal;

    return {
      entries,
      ingredientsTotal,
      standardTotal,
      totalSaved: Math.max(0, standardTotal - ingredientsTotal) + flashfoodSummary.totalDealSavings,
      flashfoodSummary,
      delivery,
      deliveryFee,
      grandTotal,
      activeBudgetCap,
      remaining,
      totalCookEvents,
      totalServings
    };
  }

  function renderPayBudgetMeter() {
    if (!payBudgetMeter || !state.budget) return;
    const region = selectedRegion();
    const store = selectedStore();
    if (!region || !store) return;

    const totals = computePayScheduleTotals();
    const cycleLabel = state.payCycle === 'biweekly'
      ? 'Biweekly pay schedule (14 days)'
      : state.payCycle === 'weekly'
        ? 'Weekly pay schedule (7 days)'
        : 'Single meal target';

    const pct = Math.min(100, Math.round((totals.grandTotal / Math.max(1, totals.activeBudgetCap)) * 100));
    const isOver = totals.remaining < -0.01;

    payBudgetMeter.innerHTML = `
      <div class="meter-top">
        <div>
          <span class="eyebrow">${escapeHtml(cycleLabel)} · ${escapeHtml(store.name)} (${escapeHtml(totals.delivery.shortName)})</span>
          <h3>${isOver
            ? `Over budget by ${money(Math.abs(totals.remaining), 2)}`
            : `${money(totals.remaining, 2)} ${escapeHtml(region.currency)} left in your budget`}</h3>
          <p>${totals.entries.length === 0 && totals.flashfoodSummary.claimedDeals.length === 0
            ? `You have ${money(totals.activeBudgetCap)} available. Schedule recipes or claim Flashfood surplus deals below.`
            : `${totals.totalCookEvents} planned ${totals.totalCookEvents === 1 ? 'cook' : 'cooks'} (${totals.totalServings} total servings)${totals.flashfoodSummary.claimedDeals.length ? ` · ${totals.flashfoodSummary.claimedDeals.length} Flashfood ${totals.flashfoodSummary.claimedDeals.length === 1 ? 'box' : 'boxes'} (${money(totals.flashfoodSummary.totalDealCost, 2)})` : ''} · Recipe items ≈ ${money(totals.ingredientsTotal, 2)}${totals.deliveryFee > 0 ? ` + ${money(totals.deliveryFee, 2)} delivery fee` : ''}${totals.totalSaved > 0.05 ? ` · Saving ≈ ${money(totals.totalSaved, 2)} total` : ''}`}</p>
        </div>
        <div class="meter-numbers">
          <span class="meter-spent">≈ ${money(totals.grandTotal, 2)} <small>of ${money(totals.activeBudgetCap)} ${escapeHtml(region.currency)}</small></span>
          ${isOver ? `<button type="button" class="primary-button meter-autofit" data-autofit-plan>Auto-fit plan to budget</button>` : ''}
        </div>
      </div>
      <div class="meter-bar-track" role="progressbar" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100" aria-label="Budget used">
        <div class="meter-bar-fill${isOver ? ' over' : ''}" style="width:${pct}%"></div>
      </div>
    `;
  }

  function renderAccommodatedRecipes() {
    if (!accommodatedGrid || !state.budget || !state.recipes.length) return;
    const region = selectedRegion();
    const store = selectedStore();
    if (!region || !store) return;

    const effectiveMealCap = state.payCycle === 'single' ? state.mealBudget : state.mealBudget;
    const ranked = recipesApi.rankRecipesByBudget(state.recipes, {
      query: state.cravingQuery,
      filter: 'All',
      budgetData: state.budget,
      regionId: state.regionId,
      storeId: state.storeId,
      mealBudget: effectiveMealCap,
      thrifty: state.thrifty,
      deliveryServiceId: state.deliveryServiceId,
      pantryOwned: state.pantryOwned,
      flashfoodCovered: flashfoodCoveredSet()
    });

    const heading = $('#accommodatedHeading');
    if (heading) {
      const cravingText = state.cravingQuery.trim() ? ` for “${state.cravingQuery.trim()}”` : '';
      heading.textContent = `Recipes accommodated to ${money(effectiveMealCap)}/meal${cravingText}`;
    }

    const topItems = ranked.slice(0, 6);
    accommodatedGrid.innerHTML = topItems.map(({ recipe, matchesCraving, accommodation }) => {
      if (!accommodation) return '';
      const isScheduled = state.shoppingRecipeIds.has(recipe.id);
      const planEntry = state.scheduledPlan.get(recipe.id);
      const currentSlotId = planEntry?.slotId || state.whenSlot;
      const occurrences = recipesApi.occurrencesInCycle(currentSlotId, state.payCycle);
      const activeCost = accommodation.current.ingredientsSubtotal;
      const perServing = accommodation.current.costPerServing;

      const badgeClass = accommodation.status === 'fits'
        ? 'status-fits'
        : accommodation.status === 'stretch'
          ? 'status-stretch'
          : 'status-accommodated';

      const rec = accommodation.recommendation;
      const topSwaps = accommodation.swapTips.slice(0, 2);

      return `<article class="accommodated-card${isScheduled ? ' is-scheduled' : ''}">
        <div class="accommodated-card-top">
          <span class="accommodation-badge ${badgeClass}">${escapeHtml(accommodation.headline)}</span>
          ${!matchesCraving && state.cravingQuery.trim() ? '<span class="craving-fallback-note">Budget alternative</span>' : `<span class="category-label">${escapeHtml(recipe.category)} · ${recipe.timeMinutes}m</span>`}
        </div>
        <div class="accommodated-title-row">
          <div>
            <h4><button type="button" class="link-title-btn" data-open="${escapeHtml(recipe.id)}">${escapeHtml(recipe.name)}</button></h4>
            <p>${escapeHtml(recipe.description)}</p>
          </div>
          <div class="accommodated-price-box">
            <strong>≈ ${money(activeCost, 2)}</strong>
            <small>≈ ${money(perServing, 2)} / serving (${accommodation.current.servings} srv)</small>
            ${occurrences > 1 ? `<small class="cycle-mult">${occurrences}× in ${escapeHtml(state.payCycle)} = ≈ ${money(activeCost * occurrences, 2)}</small>` : ''}
          </div>
        </div>

        ${rec ? `<div class="accommodation-callout">
          <span>💡 <strong>How to fit ${money(effectiveMealCap)}:</strong> ${escapeHtml(rec.label)} → <strong>≈ ${money(rec.newCost, 2)}</strong> (save ${money(rec.saved, 2)})</span>
          <button type="button" class="callout-action-btn" data-accommodate-apply="${escapeHtml(recipe.id)}" data-accommodate-action="${escapeHtml(rec.action)}" data-accommodate-store="${escapeHtml(rec.storeId || '')}" data-accommodate-servings="${escapeHtml(rec.servings || recipe.servings)}">${escapeHtml(rec.label)}</button>
        </div>` : ''}

        ${topSwaps.length > 0 ? `<div class="thrifty-mini-list">
          <span>${state.thrifty ? '✓ Active thrifty swaps:' : 'Available thrifty swaps:'}</span>
          <ul>${topSwaps.map((tip) => `<li>${escapeHtml(tip.name)} → <strong>${escapeHtml(tip.displayName)}</strong> (save ${money(tip.saved, 2)})</li>`).join('')}</ul>
        </div>` : ''}

        <div class="accommodated-schedule-bar">
          <label class="card-when-label">
            <span>When:</span>
            <select data-card-when="${escapeHtml(recipe.id)}" aria-label="When to schedule ${escapeHtml(recipe.name)}">
              ${recipesApi.SCHEDULE_SLOTS.map((slot) => `<option value="${escapeHtml(slot.id)}"${slot.id === currentSlotId ? ' selected' : ''}>${escapeHtml(slot.shortLabel)}</option>`).join('')}
            </select>
          </label>
          <div class="accommodated-actions">
            <button type="button" class="secondary-button small-btn" data-open="${escapeHtml(recipe.id)}">Steps</button>
            <button type="button" class="primary-button small-btn" data-schedule-recipe="${escapeHtml(recipe.id)}" aria-pressed="${isScheduled}">
              ${isScheduled ? 'Scheduled ✓' : 'Schedule + Cart'}
            </button>
          </div>
        </div>
      </article>`;
    }).join('');
  }

  function renderBudgetControls() {
    if (!state.budget) return;
    const region = selectedRegion();
    if (!region) return;
    budgetRegion.innerHTML = ['Canada', 'United States'].map((country) => `<optgroup label="${country}">${state.budget.regions.filter((item) => item.country === country).map((item) => `<option value="${escapeHtml(item.id)}">${escapeHtml(item.name)}</option>`).join('')}</optgroup>`).join('');
    budgetRegion.value = region.id;
    budgetStore.innerHTML = region.stores.map((store) => `<option value="${escapeHtml(store.id)}">${escapeHtml(store.name)}</option>`).join('');
    state.storeId = selectedStore().id;
    budgetStore.value = state.storeId;

    if (budgetDelivery) {
      budgetDelivery.innerHTML = recipesApi.DELIVERY_SERVICES.map((service) => `<option value="${escapeHtml(service.id)}">${escapeHtml(service.name)} (${escapeHtml(service.badge)})</option>`).join('');
      budgetDelivery.value = state.deliveryServiceId;
    }

    budgetRecipe.innerHTML = state.recipes.map((recipe) => `<option value="${escapeHtml(recipe.id)}">${escapeHtml(recipe.name)}</option>`).join('');
    if (!state.recipes.some((recipe) => recipe.id === state.budgetRecipeId)) state.budgetRecipeId = dailyRecipe().id;
    budgetRecipe.value = state.budgetRecipeId;

    if ($('#currencyCodeLabel')) $('#currencyCodeLabel').textContent = region.currency;
    if ($('#mealCurrencyCode')) $('#mealCurrencyCode').textContent = region.currency;
    if (payPeriodInput && document.activeElement !== payPeriodInput) payPeriodInput.value = String(state.payPeriodBudget);
    if (mealBudgetInput && document.activeElement !== mealBudgetInput) mealBudgetInput.value = String(state.mealBudget);
    if (thriftyToggle) thriftyToggle.checked = state.thrifty;

    $$('[data-pay-cycle]').forEach((btn) => {
      const active = btn.dataset.payCycle === state.payCycle;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-pressed', String(active));
    });
    const payLabel = $('#payBudgetLabel');
    if (payLabel) {
      payLabel.textContent = state.payCycle === 'biweekly'
        ? 'Biweekly paycheck food budget (14 days)'
        : state.payCycle === 'weekly'
          ? 'Weekly paycheck food budget (7 days)'
          : 'Available money right now';
    }
    const mealCapField = $('#mealCapField');
    if (mealCapField) {
      mealCapField.hidden = state.payCycle === 'single';
    }

    $$('[data-when-slot]').forEach((btn) => {
      const active = btn.dataset.whenSlot === state.whenSlot;
      btn.classList.toggle('active', active);
      btn.setAttribute('aria-pressed', String(active));
    });

    $$('[data-meal-budget]').forEach((btn) => {
      btn.classList.toggle('active', Number(btn.dataset.mealBudget) === state.mealBudget);
    });
  }

  function renderBudget() {
    if (!state.budget) {
      budgetResult.textContent = 'Budget estimates are unavailable right now.';
      return;
    }
    const recipe = state.recipes.find((item) => item.id === state.budgetRecipeId) || dailyRecipe();
    const calc = calcRecipeCost(recipe);
    const region = selectedRegion();
    const store = selectedStore();
    const delivery = selectedDelivery();
    if (!calc) {
      budgetResult.innerHTML = '<p>We cannot estimate this recipe yet.</p>';
      return;
    }
    const cost = calc.ingredientsSubtotal;
    budgetResult.innerHTML = `
      <div class="budget-summary">
        <div>
          <span class="eyebrow">Detailed cost breakdown · ${escapeHtml(recipe.name)}</span>
          <p>Estimated ingredients for ${recipe.servings} servings at ${escapeHtml(store.name)} (${escapeHtml(delivery.shortName)})${state.thrifty ? ' with Thrifty Swaps applied' : ''}.</p>
          <div class="summary-inline-actions">
            <button class="text-action" type="button" data-shopping-toggle="${escapeHtml(recipe.id)}">${state.shoppingRecipeIds.has(recipe.id) ? 'Remove from' : 'Schedule & add to'} pay-period cart</button>
            <button class="text-action" type="button" data-open="${escapeHtml(recipe.id)}">Open full recipe →</button>
          </div>
        </div>
        <div class="budget-total">
          ≈ ${money(cost, 2)}
          <small>${escapeHtml(region.currency)} ingredients · ≈ ${money(cost / recipe.servings, 2)} / serving${calc.deliveryFee > 0 ? ` · +${money(calc.deliveryFee, 2)} delivery` : ''}</small>
        </div>
      </div>
      <div class="comparison-columns">
        <div>
          <h3>Compare stores in ${escapeHtml(region.name)}</h3>
          ${storeComparison(recipe, recipe.servings)}
        </div>
        <div>
          <h3>Compare pickup &amp; grocery delivery services</h3>
          ${deliveryComparison(recipe, recipe.servings)}
        </div>
      </div>
      <details class="ingredient-breakdown">
        <summary>See ingredient estimate &amp; pantry check-off (${calc.rows.length} items)</summary>
        <ul>${calc.rows.map((item) => `<li>
          <label class="pantry-check-label">
            <input type="checkbox" data-pantry-toggle="${escapeHtml(item.name)}" ${item.isOwned ? 'checked' : ''}>
            <span>${escapeHtml(fmt.format(item.amount))} ${escapeHtml(item.unit)} <strong>${escapeHtml(item.displayName)}</strong>${item.swapNote ? ` <em>(${escapeHtml(item.swapNote)})</em>` : ''}${item.isOwned ? ' · <b class="owned-tag">In pantry ($0)</b>' : ''}</span>
          </label>
          <strong>${item.isOwned ? '$0.00' : `≈ ${money(item.cost, 2)}`}</strong>
        </li>`).join('')}</ul>
      </details>`;
  }

  function renderShoppingList() {
    if (!shoppingList) return;
    const totals = computePayScheduleTotals();
    const region = selectedRegion();
    const store = selectedStore();
    const delivery = selectedDelivery();

    const claimedDeals = totals.flashfoodSummary.claimedDeals;
    if (!totals.entries.length && !claimedDeals.length) {
      shoppingList.innerHTML = `
        <div class="shopping-list-heading">
          <div>
            <p class="eyebrow">Pay-schedule meal plan &amp; in-app grocery cart</p>
            <h3 id="shoppingListHeading">Your scheduled meals &amp; shopping list</h3>
          </div>
          <span>Schedule a recipe above ("ASAP", "Tomorrow", "Weekly", "Biweekly") or claim a Flashfood box to build your cart.</span>
        </div>
        <p class="shopping-empty">No meals scheduled yet. Pick a recipe above to plan your ${escapeHtml(state.payCycle)} schedule and compare grocery delivery options.</p>`;
      return;
    }

    const combined = new Map();
    totals.entries.forEach(({ recipe, plan, occurrences, useThrifty }) => {
      const calc = calcRecipeCost(recipe, plan.servings, store, useThrifty, state.deliveryServiceId);
      calc?.rows.forEach((item) => {
        const key = `${item.name}\u001f${item.unit}`;
        const current = combined.get(key) || {
          name: item.name,
          displayName: item.displayName,
          unit: item.unit,
          amount: 0,
          cost: 0,
          isOwned: item.isOwned,
          isFlashfoodCovered: item.isFlashfoodCovered
        };
        current.displayName = item.displayName;
        current.isOwned = item.isOwned;
        current.isFlashfoodCovered = item.isFlashfoodCovered;
        current.amount += item.amount * occurrences;
        current.cost += item.cost * occurrences;
        combined.set(key, current);
      });
    });

    const queryItems = [...combined.values()].filter((i) => !i.isOwned && !i.isFlashfoodCovered).slice(0, 5).map((i) => i.displayName).join(', ');
    const checkoutUrl = delivery.buildUrl(store, queryItems);

    const deliveryOptionsHtml = recipesApi.DELIVERY_SERVICES.map((svc) => {
      const ratio = svc.itemMarkup / delivery.itemMarkup;
      const svcTotal = (totals.ingredientsTotal * ratio) + totals.flashfoodSummary.totalDealCost + (totals.entries.length > 0 ? svc.fee : 0);
      const active = svc.id === state.deliveryServiceId;
      return `<button type="button" class="cart-delivery-Option${active ? ' active' : ''}" data-delivery-service="${escapeHtml(svc.id)}" aria-pressed="${active}">
        <span>${escapeHtml(svc.shortName)}</span>
        <strong>≈ ${money(svcTotal, 2)}</strong>
        <small>${svc.fee > 0 && totals.entries.length > 0 ? `+${money(svc.fee, 2)} fee` : '$0 fee'}</small>
      </button>`;
    }).join('');

    const flashfoodCartHtml = claimedDeals.length ? `
      <div class="cart-flashfood-block" aria-label="Claimed Flashfood surplus deals">
        <div class="cart-flashfood-head">
          <strong>Flashfood surplus rescue (${claimedDeals.length} ${claimedDeals.length === 1 ? 'box' : 'boxes'})</strong>
          <span>Saving ${money(totals.flashfoodSummary.totalDealSavings, 2)} vs. retail · Same-day pickup</span>
        </div>
        <ul class="cart-flashfood-list">
          ${claimedDeals.map((deal) => `
            <li>
              <div>
                <strong>${escapeHtml(deal.title)}</strong>
                <small>${escapeHtml(deal.pickupWindow)} · ${escapeHtml(deal.storeName)} (${escapeHtml(deal.storeHint)})</small>
              </div>
              <div class="cart-flashfood-right">
                <strong>${money(deal.flashfoodPrice, 2)} <del>${money(deal.originalPrice, 2)}</del></strong>
                <button type="button" class="remove-plan-btn" data-flashfood-claim="${escapeHtml(deal.id)}" aria-label="Remove ${escapeHtml(deal.title)}">×</button>
              </div>
            </li>
          `).join('')}
        </ul>
      </div>` : '';

    shoppingList.innerHTML = `
      <div class="shopping-list-heading">
        <div>
          <p class="eyebrow">Pay-schedule meal plan &amp; in-app grocery cart</p>
          <h3 id="shoppingListHeading">Scheduled meals (${totals.totalCookEvents} cooks · ${totals.totalServings} servings)</h3>
        </div>
        <div class="shopping-list-total">
          ≈ ${money(totals.grandTotal, 2)}
          <small>${escapeHtml(region?.currency || 'CAD')} via ${escapeHtml(store?.name || '')} · ${escapeHtml(delivery.shortName)}${totals.remaining >= 0 ? ` · ${money(totals.remaining, 2)} budget left` : ` · ${money(Math.abs(totals.remaining), 2)} over budget`}</small>
        </div>
      </div>

      <div class="scheduled-meals-list" role="list" aria-label="Scheduled recipes in pay cycle">
        ${totals.entries.map(({ recipe, plan, slot, occurrences, useThrifty, singleCost, cycleCost }) => `
          <div class="scheduled-meal-row" role="listitem">
            <div class="scheduled-meal-info">
              <strong><button type="button" class="link-title-btn" data-open="${escapeHtml(recipe.id)}">${escapeHtml(recipe.name)}</button></strong>
              <span class="scheduled-meta">
                ${occurrences > 1 ? `${occurrences}× per ${escapeHtml(state.payCycle)} cycle (${money(singleCost, 2)} each)` : `1× (${escapeHtml(slot.shortLabel)})`}
                ${useThrifty ? ' · <b class="thrifty-tag">Thrifty Swaps</b>' : ''}
              </span>
            </div>
            <div class="scheduled-meal-controls">
              <select data-plan-slot="${escapeHtml(recipe.id)}" aria-label="Schedule timing for ${escapeHtml(recipe.name)}">
                ${recipesApi.SCHEDULE_SLOTS.map((s) => `<option value="${escapeHtml(s.id)}"${s.id === plan.slotId ? ' selected' : ''}>${escapeHtml(s.label)}</option>`).join('')}
              </select>
              <div class="plan-servings-ctrl" aria-label="Servings for ${escapeHtml(recipe.name)}">
                <button type="button" data-plan-servings="${escapeHtml(recipe.id)}" data-delta="-1" aria-label="Decrease servings">−</button>
                <span>${plan.servings} srv</span>
                <button type="button" data-plan-servings="${escapeHtml(recipe.id)}" data-delta="1" aria-label="Increase servings">+</button>
              </div>
              <button type="button" class="plan-thrifty-btn${useThrifty ? ' active' : ''}" data-plan-thrifty="${escapeHtml(recipe.id)}" aria-pressed="${useThrifty}">Thrifty</button>
              <strong class="scheduled-cost">≈ ${money(cycleCost, 2)}</strong>
              <button type="button" class="remove-plan-btn" data-shopping-remove="${escapeHtml(recipe.id)}" aria-label="Remove ${escapeHtml(recipe.name)}">×</button>
            </div>
          </div>
        `).join('')}
      </div>

      ${flashfoodCartHtml}

      <div class="cart-delivery-strip">
        <span class="strip-label">Switch fulfillment / grocery delivery service:</span>
        <div class="cart-delivery-grid" role="group" aria-label="Choose grocery delivery or pickup service">
          ${deliveryOptionsHtml}
        </div>
      </div>

      <div class="cart-ingredients-header">
        <h4>In-app shopping cart (${combined.size} combined ingredients)</h4>
        <span>Check off items already in your kitchen to subtract them from your checkout total:</span>
      </div>
      <ul class="shopping-ingredients">
        ${[...combined.values()].map((item) => `<li>
          <label class="pantry-check-label">
            <input type="checkbox" data-pantry-toggle="${escapeHtml(item.name)}" ${item.isOwned ? 'checked' : ''}>
            <span class="${(item.isOwned || item.isFlashfoodCovered) ? 'is-owned-line' : ''}">${escapeHtml(fmt.format(item.amount))} ${escapeHtml(item.unit)} <strong>${escapeHtml(item.displayName)}</strong>${item.isOwned ? ' <em>(In pantry · $0)</em>' : item.isFlashfoodCovered ? ' <em class="ff-covered-tag">(Flashfood rescue · $0 extra)</em>' : ''}</span>
          </label>
          <strong>${(item.isOwned || item.isFlashfoodCovered) ? '$0.00' : `≈ ${money(item.cost, 2)}`}</strong>
        </li>`).join('')}
      </ul>

      <div class="shopping-checkout-bar">
        <div class="checkout-summary-line">
          <span>Items: ≈ ${money(totals.ingredientsTotal, 2)}${totals.deliveryFee > 0 ? ` + Est. delivery fee: ${money(totals.deliveryFee, 2)}` : ' + Free pickup/in-store ($0)'} = <strong>≈ ${money(totals.grandTotal, 2)} ${escapeHtml(region?.currency || 'CAD')}</strong></span>
        </div>
        <div class="checkout-buttons">
          <a class="primary-button" href="${escapeHtml(checkoutUrl)}" target="_blank" rel="noopener noreferrer">
            Shop via ${escapeHtml(delivery.shortName)} (${escapeHtml(store?.name || 'Store')}) ↗
          </a>
          <button class="secondary-button" type="button" data-copy-cart>Copy plan &amp; grocery list</button>
          <button class="text-action" type="button" data-shopping-clear>Clear plan</button>
        </div>
      </div>`;
  }

  function scheduleOrToggleRecipe(id, explicitSlotId = null) {
    const recipe = state.recipes.find((item) => item.id === id);
    if (!recipe) return;
    if (state.shoppingRecipeIds.has(id) && !explicitSlotId) {
      state.shoppingRecipeIds.delete(id);
      state.scheduledPlan.delete(id);
      announce(`${recipe.name} removed from your pay-schedule plan.`);
    } else {
      state.shoppingRecipeIds.add(id);
      const slotId = explicitSlotId || state.scheduledPlan.get(id)?.slotId || state.whenSlot || 'asap';
      state.scheduledPlan.set(id, {
        slotId,
        servings: state.scheduledPlan.get(id)?.servings || recipe.servings,
        thrifty: state.scheduledPlan.get(id)?.thrifty ?? state.thrifty
      });
      const slot = recipesApi.getScheduleSlot(slotId);
      announce(`${recipe.name} scheduled (${slot.shortLabel}) and added to your in-app cart.`);
    }
    saveShoppingList();
    refreshBudgetViews();
  }

  function autoFitPlanToBudget() {
    const cheapest = cheapestRegionStore();
    if (cheapest) state.storeId = cheapest.id;
    state.thrifty = true;
    if (state.deliveryServiceId !== 'in-store' && state.deliveryServiceId !== 'curbside') {
      state.deliveryServiceId = 'curbside';
    }
    for (const [id, entry] of state.scheduledPlan.entries()) {
      entry.thrifty = true;
      state.scheduledPlan.set(id, entry);
    }
    saveShoppingList();
    refreshBudgetViews();
    announce(`Switched to ${cheapest?.name || 'lowest-cost store'}, enabled Thrifty Swaps, and set curbside pickup to maximize your budget.`);
  }

  function renderFlashfoodDeals() {
    if (!flashfoodGrid || !flashfoodSummary) return;
    const store = selectedStore();
    const enrichedDeals = recipesApi.getFlashfoodDealsForRegion(
      state.flashfoodDeals,
      state.budget,
      state.regionId,
      state.storeId
    );
    const summary = recipesApi.computeFlashfoodCartSummary(
      state.flashfoodDeals,
      state.claimedFlashfoodIds,
      state.budget,
      state.regionId,
      state.storeId
    );

    const filtered = enrichedDeals.filter((deal) => {
      if (state.flashfoodCategory === 'Claimed') return state.claimedFlashfoodIds.has(deal.id);
      if (state.flashfoodCategory !== 'All') return deal.category === state.flashfoodCategory;
      return true;
    });

    if (summary.claimedDeals.length > 0) {
      flashfoodSummary.innerHTML = `
        <div class="flashfood-summary-bar claimed">
          <div>
            <strong>${summary.claimedDeals.length} surplus ${summary.claimedDeals.length === 1 ? 'deal' : 'deals'} claimed for today's pickup at ${escapeHtml(store?.name || 'local store')}</strong>
            <span>Flashfood total: <b>${money(summary.totalDealCost, 2)}</b> (Retail value ${money(summary.totalRetailValue, 2)} · Saving <b>${money(summary.totalDealSavings, 2)}</b>)</span>
          </div>
          <a class="secondary-button" href="#shoppingList">View in cart ↓</a>
        </div>`;
    } else {
      const potentialSavings = enrichedDeals.reduce((sum, d) => sum + d.savingsAmount, 0);
      flashfoodSummary.innerHTML = `
        <div class="flashfood-summary-bar">
          <div>
            <strong>${enrichedDeals.length} surplus deals near ${escapeHtml(store?.name || 'you')} today</strong>
            <span>Up to ${money(potentialSavings, 2)} in combined markdowns across produce, meat, dairy, and pantry rescue boxes.</span>
          </div>
        </div>`;
    }

    if (!filtered.length) {
      flashfoodGrid.innerHTML = `<p class="shopping-empty">No ${state.flashfoodCategory === 'Claimed' ? 'claimed Flashfood deals yet. Claim a surplus box above to cut your grocery bill.' : 'deals match this category.'}</p>`;
      return;
    }

    flashfoodGrid.innerHTML = filtered.map((deal) => {
      const isClaimed = state.claimedFlashfoodIds.has(deal.id);
      const matchedRecipes = recipesApi.matchRecipesToFlashfoodDeal(deal, state.recipes);
      const matchPills = matchedRecipes.slice(0, 3).map((r) =>
        `<button type="button" class="ff-recipe-chip" data-open="${escapeHtml(r.id)}">${escapeHtml(r.name)}</button>`
      ).join('');

      return `
        <article class="flashfood-card${isClaimed ? ' is-claimed' : ''}">
          <div class="ff-card-top">
            <span class="ff-discount-badge">-${deal.discountPercent}% OFF</span>
            <span class="ff-qty-badge">${deal.quantityLeft} left · ${escapeHtml(deal.category)}</span>
          </div>
          <h4>${escapeHtml(deal.title)}</h4>
          <p class="ff-desc">${escapeHtml(deal.description)}</p>
          <div class="ff-meta">
            <span>🕒 ${escapeHtml(deal.pickupWindow)}</span>
            <span>📍 ${escapeHtml(deal.storeName)} · ${escapeHtml(deal.storeHint)}</span>
            <span>⏳ ${escapeHtml(deal.bestBefore)}</span>
          </div>
          ${matchedRecipes.length ? `<div class="ff-matches"><span class="ff-matches-label">Pairs with recipes:</span><div class="ff-match-chips">${matchPills}</div></div>` : ''}
          <div class="ff-price-row">
            <div class="ff-prices">
              <strong class="ff-sale-price">${money(deal.flashfoodPrice, 2)}</strong>
              <span class="ff-orig-price">${money(deal.originalPrice, 2)}</span>
              <small class="ff-save-tag">Save ${money(deal.savingsAmount, 2)}</small>
            </div>
            <div class="ff-actions">
              <button type="button" class="${isClaimed ? 'secondary-button' : 'primary-button'} ff-claim-btn" data-flashfood-claim="${escapeHtml(deal.id)}" aria-pressed="${isClaimed}">
                ${isClaimed ? '✓ Claimed in cart' : `Claim ${money(deal.flashfoodPrice, 2)}`}
              </button>
              ${matchedRecipes.length ? `<button type="button" class="text-action" data-flashfood-cook="${escapeHtml(deal.id)}">Cook with this →</button>` : ''}
            </div>
          </div>
        </article>`;
    }).join('');
  }

  function refreshBudgetViews() {
    renderBankSyncBanner();
    renderBridgePlanCard();
    renderBudgetControls();
    renderPayBudgetMeter();
    renderAccommodatedRecipes();
    renderFlashfoodDeals();
    renderBudget();
    renderShoppingList();
    if (state.recipes.length) {
      renderDaily();
      renderRecipes();
      if (dialog.open && state.activeRecipe) renderDetails();
    }
    saveBudgetPreferences();
  }

  function walletApiEndpoint() {
    if (window.location.hostname === 'beyondimagination.co.technology') {
      return '/beyond-id/api/wallet.php';
    }
    return 'https://beyondimagination.co.technology/beyond-id/api/wallet.php';
  }

  function walletLoginHref() {
    const ret = encodeURIComponent(window.location.href);
    if (window.location.hostname === 'beyondimagination.co.technology') {
      return `/beyond-id/auth/login.php?return=${ret}`;
    }
    return `https://beyondimagination.co.technology/beyond-id/auth/login.php?return=${ret}`;
  }

  function getBankSourceTotals() {
    let scotia = 0;
    let td = 0;
    let connectedCount = 0;
    for (const acct of state.walletSync.bankAccounts) {
      if (!acct.connected) continue;
      connectedCount += 1;
      const bal = Number(acct.available_balance) || 0;
      if (acct.institution === 'scotiabank') scotia += bal;
      else if (acct.institution === 'td') td += bal;
    }
    const combined = scotia + td;
    const sourceBalance = state.walletSync.sourceMode === 'scotiabank'
      ? scotia
      : state.walletSync.sourceMode === 'td'
        ? td
        : combined;
    return { scotia, td, combined, sourceBalance, connectedCount };
  }

  function applyBankAllocationIfEnabled(persistServer = false) {
    const { sourceBalance } = getBankSourceTotals();
    if (state.walletSync.autoSync && state.walletSync.sourceMode !== 'fixed' && sourceBalance > 0) {
      const computed = Math.max(20, Math.min(1500, Math.round(sourceBalance * (state.walletSync.allocationPercent / 100))));
      state.payPeriodBudget = computed;
      const divisor = state.payCycle === 'biweekly' ? 8 : (state.payCycle === 'weekly' ? 4 : 1);
      state.mealBudget = Math.max(6, Math.min(80, Math.round(computed / divisor)));
    }
    try {
      localStorage.setItem(localBanksKey, JSON.stringify({
        sourceMode: state.walletSync.sourceMode,
        allocationPercent: state.walletSync.allocationPercent,
        autoSync: state.walletSync.autoSync,
        bankAccounts: state.walletSync.bankAccounts
      }));
    } catch (e) {}

    if (persistServer && state.walletSync.authenticated) {
      fetch(walletApiEndpoint(), {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          action: 'save_grocery_budget',
          source_mode: state.walletSync.sourceMode,
          allocation_percent: state.walletSync.allocationPercent,
          auto_sync_from_banks: state.walletSync.autoSync,
          pay_cycle: state.payCycle,
          pay_period_budget: state.payPeriodBudget,
          meal_budget: state.mealBudget,
          currency: selectedRegion()?.currency || 'CAD'
        })
      }).catch(() => {});
    }
  }

  async function loadWalletBankSync() {
    try {
      const savedLocal = JSON.parse(localStorage.getItem(localBanksKey) || 'null');
      if (savedLocal && Array.isArray(savedLocal.bankAccounts)) {
        state.walletSync.bankAccounts = savedLocal.bankAccounts;
        if (savedLocal.sourceMode) state.walletSync.sourceMode = savedLocal.sourceMode;
        if (Number.isFinite(savedLocal.allocationPercent)) state.walletSync.allocationPercent = savedLocal.allocationPercent;
        if (typeof savedLocal.autoSync === 'boolean') state.walletSync.autoSync = savedLocal.autoSync;
      }
    } catch (e) {}

    try {
      const res = await fetch(walletApiEndpoint(), { credentials: 'include', cache: 'no-store' });
      if (res.ok) {
        const data = await res.json();
        if (data && data.ok && data.authenticated) {
          state.walletSync.authenticated = true;
          if (Array.isArray(data.bank_accounts) && data.bank_accounts.length) {
            state.walletSync.bankAccounts = data.bank_accounts;
          }
          if (data.grocery_budget) {
            const gb = data.grocery_budget;
            state.walletSync.sourceMode = gb.source_mode || 'combined';
            state.walletSync.allocationPercent = Number(gb.allocation_percent) || 15;
            state.walletSync.autoSync = Boolean(gb.auto_sync_from_banks);
            if (['biweekly', 'weekly', 'single'].includes(gb.pay_cycle)) state.payCycle = gb.pay_cycle;
            if (Number(gb.pay_period_budget) > 0) state.payPeriodBudget = Math.round(Number(gb.pay_period_budget));
            if (Number(gb.meal_budget) > 0) state.mealBudget = Math.round(Number(gb.meal_budget));
          }
          if (data.bridge_plan && typeof data.bridge_plan === 'object' && Array.isArray(data.bridge_plan.envelopes)) {
            state.bridgePlan = data.bridge_plan;
            try { localStorage.setItem(bridgePlanKey, JSON.stringify(state.bridgePlan)); } catch (e) {}
          }
        }
      }
    } catch (e) {
      // Offline or unauthenticated; local bank sync remains fully interactive
    } finally {
      state.walletSync.loaded = true;
      refreshBudgetViews();
    }
  }

  async function saveBankBalanceFromKitchen(institution, balanceValue, lastFourValue) {
    const cleanBal = Math.max(0, Number(balanceValue) || 0);
    const digits = String(lastFourValue || '').replace(/\D+/g, '').slice(-4);
    const nowLabel = new Date().toISOString().replace(/\.\d+Z$/, 'Z');

    state.walletSync.bankAccounts = state.walletSync.bankAccounts.map((acct) => {
      if (acct.institution !== institution) return acct;
      return {
        ...acct,
        available_balance: cleanBal,
        connected: true,
        masked_number: digits.length === 4 ? `•••• ${digits}` : acct.masked_number,
        last_synced_at: nowLabel
      };
    });
    state.walletSync.editingInst = null;
    applyBankAllocationIfEnabled(false);

    if (state.walletSync.authenticated) {
      state.walletSync.syncing = true;
      renderBankSyncBanner();
      try {
        const res = await fetch(walletApiEndpoint(), {
          method: 'POST',
          credentials: 'include',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'connect_bank',
            institution,
            available_balance: cleanBal,
            last_four: digits,
            currency: selectedRegion()?.currency || 'CAD'
          })
        });
        const data = await res.json();
        if (res.ok && data.ok) {
          if (Array.isArray(data.bank_accounts)) state.walletSync.bankAccounts = data.bank_accounts;
          if (data.grocery_budget) {
            state.payPeriodBudget = Math.round(Number(data.grocery_budget.pay_period_budget) || state.payPeriodBudget);
            state.mealBudget = Math.round(Number(data.grocery_budget.meal_budget) || state.mealBudget);
          }
        }
      } catch (e) {}
      state.walletSync.syncing = false;
    }

    refreshBudgetViews();
    announce(`${institution === 'td' ? 'TD Canada Trust' : 'Scotiabank'} balance synced and grocery budget updated.`);
  }

  async function syncAllBanksFromKitchen() {
    state.walletSync.syncing = true;
    renderBankSyncBanner();
    if (state.walletSync.authenticated) {
      try {
        const res = await fetch(walletApiEndpoint(), {
          method: 'POST',
          credentials: 'include',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'sync_banks' })
        });
        const data = await res.json();
        if (res.ok && data.ok && Array.isArray(data.bank_accounts)) {
          state.walletSync.bankAccounts = data.bank_accounts;
          if (data.grocery_budget && Number(data.grocery_budget.pay_period_budget) > 0) {
            state.payPeriodBudget = Math.round(Number(data.grocery_budget.pay_period_budget));
            state.mealBudget = Math.round(Number(data.grocery_budget.meal_budget) || state.mealBudget);
          }
        }
      } catch (e) {}
    } else {
      applyBankAllocationIfEnabled(false);
    }
    state.walletSync.syncing = false;
    refreshBudgetViews();
    announce('Scotiabank and TD balances synchronized with Beyond Kitchen.');
  }

  function autoBuildBudgetGroceries() {
    if (!state.recipes.length || !state.budget) return;
    applyBankAllocationIfEnabled(true);

    const cheapest = cheapestRegionStore();
    if (cheapest) state.storeId = cheapest.id;

    const targetCap = state.payCycle === 'single' ? state.mealBudget : state.payPeriodBudget;
    const delivery = selectedDelivery();
    const usableFoodCap = Math.max(8, targetCap - delivery.fee);

    const ranked = recipesApi.rankRecipesByBudget(state.recipes, {
      query: state.cravingQuery,
      filter: 'All',
      budgetData: state.budget,
      regionId: state.regionId,
      storeId: state.storeId,
      mealBudget: state.mealBudget,
      thrifty: true,
      deliveryServiceId: state.deliveryServiceId,
      pantryOwned: state.pantryOwned
    });

    state.shoppingRecipeIds.clear();
    state.scheduledPlan.clear();

    const slotSequence = state.payCycle === 'single'
      ? ['asap']
      : state.payCycle === 'weekly'
        ? ['asap', 'tomorrow', 'weekend', 'weekly']
        : ['weekly', 'biweekly', 'weekend', 'asap', 'tomorrow'];

    let runningSpend = 0;
    let slotIdx = 0;

    for (const item of ranked) {
      if (slotIdx >= slotSequence.length) break;
      const recipe = item.recipe;
      const slotId = slotSequence[slotIdx];
      const occ = recipesApi.occurrencesInCycle(slotId, state.payCycle);

      const stdCalc = calcRecipeCost(recipe, recipe.servings, selectedStore(), false, state.deliveryServiceId);
      const thriftyCalc = calcRecipeCost(recipe, recipe.servings, selectedStore(), true, state.deliveryServiceId);
      const stdCycle = (stdCalc ? stdCalc.ingredientsSubtotal : 0) * occ;
      const thriftyCycle = (thriftyCalc ? thriftyCalc.ingredientsSubtotal : 0) * occ;

      if (runningSpend + stdCycle <= usableFoodCap) {
        state.shoppingRecipeIds.add(recipe.id);
        state.scheduledPlan.set(recipe.id, { slotId, servings: recipe.servings, thrifty: false });
        runningSpend += stdCycle;
        slotIdx += 1;
      } else if (runningSpend + thriftyCycle <= usableFoodCap) {
        state.shoppingRecipeIds.add(recipe.id);
        state.scheduledPlan.set(recipe.id, { slotId, servings: recipe.servings, thrifty: true });
        state.thrifty = true;
        runningSpend += thriftyCycle;
        slotIdx += 1;
      }
    }

    if (state.shoppingRecipeIds.size === 0 && ranked[0]) {
      const cheapestRecipe = ranked[0].recipe;
      state.thrifty = true;
      state.shoppingRecipeIds.add(cheapestRecipe.id);
      state.scheduledPlan.set(cheapestRecipe.id, { slotId: 'asap', servings: cheapestRecipe.servings, thrifty: true });
    }

    saveShoppingList();
    refreshBudgetViews();
    const totals = computePayScheduleTotals();
    if (shoppingList) {
      shoppingList.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    announce(`Generated ${totals.totalCookEvents} budget cooks (≈ ${money(totals.grandTotal, 2)}) fitted to your connected Scotiabank & TD grocery budget.`);
  }

  function renderBankSyncBanner() {
    if (!bankSyncBanner) return;
    const { scotia, td, combined, sourceBalance, connectedCount } = getBankSourceTotals();
    const totals = state.budget ? computePayScheduleTotals() : { grandTotal: 0 };
    const remainingBankAfterCart = Math.max(0, sourceBalance - totals.grandTotal);
    const currency = selectedRegion()?.currency || 'CAD';

    bankSyncBanner.innerHTML = `
      <div class="bank-banner-top">
        <div>
          <span class="eyebrow">Connected Beyond Pay Wallet · Canadian Bank Sync</span>
          <h3>Scotiabank &amp; TD Balance → Budget Groceries</h3>
          <p>${state.walletSync.authenticated
            ? 'Synced live with your Beyond ID &amp; Beyond Pay Wallet. Update Scotiabank or TD below or generate a full grocery cart inside your bank budget.'
            : 'Sync your Scotiabank and TD balances below to auto-size your grocery budget—or connect Beyond ID to sync across Beyond Pay Wallet.'}</p>
        </div>
        <div class="bank-banner-actions">
          <button type="button" class="secondary-button" data-bank-sync-all>${state.walletSync.syncing ? 'Syncing…' : '↻ Sync Balances'}</button>
          ${state.walletSync.authenticated
            ? '<a class="secondary-button" href="https://beyondimagination.co.technology/beyond-id/dashboard/wallet.php#banks">Open Pay Wallet ↗</a>'
            : `<a class="secondary-button" href="${escapeHtml(walletLoginHref())}">Connect Beyond ID →</a>`}
        </div>
      </div>

      <div class="bank-cards-row">
        ${state.walletSync.bankAccounts.map((acct) => {
          const isTd = acct.institution === 'td';
          const isEditing = state.walletSync.editingInst === acct.institution;
          const bal = Number(acct.available_balance) || 0;
          return `<article class="kitchen-bank-card ${isTd ? 'td' : 'scotia'}">
            <header>
              <span>${escapeHtml(acct.institution_name)} · Inst #${escapeHtml(acct.institution_number || (isTd ? '004' : '002'))}</span>
              <span>${acct.connected ? `Synced · ${escapeHtml(acct.masked_number)}` : 'Ready to sync'}</span>
            </header>
            <div class="bank-acct-sub">${escapeHtml(acct.account_name)}</div>
            <div class="bank-bal-figure">${money(bal, 2)} ${escapeHtml(currency)}</div>
            ${isEditing ? `
              <div class="kitchen-bank-inline-form">
                <input type="number" min="0" step="0.01" inputmode="decimal" data-bank-bal-input="${escapeHtml(acct.institution)}" value="${acct.connected ? escapeHtml(bal) : ''}" placeholder="Balance (${escapeHtml(currency)})">
                <input type="text" maxlength="4" style="width:76px" data-bank-mask-input="${escapeHtml(acct.institution)}" placeholder="Last 4">
                <button type="button" class="kitchen-bank-btn" data-bank-save="${escapeHtml(acct.institution)}">Save &amp; Sync</button>
                <button type="button" class="kitchen-bank-btn ghost" data-bank-cancel>Cancel</button>
              </div>
            ` : `
              <div class="kitchen-bank-inline-form">
                <button type="button" class="kitchen-bank-btn" data-bank-edit="${escapeHtml(acct.institution)}">${acct.connected ? 'Update &amp; Sync Balance' : `Connect &amp; Sync ${isTd ? 'TD' : 'Scotiabank'}`}</button>
              </div>
            `}
          </article>`;
        }).join('')}
      </div>

      <div class="bank-budget-bridge-bar">
        <div class="bank-bridge-controls">
          <label>Use balance from:
            <select data-bank-source aria-label="Bank funding source for groceries">
              <option value="combined"${state.walletSync.sourceMode === 'combined' ? ' selected' : ''}>Scotiabank + TD (${money(combined, 2)})</option>
              <option value="scotiabank"${state.walletSync.sourceMode === 'scotiabank' ? ' selected' : ''}>Scotiabank Only (${money(scotia, 2)})</option>
              <option value="td"${state.walletSync.sourceMode === 'td' ? ' selected' : ''}>TD Canada Trust Only (${money(td, 2)})</option>
              <option value="fixed"${state.walletSync.sourceMode === 'fixed' ? ' selected' : ''}>Manual Budget Cap</option>
            </select>
          </label>
          ${state.walletSync.sourceMode !== 'fixed' ? `
            <span>Grocery share:</span>
            ${[10, 15, 20, 25].map((pct) => `<button type="button" class="bank-pct-chip${Number(state.walletSync.allocationPercent) === pct ? ' active' : ''}" data-bank-pct="${pct}">${pct}%</button>`).join('')}
          ` : ''}
          ${connectedCount > 0 ? `<span>· Bank left after cart: <strong>${money(remainingBankAfterCart, 2)} ${escapeHtml(currency)}</strong></span>` : ''}
        </div>
        <button type="button" class="primary-button" data-autobuild-groceries>
          ✦ Make Budget Groceries (${money(state.payCycle === 'single' ? state.mealBudget : state.payPeriodBudget, 0)}) →
        </button>
      </div>
    `;
  }

  const BRIDGE_PASS_CHECKLISTS = {
    'run-1': {
      title: 'Run 1 · Wed Dec 16 · Consolidated Superstore / Walmart (Uber Eats)',
      subtitle: 'Single checkout w/ Uber One ($0 delivery) + Grocery Promo (~$135.45–$145.45 net)',
      items: [
        { id: 'r1-sausage', label: 'MarcAngelo Italian Sausages (1 bag · 1.4 kg / 20 links)', est: '$14.00' },
        { id: 'r1-cereal-milk', label: 'Cinnamon Toast Crunch (1 Family Size box) + 4L Milk (1 jug)', est: '$13.00' },
        { id: 'r1-eggs-bacon', label: 'Large White Eggs (1 × 30-egg flat) + Sliced Bacon (2 packs)', est: '$24.00' },
        { id: 'r1-potatoes', label: 'Russet Potatoes (1 × 10 lb bag)', est: '$6.00' },
        { id: 'r1-oj', label: 'Orange Juice or Smoothie (1 large jug)', est: '$8.00' },
        { id: 'r1-chicken-rice', label: 'Chicken Fried Rice Kit (~1 kg chicken, 2 kg rice, 750g peas & carrots, soy sauce)', est: '$24.00' },
        { id: 'r1-nachos', label: 'Nachos First Half (1 large tortilla chips + 1 pack shredded cheese)', est: '$10.50' },
        { id: 'r1-oreos', label: 'Christie Oreo Cookies (1 Family Size pack)', est: '$5.50' },
        { id: 'r1-bread-pop', label: 'Value White Bread (2 loaves) + Microwave Popcorn (1 × 3-pack)', est: '$7.25' },
        { id: 'r1-cookware', label: 'Basic Cookware (1 nonstick frying pan + 1 saucepan/pot + spatula)', est: '$12.00' },
        { id: 'r1-toiletries', label: 'Household & Toiletries (soap, shampoo, toothpaste, brush, deodorant, TP)', est: '$10.00' }
      ]
    },
    'wine': {
      title: 'Wine Stop · Wed Dec 16 · BCLIQUOR Dunbar St (3453 Dunbar St, In-Person)',
      subtitle: 'Stop in-person on way home to avoid ~$20 private-store markup & delivery ID fee ($33.00)',
      items: [
        { id: 'w-manischewitz', label: '1 × Manischewitz Concord Kosher Wine (750 mL, SKU 5561)', est: '~$18.00' },
        { id: 'w-red', label: '1 × Value Red Wine (750 mL, e.g. Diabolica Red or table red)', est: '~$15.00' }
      ]
    },
    'run-2': {
      title: 'Run 2 · Sat Dec 26 · Mid-Point Restock (Uber Eats w/ Uber One)',
      subtitle: 'Funded in remaining cash pool (~$106.00–$126.20 delivered)',
      items: [
        { id: 'r2-sausage', label: '2nd bag MarcAngelo Italian Sausages (1.4 kg)', est: '$14.00' },
        { id: 'r2-eggs-bacon', label: '12-egg carton + 2 packs sliced bacon', est: '$14.00' },
        { id: 'r2-potatoes', label: '2nd 10 lb bag Russet Potatoes', est: '$6.00' },
        { id: 'r2-beef-pasta', label: '1.5 kg ground beef + 2 bags pasta + 2 jars pasta sauce', est: '$30.00' },
        { id: 'r2-salmon', label: '1 bag frozen Wild Pacific Salmon fillets (680g–900g)', est: '$13.00' },
        { id: 'r2-nacho', label: '2nd bag tortilla chips + 1 jar salsa', est: '$8.50' },
        { id: 'r2-bread-pop', label: 'Remaining 2 loaves white bread + 2nd box microwave popcorn', est: '$7.25' }
      ]
    }
  };

  function getBridgePlan() {
    if (!state.bridgePlan) {
      state.bridgePlan = JSON.parse(JSON.stringify(recipesApi.DEFAULT_BRIDGE_PLAN));
    }
    return state.bridgePlan;
  }

  function saveBridgePlan(persistServer = true) {
    const plan = getBridgePlan();
    try {
      localStorage.setItem(bridgePlanKey, JSON.stringify(plan));
    } catch (e) {}
    if (persistServer && state.walletSync.authenticated) {
      fetch(walletApiEndpoint(), {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'save_bridge_plan', ...plan })
      }).catch(() => {});
    }
  }

  function renderBridgePlanCard() {
    if (!bridgePlanCard) return;
    const plan = getBridgePlan();
    const summary = recipesApi.computeBridgePlanSummary(plan);
    const checkedSet = new Set(Array.isArray(plan.checked_items) ? plan.checked_items : []);
    const activeChecklist = BRIDGE_PASS_CHECKLISTS[state.bridgeActivePass] || BRIDGE_PASS_CHECKLISTS['run-1'];
    const authLabel = state.walletSync.authenticated
      ? 'Signed-In Beyond ID · Synced to Wallet'
      : 'Local Bridge Plan · Connect Beyond ID to sync';

    bridgePlanCard.innerHTML = `
      <div class="bridge-plan-header">
        <div>
          <span class="eyebrow">${escapeHtml(authLabel)}</span>
          <h3>${escapeHtml(plan.title || '$445.97 Bridge Budget (Dec 14 – Jan 6)')}</h3>
          <p>Track your running balance, Uber One credits ($0 delivery + 5% ride credit), travel caps, and two-pass grocery runs through ${escapeHtml(plan.next_loan_date || '2026-01-06')}.</p>
          ${Number.isFinite(Number(plan.td_balance)) ? `<p class="bridge-deposit-line"><strong>Liquid + Dec 16 Net:</strong> ${money(Number(plan.td_balance) || 0, 2)} TD + ${money(Number(plan.cash_on_hand) || 0, 2)} Cash + (${money(Number(plan.dec16_assistance) || 0, 2)} Assistance − ${money(Number(plan.dec16_deduction) || 0, 2)} Deduction − ${money(Number(plan.dec16_rent) || 0, 2)} Rent) = <strong>${money(summary.runningBalance, 2)}</strong></p>` : ''}
          ${Array.isArray(plan.on_hand_food) && plan.on_hand_food.length ? `<p class="bridge-onhand-line"><strong>On hand now (Dec 14–15):</strong> ${plan.on_hand_food.map(escapeHtml).join(' · ')}</p>` : ''}
        </div>
        <div class="bridge-buffer-pill${summary.isOver ? ' over' : ''}">
          <span>Jan 6 Cash Buffer</span>
          <strong>${summary.remainingBuffer >= 0 ? '+' : '-'}${money(Math.abs(summary.remainingBuffer), 2)} CAD</strong>
          <small>${summary.rolledOver > 0 ? `Includes +${money(summary.rolledOver, 2)} rolled over` : `Out of ${money(summary.runningBalance, 2)}`}</small>
        </div>
      </div>

      <div class="bridge-top-controls">
        <label>Running Balance (CAD)
          <input type="number" min="0" step="1" value="${escapeHtml(summary.runningBalance)}" data-bridge-field="running_balance">
        </label>
        <label>Uber One 5% Ride Credit
          <input type="number" min="0" step="0.05" value="${escapeHtml(plan.uber_ride_credit ?? 2.15)}" data-bridge-field="uber_ride_credit">
        </label>
        <label>Grocery Promo Discount
          <input type="number" min="0" step="1" value="${escapeHtml(plan.grocery_promo_discount ?? 35)}" data-bridge-field="grocery_promo_discount">
        </label>
        <label class="bridge-uber-toggle">
          <input type="checkbox" data-bridge-uber-one ${plan.uber_one_active ? 'checked' : ''}>
          <span><strong>Uber One Active</strong><small>$0 grocery delivery + 5% ride credits</small></span>
        </label>
      </div>

      <div class="bridge-envelopes-grid">
        ${summary.rows.map((env) => `
          <div class="bridge-env-row">
            <div class="bridge-env-info">
              <strong>${escapeHtml(env.label)}</strong>
              <small>${escapeHtml(env.note || '')}</small>
            </div>
            <div class="bridge-env-inputs">
              <label>Cap $
                <input type="number" min="0" step="0.25" value="${escapeHtml(env.cap)}" data-bridge-env-cap="${escapeHtml(env.id)}">
              </label>
              <label>Actual $
                <input type="number" min="0" step="0.25" value="${env.hasActual ? escapeHtml(env.actual) : ''}" placeholder="—" data-bridge-env-actual="${escapeHtml(env.id)}">
              </label>
              <span class="bridge-env-delta${env.delta > 0 ? ' positive' : env.delta < 0 ? ' negative' : ''}">
                ${env.hasActual ? (env.delta >= 0 ? `+${money(env.delta, 2)} saved` : `${money(env.delta, 2)} over`) : `Cap ${money(env.cap, 2)}`}
              </span>
            </div>
          </div>
        `).join('')}
      </div>

      <div class="bridge-pass-section">
        <div class="bridge-pass-tabs" role="tablist" aria-label="Bridge grocery and wine passes">
          <button type="button" class="filter-chip${state.bridgeActivePass === 'run-1' ? ' active' : ''}" data-bridge-pass="run-1">Run 1 · Dec 16 Superstore/Walmart</button>
          <button type="button" class="filter-chip${state.bridgeActivePass === 'wine' ? ' active' : ''}" data-bridge-pass="wine">Wine Stop · BCLIQUOR Dunbar</button>
          <button type="button" class="filter-chip${state.bridgeActivePass === 'run-2' ? ' active' : ''}" data-bridge-pass="run-2">Run 2 · Dec 26 Restock</button>
        </div>
        <div class="bridge-pass-panel">
          <div class="bridge-pass-head">
            <div>
              <strong>${escapeHtml(activeChecklist.title)}</strong>
              <small>${escapeHtml(activeChecklist.subtitle)}</small>
            </div>
          </div>
          <ul class="bridge-checklist">
            ${activeChecklist.items.map((item) => {
              const checked = checkedSet.has(item.id);
              return `<li>
                <label>
                  <input type="checkbox" data-bridge-check="${escapeHtml(item.id)}" ${checked ? 'checked' : ''}>
                  <span class="${checked ? 'is-owned-line' : ''}">${escapeHtml(item.label)}</span>
                </label>
                <strong>${escapeHtml(item.est)}</strong>
              </li>`;
            }).join('')}
          </ul>
        </div>
      </div>

      <div class="bridge-plan-actions">
        <button type="button" class="primary-button" data-bridge-apply-planner>Apply Run 1 ($140) + Uber One to Recipe Planner</button>
        <button type="button" class="secondary-button" data-bridge-reset>Reset to $420 Plan</button>
      </div>
    `;
  }

  function announce(message) {
    status.textContent = message;
  }

  function readFavorites() {
    try {
      const stored = JSON.parse(localStorage.getItem(favoritesKey) || '[]');
      const recipeIds = new Set(state.recipes.map((recipe) => recipe.id));
      state.favorites = new Set(Array.isArray(stored) ? stored.filter((id) => typeof id === 'string' && recipeIds.has(id)) : []);
    } catch (error) {
      state.favorites = new Set();
      announce('Saved recipes could not be read from this browser. You can still save recipes during this visit.');
    }
  }

  function saveFavorites() {
    try {
      localStorage.setItem(favoritesKey, JSON.stringify([...state.favorites]));
    } catch (error) {
      announce('Your saved recipes could not be stored by this browser. They will remain available until you leave this page.');
    }
    updateSavedCount();
    renderRecipes();
  }

  function updateSavedCount() {
    $('#savedCount').textContent = String(state.favorites.size);
    $('#favoritesToggle').setAttribute('aria-pressed', String(state.favoritesOnly));
  }

  function showCarouselSlide(index) {
    if (!carouselSlides.length) return;
    const nextIndex = Math.min(carouselSlides.length - 1, Math.max(0, index));
    const slideOffset = carouselSlides[nextIndex].getBoundingClientRect().left - carouselTrack.getBoundingClientRect().left;
    carouselTrack.scrollTo({
      left: carouselTrack.scrollLeft + slideOffset,
      behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
    });
    updateCarouselControls(nextIndex);
  }

  function updateCarouselControls(index = Math.round(carouselTrack.scrollLeft / carouselTrack.clientWidth)) {
    if (!carouselSlides.length) return;
    const activeIndex = Math.min(carouselSlides.length - 1, Math.max(0, index));
    carouselDots.forEach((dot, dotIndex) => dot.setAttribute('aria-current', String(dotIndex === activeIndex)));
    $('#carouselCount').textContent = `${activeIndex + 1} / ${carouselSlides.length}`;
    const download = $('#carouselDownload');
    download.hidden = !carouselImages[activeIndex];
    if (carouselImages[activeIndex]) {
      download.href = carouselImages[activeIndex];
      download.download = `beyond-kitchen-slide-${String(activeIndex + 1).padStart(2, '0')}.jpg`;
      download.textContent = `Download slide ${activeIndex + 1}`;
    }
  }

  $('#carouselPrevious').addEventListener('click', () => showCarouselSlide(Math.round(carouselTrack.scrollLeft / carouselTrack.clientWidth) - 1));
  $('#carouselNext').addEventListener('click', () => showCarouselSlide(Math.round(carouselTrack.scrollLeft / carouselTrack.clientWidth) + 1));
  $('#carouselDots').addEventListener('click', (event) => {
    const dot = event.target.closest('[data-carousel-to]');
    if (dot) showCarouselSlide(Number(dot.dataset.carouselTo));
  });
  $('#carouselCaption').addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(carouselCaption);
      announce('Post caption copied.');
    } catch (error) {
      window.prompt('Copy the post caption:', carouselCaption);
    }
  });
  carouselTrack.addEventListener('scroll', () => window.requestAnimationFrame(() => updateCarouselControls()), { passive: true });

  function dailyRecipe() {
    const now = new Date();
    const localDate = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    return recipesApi.featuredRecipe(state.recipes, localDate);
  }

  function localDate() {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  }

  function carouselContent(recipe) {
    const ingredients = recipe.ingredients.map((item) => `${fmt.format(item.amount)} ${item.unit} ${item.name}`.replace(/\s+/g, ' ').trim()).join('\n');
    return [
      { label: "Today's recipe", title: recipe.name, body: recipe.description },
      { label: "What you'll need", title: 'The ingredients', body: ingredients },
      { label: "Let's make it · 1", title: 'Get started', body: recipe.steps[0] },
      { label: "Let's make it · 2", title: 'Bring it together', body: recipe.steps.slice(1).join('\n\n') },
      { label: 'Make it your own', title: 'Ready to enjoy', body: 'Save this recipe for later. Find the full method on Beyond Kitchen.' }
    ];
  }

  function renderCarousel(recipe, manifest = null) {
    const slides = carouselContent(recipe);
    const generated = manifest && manifest.date === localDate() && manifest.recipeId === recipe.id
      && Array.isArray(manifest.images) && manifest.images.length === slides.length;
    carouselImages = generated ? manifest.images.map((path) => `./${path}`) : [];
    carouselCaption = generated && typeof manifest.caption === 'string' ? manifest.caption : '';
    $('#carouselCaption').hidden = !carouselCaption;
    $('#carouselHeading').textContent = recipe.name;
    $('#carouselDescription').textContent = `Five slides with ingredients and steps for ${recipe.name}. Swipe through, then make it your own.`;
    $('#carouselRecipeButton').hidden = false;
    $('#carouselRecipeButton').dataset.open = recipe.id;
    $('#recipeCarousel').setAttribute('aria-label', `${recipe.name} recipe carousel`);
    carouselTrack.innerHTML = slides.map((slide, index) => `<figure class="carousel-slide" data-carousel-slide role="group" aria-roledescription="slide" aria-label="${index + 1} of ${slides.length}">${generated
      ? `<img src="${escapeHtml(carouselImages[index])}" alt="${escapeHtml(`${slide.label}. ${slide.title}. ${slide.body}`)}" width="1080" height="1350" ${index === 0 ? 'fetchpriority="high"' : 'loading="lazy"'}>`
      : `<div class="carousel-slide-content" style="--carousel-photo:url('${escapeHtml(imageUrl(recipe))}')"><span class="eyebrow">${escapeHtml(slide.label)}</span><h3>${escapeHtml(slide.title)}</h3><p>${escapeHtml(slide.body)}</p><small>Beyond Kitchen · ${index + 1} / 5</small></div>`}</figure>`).join('');
    $('#carouselDots').innerHTML = slides.map((_, index) => `<button type="button" data-carousel-to="${index}" aria-label="Show slide ${index + 1}" aria-current="${index === 0}"></button>`).join('');
    carouselSlides = $$('[data-carousel-slide]', carouselTrack);
    carouselDots = $$('#carouselDots [data-carousel-to]');
    carouselTrack.scrollLeft = 0;
    updateCarouselControls(0);
  }

  async function loadCarousel(recipe) {
    renderCarousel(recipe);
    try {
      const response = await fetch('./assets/images/daily/latest.json', { cache: 'no-store' });
      if (!response.ok) return;
      const manifest = await response.json();
      if (manifest.date === localDate() && manifest.recipeId === recipe.id) renderCarousel(recipe, manifest);
    } catch (error) {
      // The recipe cards remain usable before the first cron render or while offline.
    }
  }

  function renderDinnerIdeas(data) {
    const recipe = state.recipes.find((item) => item.id === data.cook.recipeId);
    const pickupUrl = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${data.pickup.dish} pickup near me`)}`;
    const deliveryUrl = `https://www.google.com/search?q=${encodeURIComponent(`${data.delivery.dish} delivery near me`)}`;
    dinnerResults.innerHTML = `
      <article class="dinner-result-card"><span class="eyebrow">Cook</span><h3>${escapeHtml(data.cook.name)}</h3><p>${escapeHtml(data.cook.why)}${recipe ? ` · ${recipe.timeMinutes} min` : ''}</p>${recipe
        ? `<button class="dinner-result-action" type="button" data-open="${escapeHtml(recipe.id)}">Open recipe →</button>`
        : '<a class="dinner-result-action" href="#recipes">Browse recipes →</a>'}</article>
      <article class="dinner-result-card"><span class="eyebrow">Pick up</span><h3>${escapeHtml(data.pickup.dish)}</h3><p>${escapeHtml(data.pickup.why)}</p><a class="dinner-result-action" href="${escapeHtml(pickupUrl)}" target="_blank" rel="noopener noreferrer">Search nearby pickup →</a></article>
      <article class="dinner-result-card"><span class="eyebrow">Deliver</span><h3>${escapeHtml(data.delivery.dish)}</h3><p>${escapeHtml(data.delivery.why)}</p><a class="dinner-result-action" href="${escapeHtml(deliveryUrl)}" target="_blank" rel="noopener noreferrer">Search delivery →</a></article>`;
    dinnerResults.hidden = false;
    announce('Three dinner ideas are ready.');
  }

  function renderDinnerUnavailable(message) {
    const recipe = state.recipes.length ? dailyRecipe() : null;
    dinnerResults.innerHTML = `<p class="dinner-message">${escapeHtml(message)}</p>${recipe
      ? `<article class="dinner-result-card"><span class="eyebrow">A recipe for now</span><h3>${escapeHtml(recipe.name)}</h3><p>${escapeHtml(recipe.description)}</p><button class="dinner-result-action" type="button" data-open="${escapeHtml(recipe.id)}">Open recipe →</button></article>`
      : ''}`;
    dinnerResults.hidden = false;
    announce(message);
  }

  $$('.dinner-hints [data-dinner-hint]').forEach((chip) => chip.addEventListener('click', () => {
    const hint = chip.dataset.dinnerHint;
    const separator = dinnerPrompt.value.trim() ? ', ' : '';
    dinnerPrompt.value = (dinnerPrompt.value.trim() + separator + hint).slice(0, 400);
    dinnerPrompt.focus();
  }));
  $('#dinnerForm').addEventListener('submit', async (event) => {
    event.preventDefault();
    const submit = $('#dinnerSubmit');
    const prompt = dinnerPrompt.value.trim() || 'Surprise me with a good dinner tonight.';
    submit.disabled = true;
    submit.textContent = 'Finding ideas…';
    dinnerResults.hidden = false;
    dinnerResults.innerHTML = '<p class="dinner-message">Putting a few dinner ideas together…</p>';
    try {
      const response = await fetch('./api/dinner.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ prompt })
      });
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.error || 'AI dinner ideas are unavailable right now.');
      renderDinnerIdeas(data);
    } catch (error) {
      renderDinnerUnavailable(error.message || 'AI dinner ideas are unavailable right now.');
    } finally {
      submit.disabled = false;
      submit.innerHTML = 'Find dinner ideas <span aria-hidden="true">→</span>';
    }
  });

  function recipeMeta(recipe, servings = recipe.servings) {
    return `<div class="recipe-meta">
      <span><b aria-hidden="true">◷</b> ${recipe.timeMinutes} min</span>
      <span><b aria-hidden="true">✳</b> ${escapeHtml(recipe.difficulty)}</span>
      <span><b aria-hidden="true">♧</b> ${servings} servings</span>
    </div>`;
  }

  function favoriteButton(recipe, className = 'favorite-button') {
    const isSaved = state.favorites.has(recipe.id);
    return `<button class="${className}" type="button" data-favorite="${escapeHtml(recipe.id)}" aria-label="${isSaved ? 'Remove' : 'Save'} ${escapeHtml(recipe.name)} ${isSaved ? 'from' : 'to'} saved recipes" aria-pressed="${isSaved}">${isSaved ? '♥' : '♡'}</button>`;
  }

  function imageUrl(recipe) {
    return new URL(recipe.image, document.baseURI).href;
  }

  function imageStyle(recipe) {
    return `background-image:linear-gradient(135deg,#71836b44,#d4c69833),url('${escapeHtml(imageUrl(recipe))}')`;
  }

  function renderDaily() {
    const recipe = dailyRecipe();
    daily.innerHTML = `
      <div class="daily-copy">
        <span class="daily-kicker"><span aria-hidden="true">✳</span> ${escapeHtml(recipe.category)} · today's pick</span>
        <h3>${escapeHtml(recipe.name)}</h3>
        <p>${escapeHtml(recipe.description)}</p>
        ${recipeMeta(recipe)}
        ${budgetLine(recipe)}
        <div class="daily-actions">
          <button class="primary-button" type="button" data-open="${escapeHtml(recipe.id)}">Get cooking <span aria-hidden="true">→</span></button>
          <button class="secondary-button" type="button" data-shopping-toggle="${escapeHtml(recipe.id)}">${state.shoppingRecipeIds.has(recipe.id) ? 'Scheduled ✓' : 'Schedule meal +'}</button>
          ${favoriteButton(recipe)}
        </div>
      </div>
      <div class="daily-photo" role="img" aria-label="${escapeHtml(recipe.imageAlt)}" style="${imageStyle(recipe)}">
        <span class="daily-photo-label">A little inspiration for today</span>
      </div>`;
  }

  function renderRecipes() {
    const query = search.value.trim().toLowerCase();
    const recipes = recipesApi.filterRecipes(state.recipes, {
      query,
      filter: state.filter,
      favoritesOnly: state.favoritesOnly,
      favorites: state.favorites
    });

    grid.innerHTML = recipes.map((recipe) => `
      <article class="recipe-card">
        <div class="recipe-photo" style="${imageStyle(recipe)}">
          <button class="photo-open" type="button" data-open="${escapeHtml(recipe.id)}" aria-label="View ${escapeHtml(recipe.name)} recipe"></button>
          ${favoriteButton(recipe)}
        </div>
        <div class="recipe-card-copy">
          <span class="category-label">${escapeHtml(recipe.category)}</span>
          <h3>${escapeHtml(recipe.name)}</h3>
          <p>${escapeHtml(recipe.description)}</p>
          ${budgetLine(recipe)}
          <button class="card-list-button" type="button" data-shopping-toggle="${escapeHtml(recipe.id)}" aria-pressed="${state.shoppingRecipeIds.has(recipe.id)}">${state.shoppingRecipeIds.has(recipe.id) ? `Scheduled (${recipesApi.getScheduleSlot(state.scheduledPlan.get(recipe.id)?.slotId || state.whenSlot).shortLabel}) ✓` : `Schedule (${recipesApi.getScheduleSlot(state.whenSlot).shortLabel}) +`}</button>
          <div class="card-footer"><span>◷ ${recipe.timeMinutes} min · ${escapeHtml(recipe.difficulty)}</span><span>${escapeHtml(recipe.tags[0])}</span></div>
        </div>
      </article>`).join('');

    $('#recipeCount').textContent = `${recipes.length} ${recipes.length === 1 ? 'recipe' : 'recipes'}`;
    $('#emptyState').hidden = recipes.length > 0;
    updateSavedCount();
  }

  function amountLabel(amount, servings) {
    const scaled = recipesApi.scaledAmount(amount, servings, state.activeRecipe.servings);
    return fmt.format(scaled);
  }

  function renderDetails() {
    const recipe = state.activeRecipe;
    const calc = calcRecipeCost(recipe, state.servings);
    const isScheduled = state.shoppingRecipeIds.has(recipe.id);
    const currentSlotId = state.scheduledPlan.get(recipe.id)?.slotId || state.whenSlot;

    details.innerHTML = `
      <div class="detail-photo" role="img" aria-label="${escapeHtml(recipe.imageAlt)}" style="${imageStyle(recipe)}">
        <h2 id="dialogTitle">${escapeHtml(recipe.name)}</h2>
      </div>
      <div class="detail-body">
        <div class="detail-summary">
          <p>${escapeHtml(recipe.description)}</p>
          ${favoriteButton(recipe, 'favorite-button detail-favorite')}
        </div>
        ${recipeMeta(recipe, state.servings)}
        ${state.budget && calc !== null ? `<section class="detail-budget" aria-label="Estimated recipe budget">
          <div>
            <span class="eyebrow">Cooking budget &amp; pay schedule</span>
            <strong>≈ ${money(calc.ingredientsSubtotal, 2)} <small>${escapeHtml(selectedRegion().currency)} for ${state.servings} servings (${money(calc.costPerServing, 2)}/srv)</small></strong>
          </div>
          <p>Estimated in ${escapeHtml(selectedRegion().name)} via ${escapeHtml(selectedStore().name)} (${escapeHtml(selectedDelivery().shortName)}).</p>
          <div class="detail-schedule-row">
            <label>Plan for:
              <select data-detail-when="${escapeHtml(recipe.id)}">
                ${recipesApi.SCHEDULE_SLOTS.map((slot) => `<option value="${escapeHtml(slot.id)}"${slot.id === currentSlotId ? ' selected' : ''}>${escapeHtml(slot.label)}</option>`).join('')}
              </select>
            </label>
            <button type="button" class="primary-button small-btn" data-shopping-toggle="${escapeHtml(recipe.id)}">${isScheduled ? 'Remove from schedule' : 'Schedule & add to cart'}</button>
          </div>
          ${storeComparison(recipe, state.servings)}
        </section>` : ''}
        <div class="detail-columns">
          <section aria-labelledby="ingredientsHeading">
            <h3 id="ingredientsHeading">What you'll need</h3>
            <div class="servings-control" aria-label="Adjust servings">
              <span>Servings</span>
              <button type="button" data-servings="-1" aria-label="Fewer servings">−</button>
              <strong>${state.servings}</strong>
              <button type="button" data-servings="1" aria-label="More servings">+</button>
            </div>
            <ul class="ingredient-list">${recipe.ingredients.map((item) => {
              const swap = state.thrifty ? recipesApi.THRIFTY_SWAPS[item.name] : null;
              return `<li><span>${escapeHtml(swap ? swap.swapName : item.name)}${swap ? ` <em>(Thrifty swap for ${escapeHtml(item.name)})</em>` : ''}</span><span>${amountLabel(item.amount, state.servings)} ${escapeHtml(item.unit)}</span></li>`;
            }).join('')}
            </ul>
          </section>
          <section aria-labelledby="stepsHeading">
            <h3 id="stepsHeading">Let's make it</h3>
            <ol class="step-list">${recipe.steps.map((step) => `<li>${escapeHtml(step)}</li>`).join('')}</ol>
          </section>
        </div>
      </div>`;
  }

  function openRecipe(id) {
    const recipe = state.recipes.find((item) => item.id === id);
    if (!recipe) return;
    state.activeRecipe = recipe;
    state.servings = state.scheduledPlan.get(id)?.servings || recipe.servings;
    renderDetails();
    dialog.showModal();
  }

  function toggleFavorite(id) {
    const recipe = state.recipes.find((item) => item.id === id);
    if (!recipe) return;
    if (state.favorites.has(id)) {
      state.favorites.delete(id);
      announce(`${recipe.name} removed from saved recipes.`);
    } else {
      state.favorites.add(id);
      announce(`${recipe.name} added to saved recipes.`);
    }
    saveFavorites();
    renderDaily();
    if (dialog.open && state.activeRecipe) renderDetails();
  }

  async function copyPlanAndGroceryList() {
    const totals = computePayScheduleTotals();
    if (!totals.entries.length) return;
    const region = selectedRegion();
    const store = selectedStore();
    const lines = [
      `Beyond Kitchen · ${state.payCycle.toUpperCase()} Meal & Budget Plan`,
      `Store: ${store?.name || ''} (${region?.name || ''}) · Fulfillment: ${totals.delivery.name}`,
      `Budget: ${money(totals.grandTotal, 2)} of ${money(totals.activeBudgetCap, 2)} ${region?.currency || 'CAD'} (${money(totals.remaining, 2)} remaining)`,
      '',
      'Scheduled Meals:'
    ];
    totals.entries.forEach(({ recipe, slot, occurrences, plan, cycleCost }) => {
      lines.push(`- ${recipe.name} · ${slot.label} (${occurrences}×, ${plan.servings} servings) ≈ ${money(cycleCost, 2)}`);
    });
    lines.push('', 'Shopping Cart:');
    $$('#shoppingList .shopping-ingredients li').forEach((li) => {
      lines.push(`- ${li.textContent.replace(/\s+/g, ' ').trim()}`);
    });
    const text = lines.join('\n');
    try {
      await navigator.clipboard.writeText(text);
      announce('Meal schedule and grocery list copied to clipboard.');
    } catch (error) {
      window.prompt('Copy your meal schedule and shopping list:', text);
    }
  }

  document.addEventListener('click', (event) => {
    const target = event.target.closest(
      '[data-open], [data-favorite], [data-filter], [data-servings], [data-budget-store], [data-delivery-service], ' +
      '[data-shopping-toggle], [data-shopping-remove], [data-shopping-clear], [data-pay-cycle], [data-meal-budget], ' +
      '[data-craving], [data-when-slot], [data-schedule-recipe], [data-accommodate-apply], [data-autofit-plan], ' +
      '[data-plan-servings], [data-plan-thrifty], [data-copy-cart], [data-bank-edit], [data-bank-cancel], [data-bank-save], ' +
      '[data-bank-sync-all], [data-bank-pct], [data-autobuild-groceries], #autoCheapestStoreBtn, #favoritesToggle, #dialogClose'
    );
    if (!target) return;

    if (target.matches('[data-bank-edit]')) {
      state.walletSync.editingInst = target.dataset.bankEdit;
      renderBankSyncBanner();
      const inputEl = $(`[data-bank-bal-input="${target.dataset.bankEdit}"]`);
      if (inputEl) inputEl.focus();
      return;
    }
    if (target.matches('[data-bank-cancel]')) {
      state.walletSync.editingInst = null;
      renderBankSyncBanner();
      return;
    }
    if (target.matches('[data-bank-save]')) {
      const inst = target.dataset.bankSave;
      const balInput = $(`[data-bank-bal-input="${inst}"]`);
      const maskInput = $(`[data-bank-mask-input="${inst}"]`);
      saveBankBalanceFromKitchen(inst, balInput ? balInput.value : 0, maskInput ? maskInput.value : '');
      return;
    }
    if (target.matches('[data-bank-sync-all]')) {
      syncAllBanksFromKitchen();
      return;
    }
    if (target.matches('[data-bank-pct]')) {
      state.walletSync.allocationPercent = Number(target.dataset.bankPct) || 15;
      state.walletSync.autoSync = true;
      applyBankAllocationIfEnabled(true);
      refreshBudgetViews();
      announce(`Grocery allocation set to ${state.walletSync.allocationPercent}% of synced bank balance.`);
      return;
    }
    if (target.matches('[data-autobuild-groceries]')) {
      autoBuildBudgetGroceries();
      return;
    }

    if (target.matches('[data-open]')) openRecipe(target.dataset.open);
    if (target.matches('[data-favorite]')) {
      event.preventDefault();
      event.stopPropagation();
      toggleFavorite(target.dataset.favorite);
    }
    if (target.matches('[data-filter]')) {
      state.filter = target.dataset.filter;
      $$('.filter-chip').forEach((chip) => chip.classList.toggle('active', chip === target));
      renderRecipes();
    }
    if (target.id === 'favoritesToggle') {
      state.favoritesOnly = !state.favoritesOnly;
      target.setAttribute('aria-pressed', String(state.favoritesOnly));
      target.querySelector('span:nth-child(2)').textContent = state.favoritesOnly ? 'All' : 'Saved';
      $('#recipesHeading').textContent = state.favoritesOnly ? 'Your saved recipes' : 'Find your next favourite';
      document.querySelector('.recipe-section').scrollIntoView({ behavior: 'smooth', block: 'start' });
      renderRecipes();
    }
    if (target.id === 'dialogClose') dialog.close();
    if (target.matches('[data-servings]')) {
      state.servings = Math.min(12, Math.max(1, state.servings + Number(target.dataset.servings)));
      renderDetails();
    }
    if (target.matches('[data-budget-store]')) {
      state.storeId = target.dataset.budgetStore;
      refreshBudgetViews();
    }
    if (target.matches('[data-delivery-service]')) {
      state.deliveryServiceId = target.dataset.deliveryService;
      refreshBudgetViews();
    }
    if (target.matches('[data-pay-cycle]')) {
      state.payCycle = target.dataset.payCycle;
      if (state.payCycle === 'weekly' && state.payPeriodBudget > 100) state.payPeriodBudget = 75;
      if (state.payCycle === 'biweekly' && state.payPeriodBudget < 90) state.payPeriodBudget = 140;
      refreshBudgetViews();
    }
    if (target.matches('[data-meal-budget]')) {
      state.mealBudget = Number(target.dataset.mealBudget);
      if (state.payCycle === 'single') state.payPeriodBudget = state.mealBudget;
      refreshBudgetViews();
    }
    if (target.matches('[data-craving]')) {
      state.cravingQuery = target.dataset.craving;
      if (cravingInput) cravingInput.value = state.cravingQuery;
      $$('[data-craving]').forEach((chip) => chip.classList.toggle('active', chip === target));
      renderAccommodatedRecipes();
    }
    if (target.matches('[data-when-slot]')) {
      state.whenSlot = target.dataset.whenSlot;
      refreshBudgetViews();
    }
    if (target.matches('[data-schedule-recipe]')) {
      const id = target.dataset.scheduleRecipe;
      const selectEl = $(`[data-card-when="${id}"]`);
      const chosenSlot = selectEl ? selectEl.value : state.whenSlot;
      if (state.shoppingRecipeIds.has(id)) {
        scheduleOrToggleRecipe(id, null);
      } else {
        scheduleOrToggleRecipe(id, chosenSlot);
      }
    }
    if (target.matches('[data-accommodate-apply]')) {
      const id = target.dataset.accommodateApply;
      const action = target.dataset.accommodateAction;
      if (action === 'enable-thrifty' || action === 'optimize-both') {
        state.thrifty = true;
      }
      if ((action === 'switch-store' || action === 'optimize-both' || action === 'scale-servings') && target.dataset.accommodateStore) {
        state.storeId = target.dataset.accommodateStore;
      }
      if (action === 'scale-servings') {
        state.thrifty = true;
        const scaledSrv = Number(target.dataset.accommodateServings) || 1;
        state.shoppingRecipeIds.add(id);
        state.scheduledPlan.set(id, {
          slotId: state.scheduledPlan.get(id)?.slotId || state.whenSlot,
          servings: scaledSrv,
          thrifty: true
        });
        saveShoppingList();
      }
      refreshBudgetViews();
      announce('Budget accommodation applied.');
    }
    if (target.id === 'autoCheapestStoreBtn') {
      const cheapest = cheapestRegionStore();
      if (cheapest) {
        state.storeId = cheapest.id;
        refreshBudgetViews();
        announce(`Switched to lowest-cost store in ${selectedRegion().name}: ${cheapest.name}.`);
      }
    }
    if (target.matches('[data-autofit-plan]')) {
      autoFitPlanToBudget();
    }
    if (target.matches('[data-plan-servings]')) {
      const id = target.dataset.planServings;
      const delta = Number(target.dataset.delta);
      const entry = state.scheduledPlan.get(id);
      if (entry) {
        entry.servings = Math.min(12, Math.max(1, entry.servings + delta));
        state.scheduledPlan.set(id, entry);
        saveShoppingList();
        refreshBudgetViews();
      }
    }
    if (target.matches('[data-plan-thrifty]')) {
      const id = target.dataset.planThrifty;
      const entry = state.scheduledPlan.get(id);
      if (entry) {
        entry.thrifty = !entry.thrifty;
        state.scheduledPlan.set(id, entry);
        saveShoppingList();
        refreshBudgetViews();
      }
    }
    if (target.matches('[data-copy-cart]')) {
      copyPlanAndGroceryList();
    }
    if (target.matches('[data-shopping-toggle], [data-shopping-remove]')) {
      const id = target.dataset.shoppingToggle || target.dataset.shoppingRemove;
      const detailSelect = $(`[data-detail-when="${id}"]`);
      scheduleOrToggleRecipe(id, detailSelect && !state.shoppingRecipeIds.has(id) ? detailSelect.value : null);
    }
    if (target.matches('[data-flashfood-filter]')) {
      state.flashfoodCategory = target.dataset.flashfoodFilter;
      $$('[data-flashfood-filter]').forEach((btn) => {
        const active = btn.dataset.flashfoodFilter === state.flashfoodCategory;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-pressed', String(active));
      });
      renderFlashfoodDeals();
    }
    if (target.matches('[data-flashfood-claim]')) {
      const id = target.dataset.flashfoodClaim;
      if (state.claimedFlashfoodIds.has(id)) {
        state.claimedFlashfoodIds.delete(id);
        announce('Removed Flashfood deal from your cart.');
      } else {
        state.claimedFlashfoodIds.add(id);
        const deal = state.flashfoodDeals.find((d) => d.id === id);
        announce(`Claimed ${deal?.title || 'Flashfood deal'}! Matched recipe ingredients are now discounted.`);
      }
      saveClaimedFlashfood();
      refreshBudgetViews();
    }
    if (target.matches('[data-flashfood-cook]')) {
      const id = target.dataset.flashfoodCook;
      const deal = state.flashfoodDeals.find((d) => d.id === id);
      if (deal) {
        if (!state.claimedFlashfoodIds.has(id)) {
          state.claimedFlashfoodIds.add(id);
          saveClaimedFlashfood();
        }
        const matched = recipesApi.matchRecipesToFlashfoodDeal(deal, state.recipes);
        if (matched.length && cravingInput) {
          state.cravingQuery = matched[0].name.split(' ')[0];
          cravingInput.value = state.cravingQuery;
        }
        refreshBudgetViews();
        $('#accommodatedGrid')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        announce(`Showing recipes that pair with ${deal.title}.`);
      }
    }
    if (target.matches('[data-bridge-pass]')) {
      state.bridgeActivePass = target.dataset.bridgePass;
      renderBridgePlanCard();
      return;
    }
    if (target.matches('[data-bridge-apply-planner]')) {
      const plan = getBridgePlan();
      const run1 = plan.envelopes.find((e) => e.id === 'run-1');
      state.payCycle = 'biweekly';
      state.payPeriodBudget = Math.round(Number(run1?.cap) || 140);
      state.mealBudget = 18;
      state.deliveryServiceId = plan.uber_one_active ? 'ubereats' : state.deliveryServiceId;
      state.thrifty = true;
      refreshBudgetViews();
      announce('Applied Run 1 ($140) and Uber One grocery settings to your recipe planner.');
      return;
    }
    if (target.matches('[data-bridge-reset]')) {
      state.bridgePlan = JSON.parse(JSON.stringify(recipesApi.DEFAULT_BRIDGE_PLAN));
      saveBridgePlan(true);
      renderBridgePlanCard();
      announce('Reset Bridge Budget to the $420 Dec 13 – Jan 6 baseline.');
      return;
    }
    if (target.matches('[data-shopping-clear]')) {
      state.shoppingRecipeIds.clear();
      state.scheduledPlan.clear();
      saveShoppingList();
      refreshBudgetViews();
      announce('Scheduled meal plan and shopping list cleared.');
    }
  });

  document.addEventListener('change', (event) => {
    const target = event.target;
    if (target.matches('[data-bridge-field]')) {
      const plan = getBridgePlan();
      const key = target.dataset.bridgeField;
      const val = Number(target.value);
      if (Number.isFinite(val) && val >= 0) {
        plan[key] = val;
        saveBridgePlan(true);
        renderBridgePlanCard();
      }
      return;
    }
    if (target.matches('[data-bridge-uber-one]')) {
      const plan = getBridgePlan();
      plan.uber_one_active = target.checked;
      saveBridgePlan(true);
      renderBridgePlanCard();
      return;
    }
    if (target.matches('[data-bridge-env-cap]')) {
      const plan = getBridgePlan();
      const env = plan.envelopes.find((e) => e.id === target.dataset.bridgeEnvCap);
      const val = Number(target.value);
      if (env && Number.isFinite(val) && val >= 0) {
        env.cap = val;
        saveBridgePlan(true);
        renderBridgePlanCard();
      }
      return;
    }
    if (target.matches('[data-bridge-env-actual]')) {
      const plan = getBridgePlan();
      const env = plan.envelopes.find((e) => e.id === target.dataset.bridgeEnvActual);
      if (env) {
        env.actual = target.value.trim() === '' ? null : Math.max(0, Number(target.value) || 0);
        saveBridgePlan(true);
        renderBridgePlanCard();
      }
      return;
    }
    if (target.matches('[data-bridge-check]')) {
      const plan = getBridgePlan();
      const set = new Set(Array.isArray(plan.checked_items) ? plan.checked_items : []);
      const id = target.dataset.bridgeCheck;
      if (target.checked) set.add(id);
      else set.delete(id);
      plan.checked_items = [...set];
      saveBridgePlan(true);
      renderBridgePlanCard();
      return;
    }
    if (target.matches('[data-bank-source]')) {
      state.walletSync.sourceMode = target.value;
      state.walletSync.autoSync = target.value !== 'fixed';
      applyBankAllocationIfEnabled(true);
      refreshBudgetViews();
      announce(`Grocery funding source switched to ${target.options[target.selectedIndex]?.text || target.value}.`);
      return;
    }
    if (target.matches('[data-pantry-toggle]')) {
      const ingredientName = target.dataset.pantryToggle;
      if (target.checked) state.pantryOwned.add(ingredientName);
      else state.pantryOwned.delete(ingredientName);
      saveShoppingList();
      refreshBudgetViews();
      announce(`${ingredientName} ${target.checked ? 'marked as in your pantry ($0).' : 'added back to shopping cart.'}`);
    }
    if (target.matches('[data-card-when]')) {
      const id = target.dataset.cardWhen;
      if (state.scheduledPlan.has(id)) {
        const entry = state.scheduledPlan.get(id);
        entry.slotId = target.value;
        state.scheduledPlan.set(id, entry);
        saveShoppingList();
        refreshBudgetViews();
      }
    }
    if (target.matches('[data-plan-slot]')) {
      const id = target.dataset.planSlot;
      const entry = state.scheduledPlan.get(id);
      if (entry) {
        entry.slotId = target.value;
        state.scheduledPlan.set(id, entry);
        saveShoppingList();
        refreshBudgetViews();
      }
    }
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName) && !dialog.open) {
      event.preventDefault();
      search.focus();
    }
  });

  search.addEventListener('input', renderRecipes);

  if (payPeriodInput) {
    payPeriodInput.addEventListener('input', () => {
      const val = Number(payPeriodInput.value);
      if (Number.isFinite(val) && val >= 4) {
        state.payPeriodBudget = val;
        if (state.payCycle === 'single') state.mealBudget = val;
        renderPayBudgetMeter();
        renderAccommodatedRecipes();
        renderShoppingList();
        saveBudgetPreferences();
      }
    });
  }

  if (mealBudgetInput) {
    mealBudgetInput.addEventListener('input', () => {
      const val = Number(mealBudgetInput.value);
      if (Number.isFinite(val) && val >= 3) {
        state.mealBudget = val;
        $$('[data-meal-budget]').forEach((btn) => btn.classList.toggle('active', Number(btn.dataset.mealBudget) === val));
        renderAccommodatedRecipes();
        renderDaily();
        renderRecipes();
        saveBudgetPreferences();
      }
    });
  }

  if (thriftyToggle) {
    thriftyToggle.addEventListener('change', () => {
      state.thrifty = thriftyToggle.checked;
      refreshBudgetViews();
    });
  }

  if (cravingInput) {
    cravingInput.addEventListener('input', () => {
      state.cravingQuery = cravingInput.value;
      $$('[data-craving]').forEach((chip) => chip.classList.toggle('active', chip.dataset.craving.toLowerCase() === state.cravingQuery.trim().toLowerCase()));
      renderAccommodatedRecipes();
    });
  }

  budgetRegion.addEventListener('change', () => {
    state.regionId = budgetRegion.value;
    state.storeId = '';
    refreshBudgetViews();
  });
  budgetStore.addEventListener('change', () => {
    state.storeId = budgetStore.value;
    refreshBudgetViews();
  });
  if (budgetDelivery) {
    budgetDelivery.addEventListener('change', () => {
      state.deliveryServiceId = budgetDelivery.value;
      refreshBudgetViews();
    });
  }
  budgetRecipe.addEventListener('change', () => {
    state.budgetRecipeId = budgetRecipe.value;
    renderBudget();
  });

  const now = new Date();
  $('#todayDate').textContent = new Intl.DateTimeFormat(undefined, { weekday: 'long', month: 'long', day: 'numeric' }).format(now);

  Promise.all([
    fetch('./data/recipes.json').then((response) => {
      if (!response.ok) throw new Error(`Recipe data request failed (${response.status}).`);
      return response.json();
    }),
    fetch('./data/budget-estimates.json').then((response) => {
      if (!response.ok) throw new Error(`Budget data request failed (${response.status}).`);
      return response.json();
    }).catch((error) => {
      console.warn('Beyond Kitchen budgets are unavailable:', error);
      return null;
    }),
    fetch('./data/flashfood-deals.json').then((response) => {
      if (!response.ok) throw new Error(`Flashfood deals request failed (${response.status}).`);
      return response.json();
    }).catch((error) => {
      console.warn('Beyond Kitchen Flashfood deals are unavailable:', error);
      return [];
    })
  ])
    .then(([recipes, budget, flashfoodDeals]) => {
      if (!Array.isArray(recipes) || recipes.length === 0) throw new Error('Recipe data is empty.');
      state.recipes = recipes;
      state.budget = budget && Array.isArray(budget.regions) ? budget : null;
      state.flashfoodDeals = Array.isArray(flashfoodDeals) ? flashfoodDeals : [];
      if (state.budget) {
        try {
          const saved = JSON.parse(localStorage.getItem(budgetPreferencesKey) || '{}');
          if (state.budget.regions.some((region) => region.id === saved.regionId)) state.regionId = saved.regionId;
          if (typeof saved.storeId === 'string') state.storeId = saved.storeId;
          if (typeof saved.deliveryServiceId === 'string') state.deliveryServiceId = saved.deliveryServiceId;
          if (['biweekly', 'weekly', 'single'].includes(saved.payCycle)) state.payCycle = saved.payCycle;
          if (Number.isFinite(saved.payPeriodBudget) && saved.payPeriodBudget > 0) state.payPeriodBudget = saved.payPeriodBudget;
          if (Number.isFinite(saved.mealBudget) && saved.mealBudget > 0) state.mealBudget = saved.mealBudget;
          if (typeof saved.thrifty === 'boolean') state.thrifty = saved.thrifty;
          if (typeof saved.whenSlot === 'string') state.whenSlot = saved.whenSlot;
        } catch (error) {
          // Default to British Columbia when preferences cannot be read.
        }
      }
      readFavorites();
      try {
        const savedShoppingList = JSON.parse(localStorage.getItem(shoppingListKey) || '[]');
        if (Array.isArray(savedShoppingList)) {
          state.shoppingRecipeIds = new Set(savedShoppingList.filter((id) => state.recipes.some((recipe) => recipe.id === id)));
        }
        const savedPlan = JSON.parse(localStorage.getItem(schedulePlanKey) || '{}');
        if (savedPlan && typeof savedPlan === 'object') {
          for (const id of state.shoppingRecipeIds) {
            const recipe = state.recipes.find((r) => r.id === id);
            const item = savedPlan[id];
            if (recipe && item && typeof item === 'object') {
              state.scheduledPlan.set(id, {
                slotId: typeof item.slotId === 'string' ? item.slotId : 'asap',
                servings: Number.isFinite(item.servings) ? item.servings : recipe.servings,
                thrifty: Boolean(item.thrifty)
              });
            }
          }
        }
        const savedPantry = JSON.parse(localStorage.getItem(pantryOwnedKey) || '[]');
        if (Array.isArray(savedPantry)) {
          state.pantryOwned = new Set(savedPantry.filter((name) => typeof name === 'string'));
        }
        const savedFlashfood = JSON.parse(localStorage.getItem(flashfoodClaimedKey) || '[]');
        if (Array.isArray(savedFlashfood)) {
          state.claimedFlashfoodIds = new Set(savedFlashfood.filter((id) => state.flashfoodDeals.some((d) => d.id === id)));
        }
        const savedBridge = JSON.parse(localStorage.getItem(bridgePlanKey) || 'null');
        if (savedBridge && typeof savedBridge === 'object' && Array.isArray(savedBridge.envelopes)) {
          state.bridgePlan = savedBridge;
        }
      } catch (error) {
        // Start with an empty list when saved data cannot be read.
      }
      syncPlanWithShoppingSet();
      try {
        const params = new URLSearchParams(window.location.search);
        if (params.has('pay_budget') && Number(params.get('pay_budget')) > 0) {
          state.payPeriodBudget = Number(params.get('pay_budget'));
        }
        if (params.has('meal_budget') && Number(params.get('meal_budget')) > 0) {
          state.mealBudget = Number(params.get('meal_budget'));
        }
        if (params.has('pay_cycle') && ['biweekly', 'weekly', 'single'].includes(params.get('pay_cycle'))) {
          state.payCycle = params.get('pay_cycle');
        }
      } catch (e) {}
      renderBankSyncBanner();
      renderBridgePlanCard();
      renderBudgetControls();
      renderPayBudgetMeter();
      renderAccommodatedRecipes();
      renderFlashfoodDeals();
      renderBudget();
      renderShoppingList();
      renderDaily();
      loadCarousel(dailyRecipe());
      renderRecipes();
      loadWalletBankSync();
    })
    .catch((error) => {
      console.error('Beyond Kitchen could not start:', error);
      daily.innerHTML = '<p class="empty-state">We could not load the recipes. Please refresh to try again.</p>';
      grid.innerHTML = '';
      announce('Recipes could not be loaded. Please refresh to try again.');
    });
})();

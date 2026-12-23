(() => {
  'use strict';

  const STOP_WORDS = new Set([
    'i', 'im', 'want', 'to', 'eat', 'make', 'cook', 'have', 'some', 'something',
    'a', 'an', 'the', 'with', 'and', 'or', 'for', 'in', 'on', 'of', 'under',
    'about', 'around', 'tonight', 'today', 'tomorrow', 'please', 'good', 'food', 'meal'
  ]);

  const DELIVERY_SERVICES = [
    {
      id: 'in-store',
      name: 'In-Store Shopping',
      shortName: 'In-store',
      type: 'pickup',
      itemMarkup: 1.0,
      fee: 0,
      badge: '$0 fee · shelf prices',
      buildUrl: (store, query) => store?.url || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${store?.name || 'grocery store'} near me`)}`
    },
    {
      id: 'curbside',
      name: 'Store Curbside Pickup',
      shortName: 'Curbside pickup',
      type: 'pickup',
      itemMarkup: 1.0,
      fee: 0,
      badge: 'Free pickup · shelf prices',
      buildUrl: (store, query) => store?.url || `https://www.google.com/search?q=${encodeURIComponent(`${store?.name || 'grocery'} curbside pickup ${query || ''}`.trim())}`
    },
    {
      id: 'store-delivery',
      name: 'Store Direct Delivery',
      shortName: 'Store delivery',
      type: 'delivery',
      itemMarkup: 1.0,
      fee: 5.95,
      badge: 'Shelf prices + $5.95 delivery',
      buildUrl: (store, query) => store?.url || `https://www.google.com/search?q=${encodeURIComponent(`${store?.name || 'grocery'} delivery ${query || ''}`.trim())}`
    },
    {
      id: 'instacart',
      name: 'Instacart Delivery',
      shortName: 'Instacart',
      type: 'delivery',
      itemMarkup: 1.08,
      fee: 3.99,
      badge: '~8% service markup + $3.99 fee',
      buildUrl: (store, query) => `https://www.instacart.com/store/s?k=${encodeURIComponent(query || store?.name || 'groceries')}`
    },
    {
      id: 'ubereats',
      name: 'Uber Eats Grocery',
      shortName: 'Uber Eats',
      type: 'delivery',
      itemMarkup: 1.10,
      fee: 4.49,
      badge: '~10% service markup + $4.49 fee',
      buildUrl: (store, query) => `https://www.ubereats.com/search?q=${encodeURIComponent(`${store?.name || 'grocery'} ${query || ''}`.trim())}`
    },
    {
      id: 'doordash',
      name: 'DoorDash Grocery',
      shortName: 'DoorDash',
      type: 'delivery',
      itemMarkup: 1.09,
      fee: 3.99,
      badge: '~9% service markup + $3.99 fee',
      buildUrl: (store, query) => `https://www.doordash.com/search/store/${encodeURIComponent(`${store?.name || 'grocery'} ${query || ''}`.trim())}/`
    }
  ];

  const SCHEDULE_SLOTS = [
    {
      id: 'asap',
      label: 'ASAP (Today / Tonight)',
      shortLabel: 'ASAP · Today',
      description: 'Cook right away for your next meal',
      recurring: false,
      weeklyOccurrences: 1,
      biweeklyOccurrences: 1
    },
    {
      id: 'tomorrow',
      label: 'Tomorrow',
      shortLabel: 'Tomorrow',
      description: 'Planned for tomorrow\'s table',
      recurring: false,
      weeklyOccurrences: 1,
      biweeklyOccurrences: 1
    },
    {
      id: 'weekend',
      label: 'This Weekend',
      shortLabel: 'This Weekend',
      description: 'Save for a relaxed weekend cook',
      recurring: false,
      weeklyOccurrences: 1,
      biweeklyOccurrences: 1
    },
    {
      id: 'weekly',
      label: 'Recurring Weekly',
      shortLabel: 'Every Week',
      description: 'Repeats once every week (2× per biweekly pay)',
      recurring: true,
      weeklyOccurrences: 1,
      biweeklyOccurrences: 2
    },
    {
      id: 'biweekly',
      label: 'Recurring Biweekly (Payday)',
      shortLabel: 'Every 2 Weeks',
      description: 'Repeats once every biweekly pay schedule',
      recurring: true,
      weeklyOccurrences: 1,
      biweeklyOccurrences: 1
    },
    {
      id: 'twice-weekly',
      label: 'Recurring 2× Weekly (Meal Prep)',
      shortLabel: '2× Weekly',
      description: 'Repeats twice a week (4× per biweekly pay)',
      recurring: true,
      weeklyOccurrences: 2,
      biweeklyOccurrences: 4
    }
  ];

  const THRIFTY_SWAPS = {
    'Salmon fillets': {
      swapName: 'Frozen wild pink salmon fillets',
      factor: 0.62,
      note: 'Use frozen pink salmon fillets instead of fresh counter fillets'
    },
    'Beef chuck or stew meat, cubed': {
      swapName: 'Value braising beef (or half-mushroom blend)',
      factor: 0.68,
      note: 'Choose value-pack braising beef or stretch with hearty mushrooms'
    },
    'Pork shoulder, cut into chunks': {
      swapName: 'Whole picnic pork shoulder (cubed at home)',
      factor: 0.70,
      note: 'Portion a bone-in picnic shoulder yourself for lower cost per lb'
    },
    'Boneless chicken thighs': {
      swapName: 'Family-pack bone-in chicken thighs',
      factor: 0.70,
      note: 'Use bone-in thighs or drumsticks for extra flavor and savings'
    },
    'Chicken thighs': {
      swapName: 'Value-pack chicken quarters/drumsticks',
      factor: 0.72,
      note: 'Swap in value-pack dark meat chicken'
    },
    'Dried djon djon mushrooms': {
      swapName: 'Half djon djon + steeped cremini & clove broth',
      factor: 0.55,
      note: 'Stretch prized djon djon with dark cremini mushroom broth'
    },
    'Cherry tomatoes': {
      swapName: 'Diced Roma tomatoes',
      factor: 0.55,
      note: 'Dice 2 Roma tomatoes instead of a pint of cherry tomatoes'
    },
    'Fresh dill, chopped': {
      swapName: 'Pantry dried dill',
      factor: 0.25,
      note: 'Use 1 tsp dried dill from your spice rack'
    },
    'Fresh parsley': {
      swapName: 'Pantry dried parsley or green tops',
      factor: 0.25,
      note: 'Swap fresh herb bunch for pantry herbs'
    },
    'Fresh chives': {
      swapName: 'Sliced green onion tops',
      factor: 0.40,
      note: 'Use green onion tops instead of packaged chives'
    },
    'Olive oil': {
      swapName: 'Pantry cooking oil',
      factor: 0.35,
      note: 'Use everyday vegetable or canola oil from the pantry'
    },
    'Plain Greek yogurt': {
      swapName: 'Store-brand plain yogurt',
      factor: 0.70,
      note: 'Use store-brand plain tub yogurt'
    },
    'Vanilla yogurt, to serve': {
      swapName: 'Optional topping / splash of milk',
      factor: 0.30,
      note: 'Enjoy warm as-is or with a splash of milk'
    },
    'Ripe peaches, sliced': {
      swapName: 'Frozen peach slices or bagged apples',
      factor: 0.65,
      note: 'Use frozen sliced peaches or in-season bagged apples'
    },
    'Cottage cheese': {
      swapName: 'Store-brand cottage cheese or white bean mash',
      factor: 0.65,
      note: 'Use store-brand tub or creamy mashed white beans'
    },
    'Baby spinach': {
      swapName: 'Frozen chopped spinach',
      factor: 0.55,
      note: 'Fold in frozen spinach instead of boxed baby greens'
    },
    'Haitian epis seasoning': {
      swapName: 'Homemade bulk epis blend',
      factor: 0.50,
      note: 'Blend scallion, garlic, bell pepper, and herbs in batches at home'
    },
    'Pikliz': {
      swapName: 'Quick homemade cabbage & carrot pikliz',
      factor: 0.45,
      note: 'Quick-pickle shredded cabbage, carrot, and scotch bonnet at home'
    },
    'Pikliz, to serve': {
      swapName: 'Quick homemade cabbage & carrot pikliz',
      factor: 0.45,
      note: 'Quick-pickle shredded cabbage, carrot, and scotch bonnet at home'
    },
    'Ripe avocado': {
      swapName: 'Bagged small avocado (half used)',
      factor: 0.65,
      note: 'Buy multi-pack small avocados instead of single large fruit'
    }
  };

  function featuredRecipe(recipes, date) {
    if (!Array.isArray(recipes) || recipes.length === 0) throw new TypeError('A non-empty recipe list is required.');
    const timestamp = Date.parse(`${date}T00:00:00.000Z`);
    if (!Number.isFinite(timestamp)) throw new TypeError('A valid YYYY-MM-DD date is required.');
    const day = Math.floor(timestamp / 86400000);
    return recipes[((day % recipes.length) + recipes.length) % recipes.length];
  }

  function queryTokens(query) {
    return String(query || '')
      .toLowerCase()
      .replace(/[^a-z0-9\s-]/g, ' ')
      .split(/\s+/)
      .filter((word) => word.length > 1 && !STOP_WORDS.has(word));
  }

  function recipeHaystack(recipe) {
    return [
      recipe.name,
      recipe.description,
      recipe.category,
      ...(recipe.tags || []),
      ...(recipe.ingredients || []).map((ingredient) => ingredient.name)
    ].join(' ').toLowerCase();
  }

  function filterRecipes(recipes, options = {}) {
    const query = String(options.query || '').trim().toLowerCase();
    const filter = options.filter || 'All';
    const favorites = options.favorites instanceof Set ? options.favorites : new Set();
    const tokens = queryTokens(query);

    return recipes.filter((recipe) => {
      const haystack = recipeHaystack(recipe);
      const matchesExact = !query || haystack.includes(query);
      const matchesTokens = tokens.length > 0 && tokens.some((token) => haystack.includes(token));
      const matchesSearch = matchesExact || matchesTokens;
      const matchesFilter = filter === 'All'
        || (filter === 'Quick' && recipe.timeMinutes < 30)
        || (filter === 'Vegetarian' && recipe.tags.includes('Vegetarian'))
        || (filter === 'Haitian' && recipe.tags.includes('Haitian'))
        || recipe.category === filter;
      return matchesSearch && matchesFilter && (!options.favoritesOnly || favorites.has(recipe.id));
    });
  }

  function scaledAmount(amount, servings, originalServings) {
    if (!Number.isFinite(amount) || !Number.isFinite(servings) || !Number.isFinite(originalServings) || originalServings <= 0) {
      throw new TypeError('Ingredient amounts and serving counts must be finite, with a positive original serving count.');
    }
    return amount * servings / originalServings;
  }

  function getDeliveryService(serviceId) {
    return DELIVERY_SERVICES.find((service) => service.id === serviceId) || DELIVERY_SERVICES[0];
  }

  function getScheduleSlot(slotId) {
    return SCHEDULE_SLOTS.find((slot) => slot.id === slotId) || SCHEDULE_SLOTS[0];
  }

  function occurrencesInCycle(slotId, payCycle = 'biweekly') {
    const slot = getScheduleSlot(slotId);
    if (payCycle === 'single') return 1;
    return payCycle === 'weekly' ? slot.weeklyOccurrences : slot.biweeklyOccurrences;
  }

  function computeRecipeCost(recipe, options = {}) {
    const {
      budgetData,
      regionId = 'ca-bc',
      storeId = '',
      servings = recipe?.servings || 2,
      thrifty = false,
      deliveryServiceId = 'in-store',
      pantryOwned = new Set(),
      flashfoodCovered = new Set()
    } = options;

    if (!recipe || !budgetData || !Array.isArray(budgetData.regions)) return null;
    const region = budgetData.regions.find((item) => item.id === regionId) || budgetData.regions[0];
    if (!region) return null;
    const store = region.stores.find((item) => item.id === storeId) || region.stores[0];
    if (!store) return null;
    const unitCosts = budgetData.ingredientUnitCosts || {};
    if (recipe.ingredients.some((item) => !Object.hasOwn(unitCosts, item.name))) return null;

    const delivery = getDeliveryService(deliveryServiceId);
    const servingRatio = servings / recipe.servings;
    const baseScale = servingRatio * region.priceScale * region.factor * store.factor * delivery.itemMarkup;

    const rows = recipe.ingredients.map((item) => {
      const swap = THRIFTY_SWAPS[item.name] || null;
      const isOwned = pantryOwned instanceof Set && pantryOwned.has(item.name);
      const isFlashfoodCovered = !isOwned && flashfoodCovered instanceof Set && flashfoodCovered.has(item.name);
      const standardCost = item.amount * unitCosts[item.name] * baseScale;
      const swapFactor = thrifty && swap ? swap.factor : 1;
      const effectiveCost = (isOwned || isFlashfoodCovered) ? 0 : standardCost * swapFactor;
      return {
        name: item.name,
        displayName: thrifty && swap ? swap.swapName : item.name,
        amount: item.amount * servingRatio,
        unit: item.unit,
        standardCost,
        cost: effectiveCost,
        saved: standardCost - effectiveCost,
        swapNote: thrifty && swap ? swap.note : null,
        hasSwap: Boolean(swap),
        isOwned,
        isFlashfoodCovered
      };
    });

    const ingredientsSubtotal = rows.reduce((sum, row) => sum + row.cost, 0);
    const standardSubtotal = rows.reduce((sum, row) => sum + row.standardCost, 0);
    const swapSavings = Math.max(0, standardSubtotal - ingredientsSubtotal);

    return {
      region,
      store,
      delivery,
      servings,
      thrifty,
      rows,
      ingredientsSubtotal,
      standardSubtotal,
      swapSavings,
      deliveryFee: delivery.fee,
      totalWithDelivery: ingredientsSubtotal + delivery.fee,
      costPerServing: servings > 0 ? ingredientsSubtotal / servings : ingredientsSubtotal
    };
  }

  function accommodateRecipe(recipe, options = {}) {
    const {
      budgetData,
      regionId = 'ca-bc',
      storeId = '',
      mealBudget = 20,
      servings = recipe?.servings || 2,
      thrifty = false,
      deliveryServiceId = 'in-store',
      pantryOwned = new Set(),
      flashfoodCovered = new Set()
    } = options;

    const current = computeRecipeCost(recipe, { budgetData, regionId, storeId, servings, thrifty, deliveryServiceId, pantryOwned, flashfoodCovered });
    if (!current) return null;

    const region = current.region;
    const cheapestStore = [...region.stores].sort((a, b) => a.factor - b.factor)[0] || current.store;
    const withThrifty = computeRecipeCost(recipe, {
      budgetData,
      regionId,
      storeId,
      servings,
      thrifty: true,
      deliveryServiceId,
      pantryOwned,
      flashfoodCovered
    });
    const atCheapestStore = computeRecipeCost(recipe, {
      budgetData,
      regionId,
      storeId: cheapestStore.id,
      servings,
      thrifty: false,
      deliveryServiceId,
      pantryOwned,
      flashfoodCovered
    });
    const bestStretch = computeRecipeCost(recipe, {
      budgetData,
      regionId,
      storeId: cheapestStore.id,
      servings,
      thrifty: true,
      deliveryServiceId: 'in-store',
      pantryOwned,
      flashfoodCovered
    });

    const target = Number.isFinite(mealBudget) && mealBudget > 0 ? mealBudget : 20;
    let status = 'stretch';
    let headline = '';
    let recommendation = null;

    if (current.ingredientsSubtotal <= target) {
      status = 'fits';
      const underBy = target - current.ingredientsSubtotal;
      headline = `Fits your budget with ${underBy >= 1 ? 'room to spare' : 'an exact match'}`;
    } else if (withThrifty && withThrifty.ingredientsSubtotal <= target) {
      status = 'fits-with-swaps';
      headline = 'Fits your budget with Thrifty Swaps';
      recommendation = {
        action: 'enable-thrifty',
        label: 'Apply Thrifty Swaps',
        newCost: withThrifty.ingredientsSubtotal,
        saved: current.ingredientsSubtotal - withThrifty.ingredientsSubtotal
      };
    } else if (atCheapestStore && atCheapestStore.ingredientsSubtotal <= target && cheapestStore.id !== current.store.id) {
      status = 'fits-cheaper-store';
      headline = `Fits at ${cheapestStore.name}`;
      recommendation = {
        action: 'switch-store',
        storeId: cheapestStore.id,
        storeName: cheapestStore.name,
        label: `Switch to ${cheapestStore.name}`,
        newCost: atCheapestStore.ingredientsSubtotal,
        saved: current.ingredientsSubtotal - atCheapestStore.ingredientsSubtotal
      };
    } else if (bestStretch && bestStretch.ingredientsSubtotal <= target) {
      status = 'fits-with-swaps';
      headline = `Fits at ${cheapestStore.name} + Thrifty Swaps`;
      recommendation = {
        action: 'optimize-both',
        storeId: cheapestStore.id,
        storeName: cheapestStore.name,
        label: `Use ${cheapestStore.name} + Thrifty Swaps`,
        newCost: bestStretch.ingredientsSubtotal,
        saved: current.ingredientsSubtotal - bestStretch.ingredientsSubtotal
      };
    } else {
      // Check if scaling down servings (e.g. 1 or 2 servings) fits the budget
      const unitCostPerServing = (bestStretch || current).costPerServing;
      const affordableServings = Math.max(1, Math.min(servings - 1, Math.floor(target / Math.max(0.5, unitCostPerServing))));
      const scaledCalc = computeRecipeCost(recipe, {
        budgetData,
        regionId,
        storeId: cheapestStore.id,
        servings: affordableServings,
        thrifty: true,
        deliveryServiceId,
        pantryOwned
      });
      if (scaledCalc && scaledCalc.ingredientsSubtotal <= target) {
        status = 'fits-scaled';
        headline = `Fits at ${affordableServings} ${affordableServings === 1 ? 'serving' : 'servings'} with Thrifty Swaps`;
        recommendation = {
          action: 'scale-servings',
          servings: affordableServings,
          storeId: cheapestStore.id,
          label: `Scale to ${affordableServings} ${affordableServings === 1 ? 'serving' : 'servings'} & Thrifty Swaps`,
          newCost: scaledCalc.ingredientsSubtotal,
          saved: current.ingredientsSubtotal - scaledCalc.ingredientsSubtotal
        };
      } else {
        status = 'stretch';
        headline = 'Closest match · use Thrifty Swaps to lower cost';
        if (withThrifty && withThrifty.ingredientsSubtotal < current.ingredientsSubtotal) {
          recommendation = {
            action: 'enable-thrifty',
            label: 'Apply Thrifty Swaps',
            newCost: withThrifty.ingredientsSubtotal,
            saved: current.ingredientsSubtotal - withThrifty.ingredientsSubtotal
          };
        }
      }
    }

    const swapTips = (withThrifty?.rows || [])
      .filter((row) => row.hasSwap && row.saved > 0.05)
      .sort((a, b) => b.saved - a.saved);

    return {
      recipe,
      target,
      status,
      headline,
      current,
      withThrifty,
      atCheapestStore,
      bestStretch,
      recommendation,
      swapTips
    };
  }

  function rankRecipesByBudget(recipes, options = {}) {
    const {
      query = '',
      filter = 'All',
      favoritesOnly = false,
      favorites = new Set(),
      budgetData,
      regionId = 'ca-bc',
      storeId = '',
      mealBudget = 20,
      servings,
      thrifty = false,
      deliveryServiceId = 'in-store',
      pantryOwned = new Set(),
      flashfoodCovered = new Set()
    } = options;

    const tokens = queryTokens(query);
    const matching = filterRecipes(recipes, { query, filter, favoritesOnly, favorites });
    const pool = matching.length > 0 ? matching : filterRecipes(recipes, { query: '', filter, favoritesOnly, favorites });

    const statusRank = {
      'fits': 0,
      'fits-with-swaps': 1,
      'fits-cheaper-store': 2,
      'fits-scaled': 3,
      'stretch': 4
    };

    return pool
      .map((recipe) => {
        const hay = recipeHaystack(recipe);
        const relevance = tokens.reduce((score, token) => score + (hay.includes(token) ? 1 : 0), 0);
        const accommodation = accommodateRecipe(recipe, {
          budgetData,
          regionId,
          storeId,
          mealBudget,
          servings: servings || recipe.servings,
          thrifty,
          deliveryServiceId,
          pantryOwned,
          flashfoodCovered
        });
        return {
          recipe,
          relevance,
           matchesCraving: matching.includes(recipe),
          accommodation
        };
      })
      .sort((a, b) => {
        if (a.matchesCraving !== b.matchesCraving) return a.matchesCraving ? -1 : 1;
        if (b.relevance !== a.relevance) return b.relevance - a.relevance;
        const rankA = a.accommodation ? statusRank[a.accommodation.status] : 9;
        const rankB = b.accommodation ? statusRank[b.accommodation.status] : 9;
        if (rankA !== rankB) return rankA - rankB;
        const costA = a.accommodation?.current.ingredientsSubtotal ?? 999;
        const costB = b.accommodation?.current.ingredientsSubtotal ?? 999;
        return costA - costB;
      });
  }

  function getFlashfoodCoveredIngredients(deals, claimedIds) {
    const covered = new Set();
    if (!Array.isArray(deals) || !claimedIds) return covered;
    const claimedSet = claimedIds instanceof Set ? claimedIds : new Set(claimedIds);
    for (const deal of deals) {
      if (!claimedSet.has(deal.id)) continue;
      for (const ing of deal.matchedIngredients || []) {
        covered.add(ing);
      }
    }
    return covered;
  }

  function getFlashfoodDealsForRegion(deals, budgetData, regionId = 'ca-bc', storeId = '') {
    if (!Array.isArray(deals)) return [];
    const region = budgetData?.regions?.find((item) => item.id === regionId) || budgetData?.regions?.[0];
    const store = region?.stores?.find((item) => item.id === storeId) || region?.stores?.[0];
    const priceScale = region ? region.priceScale : 1;
    const currency = region ? region.currency : 'CAD';
    const storeName = store ? store.name : 'Local Flashfood Partner';

    return deals.map((deal) => {
      const flashfoodPrice = Number((deal.flashfoodPrice * priceScale).toFixed(2));
      const originalPrice = Number((deal.originalPrice * priceScale).toFixed(2));
      const savingsAmount = Number(Math.max(0, originalPrice - flashfoodPrice).toFixed(2));
      const discountPercent = originalPrice > 0
        ? Math.round(((originalPrice - flashfoodPrice) / originalPrice) * 100)
        : (deal.discountPercent || 50);
      return {
        ...deal,
        currency,
        storeName,
        flashfoodPrice,
        originalPrice,
        savingsAmount,
        discountPercent
      };
    });
  }

  function matchRecipesToFlashfoodDeal(deal, recipes) {
    if (!deal || !Array.isArray(recipes)) return [];
    const idSet = new Set(deal.matchedRecipeIds || []);
    const ingSet = new Set(deal.matchedIngredients || []);
    return recipes.filter((recipe) =>
      idSet.has(recipe.id) || (recipe.ingredients || []).some((ing) => ingSet.has(ing.name))
    );
  }

  function computeFlashfoodCartSummary(deals, claimedIds, budgetData, regionId = 'ca-bc', storeId = '') {
    const enriched = getFlashfoodDealsForRegion(deals, budgetData, regionId, storeId);
    const claimedSet = claimedIds instanceof Set ? claimedIds : new Set(claimedIds || []);
    const claimedDeals = enriched.filter((deal) => claimedSet.has(deal.id));
    const totalDealCost = Number(claimedDeals.reduce((sum, deal) => sum + deal.flashfoodPrice, 0).toFixed(2));
    const totalRetailValue = Number(claimedDeals.reduce((sum, deal) => sum + deal.originalPrice, 0).toFixed(2));
    const totalDealSavings = Number(Math.max(0, totalRetailValue - totalDealCost).toFixed(2));
    const coveredIngredients = getFlashfoodCoveredIngredients(deals, claimedSet);

    return {
      claimedDeals,
      totalDealCost,
      totalRetailValue,
      totalDealSavings,
      coveredIngredients
    };
  }

  const DEFAULT_BRIDGE_PLAN = {
    title: '$445.97 Bridge Budget (Dec 14 – Jan 6)',
    running_balance: 445.97,
    td_balance: 45.97,
    cash_on_hand: 110,
    dec16_assistance: 1060,
    dec16_deduction: 20,
    dec16_rent: 750,
    currency: 'CAD',
    uber_one_active: true,
    uber_ride_credit: 2.15,
    grocery_promo_discount: 35,
    next_loan_date: '2026-01-06',
    on_hand_food: ['Reese\'s (3 cup)', 'Cheetos Crunchy (64g)', '8 sticks Amooza Twist cheese'],
    envelopes: [
      { id: 'pre-move', label: 'Pre-Move Days (Dec 13–15)', cap: 30, actual: null, note: 'Soft ceiling (~$10/day); unspent rolls into Jan 6 buffer' },
      { id: 'ferry', label: 'BC Ferries (Dec 16)', cap: 20, actual: null, note: '$15.00 Saver fare or $21.00 walk-up' },
      { id: 'uber-home', label: 'Uber Home w/ Luggage (Horseshoe Bay → W 32nd)', cap: 50, actual: null, note: '~$38–$48 actual + 5% Uber One ride credit' },
      { id: 'wine', label: 'Wine Stop (BCLIQUOR Dunbar St · In-Person)', cap: 33, actual: null, note: '1 Manischewitz Kosher (~$18) + 1 Value Red (~$15)' },
      { id: 'run-1', label: 'Run 1 (Dec 16 · Consolidated Superstore/Walmart Uber Eats)', cap: 140.45, actual: null, note: 'Food + $12 cookware + $10 toiletries ($0 delivery w/ Uber One + promo)' },
      { id: 'run-2', label: 'Run 2 (Dec 26 · Mid-Point Restock Uber Eats)', cap: 116.10, actual: null, note: '2nd sausage bag, 10 lb potatoes, beef/pasta, salmon, nacho restock, bread, popcorn' }
    ],
    checked_items: []
  };

  function computeBridgePlanSummary(plan = DEFAULT_BRIDGE_PLAN) {
    const runningBalance = Number.isFinite(Number(plan?.running_balance)) ? Number(plan.running_balance) : 420;
    const envelopes = Array.isArray(plan?.envelopes) ? plan.envelopes : DEFAULT_BRIDGE_PLAN.envelopes;
    let totalCap = 0;
    let totalEffective = 0;
    let rolledOver = 0;

    const rows = envelopes.map((env) => {
      const cap = Math.max(0, Number(env.cap) || 0);
      const hasActual = env.actual !== null && env.actual !== '' && Number.isFinite(Number(env.actual));
      const actual = hasActual ? Math.max(0, Number(env.actual)) : null;
      const effective = hasActual ? actual : cap;
      const delta = Number((cap - effective).toFixed(2));
      totalCap += cap;
      totalEffective += effective;
      if (delta > 0) rolledOver += delta;
      return { ...env, cap, actual, hasActual, effective, delta };
    });

    totalCap = Number(totalCap.toFixed(2));
    totalEffective = Number(totalEffective.toFixed(2));
    rolledOver = Number(rolledOver.toFixed(2));
    const remainingBuffer = Number((runningBalance - totalEffective).toFixed(2));

    return {
      runningBalance,
      totalCap,
      totalEffective,
      rolledOver,
      remainingBuffer,
      isOver: remainingBuffer < 0,
      rows
    };
  }

  const library = {
    DELIVERY_SERVICES,
    SCHEDULE_SLOTS,
    THRIFTY_SWAPS,
    DEFAULT_BRIDGE_PLAN,
    featuredRecipe,
    filterRecipes,
    scaledAmount,
    getDeliveryService,
    getScheduleSlot,
    occurrencesInCycle,
    computeRecipeCost,
    accommodateRecipe,
    rankRecipesByBudget,
    getFlashfoodCoveredIngredients,
    getFlashfoodDealsForRegion,
    matchRecipesToFlashfoodDeal,
    computeFlashfoodCartSummary,
    computeBridgePlanSummary
  };
  globalThis.BeyondKitchenRecipes = library;
  if (typeof module === 'object' && module.exports) module.exports = library;
})();

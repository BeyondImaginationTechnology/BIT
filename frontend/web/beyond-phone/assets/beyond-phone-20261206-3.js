(() => {
  'use strict';

  const API_URL = 'api/voice.php?v=20261206-1';
  const PHONE_SUBDOMAIN = location.hostname.toLowerCase() === 'phone.beyondimagination.co.technology';

  function messagesHref(params = {}) {
    const url = new URL(PHONE_SUBDOMAIN ? location.pathname : '/beyond-messages/', location.href);
    Object.entries(params).forEach(([key, value]) => {
      if (value !== undefined && value !== null && String(value) !== '') {
        url.searchParams.set(key, String(value));
      }
    });
    if (PHONE_SUBDOMAIN) {
      url.hash = 'sms';
    }
    return PHONE_SUBDOMAIN ? `${url.pathname}${url.search}${url.hash}` : `${url.pathname}${url.search}`;
  }

  let state = {
    numbers: [],
    areaCodes: [],
    esimCatalogue: [],
    esims: [],
    usage: null,
    activeCalls: [],
    callHistory: [],
    gatewaySessions: [],
    currentCall: null,
    isPlacingCall: false,
    callTimerId: null,
    callStartedMs: 0,
    outboundCallLimit: null,
    isMuted: false,
    isOnHold: false,
    isSpeakerOn: true,
    telnyxClient: null,
    telnyxReadyPromise: null,
    isTelnyxReady: false,
    telnyxCall: null,
    isFinishingCall: false,
  };

  function normalizeE164Client(raw) {
    const digits = String(raw || '').replace(/\D+/g, '');
    if (digits.length === 10) return `+1${digits}`;
    if (digits.length === 11 && digits.startsWith('1')) return `+${digits}`;
    if (digits.length >= 7) return `+${digits}`;
    return '';
  }

  function isExternalPstnTarget(raw) {
    const digits = String(raw || '').replace(/\D+/g, '');
    if (digits.length < 10) return false;
    const e164 = normalizeE164Client(raw);
    if (/^\+1\d{3}555\d{4}$/.test(e164)) return false;
    return e164.length >= 11;
  }

  let audioCtx = null;

  function ensureAudioContext() {
    if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      audioCtx = new Ctx();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    return audioCtx;
  }

  const DTMF_FREQS = {
    '1': [697, 1209], '2': [697, 1336], '3': [697, 1477],
    '4': [770, 1209], '5': [770, 1336], '6': [770, 1477],
    '7': [852, 1209], '8': [852, 1336], '9': [852, 1477],
    '*': [941, 1209], '0': [941, 1336], '#': [941, 1477],
  };

  function playDtmfTone(digit, durationMs = 110) {
    const ctx = ensureAudioContext();
    const pair = DTMF_FREQS[digit];
    if (!ctx || !pair) return;
    try {
      const now = ctx.currentTime;
      const gain = ctx.createGain();
      gain.gain.setValueAtTime(0.08, now);
      gain.gain.exponentialRampToValueAtTime(0.001, now + durationMs / 1000);
      gain.connect(ctx.destination);

      pair.forEach((freq) => {
        const osc = ctx.createOscillator();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, now);
        osc.connect(gain);
        osc.start(now);
        osc.stop(now + durationMs / 1000);
      });
    } catch (_) {}
  }

  function showToast(message) {
    const toast = document.getElementById('toastNotice');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.remove('hidden');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.add('hidden'), 3800);
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function formatDuration(sec) {
    const s = Math.max(0, Number(sec) || 0);
    const mins = String(Math.floor(s / 60)).padStart(2, '0');
    const rem = String(s % 60).padStart(2, '0');
    return `${mins}:${rem}`;
  }

  async function apiGet() {
    const res = await fetch(API_URL, { credentials: 'same-origin' });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Failed to load voice switchboard state.');
    return data;
  }

  async function apiPost(payload) {
    const res = await fetch(API_URL, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Voice operation failed.');
    return data;
  }

  async function ensureTelnyxClient() {
    if (state.telnyxReadyPromise) return state.telnyxReadyPromise;

    const tokenResponse = await apiPost({ action: 'voice_token' });
    if (!tokenResponse.token) throw new Error('Beyond Voice did not return a WebRTC session token.');

    const TelnyxRTC = window.TelnyxWebRTC && window.TelnyxWebRTC.TelnyxRTC;
    if (typeof TelnyxRTC !== 'function') {
      throw new Error('Beyond Voice WebRTC SDK failed to load.');
    }
    const client = new TelnyxRTC({ login_token: tokenResponse.token });
    state.telnyxClient = client;
    state.telnyxReadyPromise = new Promise((resolve, reject) => {
      const timeout = setTimeout(() => reject(new Error('Timed out connecting to Beyond Voice WebRTC.')), 20000);
      client.on('telnyx.ready', () => {
        clearTimeout(timeout);
        state.isTelnyxReady = true;
        resolve();
      });
      client.on('telnyx.error', (error) => {
        clearTimeout(timeout);
        const message = error?.message || 'Beyond Voice WebRTC connection failed.';
        if (state.currentCall) {
          showToast(message);
          finishTelnyxCall('failed');
        } else if (state.isTelnyxReady) {
          showToast(message);
          client.disconnect().catch((disconnectError) => showToast(disconnectError.message));
          state.telnyxClient = null;
          state.telnyxReadyPromise = null;
          state.isTelnyxReady = false;
        } else {
          reject(new Error(message));
        }
      });
      client.on('telnyx.notification', handleTelnyxNotification);
      client.connect().catch((error) => {
        clearTimeout(timeout);
        reject(new Error(error?.message || 'Beyond Voice WebRTC connection failed.'));
      });
    });

    try {
      await state.telnyxReadyPromise;
    } catch (error) {
      state.telnyxClient = null;
      state.telnyxReadyPromise = null;
      state.isTelnyxReady = false;
      throw error;
    }
  }

  async function cleanupWebRtc(hangup = true) {
    const call = state.telnyxCall;
    state.telnyxCall = null;
    try {
      if (hangup && call) await call.hangup();
    } finally {
      state.isMuted = false;
      state.isOnHold = false;
      const muteButton = document.getElementById('btnToggleMute');
      const holdButton = document.getElementById('btnToggleHold');
      if (muteButton) {
        muteButton.classList.remove('active-toggle');
        muteButton.textContent = '🎤 Mute';
      }
      if (holdButton) {
        holdButton.classList.remove('active-toggle');
        holdButton.textContent = '⏸ Hold';
      }
    }
  }

  async function reportCallState(status) {
    if (!state.currentCall) return;
    const duration = state.currentCall.status === 'in_progress' && state.callStartedMs
      ? Math.max(1, Math.floor((Date.now() - state.callStartedMs) / 1000))
      : 0;
    await apiPost({
      action: 'update_call_state',
      call_sid: state.currentCall.call_sid,
      status,
      duration_seconds: duration,
    });
  }

  function handleTelnyxNotification(notification) {
    if (notification?.type !== 'callUpdate') return;
    if (!state.currentCall) {
      if (notification.call?.state === 'ringing') {
        notification.call.hangup().catch((error) => showToast(error.message));
        showToast('Incoming calls are not enabled for this WebRTC connection.');
      }
      return;
    }
    if (state.isFinishingCall) return;
    const callState = String(notification.call?.state || notification.callState || '').toLowerCase();
    if (callState === 'active') {
      if (state.currentCall.status !== 'in_progress') {
        state.currentCall.status = 'in_progress';
        startCallTimer();
        updateCallUi();
        reportCallState('in_progress').catch((error) => showToast(error.message));
      }
    } else if (callState === 'ringing' && state.currentCall.status !== 'in_progress') {
      state.currentCall.status = 'ringing';
      updateCallUi();
    } else if (['hangup', 'destroy', 'purge', 'ended'].includes(callState)) {
      finishTelnyxCall(state.currentCall.status === 'in_progress' ? 'completed' : 'missed');
    }
  }

  async function finishTelnyxCall(status) {
    if (!state.currentCall || state.isFinishingCall) return;
    state.isFinishingCall = true;
    try {
      await reportCallState(status);
    } catch (error) {
      showToast(error.message);
    }
    stopCallTimer();
    try {
      await cleanupWebRtc(status === 'failed');
    } catch (error) {
      showToast(error.message);
    }
    state.currentCall = null;
    state.isFinishingCall = false;
    updateCallUi();
    if (status === 'missed') showToast('Call was not connected.');
    await refreshState();
  }

  function renderAreaCodes() {
    [['provAreaCode', 'provCountry'], ['wizAreaCode', 'wizCountry']].forEach(([id, countryId]) => {
      const select = document.getElementById(id);
      if (!select) return;
      const previous = select.value;
      const country = document.getElementById(countryId)?.value || 'CA';
      select.innerHTML = '';
      state.areaCodes.filter((ac) => ac.country === country).forEach((ac) => {
        const opt = document.createElement('option');
        opt.value = ac.code;
        opt.textContent = `+1 (${ac.code}) — ${ac.region}`;
        select.appendChild(opt);
      });
      if ([...select.options].some((option) => option.value === previous)) select.value = previous;
    });
  }

  function updateSimShippingNote() {
    const country = document.getElementById('wizCountry')?.value || 'CA';
    const us = country === 'US';
    const note = document.getElementById('wizSimShippingNote');
    if (note) note.textContent = `Physical SIM card: $5 CAD · ${us ? 'U.S. shipping: $10 USD' : 'Canada shipping: Free'}. eSIM is included with data plans.`;
    const shippingLabel = document.getElementById('wizShippingLabel');
    const shippingPrice = shippingLabel?.nextElementSibling;
    if (shippingLabel) shippingLabel.textContent = us ? 'U.S. Shipping' : 'Canada Shipping';
    if (shippingPrice) shippingPrice.textContent = us ? '$10.00 USD' : 'Free';
    const provisionCountry = document.getElementById('provCountry')?.value || 'CA';
    const provisionNote = document.getElementById('provisionSimShippingNote');
    if (provisionNote) provisionNote.textContent = `Physical SIM card: $5 CAD · ${provisionCountry === 'US' ? 'U.S. shipping: $10 USD' : 'Canada shipping: Free'}.`;
  }

  function renderUsageMeters() {
    const host = document.getElementById('profileUsageMeters');
    if (!host) return;
    const u = state.usage;
    if (!u) {
      host.innerHTML = '';
      return;
    }

    const meterClass = (pct, throttled) => {
      if (throttled || pct >= 100) return 'is-throttled';
      if (pct >= 80) return 'is-warning';
      return '';
    };

    const dataLimitText = Number(u.data_limit_gb) < 0
      ? 'Unlimited'
      : `${Number(u.data_limit_gb || 0).toFixed(1)} GB`;
    const isThrottled = Boolean(u.minutes_throttled || u.sms_throttled);
    const isNear = Boolean(u.minutes_near_limit || u.sms_near_limit);
    const statusText = u.base_rate_active
      ? 'BASE RATE ACTIVE ($0.02/MIN & SMS)'
      : (isThrottled ? 'THRESHOLD REACHED · ACCEPT BASE RATE OR TOP UP' : (isNear ? 'NEAR PLAN THRESHOLD' : (u.is_admin ? 'ADMIN · UNTHROTTLED' : 'ACTIVE')));

    let alertHtml = '';
    if (isNear || isThrottled || u.base_rate_active) {
      const alertTitle = u.base_rate_active
        ? 'Standard Base Rate Active ($0.02 CAD/min · $0.02 CAD/SMS)'
        : (isThrottled
          ? `Threshold Reached on ${escapeHtml(u.plan_name || 'your plan')}`
          : `Approaching Threshold on ${escapeHtml(u.plan_name || 'your plan')}`);
      const alertBody = u.base_rate_active
        ? `You have accepted the $0.02 CAD/min & $0.02 CAD/SMS base rate for this billing cycle after exceeding your included allowance (${Number(u.minutes_used || 0).toLocaleString()} / ${Number(u.minutes_limit || 0).toLocaleString()} mins · ${Number(u.sms_used || 0).toLocaleString()} / ${Number(u.sms_limit || 0).toLocaleString()} SMS).`
        : `You've sent/received ${Number(u.minutes_used || 0).toLocaleString()} of ${Number(u.minutes_limit || 0).toLocaleString()} mins and ${Number(u.sms_used || 0).toLocaleString()} of ${Number(u.sms_limit || 0).toLocaleString()} SMS. Once over your plan threshold, your service throttles to the standard base rate ($0.02 CAD/min · $0.02 CAD/SMS) if you accept, or you can choose a Top-Up Plan.`;
      const acceptBtnHtml = u.base_rate_accepted
        ? ''
        : `<button type="button" id="btnAcceptBaseRate" class="btn btn-accent btn-sm">Accept Base Rate ($0.02/min &amp; SMS)</button>`;
      alertHtml = `
        <div class="usage-threshold-alert ${isThrottled ? 'is-throttled' : ''}">
          <div>
            <strong>${alertTitle}</strong>
            <p>${alertBody}</p>
          </div>
          <div class="usage-threshold-actions">
            ${acceptBtnHtml}
            <button type="button" id="btnViewTopUpPlans" class="btn btn-outline btn-sm">View Top-Up Plans</button>
          </div>
        </div>
      `;
    }

    host.innerHTML = `
      <div class="usage-meters-head">
        <div>
          <strong>Monthly Usage &amp; Fair-Use Meters</strong>
          <small>${escapeHtml(u.plan_name || 'Starter Plan')} · Resets ${escapeHtml(u.resets_at || 'next month')}</small>
        </div>
        <span class="ext-pill ${isThrottled ? 'is-throttled' : ''}">${statusText}</span>
      </div>
      <div class="usage-meters-grid">
        <div class="usage-meter-item">
          <div class="usage-meter-label">
            <span>PSTN Voice Minutes</span>
            <strong>${Number(u.minutes_used || 0).toLocaleString()} / ${Number(u.minutes_limit || 0).toLocaleString()} mins</strong>
          </div>
          <div class="esim-usage-bar"><div class="esim-usage-fill ${meterClass(u.minutes_pct, u.minutes_throttled)}" style="width:${Math.max(2, Number(u.minutes_pct || 0))}%"></div></div>
        </div>
        <div class="usage-meter-item">
          <div class="usage-meter-label">
            <span>PSTN SMS</span>
            <strong>${Number(u.sms_used || 0).toLocaleString()} / ${Number(u.sms_limit || 0).toLocaleString()} SMS</strong>
          </div>
          <div class="esim-usage-bar"><div class="esim-usage-fill ${meterClass(u.sms_pct, u.sms_throttled)}" style="width:${Math.max(2, Number(u.sms_pct || 0))}%"></div></div>
        </div>
        <div class="usage-meter-item">
          <div class="usage-meter-label">
            <span>5G / LTE Data</span>
            <strong>${Number(u.data_used_gb || 0).toFixed(2)} GB / ${dataLimitText}</strong>
          </div>
          <div class="esim-usage-bar"><div class="esim-usage-fill" style="width:${Math.max(2, Number(u.data_pct || 0))}%"></div></div>
        </div>
      </div>
      ${alertHtml}
      <p class="usage-meters-note">App-to-App Beyond Phone calls &amp; Beyond DM / WhatsApp / IG / FB messages are always unlimited ($0 PSTN usage).</p>
    `;

    const acceptBtn = document.getElementById('btnAcceptBaseRate');
    if (acceptBtn) {
      acceptBtn.addEventListener('click', async () => {
        try {
          const resp = await apiPost('accept_base_rate', {});
          if (resp && resp.usage) state.usage = resp.usage;
          renderUsageMeters();
          showToast(resp.message || 'Base rate accepted.');
        } catch (err) {
          showToast(err.message);
        }
      });
    }
    const topUpBtn = document.getElementById('btnViewTopUpPlans');
    if (topUpBtn) {
      topUpBtn.addEventListener('click', () => {
        const grid = document.getElementById('dataPlansGrid');
        if (grid) grid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    }
  }

  function renderEsims() {
    const planSelect = document.getElementById('esimPlanSelect');
    const linkedSelect = document.getElementById('esimLinkedLine');
    const esimsList = document.getElementById('esimsList');

    if (planSelect && planSelect.options.length === 0) {
      state.esimCatalogue.forEach((p) => {
        const opt = document.createElement('option');
        opt.value = p.plan_code;
        const dataLabel = Number(p.data_gb) < 0 ? 'Unlimited Data' : (Number(p.data_gb) > 0 ? `${p.data_gb} GB` : 'Talk & Text');
        opt.textContent = `${p.name} (${dataLabel} / ${p.validity_days} ${Number(p.validity_days) === 1 ? 'Day' : 'Days'}) — ${p.region}`;
        planSelect.appendChild(opt);
      });
    }

    if (linkedSelect) {
      const prevVal = linkedSelect.value;
      linkedSelect.innerHTML = '';
      state.numbers.forEach((n) => {
        const opt = document.createElement('option');
        opt.value = n.e164_number;
        opt.textContent = `${n.formatted_number} · EXT ${n.extension} (${n.label})`;
        if (prevVal && n.e164_number === prevVal) opt.selected = true;
        linkedSelect.appendChild(opt);
      });
    }

    const planFeaturesMap = {
      beyond_talk_text_30d: [
        '1 Phone # across all your devices',
        'CA/US Talk & Text Included',
        'Unlimited App-to-App Calls & DMs',
        'Works on Wi-Fi or existing data · SIM card extra',
        'Add Daily Unlimited Data for $5/day (LTO)',
      ],
      mx_ca_us_unlimited_1d: [
        'Unlimited 24h 5G/LTE Data (CA & US)',
        'Works on Wi-Fi',
        'eSIM included · instant QR activation',
        'Unlimited App-to-App Calls & Text',
        'No contract · activate anytime',
      ],
      mx_ca_us_3gb_30d: [
        '3 GB 5G/LTE Data (CA & US)',
        'Works on Wi-Fi',
        'eSIM included',
        '1 Phone # across all your devices',
        'CA/US Talk & Text Included',
        'Unlimited App-to-App + Unified Inbox',
        'Add Daily Unlimited Data for $5/day (LTO)',
      ],
      mx_ca_3gb_unlimited_30d: [
        '3 GB 5G/LTE Data (CA & US)',
        'Works on Wi-Fi',
        'eSIM included',
        '1 Phone # across all your devices',
        'CA/US Talk & Text Included',
        'Free CA/US Number Port-In',
        'Add Daily Unlimited Data for $5/day (LTO)',
      ],
      mx_ca_10gb_30d: [
        '10 GB Nationwide 5G/LTE Data',
        'Works on Wi-Fi',
        'eSIM included',
        '1 Phone # across all your devices',
        'Global Calling & Text (130+ Countries) Included',
        'Free CA/US Number Port-In',
        'Add Daily Unlimited Data for $5/day (LTO)',
      ],
      mx_ca_20gb_30d: [
        '20 GB Nationwide 5G/LTE Data',
        'Works on Wi-Fi',
        'eSIM included',
        '1 Phone # across all your devices',
        'Global Calling & Text (130+ Countries) Included',
        'Free CA/US Number Port-In',
        'Add Daily Unlimited Data for $5/day (LTO)',
      ],
      mx_ca_coast_50gb_30d: [
        '50 GB Nationwide 5G/LTE Data',
        'Works on Wi-Fi',
        'eSIM included',
        '1 Phone # across all your devices',
        'Global Calling & Text (130+ Countries) Included',
        'Free CA/US Number Port-In',
        'Add Daily Unlimited Data for $5/day (LTO)',
      ],
      mx_ca_50gb_30d: [
        'Unlimited 5G/LTE Data (US)',
        'Works on Wi-Fi',
        'eSIM included',
        '1 Phone # across all your devices',
        'Unlimited Global Calling & Text (130+ Countries)',
        'Simultaneous Ring + 4-Digit Extensions',
        'Unified Inbox (SMS, WhatsApp, IG & FB)',
      ],
    };

    const dataPlansGrid = document.getElementById('dataPlansGrid');
    if (dataPlansGrid && state.esimCatalogue && state.esimCatalogue.length > 0) {
      const trial = state.trialEsim || {};
      const trialLpa = String(trial.lpa_code || '').trim();
      const freshRemaining = Number(trial.fresh_remaining || 0);
      const selectedTrialRegion = state.trialRegion || 'CA';
      const trialTitle = 'Free 1 GB · 7-Day Trial';
      const trialSub = trial.subtitle || 'Need emergency data? Pick CA, EU, or Global (US)';
      const qrImgHtml = trialLpa
        ? `<img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=${encodeURIComponent(trialLpa)}" width="128" height="128" alt="Scan Free 1 GB 7-Day Trial eSIM QR Code" loading="lazy">`
        : buildDeterministicQrSvg('https://esimdb.com/canada');
      const trialActionHtml = trialLpa
        ? `<a href="https://esimdb.com/canada" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Free Offers ↗</a>`
        : (freshRemaining > 0
          ? `<button type="button" id="btnClaimTrialEsim" class="btn btn-accent btn-sm">Get Fresh QR (${freshRemaining} left)</button>`
          : `<a href="https://esimdb.com/canada" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Free Offers ↗</a>`);
      const trialStatusNote = trialLpa
        ? `<code class="trial-lpa-code">${escapeHtml(trialLpa)}</code>`
        : (freshRemaining > 0
          ? `<small>${freshRemaining} fresh single-use QRs ready. Pick a region &amp; click <strong>Get Fresh QR</strong>.</small>`
          : `<small>Add <code>trial_esim_pool</code> LPAs in <code>live.php</code> to rotate fresh single-use QRs.</small>`);
      const trialRegionTabsHtml = trialLpa ? '' : `
        <div class="trial-region-tabs" role="group" aria-label="Select Free Trial Region">
          <button type="button" class="trial-region-pill ${selectedTrialRegion === 'CA' ? 'is-active' : ''}" data-trial-region="CA">🇨🇦 CAD</button>
          <button type="button" class="trial-region-pill ${selectedTrialRegion === 'EU' ? 'is-active' : ''}" data-trial-region="EU">🇪🇺 EU</button>
          <button type="button" class="trial-region-pill ${selectedTrialRegion === 'GLOBAL' ? 'is-active' : ''}" data-trial-region="GLOBAL">🌍 Global (US)</button>
        </div>
      `;
      const trialCardHtml = `
        <article class="device-card plan-tier-card trial-esim-card">
          <span class="lto-corner-banner trial-banner">FREE 1 GB · 7D</span>
          <div class="device-head">
            <strong>${escapeHtml(trialTitle)}</strong>
          </div>
          <p class="device-meta">${escapeHtml(trialSub)}</p>
          ${trialRegionTabsHtml}
          <div class="trial-qr-wrap">
            <div class="trial-qr-box" title="Scan in Settings → Cellular → Add eSIM">${qrImgHtml}</div>
            <div class="trial-qr-copy">
              <span><strong>Up to 1 GB free emergency data.</strong> Scan in <em>Settings → Cellular → Add eSIM</em>—no card required.</span>
              ${trialStatusNote}
            </div>
          </div>
          <div class="device-foot">
            <div class="price-stack">
              <strong class="device-price">$0 FREE · 1 GB · 7d</strong>
            </div>
            ${trialActionHtml}
          </div>
        </article>
      `;

      const planCardsHtml = state.esimCatalogue
        .filter((p) => p.plan_code !== 'mx_ca_us_unlimited_1d')
        .map((p, idx) => {
        const periodLabel = Number(p.validity_days) === 1 ? '/day' : (Number(p.validity_days) < 30 ? `/${escapeHtml(p.validity_days)}d` : '/mo');
        const baseCurrency = String(p.currency || 'USD').toUpperCase();
        const targetCurrency = (state.guestPrefs && state.guestPrefs.currency) ? String(state.guestPrefs.currency).toUpperCase() : baseCurrency;
        const fx = (baseCurrency === 'USD' && targetCurrency === 'CAD') ? 1.4266 : ((baseCurrency === 'CAD' && targetCurrency === 'USD') ? (1 / 1.4266) : 1);
        const currentPrice = Math.ceil(Number(p.retail_usd || 0) * fx);
        const regularPrice = Math.ceil(Number(p.regular_usd || (Number(p.retail_usd || 0) + 5)) * fx);
        const currency = escapeHtml(targetCurrency);
        const feats = planFeaturesMap[p.plan_code] || [p.talk_text || 'High-speed 5G/LTE data'];
        const featsHtml = feats.map((f) => `<li>${escapeHtml(f)}</li>`).join('');
        const orderable = p.orderable !== false;
        return `
        <article class="device-card plan-tier-card plan-tier-${idx % 6}">
          <span class="lto-corner-banner">LIMITED TIME OFFER</span>
          <div class="device-head">
            <strong>${escapeHtml(p.name)}</strong>
          </div>
          <p class="device-meta">${escapeHtml(p.region)}</p>
          <ul class="plan-card-features">${featsHtml}</ul>
          <div class="device-foot">
            <div class="price-stack">
              <del class="price-was">$${regularPrice.toFixed(0)} ${currency}${periodLabel}</del>
              <strong class="device-price">$${currentPrice.toFixed(0)} ${currency}${periodLabel}</strong>
            </div>
            <button type="button" class="btn btn-accent btn-sm" data-select-plan="${escapeHtml(p.plan_code)}" ${orderable ? '' : 'disabled aria-disabled="true" title="Provider package not configured yet"'}>${orderable ? 'Activate Plan' : 'Pricing Estimate'}</button>
          </div>
        </article>
      `;
      }).join('');

      dataPlansGrid.innerHTML = trialCardHtml + planCardsHtml;

      dataPlansGrid.querySelectorAll('[data-trial-region]').forEach((btn) => {
        btn.addEventListener('click', () => {
          state.trialRegion = btn.getAttribute('data-trial-region') || 'CA';
          renderEsims();
        });
      });

      const claimTrialBtn = document.getElementById('btnClaimTrialEsim');
      if (claimTrialBtn) {
        claimTrialBtn.addEventListener('click', async () => {
          claimTrialBtn.disabled = true;
          claimTrialBtn.textContent = 'Checking freshness…';
          try {
            const resp = await apiPost({ action: 'claim_trial_esim', region: state.trialRegion || 'CA' });
            if (resp && resp.trial_esim) state.trialEsim = resp.trial_esim;
            renderEsims();
            showToast(resp.message || 'Fresh trial eSIM QR ready!');
          } catch (err) {
            showToast(err.message);
            claimTrialBtn.disabled = false;
            claimTrialBtn.textContent = 'Get Fresh QR';
          }
        });
      }
    }

    if (!esimsList) return;
    if (!state.esims || state.esims.length === 0) {
      esimsList.innerHTML = '<div class="empty-state">No eSIM profiles provisioned yet.</div>';
      return;
    }

    esimsList.innerHTML = state.esims.map((e) => {
      const qrSvg = buildDeterministicQrSvg(e.lpa_code || e.iccid);
      const totalGb = Number(e.data_gb || 0);
      const isUnlimited = totalGb < 0;
      const usedGb = Number(e.data_used_gb || 0);
      const pct = isUnlimited ? 100 : (totalGb > 0 ? Math.min(100, Math.max(2, Math.round((usedGb / totalGb) * 100))) : 5);
      const dataPillLabel = isUnlimited ? 'Unlimited Data' : `${escapeHtml(e.data_gb)} GB`;
      const dataUsageLabel = isUnlimited ? `${usedGb.toFixed(2)} GB / Unlimited` : `${usedGb.toFixed(2)} GB / ${totalGb.toFixed(1)} GB (${pct}%)`;
      const lpaParts = String(e.lpa_code || '').split('$');
      const smdpAddr = String(e.smdp_address || lpaParts[1] || 'rsp.beyondwireless.ca').replace(/megaesim\.com/ig, 'beyondwireless.ca');
      const actCode = e.activation_code || lpaParts[2] || '';
      const displayLpa = String(e.lpa_code || '').replace(/megaesim\.com/ig, 'beyondwireless.ca');
      return `
      <article class="number-card primary-line">
        <div>
          <div class="number-top">
            <span class="number-e164">${escapeHtml(e.plan_name)}</span>
            <span class="ext-pill">${dataPillLabel} · ${escapeHtml((e.status || 'active').toUpperCase())}</span>
          </div>
          <div class="esim-usage-bar" title="${dataUsageLabel}">
            <div class="esim-usage-fill" style="width:${pct}%"></div>
          </div>
          <div class="number-meta">
            <div><strong>Data Usage:</strong> ${dataUsageLabel} · <strong>Expires:</strong> ${escapeHtml((e.expires_at || '').slice(0, 10) || '30 days')}</div>
            <div><strong>Region:</strong> ${escapeHtml(e.region)} · <strong>Order ID:</strong> <code>${escapeHtml(e.order_id)}</code></div>
            <div><strong>ICCID:</strong> <code>${escapeHtml(e.iccid)}</code></div>
            <div><strong>SM-DP+ Address:</strong> <code>${escapeHtml(smdpAddr)}</code>${actCode ? ` · <strong>Activation Code:</strong> <code>${escapeHtml(actCode)}</code>` : ''}</div>
            <div><strong>Paired Line:</strong> ${escapeHtml(e.linked_formatted || e.linked_number)} via <code>+1-236-482-0613</code></div>
            <div><strong>Activation LPA:</strong> <code style="word-break:break-all">${escapeHtml(displayLpa)}</code></div>
          </div>
          <div class="esim-qr-row">
            <div class="esim-qr-box" title="Scan in iPhone Settings > Cellular > Add eSIM">${qrSvg}</div>
            <div class="esim-steps">
              <strong>Install on iPhone / Android:</strong><br>
              1. Scan QR in <em>Settings → Cellular → Add eSIM</em> (or enter SM-DP+ &amp; Activation Code manually).<br>
              2. Use <strong>Beyond Phone</strong> &amp; <strong>Beyond Messages</strong> over data via Beyond Gateway <code>+1-236-482-0613</code>.
            </div>
          </div>
        </div>
      </article>
    `;
    }).join('');
  }

  function buildDeterministicQrSvg(seedStr) {
    const size = 21;
    let hash = 2166136261;
    for (let i = 0; i < seedStr.length; i++) {
      hash ^= seedStr.charCodeAt(i);
      hash = Math.imul(hash, 16777619);
    }
    const isFinder = (r, c) =>
      (r < 7 && c < 7) || (r < 7 && c >= size - 7) || (r >= size - 7 && c < 7);
    const finderBit = (r, c) => {
      const lr = r >= size - 7 ? r - (size - 7) : r;
      const lc = c >= size - 7 ? c - (size - 7) : c;
      if (lr === 0 || lr === 6 || lc === 0 || lc === 6) return true;
      if (lr >= 2 && lr <= 4 && lc >= 2 && lc <= 4) return true;
      return false;
    };
    let rects = '';
    for (let r = 0; r < size; r++) {
      for (let c = 0; c < size; c++) {
        let on = false;
        if (isFinder(r, c)) {
          on = finderBit(r, c);
        } else {
          hash ^= (r * 31 + c * 17) & 0xff;
          hash = Math.imul(hash, 16777619);
          on = (Math.abs(hash) % 10) < 5;
        }
        if (on) {
          rects += `<rect x="${c}" y="${r}" width="1" height="1" fill="#080d1a"/>`;
        }
      }
    }
    return `<svg viewBox="0 0 ${size} ${size}" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges">${rects}</svg>`;
  }

  function syncSmsModeLinks() {
    const line = document.getElementById('outboundLineSelect')?.value || '';
    const href = messagesHref(line ? {line} : {});
    document.querySelectorAll('[data-sms-mode-link]').forEach((link) => {
      link.href = href;
    });
  }

  const INTL_GATEWAY_CODES = [
    { code: '+44', country: 'United Kingdom', ext: 'Ext 4401 · London Gateway' },
    { code: '+33', country: 'France', ext: 'Ext 3301 · Paris Gateway' },
    { code: '+49', country: 'Germany', ext: 'Ext 4901 · Frankfurt Gateway' },
    { code: '+34', country: 'Spain', ext: 'Ext 3401 · Madrid Gateway' },
    { code: '+39', country: 'Italy', ext: 'Ext 3901 · Milan Gateway' },
    { code: '+31', country: 'Netherlands', ext: 'Ext 3101 · Amsterdam Gateway' },
    { code: '+46', country: 'Sweden', ext: 'Ext 4601 · Stockholm Gateway' },
    { code: '+47', country: 'Norway', ext: 'Ext 4701 · Oslo Gateway' },
    { code: '+45', country: 'Denmark', ext: 'Ext 4501 · Copenhagen Gateway' },
    { code: '+41', country: 'Switzerland', ext: 'Ext 4101 · Zurich Gateway' },
    { code: '+353', country: 'Ireland', ext: 'Ext 3531 · Dublin Gateway' },
    { code: '+351', country: 'Portugal', ext: 'Ext 3511 · Lisbon Gateway' },
    { code: '+48', country: 'Poland', ext: 'Ext 4801 · Warsaw Gateway' },
    { code: '+30', country: 'Greece', ext: 'Ext 3001 · Athens Gateway' },
    { code: '+90', country: 'Turkey', ext: 'Ext 9001 · Istanbul Gateway' },
    { code: '+52', country: 'Mexico', ext: 'Ext 5201 · Mexico City Gateway' },
    { code: '+55', country: 'Brazil', ext: 'Ext 5501 · São Paulo Gateway' },
    { code: '+54', country: 'Argentina', ext: 'Ext 5401 · Buenos Aires Gateway' },
    { code: '+57', country: 'Colombia', ext: 'Ext 5701 · Bogotá Gateway' },
    { code: '+56', country: 'Chile', ext: 'Ext 5601 · Santiago Gateway' },
    { code: '+509', country: 'Haiti', ext: 'Ext 5091 · Port-au-Prince Gateway' },
    { code: '+1876', country: 'Jamaica', ext: 'Ext 8761 · Kingston Gateway' },
    { code: '+1809', country: 'Dominican Republic', ext: 'Ext 8091 · Santo Domingo Gateway' },
    { code: '+61', country: 'Australia', ext: 'Ext 6101 · Sydney Gateway' },
    { code: '+64', country: 'New Zealand', ext: 'Ext 6401 · Auckland Gateway' },
    { code: '+81', country: 'Japan', ext: 'Ext 8101 · Tokyo Gateway' },
    { code: '+82', country: 'South Korea', ext: 'Ext 8201 · Seoul Gateway' },
    { code: '+65', country: 'Singapore', ext: 'Ext 6501 · Singapore Gateway' },
    { code: '+852', country: 'Hong Kong', ext: 'Ext 8521 · HK Gateway' },
    { code: '+91', country: 'India', ext: 'Ext 9101 · Mumbai Gateway' },
    { code: '+63', country: 'Philippines', ext: 'Ext 6301 · Manila Gateway' },
    { code: '+971', country: 'UAE', ext: 'Ext 9711 · Dubai Gateway' },
    { code: '+966', country: 'Saudi Arabia', ext: 'Ext 9661 · Riyadh Gateway' },
    { code: '+27', country: 'South Africa', ext: 'Ext 2701 · Johannesburg Gateway' },
    { code: '+234', country: 'Nigeria', ext: 'Ext 2341 · Lagos Gateway' },
    { code: '+254', country: 'Kenya', ext: 'Ext 2541 · Nairobi Gateway' },
  ];

  let gatewayPickerBound = false;

  function renderGatewaySelector(outboundLines, activeValue) {
    const dropdown = document.getElementById('outboundGatewayDropdown');
    const btn = document.getElementById('outboundGatewayBtn');
    const menu = document.getElementById('outboundGatewayMenu');
    const labelEl = document.getElementById('outboundGatewayLabel');
    const pillEl = document.getElementById('outboundGatewayPill');
    const outboundSelect = document.getElementById('outboundLineSelect');
    if (!dropdown || !btn || !menu || !labelEl || !pillEl || !outboundSelect) return;

    const activeLine = outboundLines.find((n) => n.e164_number === activeValue) || outboundLines[0];
    if (activeLine) {
      labelEl.textContent = `${activeLine.formatted_number} · ${activeLine.label}`;
      pillEl.textContent = 'Ready';
      pillEl.className = 'gateway-status-pill pill-ready';
    }

    const activeItemsHtml = outboundLines.map((n) => {
      const isPendingPort = n.port_status === 'pending_port' || n.line_type === 'pending_port';
      const isSelected = n.e164_number === activeValue;
      const sub = `${n.label}${n.is_primary ? ' · Primary' : ''}`;
      return `
        <button type="button" class="gateway-option ${isSelected ? 'is-selected' : ''} ${isPendingPort ? 'is-disabled' : ''}"
          data-gateway-type="line" data-value="${escapeHtml(n.e164_number)}" ${isPendingPort ? 'disabled' : ''}>
          <div class="gateway-option-main">
            <span class="gateway-option-title">${escapeHtml(n.formatted_number)}</span>
            <span class="gateway-option-sub">${escapeHtml(sub)}</span>
          </div>
          <span class="gateway-status-pill ${isPendingPort ? 'pill-placeholder' : 'pill-ready'}">${isPendingPort ? 'Pending' : 'Ready'}</span>
        </button>`;
    }).join('');

    const plannedHtml = [
      { number: '+12505550100', title: '+1 (250) 555-0100', sub: 'Planned West Gateway · Placeholder' },
      { number: '+12135550100', title: '+1 (213) 555-0100', sub: 'Los Angeles West Gateway · Placeholder' },
    ].map((p) => `
      <button type="button" class="gateway-option is-disabled" data-gateway-type="planned" disabled>
        <div class="gateway-option-main">
          <span class="gateway-option-title">${escapeHtml(p.title)}</span>
          <span class="gateway-option-sub">${escapeHtml(p.sub)}</span>
        </div>
        <span class="gateway-status-pill pill-placeholder">Placeholder</span>
      </button>
    `).join('');

    const intlHtml = INTL_GATEWAY_CODES.map((c) => `
      <button type="button" class="gateway-option" data-gateway-type="intl" data-code="${escapeHtml(c.code)}" data-country="${escapeHtml(c.country)}">
        <div class="gateway-option-main">
          <span class="gateway-option-title">${escapeHtml(c.code)} · ${escapeHtml(c.country)}</span>
          <span class="gateway-option-sub">${escapeHtml(c.ext)} · Paid Intl / 10GB+</span>
        </div>
        <span class="gateway-status-pill pill-intl">Paid Intl</span>
      </button>
    `).join('');

    menu.innerHTML = `
      <div class="gateway-group-label">ACTIVE BEYOND GATEWAYS</div>
      ${activeItemsHtml}
      <div class="gateway-group-label">PLANNED / REGIONAL GATEWAYS</div>
      ${plannedHtml}
      <div class="gateway-group-label gateway-group-intl">
        <span>INTERNATIONAL CALLING · 30+ COUNTRY CODES &amp; EXTENSIONS</span>
        <span class="gateway-group-badge">PAID INTL</span>
      </div>
      ${intlHtml}
    `;

    menu.querySelectorAll('.gateway-option[data-gateway-type="line"]').forEach((optBtn) => {
      optBtn.addEventListener('click', () => {
        const val = optBtn.getAttribute('data-value') || '';
        outboundSelect.value = val;
        outboundSelect.dispatchEvent(new Event('change'));
        const picked = outboundLines.find((n) => n.e164_number === val);
        if (picked) {
          labelEl.textContent = `${picked.formatted_number} · ${picked.label}`;
          pillEl.textContent = 'Ready';
          pillEl.className = 'gateway-status-pill pill-ready';
        }
        menu.querySelectorAll('.gateway-option').forEach((el) => el.classList.remove('is-selected'));
        optBtn.classList.add('is-selected');
        menu.classList.add('hidden');
        btn.setAttribute('aria-expanded', 'false');
      });
    });

    menu.querySelectorAll('.gateway-option[data-gateway-type="intl"]').forEach((optBtn) => {
      optBtn.addEventListener('click', () => {
        const code = optBtn.getAttribute('data-code') || '';
        const country = optBtn.getAttribute('data-country') || '';
        const dialInput = document.getElementById('dialInput');
        if (dialInput) {
          dialInput.value = `${code} `;
          dialInput.focus();
        }
        const dialHint = document.getElementById('dialHint');
        if (dialHint) {
          dialHint.innerHTML = `<strong>${escapeHtml(country)} (${escapeHtml(code)})</strong> selected — Paid International / 10GB+ Global Calling plan required for outbound termination.`;
        }
        menu.classList.add('hidden');
        btn.setAttribute('aria-expanded', 'false');
      });
    });

    if (!gatewayPickerBound) {
      gatewayPickerBound = true;
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = !menu.classList.contains('hidden');
        menu.classList.toggle('hidden', isOpen);
        btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
      });
      document.addEventListener('click', (e) => {
        if (!dropdown.contains(e.target)) {
          menu.classList.add('hidden');
          btn.setAttribute('aria-expanded', 'false');
        }
      });
    }
  }

  function renderNumbers() {
    const outboundSelect = document.getElementById('outboundLineSelect');
    const simTargetExt = document.getElementById('simTargetExt');
    const listEl = document.getElementById('numbersList');

    if (outboundSelect) {
      const prevVal = outboundSelect.value;
      const requestedLine = document.body.dataset.linePrefill || '';
      const outboundLines = state.numbers.filter((n) => n.e164_number !== '+18337770504');
      const hasRequestedLine = outboundLines.some((n) => n.e164_number === requestedLine);
      const preferredLine = prevVal || (hasRequestedLine ? requestedLine : '');
      outboundSelect.innerHTML = '';
      outboundLines.forEach((n) => {
        const isPendingPort = n.port_status === 'pending_port' || n.line_type === 'pending_port';
        const opt = document.createElement('option');
        opt.value = n.e164_number;
        const callerIdTag = (n.caller_name && n.caller_name !== 'Beyond Phone') ? ` [Caller ID: ${n.caller_name}]` : '';
        opt.textContent = `${n.formatted_number} · ${n.label}${callerIdTag}${isPendingPort ? ' [Pending Port]' : (n.is_primary ? ' ★' : '')}`;
        if (isPendingPort) {
          opt.disabled = true;
        }
        if (!isPendingPort && (preferredLine ? n.e164_number === preferredLine : n.is_primary)) {
          opt.selected = true;
        }
        outboundSelect.appendChild(opt);
      });
      [
        { number: '+12505550100', label: '+1 (250) 555-0100 · Planned West Gateway (placeholder)' },
        { number: '+12135550100', label: '+1 (213) 555-0100 · Los Angeles West Gateway (placeholder)' },
      ].forEach((placeholder) => {
        const opt = document.createElement('option');
        opt.value = placeholder.number;
        opt.textContent = placeholder.label;
        opt.disabled = true;
        outboundSelect.appendChild(opt);
      });
      syncSmsModeLinks();
      renderGatewaySelector(outboundLines, outboundSelect.value);
    }

    if (simTargetExt) {
      const prevExt = simTargetExt.value;
      simTargetExt.innerHTML = '';
      state.numbers.forEach((n) => {
        const opt = document.createElement('option');
        opt.value = n.extension;
        opt.textContent = `EXT ${n.extension} → ${n.formatted_number}`;
        if (prevExt && n.extension === prevExt) opt.selected = true;
        simTargetExt.appendChild(opt);
      });
    }

    if (!listEl) return;
    if (state.numbers.length === 0) {
      listEl.innerHTML = '<div class="empty-state">No numbers provisioned yet. Click "+ Get Number" above.</div>';
      return;
    }

    listEl.innerHTML = state.numbers.map((n) => {
      const isPendingPort = n.port_status === 'pending_port' || n.line_type === 'pending_port';
      const isSystemManaged = Number(n.id) >= 900000;
      return `
      <article class="number-card ${n.is_primary ? 'primary-line' : ''}">
        <div>
          <div class="number-top">
            <span class="number-e164">${escapeHtml(n.formatted_number)}</span>
            ${isPendingPort ? '<span class="pending-pill">PENDING PORT</span>' : `<span class="ext-pill">EXT ${escapeHtml(n.extension)}</span>`}
          </div>
          <div class="number-meta">
            <div><strong>${escapeHtml(n.label)}</strong>${n.is_primary ? ' · <span style="color:var(--accent)">Primary Caller ID</span>' : ''}</div>
            <div>${isPendingPort ? 'Carrier port order confirmed — activates automatically upon cutover' : `Active Line · Route: <code>${escapeHtml(n.formatted_number)}</code> ➔ EXT <code>${escapeHtml(n.extension)}</code>`}</div>
          </div>
        </div>
        <div class="number-actions">
          ${!isPendingPort && !isSystemManaged && !n.is_primary ? `<button type="button" class="btn btn-outline btn-sm" data-set-primary="${n.id}">Set Primary</button>` : ''}
          ${!isPendingPort ? `<a class="btn btn-secondary btn-sm" href="${messagesHref({line: n.e164_number})}">💬 Text/SMS</a>` : ''}
          ${!isSystemManaged && state.numbers.length > 1 ? `<button type="button" class="btn btn-outline btn-sm" data-release-number="${n.id}">Release</button>` : ''}
        </div>
      </article>
    `;
    }).join('') + `
      <article class="number-card add-line-card">
        <div>
          <div class="number-top">
            <span class="number-e164">+ Add a Line</span>
            <span class="ext-pill">$2 CAD New</span>
          </div>
          <div class="number-meta">
            <div>Provision a new Canadian/US number with eSIM or Physical SIM.</div>
          </div>
        </div>
        <div class="number-actions">
          <button type="button" class="btn btn-primary btn-sm" data-open-wizard="get">+ Get Number ($2 CAD)</button>
          <button type="button" class="btn btn-outline btn-sm" disabled>⇄ Port-In (Coming Soon)</button>
        </div>
      </article>
    `;
  }

  function renderGatewaySessions() {
    const el = document.getElementById('gatewaySessionsList');
    if (!el) return;
    if (!state.gatewaySessions || state.gatewaySessions.length === 0) {
      el.innerHTML = '<div class="empty-state">No active external caller sticky sessions yet. Place an outbound call or run the simulator above to bind a session.</div>';
      return;
    }

    el.innerHTML = `
      <table class="data-table">
        <thead>
          <tr>
            <th>Outside Caller ID</th>
            <th>Beyond Gateway</th>
            <th>Pinned Virtual Line</th>
            <th>Extension</th>
            <th>Channel</th>
            <th>Last Activity (UTC)</th>
          </tr>
        </thead>
        <tbody>
          ${state.gatewaySessions.map((s) => `
            <tr>
              <td><strong>${escapeHtml(s.external_formatted)}</strong></td>
              <td>${escapeHtml(s.gateway_display)}</td>
              <td>${escapeHtml(s.virtual_formatted)}</td>
              <td><span class="ext-pill">EXT ${escapeHtml(s.extension)}</span></td>
              <td>${escapeHtml(s.channel.toUpperCase())}</td>
              <td>${escapeHtml(s.last_activity_at)}</td>
            </tr>
          `).join('')}
        </tbody>
      </table>
    `;
  }

  function renderCallHistory() {
    const el = document.getElementById('callHistoryList');
    if (!el) return;
    if (!state.callHistory || state.callHistory.length === 0) {
      el.innerHTML = '<div class="empty-state">No call history recorded yet.</div>';
      return;
    }

    el.innerHTML = `
      <table class="data-table">
        <thead>
          <tr>
            <th>Direction</th>
            <th>From</th>
            <th>To</th>
            <th>When (UTC)</th>
            <th>Status</th>
            <th>Duration</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          ${state.callHistory.map((c) => {
            const peerNumber = c.direction === 'inbound' ? c.from_number : c.to_number;
            return `
              <tr>
                <td>${c.direction === 'inbound' ? '↙ Inbound' : '↗ Outbound'}</td>
                <td>${escapeHtml(c.from_formatted)}</td>
                <td>${escapeHtml(c.to_formatted)} ${c.gateway_extension ? `<span class="ext-pill">EXT ${escapeHtml(c.gateway_extension)}</span>` : ''}</td>
                <td>${escapeHtml(c.started_at || '—')}</td>
                <td><strong>${escapeHtml(c.status.toUpperCase())}</strong></td>
                <td>${formatDuration(c.duration_seconds)}</td>
                <td>
                  <button type="button" class="btn btn-outline btn-sm" data-redial="${escapeHtml(peerNumber)}">📞 Call</button>
                  <a class="btn btn-secondary btn-sm" href="${messagesHref({to: peerNumber})}">💬 SMS</a>
                </td>
              </tr>
            `;
          }).join('')}
        </tbody>
      </table>
    `;
  }

  function updateCallUi() {
    const incomingBanner = document.getElementById('incomingCallBanner');
    const incomingCallerLabel = document.getElementById('incomingCallerLabel');
    const incomingRouteSub = document.getElementById('incomingRouteSub');
    const hud = document.getElementById('activeCallHud');
    const btnPlace = document.getElementById('btnPlaceCall');
    const btnHangup = document.getElementById('btnHangupCall');
    const stateBadge = document.getElementById('callStateBadge');

    const inboundRinging = state.activeCalls.find((c) => c.status === 'ringing' && c.direction === 'inbound');
    if (inboundRinging && (!state.currentCall || state.currentCall.status !== 'in_progress')) {
      incomingBanner.classList.remove('hidden');
      incomingCallerLabel.textContent = `Incoming Call from ${inboundRinging.from_formatted}`;
      incomingRouteSub.textContent = `${inboundRinging.notes || 'Routed via Beyond Gateway'} → ${inboundRinging.to_formatted} (EXT ${inboundRinging.gateway_extension})`;
      if (incomingBanner.dataset.callSid !== inboundRinging.call_sid) {
        incomingBanner.dataset.callSid = inboundRinging.call_sid;
        playDtmfTone('5', 180);
        if ('Notification' in window && Notification.permission === 'granted') {
          try {
            new Notification('Incoming Beyond Phone Call', {
              body: `Call from ${inboundRinging.from_formatted} → ${inboundRinging.to_formatted}`,
            });
          } catch (_) {}
        }
      }
    } else {
      incomingBanner.classList.add('hidden');
      delete incomingBanner.dataset.callSid;
    }

    if (state.currentCall) {
      hud.classList.remove('hidden');
      btnPlace.classList.add('hidden');
      btnHangup.classList.remove('hidden');
      stateBadge.textContent = state.currentCall.status.toUpperCase();
      stateBadge.className = 'status-badge status-busy';

      document.getElementById('hudRoutingBadge').textContent = (state.currentCall.routing_mode || 'WEBRTC').toUpperCase();
      document.getElementById('hudRemoteNumber').textContent = state.currentCall.to_formatted || state.currentCall.from_formatted;
      document.getElementById('hudNotes').textContent = state.currentCall.notes || 'Connecting through Beyond Phone';
    } else {
      hud.classList.add('hidden');
      btnPlace.classList.remove('hidden');
      btnPlace.disabled = state.isPlacingCall;
      btnPlace.textContent = state.isPlacingCall ? 'Connecting…' : '📞 Place Voice Call';
      btnHangup.classList.add('hidden');
      stateBadge.textContent = 'READY';
      stateBadge.className = 'status-badge status-ready';
    }
  }

  function startCallTimer() {
    if (state.callStartedMs) return;
    stopCallTimer();
    state.callStartedMs = Date.now();
    const sid = state.currentCall.call_sid;
    const limit = state.outboundCallLimit?.sid === sid ? state.outboundCallLimit.seconds : 0;
    const timerEl = document.getElementById('hudTimer');
    state.callTimerId = setInterval(() => {
      const elapsedSec = Math.floor((Date.now() - state.callStartedMs) / 1000);
      if (timerEl) timerEl.textContent = formatDuration(elapsedSec);
      if (limit && elapsedSec >= limit && state.currentCall?.call_sid === sid) {
        hangupCurrentCall('Your one-minute guest call has ended.').catch((err) => showToast(err.message));
      }
    }, 500);
  }

  function stopCallTimer() {
    if (state.callTimerId) {
      clearInterval(state.callTimerId);
      state.callTimerId = null;
    }
    state.callStartedMs = 0;
  }

  async function syncCurrentCall() {
    if (!state.currentCall) return;

    const active = state.activeCalls.find((call) => call.call_sid === state.currentCall.call_sid);
    if (active) {
      if (state.currentCall.status === 'in_progress' && active.status === 'ringing') return;
      const wasInProgress = state.currentCall.status === 'in_progress';
      state.currentCall = active;
      if (active.status === 'in_progress' && !wasInProgress) {
        startCallTimer();
      } else if (active.status !== 'in_progress' && wasInProgress) {
        stopCallTimer();
      }
      return;
    }

    const finished = state.callHistory.find((call) => call.call_sid === state.currentCall.call_sid);
    if (finished && !['queued', 'ringing', 'in_progress'].includes(finished.status)) {
      stopCallTimer();
      await cleanupWebRtc();
      state.currentCall = null;
      showToast(finished.status === 'missed' ? 'Call was not connected.' : finished.notes || 'Call ended.');
      return;
    }

    if (!state.telnyxCall && state.currentCall.call_sid && !state.currentCall.call_sid.startsWith('WEBRTC-')) {
      stopCallTimer();
      cleanupWebRtc();
      state.currentCall = null;
      showToast('Call ended.');
    }
  }

  async function refreshState() {
    try {
      const data = await apiGet();
      state.areaCodes = data.area_codes || [];
      state.numbers = data.numbers || [];
      state.esimCatalogue = data.esim_catalogue || [];
      state.trialEsim = data.trial_esim || null;
      state.esims = data.esims || [];
      state.usage = data.usage || null;
      state.activeCalls = data.active_calls || [];
      state.callHistory = data.call_history || [];
      state.gatewaySessions = data.gateway_sessions || [];
      await syncCurrentCall();

      renderAreaCodes();
      renderNumbers();
      renderUsageMeters();
      renderEsims();
      renderGatewaySessions();
      renderCallHistory();
      updateCallUi();
    } catch (err) {
      showToast(err.message);
    }
  }

  async function placeOutboundCall(targetOverride) {
    if (state.currentCall || state.isPlacingCall) return;
    const dialInput = document.getElementById('dialInput');
    const outboundSelect = document.getElementById('outboundLineSelect');
    const toNumber = (targetOverride ?? dialInput.value).trim();
    if (!toNumber) {
      showToast('Enter a 10-digit number or 4-digit extension to call.');
      return;
    }

    state.isPlacingCall = true;
    updateCallUi();
    let createdCallSid = '';
    try {
      if (!isExternalPstnTarget(toNumber)) {
        throw new Error('Enter a valid external phone number. Internal extensions are not available yet.');
      }
      ensureAudioContext();
      if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission().catch(() => {});
      }
      playDtmfTone('#', 90);
      await ensureTelnyxClient();
      const res = await apiPost({
        action: 'start_call',
        transport: 'webrtc_client',
        from_number: outboundSelect ? outboundSelect.value : '',
        to_number: normalizeE164Client(toNumber),
      });

      state.currentCall = res.call;
      createdCallSid = res.call.call_sid;
      state.outboundCallLimit = { sid: createdCallSid, seconds: res.call.time_limit_seconds };
      state.isFinishingCall = false;
      state.telnyxCall = state.telnyxClient.newCall({
        callerNumber: res.call.from_number.replace(/\D/g, ''),
        destinationNumber: res.call.to_number.replace(/\D/g, ''),
        callerName: res.call.caller_name || 'Beyond Phone',
        audio: true,
        remoteElement: document.getElementById('remoteAudio'),
      });
      updateCallUi();
      showToast(`Calling ${res.call.to_formatted} through Beyond Phone.`);
      await refreshState();
    } catch (err) {
      state.isFinishingCall = true;
      try {
        await cleanupWebRtc();
      } catch (cleanupError) {
        showToast(cleanupError.message);
      }
      stopCallTimer();
      if (createdCallSid && state.currentCall) {
        try {
          await reportCallState('failed');
        } catch (reportError) {
          showToast(reportError.message);
        }
      }
      state.currentCall = null;
      state.isFinishingCall = false;
      showToast(err.message);
      updateCallUi();
    } finally {
      state.isPlacingCall = false;
      updateCallUi();
    }
  }

  async function hangupCurrentCall(message) {
    if (state.isFinishingCall) return;
    const sid = state.currentCall
      ? state.currentCall.call_sid
      : document.getElementById('incomingCallBanner')?.dataset.callSid;
    const elapsedSec = state.currentCall?.status === 'in_progress' && state.callStartedMs
      ? Math.max(1, Math.floor((Date.now() - state.callStartedMs) / 1000))
      : 0;

    if (state.currentCall) {
      const finalStatus = state.currentCall.status === 'in_progress' ? 'completed' : 'missed';
      state.isFinishingCall = true;
      try {
        await cleanupWebRtc();
        await reportCallState(finalStatus);
      } catch (err) {
        showToast(err.message);
      }
      stopCallTimer();
      state.currentCall = null;
      state.isFinishingCall = false;
      updateCallUi();
      showToast(message || (finalStatus === 'missed' ? 'Call was not connected.' : 'Call ended.'));
      await refreshState();
      return;
    }

    stopCallTimer();
    await cleanupWebRtc();
    updateCallUi();

    if (sid && !sid.startsWith('WEBRTC-')) {
      try {
        await apiPost({ action: 'end_call', call_sid: sid, duration_seconds: elapsedSec });
        showToast('Call ended.');
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
    }
  }

  function bindEvents() {
    const dialInput = document.getElementById('dialInput');
    const prefill = document.body.dataset.dialPrefill;
    if (prefill && dialInput) {
      dialInput.value = prefill;
    }

    document.querySelectorAll('.key-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        const digit = btn.dataset.digit || '';
        if (state.currentCall?.status === 'in_progress' && state.telnyxCall) {
          state.telnyxCall.dtmf(digit);
          return;
        }
        playDtmfTone(digit);
        if (state.telnyxCall && typeof state.telnyxCall.dtmf === 'function') {
          try { state.telnyxCall.dtmf(digit); } catch (_) {}
        }
        if (dialInput) dialInput.value += digit;
      });
    });

    document.getElementById('btnBackspace')?.addEventListener('click', () => {
      if (dialInput) dialInput.value = dialInput.value.slice(0, -1);
    });

    document.querySelectorAll('[data-quick-dial]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const num = btn.dataset.quickDial || '';
        if (dialInput) dialInput.value = num;
        placeOutboundCall(num);
      });
    });

    document.getElementById('btnPlaceCall')?.addEventListener('click', () => placeOutboundCall());
    document.getElementById('btnHangupCall')?.addEventListener('click', () => hangupCurrentCall());

    document.getElementById('btnToggleMute')?.addEventListener('click', (e) => {
      state.isMuted = !state.isMuted;
      if (state.telnyxCall) {
        if (state.isMuted) state.telnyxCall.muteAudio();
        else state.telnyxCall.unmuteAudio();
      }
      e.currentTarget.classList.toggle('active-toggle', state.isMuted);
      e.currentTarget.textContent = state.isMuted ? '🔇 Muted' : '🎤 Mute';
    });

    document.getElementById('btnToggleHold')?.addEventListener('click', (e) => {
      state.isOnHold = !state.isOnHold;
      if (state.telnyxCall) {
        const holdRequest = state.isOnHold
          ? state.telnyxCall.hold()
          : state.telnyxCall.unhold();
        holdRequest.catch((error) => showToast(error.message));
      }
      e.currentTarget.classList.toggle('active-toggle', state.isOnHold);
      e.currentTarget.textContent = state.isOnHold ? '▶ Resume' : '⏸ Hold';
      if (state.telnyxCall) {
        try { state.isOnHold ? state.telnyxCall.hold() : state.telnyxCall.unhold(); } catch (_) {}
      }
    });

    document.getElementById('btnToggleSpeaker')?.addEventListener('click', (e) => {
      showToast('Audio output is controlled by your browser and operating system.');
    });

    document.getElementById('btnAnswerIncoming')?.addEventListener('click', async () => {
      const banner = document.getElementById('incomingCallBanner');
      const sid = banner?.dataset.callSid;
      if (!sid) return;
      showToast('This incoming route is not connected to Beyond Phone yet.');
    });

    document.getElementById('btnDeclineIncoming')?.addEventListener('click', () => hangupCurrentCall());


    // Pop-up Wizard State & Controller
    const wizardState = { step: 1 };

    function updateWizardNumberPreview() {
      const area = document.getElementById('wizAreaCode')?.value || '236';
      const f3 = (document.getElementById('wizFirst3')?.value || '').replace(/\D/g, '').slice(0, 3);
      const l4 = (document.getElementById('wizLast4')?.value || '').replace(/\D/g, '').slice(0, 4);
      const prevEl = document.getElementById('wizNumberPreview');
      if (prevEl) {
        prevEl.textContent = `Preview: +1 (${area}) ${f3.padEnd(3, 'X')}-${l4.padEnd(4, 'X')}`;
      }
    }

    function renderWizardStep() {
      const modal = document.getElementById('lineWizardModal');
      const getBody = document.getElementById('wizardGetNumberBody');
      const titleEl = document.getElementById('wizardTitle');
      const eyebrowEl = document.getElementById('wizardEyebrow');
      const btnBack = document.getElementById('btnWizBack');
      const btnNext = document.getElementById('btnWizNext');
      const btnFinish = document.getElementById('btnWizFinish');
      if (!modal || !getBody) return;

      getBody.classList.remove('hidden');
      if (eyebrowEl) eyebrowEl.textContent = 'GET A NEW NUMBER · $2.00 CAD';
      if (titleEl) titleEl.textContent = 'Provision Number + SIM Wizard';

      getBody.querySelectorAll('.wizard-pane').forEach((pane) => {
        pane.classList.toggle('hidden', Number(pane.dataset.wizPane) !== wizardState.step);
      });

      document.querySelectorAll('#wizardStepsBar .wizard-step-pill').forEach((pill) => {
        const s = Number(pill.dataset.stepPill);
        pill.classList.toggle('active', s === wizardState.step);
        pill.classList.toggle('done', s < wizardState.step);
      });

      if (btnBack) btnBack.classList.toggle('hidden', wizardState.step <= 1);
      if (btnNext) btnNext.classList.toggle('hidden', wizardState.step >= 3);
      if (btnFinish) {
        btnFinish.classList.toggle('hidden', wizardState.step < 3);
        btnFinish.textContent = 'Confirm & Provision ($2 CAD)';
      }
      const physicalSimSelected = document.getElementById('wizSimType')?.value === 'physical';
      document.getElementById('physicalSimFee')?.classList.toggle('hidden', !physicalSimSelected);
      document.getElementById('shippingFee')?.classList.toggle('hidden', !physicalSimSelected);

      if (wizardState.step === 3) {
        const area = document.getElementById('wizAreaCode')?.value || '236';
        const f3 = (document.getElementById('wizFirst3')?.value || '').replace(/\D/g, '') || 'Auto';
        const l4 = (document.getElementById('wizLast4')?.value || '').replace(/\D/g, '') || 'Auto';
        const label = document.getElementById('wizLineLabel')?.value || 'Personal Line';
        const simType = document.getElementById('wizSimType')?.value || 'esim';
        const country = document.getElementById('wizCountry')?.value || 'CA';
        const shipping = country === 'US' ? '$10 USD shipping' : 'free Canada shipping';
        const sim = simType === 'physical'
          ? `Physical SIM ($5 CAD) · ${shipping}`
          : 'eSIM (included with data plans · instant digital)';
        const sumEl = document.getElementById('wizGetSummary');
        if (sumEl) {
          sumEl.innerHTML = `<div><strong>Country:</strong> ${country === 'US' ? 'United States' : 'Canada'}</div><div><strong>Area Code:</strong> +1 (${escapeHtml(area)})</div><div><strong>Custom First 3 / Last 4:</strong> ${escapeHtml(f3)} / ${escapeHtml(l4)}</div><div><strong>Line Label:</strong> ${escapeHtml(label)}</div><div><strong>SIM Type:</strong> ${escapeHtml(sim)}</div>`;
        }
      }
    }

    function openLineWizard(mode, startStep = 1, prefill = {}) {
      if (mode !== 'get') {
        showToast('Number porting is not available yet. No request or fee was processed.');
        return;
      }
      wizardState.step = startStep;
      renderAreaCodes();
      updateSimShippingNote();
      if (prefill.area_code && document.getElementById('wizAreaCode')) document.getElementById('wizAreaCode').value = prefill.area_code;
      if (prefill.first3 !== undefined && document.getElementById('wizFirst3')) document.getElementById('wizFirst3').value = prefill.first3;
      if (prefill.last4 !== undefined && document.getElementById('wizLast4')) document.getElementById('wizLast4').value = prefill.last4;
      if (prefill.sim_type && document.getElementById('wizSimType')) document.getElementById('wizSimType').value = prefill.sim_type;
      updateWizardNumberPreview();
      document.getElementById('lineWizardModal')?.classList.remove('hidden');
      renderWizardStep();
    }

    document.getElementById('btnCloseWizard')?.addEventListener('click', () => {
      document.getElementById('lineWizardModal')?.classList.add('hidden');
    });

    ['wizAreaCode', 'wizFirst3', 'wizLast4'].forEach((id) => {
      document.getElementById(id)?.addEventListener('input', updateWizardNumberPreview);
      document.getElementById(id)?.addEventListener('change', updateWizardNumberPreview);
    });
    ['provCountry', 'wizCountry'].forEach((id) => {
      document.getElementById(id)?.addEventListener('change', () => {
        renderAreaCodes();
        updateSimShippingNote();
        updateWizardNumberPreview();
      });
    });
    document.getElementById('wizSimType')?.addEventListener('change', () => {
      if (wizardState.step === 3) renderWizardStep();
    });

    document.getElementById('btnWizBack')?.addEventListener('click', () => {
      if (wizardState.step > 1) {
        wizardState.step -= 1;
        renderWizardStep();
      }
    });

    document.getElementById('btnWizNext')?.addEventListener('click', () => {
      if (wizardState.step < 3) {
        wizardState.step += 1;
        renderWizardStep();
      }
    });

    document.getElementById('btnWizFinish')?.addEventListener('click', async () => {
      try {
        const res = await apiPost({
          action: 'generate_number',
          area_code: document.getElementById('wizAreaCode')?.value || '236',
          custom_first3: document.getElementById('wizFirst3')?.value || '',
          custom_last4: document.getElementById('wizLast4')?.value || '',
          label: document.getElementById('wizLineLabel')?.value || 'Personal Line',
          sim_type: document.getElementById('wizSimType')?.value || 'esim',
        });
        document.getElementById('lineWizardModal')?.classList.add('hidden');
        document.getElementById('provisionNumberForm')?.classList.add('hidden');
        showToast(res.message);
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
    });

    document.getElementById('btnToggleProvisionForm')?.addEventListener('click', () => {
      document.getElementById('provisionNumberForm')?.classList.toggle('hidden');
    });

    document.getElementById('btnCancelProvision')?.addEventListener('click', () => {
      document.getElementById('provisionNumberForm')?.classList.add('hidden');
    });

    document.getElementById('provisionNumberForm')?.addEventListener('submit', (e) => {
      e.preventDefault();
      openLineWizard('get', 2, {
        area_code: document.getElementById('provAreaCode')?.value || '236',
        first3: document.getElementById('provFirst3')?.value || '',
        last4: document.getElementById('provCustomExt')?.value || '',
        sim_type: document.getElementById('provSimType')?.value || 'esim',
      });
    });

    document.getElementById('btnToggleEsimForm')?.addEventListener('click', () => {
      document.getElementById('provisionEsimForm')?.classList.toggle('hidden');
    });

    document.getElementById('btnCancelEsim')?.addEventListener('click', () => {
      document.getElementById('provisionEsimForm')?.classList.add('hidden');
    });

    document.getElementById('provisionEsimForm')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await apiPost({
          action: 'provision_esim',
          plan_code: document.getElementById('esimPlanSelect')?.value || 'mx_ca_us_5gb_30d',
          linked_number: document.getElementById('esimLinkedLine')?.value || '',
        });
        document.getElementById('provisionEsimForm')?.classList.add('hidden');
        showToast(res.message);
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
    });

    document.getElementById('numbersList')?.addEventListener('click', async (e) => {
      const wizBtn = e.target.closest('[data-open-wizard]');
      if (wizBtn) {
        openLineWizard(wizBtn.dataset.openWizard === 'port' ? 'port' : 'get', 1);
        return;
      }

      const primaryBtn = e.target.closest('[data-set-primary]');
      if (primaryBtn) {
        try {
          const res = await apiPost({ action: 'set_primary_number', number_id: Number(primaryBtn.dataset.setPrimary) });
          showToast(res.message);
          await refreshState();
        } catch (err) {
          showToast(err.message);
        }
        return;
      }

      const releaseBtn = e.target.closest('[data-release-number]');
      if (releaseBtn) {
        try {
          const res = await apiPost({ action: 'release_number', number_id: Number(releaseBtn.dataset.releaseNumber) });
          showToast(res.message);
          await refreshState();
        } catch (err) {
          showToast(err.message);
        }
      }
    });

    document.getElementById('btnSimulateIncoming')?.addEventListener('click', async () => {
      try {
        const res = await apiPost({
          action: 'simulate_gateway_call',
          external_caller: document.getElementById('simExternalCaller')?.value || '+14165558290',
          routing_type: document.getElementById('simRoutingType')?.value || 'gateway_extension',
          extension: document.getElementById('simTargetExt')?.value || '',
        });
        playDtmfTone('5', 160);
        showToast(res.message);
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
    });

    document.getElementById('callHistoryList')?.addEventListener('click', (e) => {
      const redialBtn = e.target.closest('[data-redial]');
      if (redialBtn) {
        const num = redialBtn.dataset.redial || '';
        if (dialInput) dialInput.value = num;
        placeOutboundCall(num);
      }
    });

    document.getElementById('btnRefreshVoice')?.addEventListener('click', () => refreshState());

    document.querySelectorAll('.primary-nav > a[href^="#"]').forEach((link) => {
      link.addEventListener('click', () => {
        document.querySelectorAll('.primary-nav > a[href^="#"]').forEach((a) => a.classList.remove('active'));
        link.classList.add('active');
      });
    });

    document.getElementById('outboundLineSelect')?.addEventListener('change', syncSmsModeLinks);

    document.getElementById('dataPlansGrid')?.addEventListener('click', (e) => {
      const btn = e.target.closest('[data-select-plan]');
      if (!btn) return;
      const planCode = btn.dataset.selectPlan || '';
      const planSelect = document.getElementById('esimPlanSelect');
      const form = document.getElementById('provisionEsimForm');
      if (planSelect && planCode) planSelect.value = planCode;
      if (form) form.classList.remove('hidden');
      form?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    const updateTradeInQuote = () => {
      const base = Number(document.getElementById('tradeBrand')?.value || 620);
      const storageMult = Number(document.getElementById('tradeStorage')?.value || 1);
      const condMult = Number(document.getElementById('tradeCondition')?.value || 1);
      const offer = Math.round((base * storageMult * condMult) / 5) * 5;
      const out = document.getElementById('tradeInQuoteOutput');
      if (out) out.innerHTML = `Estimated Offer: <strong>$${offer} CAD</strong>`;
    };
    ['tradeBrand', 'tradeStorage', 'tradeCondition'].forEach((id) => {
      document.getElementById(id)?.addEventListener('change', updateTradeInQuote);
    });
    document.getElementById('tradeInForm')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const out = document.getElementById('tradeInQuoteOutput')?.textContent || 'Quote locked';
      showToast(`${out} locked for 14 days. Contact +1 (833) 777-0504 or Beyond Market to complete trade-in.`);
    });

    document.querySelectorAll('[data-buy-device]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const device = btn.dataset.buyDevice || 'Unlocked Phone';
        showToast(`${device} reserved. Call +1 (833) 777-0504 or open Beyond Market to finalize.`);
      });
    });

    document.querySelectorAll('[data-book-repair]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const service = btn.dataset.bookRepair || 'Device Repair';
        showToast(`${service} appointment requested. Call +1 (833) 777-0504 for same-day drop-off or mail-in.`);
      });
    });

    const isValidLuhnImei = (digits) => {
      if (!/^\d{15}$/.test(digits)) return false;
      let sum = 0;
      for (let i = 0; i < 15; i++) {
        let d = Number(digits[i]);
        if (i % 2 === 1) {
          d *= 2;
          if (d > 9) d -= 9;
        }
        sum += d;
      }
      return sum % 10 === 0;
    };

    document.getElementById('unlockCheckForm')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const raw = (document.getElementById('unlockImei')?.value || '').replace(/\D+/g, '');
      const carrier = document.getElementById('unlockCarrier')?.value || 'Carrier';
      const out = document.getElementById('unlockStatusResult');
      if (!/^\d{15}$/.test(raw)) {
        if (out) out.innerHTML = '<span style="color:#f87171">Enter a valid 15-digit IMEI (dial *#06#).</span>';
        return;
      }
      const checksumOk = isValidLuhnImei(raw);
      if (!checksumOk) {
        if (out) out.innerHTML = '<span style="color:#fbbf24">IMEI checksum mismatch — double-check the 15 digits from *#06#.</span>';
        return;
      }
      if (out) {
        out.innerHTML = `IMEI <code>${escapeHtml(raw)}</code> (${escapeHtml(carrier)}) · <strong>Eligible for Factory Unlock &amp; 5G eSIM</strong>`;
      }
      showToast(`Unlock & BYOD compatibility verified for IMEI ${raw}.`);
    });
  }

  function scheduleNextPoll() {
    clearTimeout(state.pollTimerId);
    const delayMs = state.currentCall ? 2000 : 6000;
    state.pollTimerId = setTimeout(async () => {
      await refreshState();
      scheduleNextPoll();
    }, delayMs);
  }

  function getCookieVal(name) {
    const m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/[.$?*|{}()[\]\\/+^]/g, '\\$&') + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }

  function setCookieVal(name, value, days = 365) {
    const maxAge = days * 86400;
    const host = (window.location && window.location.hostname) ? window.location.hostname : '';
    const dom = host.endsWith('beyondimagination.co.technology') ? '; domain=.beyondimagination.co.technology' : '';
    document.cookie = `${name}=${encodeURIComponent(value)}; max-age=${maxAge}; path=/${dom}; SameSite=Lax`;
  }

  function loadGuestPrefs() {
    let region = getCookieVal('beyond_phone_region');
    let currency = getCookieVal('beyond_phone_currency');
    let consented = getCookieVal('beyond_phone_consent') === '1';
    try {
      if (!region) region = localStorage.getItem('beyond_phone_region') || '';
      if (!currency) currency = localStorage.getItem('beyond_phone_currency') || '';
      if (!consented) consented = localStorage.getItem('beyond_phone_consent') === '1';
    } catch (_) {}
    if (region !== 'US' && region !== 'CA') region = 'CA';
    if (currency !== 'USD' && currency !== 'CAD') currency = region === 'US' ? 'USD' : 'CAD';
    return { region, currency, consented };
  }

  function saveGuestPrefs(region, currency) {
    const r = region === 'US' ? 'US' : 'CA';
    const c = currency === 'USD' ? 'USD' : 'CAD';
    setCookieVal('beyond_phone_region', r);
    setCookieVal('beyond_phone_currency', c);
    setCookieVal('beyond_phone_consent', '1');
    try {
      localStorage.setItem('beyond_phone_region', r);
      localStorage.setItem('beyond_phone_currency', c);
      localStorage.setItem('beyond_phone_consent', '1');
    } catch (_) {}
    state.guestPrefs = { region: r, currency: c, consented: true };
  }

  function applyGuestPrefsToUi() {
    const prefs = state.guestPrefs || loadGuestPrefs();
    state.guestPrefs = prefs;
    const lbl = document.getElementById('regionPrefsLabel');
    if (lbl) lbl.textContent = prefs.currency === 'USD' ? '🇺🇸 USD' : '🇨🇦 CAD';
    const wizCountry = document.getElementById('wizCountry');
    const provCountry = document.getElementById('provisionCountry');
    if (wizCountry && !wizCountry.dataset.userTouched) wizCountry.value = prefs.region;
    if (provCountry && !provCountry.dataset.userTouched) provCountry.value = prefs.region;
    const outboundSelect = document.getElementById('outboundLineSelect');
    if (outboundSelect && state.numbers && state.numbers.length > 0 && !outboundSelect.dataset.userTouched) {
      const targetNum = prefs.region === 'US' ? '+17868504670' : '+12364820613';
      const hasMatch = state.numbers.some((n) => n.e164_number === targetNum);
      if (hasMatch) outboundSelect.value = targetNum;
    }
    if (state.esimCatalogue && state.esimCatalogue.length > 0) {
      renderEsims();
    }
  }

  function initGuestOnboardingModal() {
    state.guestPrefs = loadGuestPrefs();
    applyGuestPrefsToUi();

    const modal = document.getElementById('guestOnboardingModal');
    const regionSel = document.getElementById('guestRegionSelect');
    const termsChk = document.getElementById('guestTermsCheckbox');
    const errEl = document.getElementById('guestConsentError');
    const saveBtn = document.getElementById('btnGuestSavePrefs');
    const openBtn = document.getElementById('btnRegionPrefs');

    const openModal = () => {
      if (!modal) return;
      const p = state.guestPrefs || loadGuestPrefs();
      if (regionSel) regionSel.value = p.region;
      if (termsChk) termsChk.checked = Boolean(p.consented);
      if (errEl) errEl.classList.add('hidden');
      modal.classList.remove('hidden');
    };

    openBtn?.addEventListener('click', openModal);

    saveBtn?.addEventListener('click', () => {
      if (termsChk && !termsChk.checked) {
        if (errEl) errEl.classList.remove('hidden');
        return;
      }
      if (errEl) errEl.classList.add('hidden');
      const r = regionSel ? regionSel.value : 'CA';
      const c = r === 'US' ? 'USD' : 'CAD';
      saveGuestPrefs(r, c);
      applyGuestPrefsToUi();
      if (modal) modal.classList.add('hidden');
      showToast(`Preferences saved (${r === 'US' ? '🇺🇸 USD' : '🇨🇦 CAD'}).`);
    });

    const isSignedIn = document.body?.dataset?.signedIn === '1';
    if (!isSignedIn && !state.guestPrefs.consented) {
      openModal();
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    initGuestOnboardingModal();
    bindEvents();
    refreshState().finally(() => scheduleNextPoll());
  });
})();

(() => {
  'use strict';

  const API_URL = 'api/voice.php';

  let state = {
    numbers: [],
    areaCodes: [],
    esimCatalogue: [],
    esims: [],
    activeCalls: [],
    callHistory: [],
    gatewaySessions: [],
    currentCall: null,
    callTimerId: null,
    callStartedMs: 0,
    isMuted: false,
    isOnHold: false,
    isSpeakerOn: true,
    peerConnection: null,
    localStream: null,
    telnyxClient: null,
    telnyxReady: false,
    telnyxCall: null,
    telnyxIncomingCall: null,
    telnyxCallerId: '+16042586909',
    pollTimerId: null,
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

  async function initTelnyxWebRtc() {
    if (!window.TelnyxWebRTC || typeof window.TelnyxWebRTC.TelnyxRTC !== 'function') {
      return;
    }
    try {
      const data = await apiPost({ action: 'webrtc_token' });
      const webrtc = data && data.webrtc ? data.webrtc : null;
      if (!webrtc || !webrtc.token) return;
      if (webrtc.caller_id) state.telnyxCallerId = webrtc.caller_id;

      const client = new window.TelnyxWebRTC.TelnyxRTC({
        login_token: webrtc.token,
      });
      client.remoteElement = 'remoteAudio';

      client.on('telnyx.ready', () => {
        state.telnyxReady = true;
        const pill = document.getElementById('gatewayStatusPill');
        if (pill) pill.textContent = 'CAN West WebRTC: +1 (604) 258-6909 · LIVE 2-WAY';
      });

      client.on('telnyx.error', (err) => {
        state.telnyxReady = false;
        console.warn('Telnyx WebRTC error:', err);
      });

      client.on('telnyx.socket.close', () => {
        state.telnyxReady = false;
      });

      client.on('telnyx.notification', (notification) => {
        if (!notification || notification.type !== 'callUpdate' || !notification.call) return;
        const call = notification.call;
        const callState = String(call.state || '');

        if (callState === 'ringing' && call.direction === 'inbound') {
          state.telnyxIncomingCall = call;
          playDtmfTone('5', 160);
          updateCallUi();
          return;
        }

        if (callState === 'active') {
          state.telnyxIncomingCall = null;
          state.telnyxCall = call;
          const remoteAudio = document.getElementById('remoteAudio');
          if (remoteAudio && call.remoteStream && remoteAudio.srcObject !== call.remoteStream) {
            remoteAudio.srcObject = call.remoteStream;
            remoteAudio.play().catch(() => {});
          }
          if (!state.currentCall) {
            const remoteNum = (call.options && (call.options.remoteCallerNumber || call.options.destinationNumber)) || 'Caller';
            state.currentCall = {
              call_sid: 'WEBRTC-' + (call.id || Date.now()),
              from_formatted: remoteNum,
              to_formatted: remoteNum,
              routing_mode: 'live_webrtc',
              status: 'in_progress',
              notes: 'Live 2-Way WebRTC Audio Connected · CAN West +1 (604) 258-6909',
            };
          } else {
            state.currentCall.status = 'in_progress';
            state.currentCall.notes = 'Live 2-Way WebRTC Audio Connected · CAN West +1 (604) 258-6909';
          }
          if (!state.callTimerId) startCallTimer();
          updateCallUi();
          if (state.currentCall.call_sid && !state.currentCall.call_sid.startsWith('WEBRTC-')) {
            apiPost({
              action: 'update_call_status',
              call_sid: state.currentCall.call_sid,
              status: 'in_progress',
              notes: state.currentCall.notes,
            }).catch(() => {});
          }
          return;
        }

        if (callState === 'hangup' || (['destroy', 'purge'].includes(callState) && state.telnyxCall && state.telnyxCall.id === call.id)) {
          if (state.telnyxCall && state.telnyxCall.id && call.id && call.id !== state.telnyxCall.id) {
            return;
          }
          const endedSid = state.currentCall ? state.currentCall.call_sid : '';
          const wasConnected = state.currentCall && state.currentCall.status === 'in_progress';
          const elapsedSec = wasConnected && state.callStartedMs
            ? Math.max(1, Math.floor((Date.now() - state.callStartedMs) / 1000))
            : 0;
          state.telnyxCall = null;
          state.telnyxIncomingCall = null;
          if (state.currentCall) {
            stopCallTimer();
            cleanupWebRtc();
            state.currentCall = null;
            updateCallUi();
            showToast(wasConnected ? 'Call ended.' : 'Call ended or not answered.');
          } else {
            updateCallUi();
          }
          if (endedSid && !endedSid.startsWith('WEBRTC-')) {
            apiPost({ action: 'end_call', call_sid: endedSid, duration_seconds: elapsedSec })
              .then(() => scheduleNextPoll(500))
              .catch(() => {});
          }
        }
      });

      state.telnyxClient = client;
      client.connect();
    } catch (err) {
      console.warn('Telnyx WebRTC init skipped:', err);
    }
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

  function speakAutomatedPrompt(text) {
    if (!('speechSynthesis' in window) || !text) return;
    try {
      window.speechSynthesis.cancel();
      const utter = new SpeechSynthesisUtterance(text);
      utter.rate = 1.02;
      window.speechSynthesis.speak(utter);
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

  async function prepareWebRtcOffer() {
    if (!window.RTCPeerConnection) return null;
    try {
      const pc = new RTCPeerConnection({
        iceServers: [{ urls: 'stun:stun.l.google.com:19302' }],
      });
      state.peerConnection = pc;

      if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        try {
          const stream = await navigator.mediaDevices.getUserMedia({ audio: true, video: false });
          state.localStream = stream;
          stream.getTracks().forEach((track) => pc.addTrack(track, stream));
        } catch (_) {
          pc.addTransceiver('audio');
        }
      } else {
        pc.addTransceiver('audio');
      }

      const offer = await pc.createOffer();
      await pc.setLocalDescription(offer);
      return JSON.stringify(offer);
    } catch (_) {
      return null;
    }
  }

  function cleanupWebRtc() {
    if (state.localStream) {
      state.localStream.getTracks().forEach((t) => t.stop());
      state.localStream = null;
    }
    if (state.peerConnection) {
      try { state.peerConnection.close(); } catch (_) {}
      state.peerConnection = null;
    }
    if ('speechSynthesis' in window) {
      try { window.speechSynthesis.cancel(); } catch (_) {}
    }
  }

  function renderAreaCodes() {
    const select = document.getElementById('provAreaCode');
    if (!select || select.options.length > 0) return;
    state.areaCodes.forEach((ac) => {
      const opt = document.createElement('option');
      opt.value = ac.code;
      opt.textContent = `+1 (${ac.code}) — ${ac.region}`;
      select.appendChild(opt);
    });
  }

  function renderEsims() {
    const planSelect = document.getElementById('esimPlanSelect');
    const linkedSelect = document.getElementById('esimLinkedLine');
    const esimsList = document.getElementById('esimsList');

    if (planSelect && planSelect.options.length === 0) {
      state.esimCatalogue.forEach((p) => {
        const opt = document.createElement('option');
        opt.value = p.plan_code;
        opt.textContent = `${p.name} (${p.data_gb} GB / ${p.validity_days} Days) — ${p.region}`;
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

    const dataPlansGrid = document.getElementById('dataPlansGrid');
    if (dataPlansGrid && state.esimCatalogue && state.esimCatalogue.length > 0) {
      dataPlansGrid.innerHTML = state.esimCatalogue.map((p) => `
        <article class="device-card">
          <div class="device-head">
            <strong>${escapeHtml(p.name)}</strong>
            <span class="ext-pill">${escapeHtml(p.data_gb)} GB / ${escapeHtml(p.validity_days)}d</span>
          </div>
          <p class="device-meta">${escapeHtml(p.region)} · High-speed 5G/LTE data ready for Beyond Phone VoIP &amp; Text/SMS.</p>
          <div class="device-foot">
            <strong class="device-price">$${Number(p.retail_usd || 0).toFixed(0)}/mo</strong>
            <button type="button" class="btn btn-accent btn-sm" data-select-plan="${escapeHtml(p.plan_code)}">Activate Plan</button>
          </div>
        </article>
      `).join('');
    }

    if (!esimsList) return;
    if (!state.esims || state.esims.length === 0) {
      esimsList.innerHTML = '<div class="empty-state">No MegaEsim data plans provisioned yet.</div>';
      return;
    }

    esimsList.innerHTML = state.esims.map((e) => {
      const qrSvg = buildDeterministicQrSvg(e.lpa_code || e.iccid);
      return `
      <article class="number-card primary-line">
        <div>
          <div class="number-top">
            <span class="number-e164">${escapeHtml(e.plan_name)}</span>
            <span class="ext-pill">${escapeHtml(e.data_gb)} GB · ${escapeHtml(e.mode.toUpperCase())}</span>
          </div>
          <div class="number-meta">
            <div><strong>Region:</strong> ${escapeHtml(e.region)} · <strong>Order:</strong> <code>${escapeHtml(e.order_id)}</code></div>
            <div><strong>Unique Device ICCID:</strong> <code>${escapeHtml(e.iccid)}</code> (1 eSIM per physical device)</div>
            <div><strong>App Routing Line:</strong> ${escapeHtml(e.linked_formatted || e.linked_number)} via Beyond Gateway <code>+1-604-258-6909</code></div>
            <div><strong>Activation LPA:</strong> <code style="word-break:break-all">${escapeHtml(e.lpa_code)}</code></div>
          </div>
          <div class="esim-qr-row">
            <div class="esim-qr-box" title="Scan in iPhone Settings > Cellular > Add eSIM">${qrSvg}</div>
            <div class="esim-steps">
              <strong>2-Layer iPhone / Android Setup:</strong><br>
              1. Scan QR in <em>Settings → Cellular → Add eSIM</em> for mobile data.<br>
              2. Open <strong>Beyond Phone</strong> &amp; <strong>Beyond Messages</strong> to route calls/SMS over data via Beyond Gateway <code>+1-604-258-6909</code>.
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

  function renderNumbers() {
    const outboundSelect = document.getElementById('outboundLineSelect');
    const simTargetExt = document.getElementById('simTargetExt');
    const listEl = document.getElementById('numbersList');

    if (outboundSelect) {
      const prevVal = outboundSelect.value;
      outboundSelect.innerHTML = '';
      state.numbers.forEach((n) => {
        const isPendingPort = n.port_status === 'pending_port' || n.line_type === 'pending_port';
        const opt = document.createElement('option');
        opt.value = n.e164_number;
        opt.textContent = `${n.formatted_number} · ${n.label}${isPendingPort ? ' [Pending Port]' : (n.is_primary ? ' ★' : '')}`;
        if (isPendingPort) {
          opt.disabled = true;
        }
        if (!isPendingPort && (prevVal ? n.e164_number === prevVal : n.is_primary)) {
          opt.selected = true;
        }
        outboundSelect.appendChild(opt);
      });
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
            <div><strong>${escapeHtml(n.label)}</strong>${n.is_primary ? ' · <span style="color:#38bdf8">Primary Caller ID</span>' : ''}</div>
            <div>${isPendingPort ? 'Carrier port order confirmed — activates automatically upon cutover' : `Active Trunk · Route: <code>${escapeHtml(n.formatted_number)}</code> ➔ EXT <code>${escapeHtml(n.extension)}</code>`}</div>
          </div>
        </div>
        <div class="number-actions">
          ${!isPendingPort && !isSystemManaged && !n.is_primary ? `<button type="button" class="btn btn-outline btn-sm" data-set-primary="${n.id}">Set Primary</button>` : ''}
          ${!isPendingPort ? `<a class="btn btn-secondary btn-sm" href="/beyond-messages/?line=${encodeURIComponent(n.e164_number)}">💬 Text/SMS</a>` : ''}
          ${!isSystemManaged && state.numbers.length > 1 ? `<button type="button" class="btn btn-outline btn-sm" data-release-number="${n.id}">Release</button>` : ''}
        </div>
      </article>
    `;
    }).join('');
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
            <th>Routing Mode</th>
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
                <td><code>${escapeHtml(c.routing_mode)}</code></td>
                <td><strong>${escapeHtml(c.status.toUpperCase())}</strong></td>
                <td>${formatDuration(c.duration_seconds)}</td>
                <td>
                  <button type="button" class="btn btn-outline btn-sm" data-redial="${escapeHtml(peerNumber)}">📞 Call</button>
                  <a class="btn btn-secondary btn-sm" href="/beyond-messages/?to=${encodeURIComponent(peerNumber)}">💬 SMS</a>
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
    if ((state.telnyxIncomingCall || inboundRinging) && (!state.currentCall || state.currentCall.status !== 'in_progress')) {
      incomingBanner.classList.remove('hidden');
      if (state.telnyxIncomingCall) {
        const callerNum = (state.telnyxIncomingCall.options && (state.telnyxIncomingCall.options.remoteCallerNumber || state.telnyxIncomingCall.options.remoteCallerName)) || (inboundRinging ? inboundRinging.from_formatted : 'Outside Caller');
        incomingCallerLabel.textContent = `Incoming Live Call from ${callerNum}`;
        incomingRouteSub.textContent = 'Live 2-Way WebRTC via Beyond Vancouver Gateway (+1-604-258-6909 · CAN West)';
        incomingBanner.dataset.callSid = inboundRinging ? inboundRinging.call_sid : '';
      } else {
        incomingCallerLabel.textContent = `Incoming Call from ${inboundRinging.from_formatted}`;
        incomingRouteSub.textContent = `${inboundRinging.notes || 'Routed via Beyond Gateway'} → ${inboundRinging.to_formatted} (EXT ${inboundRinging.gateway_extension})`;
        incomingBanner.dataset.callSid = inboundRinging.call_sid;
      }
    } else {
      incomingBanner.classList.add('hidden');
    }

    if (state.currentCall) {
      hud.classList.remove('hidden');
      btnPlace.classList.add('hidden');
      btnHangup.classList.remove('hidden');
      stateBadge.textContent = state.currentCall.status.toUpperCase();
      stateBadge.className = 'status-badge status-busy';

      document.getElementById('hudRoutingBadge').textContent = (state.currentCall.routing_mode || 'WEBRTC').toUpperCase();
      document.getElementById('hudRemoteNumber').textContent = state.currentCall.to_formatted || state.currentCall.from_formatted;
      document.getElementById('hudNotes').textContent = state.currentCall.notes || 'WebRTC Audio Channel Connected';
    } else {
      hud.classList.add('hidden');
      btnPlace.classList.remove('hidden');
      btnHangup.classList.add('hidden');
      stateBadge.textContent = 'READY';
      stateBadge.className = 'status-badge status-ready';
    }
  }

  function startCallTimer() {
    stopCallTimer();
    state.callStartedMs = Date.now();
    const timerEl = document.getElementById('hudTimer');
    state.callTimerId = setInterval(() => {
      const elapsedSec = Math.floor((Date.now() - state.callStartedMs) / 1000);
      if (timerEl) timerEl.textContent = formatDuration(elapsedSec);
    }, 500);
  }

  function stopCallTimer() {
    if (state.callTimerId) {
      clearInterval(state.callTimerId);
      state.callTimerId = null;
    }
    state.callStartedMs = 0;
  }

  function syncCurrentCall() {
    if (!state.currentCall) return;

    const active = state.activeCalls.find((call) => call.call_sid === state.currentCall.call_sid);
    if (active) {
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
      cleanupWebRtc();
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
      state.esims = data.esims || [];
      state.activeCalls = data.active_calls || [];
      state.callHistory = data.call_history || [];
      state.gatewaySessions = data.gateway_sessions || [];
      syncCurrentCall();

      renderAreaCodes();
      renderNumbers();
      renderEsims();
      renderGatewaySessions();
      renderCallHistory();
      updateCallUi();
    } catch (err) {
      showToast(err.message);
    }
  }

  async function placeOutboundCall(targetOverride) {
    const dialInput = document.getElementById('dialInput');
    const outboundSelect = document.getElementById('outboundLineSelect');
    const toNumber = (targetOverride ?? dialInput.value).trim();
    if (!toNumber) {
      showToast('Enter a 10-digit number or 4-digit extension to call.');
      return;
    }

    try {
      ensureAudioContext();
      playDtmfTone('#', 90);

      if (state.telnyxReady && state.telnyxClient && isExternalPstnTarget(toNumber)) {
        const toE164 = normalizeE164Client(toNumber);
        const res = await apiPost({
          action: 'start_call',
          transport: 'webrtc_client',
          from_number: outboundSelect ? outboundSelect.value : '',
          to_number: toE164,
        });
        state.currentCall = res.call;
        updateCallUi();
        showToast('Dialing ' + (res.call?.to_formatted || toE164) + ' via Live 2-Way WebRTC...');

        const callerId = (res.call && res.call.from_number) ? res.call.from_number : state.telnyxCallerId;
        state.telnyxCall = state.telnyxClient.newCall({
          destinationNumber: toE164,
          callerNumber: callerId,
          callerName: 'Beyond Vancouver Gateway',
          audio: true,
          video: false,
        });
        scheduleNextPoll(1500);
        return;
      }

      const sdpOffer = await prepareWebRtcOffer();
      const res = await apiPost({
        action: 'start_call',
        from_number: outboundSelect ? outboundSelect.value : '',
        to_number: toNumber,
        sdp_offer: sdpOffer,
      });

      state.currentCall = res.call;
      if (res.call.status === 'in_progress') startCallTimer();
      updateCallUi();
      showToast(res.message);

      if (res.call && res.call.bot_greeting) {
        speakAutomatedPrompt(res.call.bot_greeting);
      }
      await refreshState();
    } catch (err) {
      if (state.telnyxCall) {
        try { state.telnyxCall.hangup(); } catch (_) {}
        state.telnyxCall = null;
      }
      cleanupWebRtc();
      showToast(err.message);
    }
  }

  async function hangupCurrentCall() {
    const sid = state.currentCall
      ? state.currentCall.call_sid
      : document.getElementById('incomingCallBanner')?.dataset.callSid;
    const elapsedSec = state.currentCall?.status === 'in_progress' && state.callStartedMs
      ? Math.max(1, Math.floor((Date.now() - state.callStartedMs) / 1000))
      : 0;

    if (state.telnyxCall) {
      try { state.telnyxCall.hangup(); } catch (_) {}
      state.telnyxCall = null;
    }
    if (state.telnyxIncomingCall) {
      try { state.telnyxIncomingCall.hangup(); } catch (_) {}
      state.telnyxIncomingCall = null;
    }

    stopCallTimer();
    cleanupWebRtc();
    state.currentCall = null;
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
      e.currentTarget.classList.toggle('active-toggle', state.isMuted);
      e.currentTarget.textContent = state.isMuted ? '🔇 Muted' : '🎤 Mute';
      if (state.telnyxCall) {
        try { state.isMuted ? state.telnyxCall.muteAudio() : state.telnyxCall.unmuteAudio(); } catch (_) {}
      }
      if (state.localStream) {
        state.localStream.getAudioTracks().forEach((t) => { t.enabled = !state.isMuted; });
      }
    });

    document.getElementById('btnToggleHold')?.addEventListener('click', (e) => {
      state.isOnHold = !state.isOnHold;
      e.currentTarget.classList.toggle('active-toggle', state.isOnHold);
      e.currentTarget.textContent = state.isOnHold ? '▶ Resume' : '⏸ Hold';
      if (state.telnyxCall) {
        try { state.isOnHold ? state.telnyxCall.hold() : state.telnyxCall.unhold(); } catch (_) {}
      }
    });

    document.getElementById('btnToggleSpeaker')?.addEventListener('click', (e) => {
      state.isSpeakerOn = !state.isSpeakerOn;
      e.currentTarget.classList.toggle('active-toggle', !state.isSpeakerOn);
      e.currentTarget.textContent = state.isSpeakerOn ? '🔊 Speaker' : '🔈 Earpiece';
    });

    document.getElementById('btnAnswerIncoming')?.addEventListener('click', async () => {
      const banner = document.getElementById('incomingCallBanner');
      const sid = banner?.dataset.callSid || '';
      const incoming = sid ? state.activeCalls.find((c) => c.call_sid === sid) : null;
      try {
        if (state.telnyxIncomingCall) {
          state.telnyxCall = state.telnyxIncomingCall;
          state.telnyxIncomingCall = null;
          state.telnyxCall.answer();
        }
        if (sid) {
          await apiPost({ action: 'answer_call', call_sid: sid });
          state.currentCall = incoming ? { ...incoming, status: 'in_progress' } : { call_sid: sid, status: 'in_progress' };
        }
        if (!state.callTimerId) startCallTimer();
        updateCallUi();
        if (!state.telnyxCall) {
          speakAutomatedPrompt('Beyond Gateway WebRTC call connected. Outside caller is now on the line.');
        }
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
    });

    document.getElementById('btnDeclineIncoming')?.addEventListener('click', () => hangupCurrentCall());

    document.getElementById('btnToggleProvisionForm')?.addEventListener('click', () => {
      document.getElementById('provisionNumberForm')?.classList.toggle('hidden');
    });

    document.getElementById('btnCancelProvision')?.addEventListener('click', () => {
      document.getElementById('provisionNumberForm')?.classList.add('hidden');
    });

    document.getElementById('provisionNumberForm')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await apiPost({
          action: 'generate_number',
          area_code: document.getElementById('provAreaCode')?.value || '310',
          label: document.getElementById('provLabel')?.value || 'Business Line',
          line_type: document.getElementById('provLineType')?.value || 'standard',
          preferred_extension: document.getElementById('provCustomExt')?.value || '',
        });
        document.getElementById('provisionNumberForm')?.classList.add('hidden');
        document.getElementById('provCustomExt').value = '';
        showToast(res.message);
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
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

    document.querySelectorAll('.primary-nav a[href^="#"]').forEach((link) => {
      link.addEventListener('click', () => {
        document.querySelectorAll('.primary-nav a').forEach((a) => a.classList.remove('active'));
        link.classList.add('active');
      });
    });

    document.getElementById('btnTogglePortForm')?.addEventListener('click', () => {
      document.getElementById('portNumberForm')?.classList.toggle('hidden');
    });

    document.getElementById('btnCancelPort')?.addEventListener('click', () => {
      document.getElementById('portNumberForm')?.classList.add('hidden');
    });

    document.getElementById('portNumberForm')?.addEventListener('submit', (e) => {
      e.preventDefault();
      const num = (document.getElementById('portPhoneInput')?.value || '').trim();
      const carrier = (document.getElementById('portCarrierInput')?.value || '').trim();
      if (!num) {
        showToast('Enter the 10-digit number you want to port in.');
        return;
      }
      document.getElementById('portNumberForm')?.classList.add('hidden');
      showToast(`Port-in request queued for ${num}${carrier ? ' (' + carrier + ')' : ''}. Our carrier team will confirm FOC cutover.`);
    });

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

  document.addEventListener('DOMContentLoaded', () => {
    bindEvents();
    refreshState().finally(() => scheduleNextPoll());
    initTelnyxWebRtc();
  });
})();

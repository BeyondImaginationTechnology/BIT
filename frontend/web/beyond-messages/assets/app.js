(() => {
  'use strict';

  const API_URL = document.body.dataset.messagesApiUrl || '/beyond-messages/api/messages.php';
  const DEFAULT_SMS_GATEWAY = '+18337770504';
  const SMS_CARRIER_LINES = new Set(['+12364820613', '+16042586909', DEFAULT_SMS_GATEWAY, '+16133047810', '+17868504670']);
  const embeddedSms = document.getElementById('device-sms');

  let state = {
    numbers: [],
    threads: [],
    messages: [],
    selectedLine: '',
    selectedThreadKey: '',
    selectedPeer: '',
  };

  function showToast(message) {
    const toast = document.getElementById('toastNotice');
    if (!toast) return;
    toast.textContent = message;
    toast.classList.remove('hidden');
    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => toast.classList.add('hidden'), 3600);
  }

  function channelLabel(ch) {
    const map = {
      whatsapp: '🟢 WhatsApp',
      ig_dm: '📸 IG DM',
      fb_dm: '🔵 Messenger',
      beyond_dm: '✨ Beyond DM',
      sms: '💬 SMS',
    };
    return map[String(ch || 'sms').toLowerCase()] || '💬 SMS';
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function smsGatewayDisplay(lineNumber) {
    const sender = SMS_CARRIER_LINES.has(lineNumber) ? lineNumber : DEFAULT_SMS_GATEWAY;
    return state.numbers.find((n) => n.e164_number === sender)?.formatted_number || '+1 (833) 777-0504';
  }

  async function apiGet() {
    const res = await fetch(API_URL, { credentials: 'same-origin' });
    const data = await res.json();
    if (!res.ok) throw new Error(data.error || 'Failed to load SMS threads.');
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
    if (!res.ok) throw new Error(data.error || 'SMS request failed.');
    return data;
  }

  function renderLines() {
    const select = document.getElementById('activeLineSelect');
    const simBody = document.getElementById('simSmsBody');
    if (!select) return;

    const prefillLine = document.body.dataset.prefillLine || '';
    if (!state.selectedLine && prefillLine) {
      state.selectedLine = prefillLine;
    }

    select.innerHTML = `<option value="">All Virtual Lines (${state.numbers.length})</option>`;
    state.numbers.forEach((n) => {
      const opt = document.createElement('option');
      opt.value = n.e164_number;
      opt.textContent = `${n.formatted_number} · EXT ${n.extension} (${n.label})`;
      if (state.selectedLine === n.e164_number) opt.selected = true;
      select.appendChild(opt);
    });
    const gatewayPill = document.getElementById('smsGatewayPill');
    if (gatewayPill) gatewayPill.textContent = `SMS Gateway: ${smsGatewayDisplay(state.selectedLine)}`;
    syncPhoneModeLinks();

    if (simBody && state.numbers.length > 0 && simBody.value.includes('@7810')) {
      simBody.value = `@${state.numbers[0].extension} Hey! Testing incoming Beyond Gateway SMS routing to my virtual inbox.`;
    }
  }

  function syncPhoneModeLinks() {
    const line = state.selectedLine;
    const href = line ? `/beyond-phone/?line=${encodeURIComponent(line)}` : '/beyond-phone/';
    document.querySelectorAll('[data-phone-mode-link]').forEach((link) => {
      link.href = href;
    });
  }

  function getFilteredThreads() {
    if (!state.selectedLine) return state.threads;
    return state.threads.filter((t) => t.my_line === state.selectedLine);
  }

  function renderThreads() {
    const listEl = document.getElementById('threadsList');
    if (!listEl) return;

    const filtered = getFilteredThreads();
    if (filtered.length === 0) {
      listEl.innerHTML = '<div class="empty-state">No SMS threads on this line yet. Start a conversation above or run the Beyond Gateway SMS simulator below.</div>';
      return;
    }

    if (!state.selectedThreadKey || !filtered.some((t) => t.thread_key === state.selectedThreadKey)) {
      const matchingThread = filtered.find((t) => t.peer_number === state.selectedPeer);
      if (matchingThread) {
        state.selectedThreadKey = matchingThread.thread_key;
        state.selectedPeer = matchingThread.peer_number;
      } else if (!state.selectedPeer && filtered.length > 0) {
        state.selectedThreadKey = filtered[0].thread_key;
        state.selectedPeer = filtered[0].peer_number;
      } else {
        state.selectedThreadKey = '';
      }
    }

    listEl.innerHTML = filtered.map((t) => `
      <div class="thread-item ${t.thread_key === state.selectedThreadKey ? 'active' : ''}" data-thread-key="${escapeHtml(t.thread_key)}" data-peer="${escapeHtml(t.peer_number)}">
        <div class="thread-top">
          <span class="thread-peer">${escapeHtml(t.peer_formatted)}</span>
          <span class="thread-badge">${escapeHtml(channelLabel(t.channel))} · EXT ${escapeHtml(t.my_extension || 'LINE')}</span>
        </div>
        <div class="thread-preview">${t.last_direction === 'outbound' ? 'You: ' : ''}${escapeHtml(t.last_message)}</div>
      </div>
    `).join('');
  }

  function renderActiveChat() {
    const box = document.getElementById('chatMessagesBox');
    const title = document.getElementById('chatPeerTitle');
    const eyebrow = document.getElementById('chatLineEyebrow');
    const callBtn = document.getElementById('btnCallPeerInPhone');
    if (!box) return;

    const thread = state.threads.find((t) => t.thread_key === state.selectedThreadKey);
    if (!thread && !state.selectedPeer) {
      title.textContent = 'Select or start an SMS conversation';
      eyebrow.textContent = 'VIRTUAL LINE INBOX';
      box.innerHTML = '<div class="empty-state">Choose a thread on the left or enter a recipient number above.</div>';
      return;
    }

    const peerDisplay = thread ? thread.peer_formatted : state.selectedPeer;
    const peerRaw = thread ? thread.peer_number : state.selectedPeer;
    const selectedNumber = state.numbers.find((n) => n.e164_number === state.selectedLine)
      || state.numbers.find((n) => n.e164_number === DEFAULT_SMS_GATEWAY);
    const myLineDisplay = thread ? `${thread.my_line_formatted} (EXT ${thread.my_extension})` : (selectedNumber?.formatted_number || '');
    const gatewayDisplay = smsGatewayDisplay(state.selectedLine || thread?.my_line || '');
    const gatewayPill = document.getElementById('smsGatewayPill');
    if (gatewayPill) gatewayPill.textContent = `SMS Gateway: ${gatewayDisplay}`;

    title.textContent = peerDisplay;
    eyebrow.textContent = `LINE: ${myLineDisplay} · VIA BEYOND GATEWAY ${gatewayDisplay}`;
    if (callBtn) {
      const line = thread?.my_line || state.selectedLine;
      const lineQuery = line ? `&line=${encodeURIComponent(line)}` : '';
      callBtn.href = `/beyond-phone/?dial=${encodeURIComponent(peerRaw)}${lineQuery}`;
    }

    const threadMessages = state.messages.filter((m) =>
      state.selectedThreadKey ? m.thread_key === state.selectedThreadKey : m.peer_number === state.selectedPeer
    );

    if (threadMessages.length === 0) {
      box.innerHTML = `<div class="empty-state">New conversation with <strong>${escapeHtml(peerDisplay)}</strong>. Send your first SMS below!</div>`;
      return;
    }

    box.innerHTML = threadMessages.map((m) => `
      <div class="msg-bubble ${m.direction === 'outbound' ? 'msg-outbound' : 'msg-inbound'}">
        <div>${escapeHtml(m.body)}</div>
        <div class="msg-meta">
          <span>${escapeHtml(channelLabel(m.channel))}</span>
          <span>·</span>
          <span>${m.direction === 'outbound' ? '↗ Sent' : '↙ Received'}</span>
          <span>·</span>
          <span>${escapeHtml(m.routing_mode)}</span>
          <span>·</span>
          <span>${escapeHtml(m.created_at)}</span>
        </div>
      </div>
    `).join('');

    box.scrollTop = box.scrollHeight;
  }

  async function refreshState() {
    if (embeddedSms?.hidden) return;
    try {
      const data = await apiGet();
      state.numbers = data.numbers || [];
      state.threads = data.threads || [];
      state.messages = data.messages || [];

      renderLines();
      renderThreads();
      renderActiveChat();
    } catch (err) {
      showToast(err.message);
    }
  }

  function bindEvents() {
    const prefillTo = document.body.dataset.prefillTo || '';
    if (prefillTo) {
      state.selectedPeer = prefillTo;
      state.selectedThreadKey = '';
    }

    document.getElementById('activeLineSelect')?.addEventListener('change', (e) => {
      state.selectedLine = e.target.value;
      renderLines();
      renderThreads();
      renderActiveChat();
    });

    document.getElementById('threadsList')?.addEventListener('click', (e) => {
      const item = e.target.closest('[data-thread-key]');
      if (!item) return;
      state.selectedThreadKey = item.dataset.threadKey || '';
      state.selectedPeer = item.dataset.peer || '';
      renderThreads();
      renderActiveChat();
    });

    document.getElementById('btnRefreshSms')?.addEventListener('click', refreshState);
    document.getElementById('btnClearSmsInbox')?.addEventListener('click', async () => {
      if (!confirm('Clear all SMS conversations from your inbox? This cannot be undone.')) return;
      try {
        await apiPost({ action: 'clear_sms_inbox' });
        state.selectedThreadKey = '';
        state.selectedPeer = '';
        await refreshState();
        showToast('SMS inbox cleared.');
      } catch (err) {
        showToast(err.message);
      }
    });

    document.getElementById('btnStartThread')?.addEventListener('click', () => {
      const input = document.getElementById('newRecipientInput');
      const val = (input?.value || '').trim();
      if (!val) {
        showToast('Enter a 10-digit number or 4-digit extension to message.');
        return;
      }
      state.selectedPeer = val;
      state.selectedThreadKey = '';
      renderThreads();
      renderActiveChat();
      document.getElementById('smsBodyInput')?.focus();
    });

    document.getElementById('btnQuickProvisionSmsLine')?.addEventListener('click', async () => {
      try {
        const res = await apiPost({ action: 'generate_number', area_code: '310', label: 'SMS Virtual Line' });
        showToast(res.message);
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
    });

    document.getElementById('sendSmsForm')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const bodyInput = document.getElementById('smsBodyInput');
      const body = (bodyInput?.value || '').trim();
      const activeThread = state.threads.find((t) => t.thread_key === state.selectedThreadKey);
      const toNumber = activeThread ? activeThread.peer_number : (state.selectedPeer || document.getElementById('newRecipientInput')?.value || '');
      const fromLine = state.selectedLine || (activeThread ? activeThread.my_line : DEFAULT_SMS_GATEWAY);

      if (!toNumber || !body) {
        showToast('Select a recipient and enter an SMS message.');
        return;
      }

      try {
        if (state.sending) return;
        state.sending = true;
        const channel = document.getElementById('channelSelect')?.value || activeThread?.channel || 'sms';
        const res = await apiPost({
          action: 'send_sms',
          channel,
          from_number: fromLine,
          to_number: toNumber,
          body,
        });
        if (bodyInput.value.trim() === body) bodyInput.value = '';
        state.selectedThreadKey = res.thread_key || state.selectedThreadKey;
        state.selectedPeer = res.peer_number || toNumber;
        showToast(res.message);
        await refreshState();
      } catch (err) {
        showToast(err.message);
      } finally { state.sending = false; }
    });

    document.getElementById('simulateSmsForm')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      try {
        const res = await apiPost({
          action: 'simulate_incoming_sms',
          external_sender: document.getElementById('simSmsSender')?.value || '+14165558290',
          body: document.getElementById('simSmsBody')?.value || '',
        });
        state.selectedThreadKey = res.thread_key || state.selectedThreadKey;
        showToast(res.message);
        await refreshState();
      } catch (err) {
        showToast(err.message);
      }
    });

    document.getElementById('btnRefreshSms')?.addEventListener('click', () => refreshState());

    document.addEventListener('beyond:messages-prefill', (event) => {
      const line = String(event.detail?.line || '').trim();
      const to = String(event.detail?.to || '').trim();
      if (line) {
        state.selectedLine = line;
        const select = document.getElementById('activeLineSelect');
        if (select && [...select.options].some((option) => option.value === line)) {
          select.value = line;
        }
      }
      if (to) {
        state.selectedPeer = to;
        state.selectedThreadKey = '';
        const input = document.getElementById('newRecipientInput');
        if (input) input.value = to;
      }
      syncPhoneModeLinks();
      renderThreads();
      renderActiveChat();
      refreshState();
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    bindEvents();
    refreshState();
    setInterval(refreshState, 6000);
  });
})();

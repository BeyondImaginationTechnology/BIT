(() => {
  const $ = (selector) => document.querySelector(selector);
  const flavourButtons = [...document.querySelectorAll('.flavour')];
  const planButtons = [...document.querySelectorAll('.plan')];
  const modeButtons = [...document.querySelectorAll('.mode')];
  const requestButton = $('#startSeat');
  const csrf = document.body.dataset.requestToken;
  const state = { flavour: 'Home', plan: 'Standard', work_mode: 'developer' };
  const modeNames = { developer: 'Linux developer workstation', creative: 'Linux creator workstation', gaming: 'Linux game launcher' };
  let savedRequest = null;

  const select = (buttons, key, value) => {
    const button = buttons.find((item) => item.dataset[key] === value);
    if (!button) return false;
    buttons.forEach((item) => {
      item.classList.toggle('selected', item === button);
      item.setAttribute('aria-pressed', item === button ? 'true' : 'false');
    });
    state[key] = value;
    return true;
  };

  const remember = () => {
    try { localStorage.setItem('beyondWebsSeat', JSON.stringify(state)); } catch (_) { /* Storage is optional. */ }
  };

  const setHidden = (selector, hidden) => { const element = $(selector); if (element) element.hidden = hidden; };

  const renderControls = (request) => {
    if (!$('#sessionControls')) return;
    const available = Boolean(request);
    setHidden('#sessionControls', !available);
    if (!available) return;
    $('#accountStatus').textContent = request.status === 'requested' ? 'Request saved'
      : request.status === 'running' ? 'VPS session running'
        : request.status === 'stopped' ? 'VPS session stopped'
          : request.status.charAt(0).toUpperCase() + request.status.slice(1);
    $('#accountAccess').textContent = request.session_access_ready ? 'Ready · protected noVNC' : 'noVNC · pending session';
    $('#accountRate').textContent = request.hourly_rate || 'Not configured';
    const seconds = Number(request.usage_seconds_estimate || 0);
    $('#accountUsage').textContent = seconds > 0 ? `${Math.floor(seconds / 3600)}h ${Math.floor((seconds % 3600) / 60)}m` : 'Not started';
    const hours = Number(request.billable_hours_estimate || 0);
    $('#accountEstimate').textContent = hours ? `${hours} billed hour${hours === 1 ? '' : 's'} at ${request.hourly_rate || 'rate unavailable'} · estimate` : 'No usage yet';
    $('#sessionMessage').textContent = '';
    const accepted = Boolean(request.start_enabled && request.hourly_rate);
    setHidden('#startVps', !(request.status === 'requested' && accepted));
    setHidden('#resumeVps', !(request.status === 'stopped' && accepted));
    setHidden('#openDesktop', !(request.status === 'running' && request.session_access_ready));
    setHidden('#stopVps', request.status !== 'running');
    if (request.status === 'requested' && !accepted) {
      $('#sessionMessage').textContent = 'Session start is disabled until provisioning, customer billing, and a confirmed hourly rate are configured.';
    } else if (request.status === 'stopped') {
      $('#sessionMessage').textContent = 'Your VM disk is retained for the next session and may continue to incur storage charges.';
    } else if (request.status === 'provisioning') {
      $('#sessionMessage').textContent = 'Google Cloud is preparing your VM.';
    } else if (request.status === 'running') {
      $('#sessionMessage').textContent = `The VM automatically stops after its ${Math.round(Number(request.session_runtime_seconds || 14400) / 3600)} hour session limit.`;
    }
  };

  const render = () => {
    const flavour = flavourButtons.find((item) => item.dataset.flavour === state.flavour);
    const plan = planButtons.find((item) => item.dataset.plan === state.plan);
    if (!flavour || !plan || !modeNames[state.work_mode]) return;
    $('#chosenFlavour').textContent = $('#previewFlavour').textContent = state.flavour;
    $('#chosenPlan').textContent = $('#previewPlan').textContent = state.plan;
    $('#chosenMode').textContent = modeNames[state.work_mode];
    $('#flavourDescription').textContent = flavour.dataset.desc;
    for (const key of ['ram', 'cpu', 'gpu', 'storage']) {
      $('#' + key).textContent = $('#preview' + key[0].toUpperCase() + key.slice(1)).textContent = plan.dataset[key];
    }
    if (requestButton) {
      const editable = !savedRequest || ['requested', 'stopped'].includes(savedRequest.status);
      const unchanged = savedRequest && editable && savedRequest.flavour === state.flavour && savedRequest.plan === state.plan && savedRequest.work_mode === state.work_mode;
      const locked = Boolean(savedRequest && !editable);
      requestButton.disabled = Boolean(unchanged || locked);
      requestButton.innerHTML = locked ? 'Stop session to reconfigure <span>✓</span>'
        : unchanged ? 'Request saved <span>✓</span>'
          : savedRequest ? 'Update session request <span>→</span>' : 'Save session request <span>→</span>';
      $('#seatState').textContent = unchanged ? 'REQUEST SAVED' : savedRequest?.status === 'running' ? 'SESSION RUNNING' : 'READY TO REQUEST';
    }
    renderControls(savedRequest);
    remember();
  };

  const showRequest = (request) => {
    savedRequest = request;
    if (!request) {
      $('#accountStatus').textContent = 'No request yet';
      $('#accountDetails').textContent = 'Choose a BIT OS flavour and machine profile, then save your request.';
      $('#accountId').textContent = '—';
      $('#accountDate').textContent = '—';
      $('#previewState').textContent = 'NOT REQUESTED';
      render();
      return;
    }
    select(flavourButtons, 'flavour', request.flavour);
    select(planButtons, 'plan', request.plan);
    state.work_mode = modeNames[request.work_mode] ? request.work_mode : 'developer';
    select(modeButtons, 'mode', state.work_mode);
    $('#accountDetails').textContent = `${request.flavour} · ${request.plan} · ${modeNames[state.work_mode]}.`;
    $('#accountId').textContent = request.request_id;
    const date = new Date(request.requested_at.replace(' ', 'T') + 'Z');
    $('#accountDate').textContent = Number.isNaN(date.getTime()) ? request.requested_at : date.toLocaleString();
    $('#previewState').textContent = request.status === 'running' ? 'SESSION RUNNING' : request.status.toUpperCase();
    render();
  };

  async function postAction(action, extra = {}) {
    const response = await fetch('api/session.php', {
      method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ csrf, action, ...extra }),
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Could not update your VPS session.');
    if (data.request) showRequest(data.request);
    if (data.vpn) renderVpn(data.vpn);
    if (data.bot_agent) renderBot(data.bot_agent);
    return data;
  }

  const renderVpn = (vpn) => {
    if (!vpn) return;
    const isConn = vpn.status === 'connected';
    const badge = $('#vpnStatusBadge');
    if (badge) {
      badge.classList.toggle('connected', isConn);
    }
    const statusText = $('#vpnStatusText');
    if (statusText) statusText.textContent = isConn ? 'CONNECTED' : 'DISCONNECTED';
    const vip = $('#vpnVirtualIp');
    if (vip && vpn.virtual_ip) vip.textContent = `${vpn.virtual_ip} / 20`;
    const ping = $('#vpnPingText');
    if (ping && vpn.ping_ms) ping.textContent = `${vpn.ping_ms} ms latency`;

    const toggleBtn = $('#toggleVpnBtn');
    if (toggleBtn) {
      toggleBtn.innerHTML = isConn ? 'Disconnect VPN Tunnel' : 'Connect VPN Tunnel <span>→</span>';
      toggleBtn.classList.toggle('ghost', isConn);
      toggleBtn.classList.toggle('primary', !isConn);
    }

    const proto = vpn.protocol || 'wireguard';
    document.querySelectorAll('.vpn-proto-btn').forEach((btn) => {
      btn.classList.toggle('selected', btn.dataset.protocol === proto);
    });
  };

  const renderBot = (bot) => {
    if (!bot) return;
    const fluid = $('#batteryFluid');
    const percent = Math.max(5, Math.min(100, Number(bot.battery_percent || 85)));
    const color = bot.battery_color || (percent > 60 ? 'green' : percent >= 25 ? 'amber' : 'red');
    const expression = bot.battery_expression || (color === 'green' ? '^ ‿ ^' : color === 'amber' ? '• ‿ •' : '> ﹏ <');

    if (fluid) {
      fluid.style.height = `${percent}%`;
      fluid.className = `battery-fluid battery-${color}`;
    }

    const eyes = $('#mascotEyes');
    if (eyes) eyes.textContent = expression;

    const pctLabel = $('#mascotPercent');
    if (pctLabel) pctLabel.textContent = `${percent}%`;

    const nameLabel = $('#mascotBotName');
    if (nameLabel && bot.name) nameLabel.textContent = bot.name;

    const moodLabel = $('#mascotMood');
    if (moodLabel) {
      moodLabel.textContent = `Status: ${color === 'green' ? 'Energetic & Ready for Tax Setup' : color === 'amber' ? 'Processing Tax Accounts & Filings' : 'Battery Depleted - Needs Recharge!'}`;
    }

    const hoursLabel = $('#mascotHours');
    if (hoursLabel && bot.battery_hours_remaining !== undefined) {
      hoursLabel.textContent = Number(bot.battery_hours_remaining).toFixed(1);
    }

    const mode = bot.power_mode || 'balanced';
    document.querySelectorAll('.power-btn').forEach((btn) => {
      btn.classList.toggle('selected', btn.dataset.mode === mode);
    });
  };

  flavourButtons.forEach((button) => button.addEventListener('click', () => {
    select(flavourButtons, 'flavour', button.dataset.flavour);
    const title = $('#currentFlavourTitle');
    if (title) title.textContent = state.flavour;
    render();
  }));
  planButtons.forEach((button) => button.addEventListener('click', () => {
    select(planButtons, 'plan', button.dataset.plan);
    render();
  }));
  modeButtons.forEach((button) => button.addEventListener('click', () => {
    state.work_mode = button.dataset.mode;
    select(modeButtons, 'mode', state.work_mode);
    render();
  }));

  try {
    const previous = JSON.parse(localStorage.getItem('beyondWebsSeat') || 'null');
    if (previous && typeof previous === 'object') {
      select(flavourButtons, 'flavour', previous.flavour?.name || previous.flavour);
      select(planButtons, 'plan', previous.plan?.name || previous.plan);
      state.work_mode = modeNames[previous.work_mode] ? previous.work_mode : 'developer';
      select(modeButtons, 'mode', state.work_mode);
    }
  } catch (_) { /* Use the default configuration. */ }
  render();

  if (!requestButton || !csrf) return;
  fetch('api/session.php', { credentials: 'same-origin', cache: 'no-store' })
    .then(async (response) => {
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not load your request.');
      showRequest(data.request);
      if (data.vpn) renderVpn(data.vpn);
      if (data.bot_agent) renderBot(data.bot_agent);
    })
    .catch((error) => {
      $('#accountStatus').textContent = 'Request status unavailable';
      $('#accountDetails').textContent = error.message;
    });

  // VPN section event handlers
  $('#toggleVpnBtn')?.addEventListener('click', async (event) => {
    const btn = event.currentTarget;
    btn.disabled = true;
    const msg = $('#vpnMessage');
    if (msg) msg.textContent = 'Updating VPN mesh state…';
    try {
      const res = await postAction('vpn-toggle');
      if (msg) msg.textContent = res.message || 'VPN state updated.';
    } catch (err) {
      if (msg) msg.textContent = err.message;
    } finally {
      btn.disabled = false;
    }
  });

  document.querySelectorAll('.vpn-proto-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const protocol = btn.dataset.protocol;
      const msg = $('#vpnMessage');
      if (msg) msg.textContent = `Switching protocol to ${protocol}…`;
      try {
        const res = await postAction('vpn-protocol', { protocol });
        if (msg) msg.textContent = res.message || 'Protocol updated.';
      } catch (err) {
        if (msg) msg.textContent = err.message;
      }
    });
  });

  // Jaguar Bot Agent & Visual Battery Mascot event handlers
  $('#drainTestBtn')?.addEventListener('click', async (event) => {
    const btn = event.currentTarget;
    btn.disabled = true;
    const msg = $('#botMessage');
    if (msg) msg.textContent = 'Simulating model inference execution…';
    try {
      const res = await postAction('bot-drain', { percent: 15 });
      if (msg) msg.textContent = res.message || 'Battery drained by 15%.';
    } catch (err) {
      if (msg) msg.textContent = err.message;
    } finally {
      btn.disabled = false;
    }
  });

  $('#rechargeBatteryBtn')?.addEventListener('click', async (event) => {
    const btn = event.currentTarget;
    btn.disabled = true;
    const msg = $('#botMessage');
    if (msg) msg.textContent = 'Recharging bot battery pack…';
    try {
      const res = await postAction('bot-recharge', { hours: 100 });
      if (msg) msg.textContent = res.message || '⚡ Bot battery recharged!';
    } catch (err) {
      if (msg) msg.textContent = err.message;
    } finally {
      btn.disabled = false;
    }
  });

  document.querySelectorAll('.power-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      const mode = btn.dataset.mode;
      const msg = $('#botMessage');
      if (msg) msg.textContent = `Setting power mode to ${mode}…`;
      try {
        const res = await postAction('bot-mode', { mode });
        if (msg) msg.textContent = res.message || 'Power mode set.';
      } catch (err) {
        if (msg) msg.textContent = err.message;
      }
    });
  });

  document.querySelectorAll('.deploy-bot-btn').forEach((btn) => {
    btn.addEventListener('click', async () => {
      btn.disabled = true;
      const msg = $('#botMessage');
      if (msg) msg.textContent = 'Deploying Jaguar Automate meta app…';
      try {
        const res = await postAction('bot-deploy', { tier: 'automate' });
        if (msg) msg.textContent = res.message || 'Successfully deployed Jaguar Automate!';
      } catch (err) {
        if (msg) msg.textContent = err.message;
      } finally {
        btn.disabled = false;
      }
    });
  });

  requestButton.addEventListener('click', async () => {
    requestButton.disabled = true;
    $('#requestMessage').textContent = 'Saving your request…';
    try {
      await postAction('save', { flavour: state.flavour, plan: state.plan, work_mode: state.work_mode });
      $('#requestMessage').textContent = 'Saved to your Beyond ID. No machine or usage starts yet.';
    } catch (error) {
      $('#requestMessage').textContent = error.message;
      requestButton.disabled = false;
    }
  });

  const startSession = async (button) => {
    if (!savedRequest?.hourly_rate || !window.confirm(`Start this VPS session at ${savedRequest.hourly_rate}? Compute usage is metered by the hour. The SSD can continue to incur storage charges after the VM stops.`)) return;
    button.disabled = true;
    $('#sessionMessage').textContent = 'Starting your VPS session…';
    try { await postAction('start', { accept_rate: savedRequest.hourly_rate }); }
    catch (error) { $('#sessionMessage').textContent = error.message; }
    finally { button.disabled = false; }
  };
  $('#startVps')?.addEventListener('click', (event) => startSession(event.currentTarget));
  $('#resumeVps')?.addEventListener('click', (event) => startSession(event.currentTarget));
  $('#stopVps')?.addEventListener('click', async (event) => {
    if (!window.confirm('Stop your VPS session now? Its SSD data is retained and may continue to incur storage charges.')) return;
    event.currentTarget.disabled = true;
    $('#sessionMessage').textContent = 'Stopping your VPS session…';
    try { await postAction('stop'); }
    catch (error) { $('#sessionMessage').textContent = error.message; }
    finally { event.currentTarget.disabled = false; }
  });
  // Unified 1-Click Desktop Launcher
  async function launchDesktop(flavour) {
    const targetFlavour = flavour || state.flavour || 'Home';
    const windowName = `BeyondWebs_${Date.now()}`;
    const desktopWindow = window.open('about:blank', windowName);
    if (!desktopWindow) {
      alert('Please allow pop-ups to open the BIT OS Cloud Desktop.');
      return;
    }
    desktopWindow.document.title = `Connecting to BIT OS ${targetFlavour}...`;
    desktopWindow.document.body.innerHTML = `
      <div style="background:#080518;color:#fbf8ff;font-family:-apple-system,BlinkMacSystemFont,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;text-align:center;">
        <div style="background:#130e28;border:1px solid rgba(192,86,33,0.3);border-radius:20px;padding:40px;max-width:440px;box-shadow:0 20px 60px rgba(0,0,0,0.5);">
          <div style="font-size:42px;margin-bottom:14px;">🚀</div>
          <h2 style="font-size:22px;margin-bottom:10px;">Connecting to BIT OS ${targetFlavour}</h2>
          <p style="color:#9faecb;font-size:14px;line-height:1.5;margin-bottom:0;">Connecting directly to Google Cloud VM in Montreal (10.188.0.x)...</p>
        </div>
      </div>
    `;

    try {
      const response = await fetch(`api/session.php?action=access-ticket&flavour=${encodeURIComponent(targetFlavour)}`, {
        credentials: 'same-origin',
        cache: 'no-store'
      });
      const data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Could not authorize desktop access.');

      // POST ticket to Gateway exchange
      const form = document.createElement('form');
      form.method = 'post';
      form.action = `${data.gateway_origin}/auth/exchange`;
      form.target = windowName;
      const ticket = document.createElement('input');
      ticket.type = 'hidden';
      ticket.name = 'ticket';
      ticket.value = data.ticket;
      form.append(ticket);
      document.body.append(form);
      form.submit();
      form.remove();
    } catch (error) {
      desktopWindow.document.body.innerHTML = `
        <div style="background:#080518;color:#ff6b7b;font-family:-apple-system,BlinkMacSystemFont,sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;text-align:center;">
          <div style="background:#1c1328;border:1px solid rgba(255,107,123,0.4);border-radius:20px;padding:40px;max-width:440px;">
            <h2 style="font-size:20px;margin-bottom:10px;">Connection Error</h2>
            <p style="color:#fbf8ff;font-size:14px;line-height:1.5;">${error.message}</p>
            <button onclick="location.reload()" style="margin-top:20px;padding:10px 22px;border-radius:10px;background:#c05621;color:#fff;border:0;cursor:pointer;font-weight:700;">Retry</button>
          </div>
        </div>
      `;
    }
  }

  $('#openDesktop')?.addEventListener('click', () => launchDesktop(state.flavour));
  $('#quickLaunchVpsBtn')?.addEventListener('click', () => launchDesktop(state.flavour));
  $('#directLaunchDesktopBtn')?.addEventListener('click', () => launchDesktop(state.flavour));

  $('#guestLaunchVpsBtn')?.addEventListener('click', async (event) => {
    const btn = event.currentTarget;
    btn.disabled = true;
    const msg = $('#requestMessage');
    if (msg) msg.textContent = `Activating 1-click instant session for ${state.flavour}…`;
    try {
      await postAction('guest-signin', { flavour: state.flavour });
      launchDesktop(state.flavour);
    } catch (err) {
      if (msg) msg.textContent = err.message;
      btn.disabled = false;
    }
  });

  // Web VPN Surfer & Mobile QR Handlers
  $('#launchSurferBtn')?.addEventListener('click', () => {
    const input = $('#vpnSurferUrl');
    let url = input ? input.value.trim() : 'https://www.playnow.com';
    if (!url) url = 'https://www.playnow.com';
    window.open(`api/vpn-proxy.php?url=${encodeURIComponent(url)}`, '_blank');
  });

  const qrModal = $('#qrModal');
  const qrImg = $('#qrImage');
  $('#showQrBtn')?.addEventListener('click', async () => {
    if (!qrModal || !qrImg) return;
    qrModal.classList.add('active');
    try {
      const res = await fetch('api/session.php?action=vpn-config&format=raw');
      const data = await res.json();
      qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent(data.config || '')}`;
    } catch (_) {
      qrImg.src = `https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=${encodeURIComponent('https://host.beyondimagination.co.technology/api/session.php?action=vpn-config')}`;
    }
  });
  $('#closeQrBtn')?.addEventListener('click', () => qrModal?.classList.remove('active'));
  qrModal?.addEventListener('click', (e) => { if (e.target === qrModal) qrModal.classList.remove('active'); });
})();

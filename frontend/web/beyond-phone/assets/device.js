(() => {
  const sms = document.getElementById('device-sms');
  const dialer = document.getElementById('device-dialer');
  const recipient = document.getElementById('newRecipientInput');
  const dial = document.getElementById('dialInput');
  function switchMode(mode, params = new URLSearchParams()) {
    const messaging = mode === 'sms';
    sms.hidden = !messaging;
    dialer.hidden = messaging;
    document.querySelectorAll('[data-device-mode]').forEach(button => {
      button.setAttribute('aria-pressed', String(button.dataset.deviceMode === mode));
    });
    document.querySelectorAll('.primary-nav .phone-mode-link').forEach(link => {
      const url = new URL(link.href, location.href);
      const linkMode = url.pathname === '/beyond-messages/' || url.hash === '#sms' ? 'sms' : 'dialer';
      const active = linkMode === mode;
      link.classList.toggle('active', active);
      if (active) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
    if (messaging) {
      recipient.value = params.get('to') || recipient.value || dial.value;
      const line = document.getElementById('activeLineSelect');
      const selected = params.get('line') || document.getElementById('outboundLineSelect').value;
      if ([...line.options].some(option => option.value === selected)) {
        line.value = selected;
        line.dispatchEvent(new Event('change'));
      }
    } else if (params.has('dial')) {
      dial.value = params.get('dial');
      dial.dispatchEvent(new Event('input', {bubbles: true}));
    }
  }
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-device-mode]');
    const link = event.target.closest('a');
    if (button) { switchMode(button.dataset.deviceMode); return; }
    if (!link) return;
    const url = new URL(link.href, location.href);
    if (url.origin !== location.origin) return;
    if (url.pathname === '/beyond-messages/' || url.hash === '#sms') {
      event.preventDefault();
      switchMode('sms', url.searchParams);
      document.getElementById('dialer-panel').scrollIntoView({block:'nearest'});
    } else if (url.hash === '#dialer-panel' || link.id === 'btnCallPeerInPhone') {
      event.preventDefault();
      switchMode('dialer', url.searchParams);
    }
  });
  const params = new URLSearchParams(location.search);
  switchMode(params.get('mode') === 'sms' || location.hash === '#sms' ? 'sms' : 'dialer', params);
})();

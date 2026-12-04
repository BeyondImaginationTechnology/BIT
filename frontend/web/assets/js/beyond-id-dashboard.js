(() => {
  const date = document.getElementById('dashboard-date');
  const time = document.getElementById('dashboard-time');
  const weather = document.getElementById('dashboard-weather');
  const language = () => document.documentElement.lang || 'en';
  let timeZone = time.dataset.timeZone || undefined;
  try {
    new Intl.DateTimeFormat(undefined, { timeZone });
  } catch {
    timeZone = undefined;
  }
  function updateClock() {
    const now = new Date();
    date.dateTime = now.toISOString();
    time.dateTime = date.dateTime;
    date.textContent = now.toLocaleDateString(language(), { dateStyle: 'full', timeZone });
    time.textContent = now.toLocaleTimeString(language(), { timeStyle: 'short', timeZone });
  }
  updateClock();
  setInterval(updateClock, 1000);
  document.addEventListener('beyond:locale-change', updateClock);

  function weatherPreferences() {
    try {
      return JSON.parse(localStorage.getItem('beyond-dashboard-weather')) || {};
    } catch {
      return {};
    }
  }
  async function updateWeather() {
    const settings = weatherPreferences();
    const widget = weather.closest('#dashboard-weather-widget');
    widget.hidden = settings.visible === false;
    if (widget.hidden) return;
    try {
      const response = await fetch('https://api.open-meteo.com/v1/forecast?latitude=49.28&longitude=-123.12&current=temperature_2m', {
        signal: AbortSignal.timeout(8000)
      });
      if (!response.ok) throw new Error('Weather unavailable');
      const { current } = await response.json();
      if (!Number.isFinite(current?.temperature_2m)) throw new Error('Missing temperature');
      const celsius = current.temperature_2m;
      weather.textContent = settings.unit === 'F'
        ? Math.round(celsius * 9 / 5 + 32) + ' °F'
        : Math.round(celsius) + ' °C';
    } catch {
      weather.textContent = 'Temperature unavailable';
    }
  }
  updateWeather();
  window.addEventListener('storage', event => {
    if (event.key === 'beyond-dashboard-weather') updateWeather();
  });
  setInterval(() => { if (!document.hidden) updateWeather(); }, 15 * 60 * 1000);

  const balance = document.getElementById('dashboard-balance');
  const label = document.getElementById('dashboard-balance-label');
  const next = document.getElementById('dashboard-balance-next');
  const bits = Number(balance.dataset.bits);
  let usdCad = 1.37;
  let rateLabel = 'Indicative exchange rate';
  let current = 0;
  function renderBalance() {
    const format = new Intl.NumberFormat(language(), { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const usd = bits / 100; // Beyond Wallet reference rate.
    balance.textContent = [format.format(bits) + ' BIT$', format.format(usd) + ' USD', format.format(usd * usdCad) + ' CAD'][current];
    label.textContent = ['Available rewards', 'Estimated purchasing value', 'Estimated purchasing value · ' + rateLabel][current];
  }
  function advanceBalance() {
    current = (current + 1) % 3;
    renderBalance();
  }
  next.hidden = false;
  next.addEventListener('click', advanceBalance);
  document.addEventListener('beyond:locale-change', renderBalance);
  const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
  setInterval(() => {
    if (!document.hidden && !reducedMotion.matches && !next.closest('.widget').matches(':hover,:focus-within')) {
      advanceBalance();
    }
  }, 5000);
  fetch('https://open.er-api.com/v6/latest/USD', { signal: AbortSignal.timeout(8000) })
    .then(response => {
      if (!response.ok) throw new Error('Exchange rate unavailable');
      return response.json();
    })
    .then(data => {
      const rate = Number(data.rates?.CAD);
      if (!Number.isFinite(rate) || rate <= 0) return;
      usdCad = rate;
      rateLabel = 'Market exchange rate';
      renderBalance();
    })
    .catch(() => {});
})();

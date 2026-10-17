(() => {
  'use strict';

  // Voice narration support
  const speakButton = document.querySelector('[data-narrate-lesson]');
  speakButton?.addEventListener('click', () => {
    if (!('speechSynthesis' in window)) return;
    if (speechSynthesis.speaking) {
      speechSynthesis.cancel();
      speakButton.textContent = '🔊 Listen to this lesson';
      return;
    }
    const title = document.querySelector('.la-reading h1')?.textContent || '';
    const copy = [...document.querySelectorAll('[data-narration-copy]')].map(n => n.textContent).join(' ');
    const utterance = new SpeechSynthesisUtterance(`${title}. ${copy}`);
    utterance.lang = 'en-US';
    utterance.rate = 0.94;
    utterance.onend = () => speakButton.textContent = '🔊 Listen to this lesson';
    speakButton.textContent = '■ Stop narration';
    speechSynthesis.speak(utterance);
  });

  const host = document.querySelector('[data-math-activity]');
  if (!host) return;
  const mount = host.querySelector('.math-activity');
  const type = host.dataset.mathActivity || '';
  const lesson = Number(host.dataset.lesson || 1);

  // Helper to format feedback
  function renderFeedback(el, isCorrect, msg) {
    el.innerHTML = isCorrect
      ? `<span class="feedback-good">⭐ <strong>Correct!</strong> ${msg}</span>`
      : `<span class="feedback-retry">⚠️ <strong>Keep checking:</strong> ${msg}</span>`;
    el.className = `math-lab__feedback ${isCorrect ? 'correct' : 'retry'}`;
  }

  // --- Visualizer & Quiz Handlers ---

  if (type === 'calc-limit') {
    mount.innerHTML = `
      <div class="math-lab calc-interactive">
        <span class="math-lab__tag">CALCULUS LAB · LIMIT EXPLORER</span>
        <h3>Investigate: \\( \\lim_{x \\to 2} \\frac{x^2 - 4}{x - 2} \\)</h3>
        <p class="muted">Notice that at exactly x = 2, division by zero produces 0/0. Explore the function values as x approaches 2 from both sides:</p>
        <div class="calc-table-wrap">
          <table class="calc-table">
            <thead>
              <tr><th>x (left)</th><th>f(x)</th><th>x (right)</th><th>f(x)</th></tr>
            </thead>
            <tbody>
              <tr><td>1.9</td><td>3.900</td><td>2.1</td><td>4.100</td></tr>
              <tr><td>1.99</td><td>3.990</td><td>2.01</td><td>4.010</td></tr>
              <tr><td>1.999</td><td>3.999</td><td>2.001</td><td>4.001</td></tr>
            </tbody>
          </table>
        </div>
        <p style="margin-top:16px;"><strong>What is the limiting value as x approaches 2?</strong></p>
        <div class="math-lab__work">
          <button type="button" class="choice-btn" data-val="0">0</button>
          <button type="button" class="choice-btn" data-val="2">2</button>
          <button type="button" class="choice-btn" data-val="4">4 (Target Limit)</button>
          <button type="button" class="choice-btn" data-val="undefined">Undefined</button>
        </div>
        <p class="math-lab__feedback">Select the limiting value above.</p>
      </div>
    `;
    const fb = mount.querySelector('.math-lab__feedback');
    mount.querySelectorAll('.choice-btn').forEach(btn => {
      btn.onclick = () => {
        const val = btn.dataset.val;
        if (val === '4') {
          renderFeedback(fb, true, 'Because (x - 2)(x + 2)/(x - 2) = x + 2 for all x ≠ 2, as x approaches 2, x + 2 approaches 4.');
        } else {
          renderFeedback(fb, false, 'Remember: a limit asks what value the curve approaches as x gets arbitrarily close to 2, not what happens at x = 2.');
        }
      };
    });
    return;
  }

  if (type === 'calc-tangent') {
    mount.innerHTML = `
      <div class="math-lab calc-interactive">
        <span class="math-lab__tag">CALCULUS LAB · SECANT TO TANGENT SLIDER</span>
        <h3>Curve: \\( f(x) = x^2 \\) at \\( x_0 = 1 \\)</h3>
        <p class="muted">Slide \\( \\Delta x \\) (the distance \\( h \\)) toward zero to watch the secant line converge into the true tangent line with slope \\( f'(1) = 2(1) = 2 \\).</p>
        <div class="slider-control" style="margin:16px 0; display:flex; align-items:center; gap:16px;">
          <label><strong>Step \\( h \\):</strong></label>
          <input type="range" id="hRange" min="0.01" max="2.0" step="0.05" value="1.0" style="flex:1;">
          <span id="hVal" style="font-weight:bold; min-width:60px;">1.00</span>
        </div>
        <div class="graph-box" style="background:#091424; border:1px solid #1c3554; border-radius:14px; padding:14px; text-align:center;">
          <canvas id="tangentCanvas" width="500" height="260" style="max-width:100%; border-radius:10px;"></canvas>
          <div id="slopeReadout" style="margin-top:10px; font-size:15px; font-weight:800; color:#5bdb45;">Secant Slope: 3.000 (Approaching True Tangent Slope: 2.000)</div>
        </div>
        <div class="math-lab__work" style="margin-top:16px;">
          <p><strong>Question:</strong> When \\( h \\to 0 \\), what is the instantaneous rate of change of \\( x^2 \\) at \\( x = 1 \\)?</p>
          <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <button type="button" class="choice-btn" data-val="1">1</button>
            <button type="button" class="choice-btn" data-val="2">2.0</button>
            <button type="button" class="choice-btn" data-val="3">3.0</button>
          </div>
        </div>
        <p class="math-lab__feedback">Adjust the slider to see the secant converge.</p>
      </div>
    `;

    const canvas = mount.querySelector('#tangentCanvas');
    const ctx = canvas.getContext('2d');
    const range = mount.querySelector('#hRange');
    const hVal = mount.querySelector('#hVal');
    const slopeReadout = mount.querySelector('#slopeReadout');
    const fb = mount.querySelector('.math-lab__feedback');

    function drawGraph(h) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      const originX = 100, originY = 220;
      const scaleX = 80, scaleY = 30;

      // Axes
      ctx.strokeStyle = '#223d60';
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      ctx.moveTo(30, originY); ctx.lineTo(460, originY);
      ctx.moveTo(originX, 240); ctx.lineTo(originX, 20);
      ctx.stroke();

      // Plot f(x) = x^2
      ctx.strokeStyle = '#0ea5ff';
      ctx.lineWidth = 2.5;
      ctx.beginPath();
      for (let px = 0; px <= 3.8; px += 0.05) {
        const cx = originX + px * scaleX;
        const cy = originY - (px * px) * scaleY;
        if (px === 0) ctx.moveTo(cx, cy);
        else ctx.lineTo(cx, cy);
      }
      ctx.stroke();

      // Points x0 = 1, x1 = 1 + h
      const x0 = 1, y0 = 1;
      const x1 = 1 + h, y1 = x1 * x1;
      const secantSlope = (y1 - y0) / h;

      // Plot secant line
      ctx.strokeStyle = '#ffd43b';
      ctx.lineWidth = 2;
      ctx.beginPath();
      const lxA = 0.2, lyA = y0 + secantSlope * (lxA - x0);
      const lxB = 3.2, lyB = y0 + secantSlope * (lxB - x0);
      ctx.moveTo(originX + lxA * scaleX, originY - lyA * scaleY);
      ctx.lineTo(originX + lxB * scaleX, originY - lyB * scaleY);
      ctx.stroke();

      // Dots
      ctx.fillStyle = '#ff6b5f';
      ctx.beginPath();
      ctx.arc(originX + x0 * scaleX, originY - y0 * scaleY, 6, 0, Math.PI * 2);
      ctx.fill();

      ctx.fillStyle = '#ffd43b';
      ctx.beginPath();
      ctx.arc(originX + x1 * scaleX, originY - y1 * scaleY, 6, 0, Math.PI * 2);
      ctx.fill();

      slopeReadout.textContent = `Secant Slope: ${secantSlope.toFixed(3)} → True Tangent Slope: 2.000 (at h = 0)`;
    }

    range.oninput = () => {
      const h = parseFloat(range.value);
      hVal.textContent = h.toFixed(2);
      drawGraph(h);
    };
    drawGraph(1.0);

    mount.querySelectorAll('.choice-btn').forEach(btn => {
      btn.onclick = () => {
        if (btn.dataset.val === '2') {
          renderFeedback(fb, true, 'At x = 1, f\'(1) = 2(1) = 2. The slope of the tangent line is exactly 2.');
        } else {
          renderFeedback(fb, false, 'Slide h closer to 0 to observe the secant slope approaching 2.');
        }
      };
    });
    return;
  }

  if (type === 'calc-gradient') {
    mount.innerHTML = `
      <div class="math-lab calc-interactive">
        <span class="math-lab__tag">AI & CS MATH · GRADIENT DESCENT OPTIMIZER</span>
        <h3>Objective: Minimize Loss \\( L(w) = (w - 3)^2 \\)</h3>
        <p class="muted">Starting parameter weight \\( w_0 = 8.0 \\). The gradient is \\( L'(w) = 2(w - 3) \\). Update rule: \\( w \\leftarrow w - \\alpha \\cdot L'(w) \\).</p>
        <div style="display:flex; align-items:center; gap:16px; margin:16px 0;">
          <label><strong>Learning Rate (\\( \\alpha \\)):</strong></label>
          <select id="lrSelect" style="padding:8px 12px; border-radius:10px; background:#0e1d33; color:#fff; border:1px solid #29476b;">
            <option value="0.1">0.1 (Stable, Smooth Steps)</option>
            <option value="0.3">0.3 (Faster Convergence)</option>
            <option value="0.9">0.9 (Aggressive Oscillation)</option>
          </select>
          <button type="button" id="gdStepBtn" style="padding:10px 18px; border-radius:10px; background:#1768ff; color:#fff; border:0; font-weight:800; cursor:pointer;">▶ Take 1 Descent Step</button>
          <button type="button" id="gdResetBtn" style="padding:10px 14px; border-radius:10px; background:#29476b; color:#fff; border:0; cursor:pointer;">Reset</button>
        </div>
        <div id="gdLog" style="background:#081321; border:1px solid #1b3352; border-radius:12px; padding:16px; font-family:monospace; font-size:14px; max-height:160px; overflow-y:auto; color:#d9e6f2;">
          <div>[Start] w = 8.000, Loss = 25.000, Gradient = 10.000</div>
        </div>
        <p class="math-lab__feedback">Click "Take 1 Descent Step" to see calculus power machine learning training.</p>
      </div>
    `;

    let currentW = 8.0;
    let stepCount = 0;
    const lrSelect = mount.querySelector('#lrSelect');
    const stepBtn = mount.querySelector('#gdStepBtn');
    const resetBtn = mount.querySelector('#gdResetBtn');
    const log = mount.querySelector('#gdLog');
    const fb = mount.querySelector('.math-lab__feedback');

    stepBtn.onclick = () => {
      const lr = parseFloat(lrSelect.value);
      const grad = 2 * (currentW - 3);
      currentW = currentW - lr * grad;
      const loss = Math.pow(currentW - 3, 2);
      stepCount++;
      const row = document.createElement('div');
      row.innerHTML = `<strong>Step ${stepCount}:</strong> w = ${currentW.toFixed(4)}, Gradient = ${grad.toFixed(4)}, Loss = ${loss.toFixed(4)}`;
      log.prepend(row);
      if (Math.abs(currentW - 3) < 0.05) {
        renderFeedback(fb, true, `Optimal parameter found! w converged to ~3.00 (Global Minimum Loss ~ 0).`);
      } else {
        renderFeedback(fb, true, `Gradient descent moved w closer to the target minimum at w = 3.`);
      }
    };

    resetBtn.onclick = () => {
      currentW = 8.0;
      stepCount = 0;
      log.innerHTML = `<div>[Reset] w = 8.000, Loss = 25.000, Gradient = 10.000</div>`;
      fb.className = 'math-lab__feedback';
      fb.textContent = 'Reset to starting weight w = 8.0.';
    };
    return;
  }

  // --- Pre-Calculus & Foundations Activities ---
  const standardExercises = {
    'pc-domain': {
      q: 'Find the domain of f(x) = √(2x - 6) / (x - 5):',
      choices: ['[3, ∞)', '[3, 5) ∪ (5, ∞)', '(5, ∞)', 'All real numbers'],
      answer: '[3, 5) ∪ (5, ∞)',
      explain: '2x - 6 ≥ 0 requires x ≥ 3, and x ≠ 5 prevents division by zero.'
    },
    'pc-transform': {
      q: 'Which transformation moves y = x² to y = 2(x - 3)² + 4?',
      choices: [
        'Shift left 3, up 4, vertical stretch by 2',
        'Shift right 3, up 4, vertical stretch by 2',
        'Shift right 3, down 4, horizontal stretch by 2'
      ],
      answer: 'Shift right 3, up 4, vertical stretch by 2',
      explain: '(x - 3) moves right by 3, +4 moves up by 4, and 2 multiplies vertical outputs.'
    },
    'pc-diffquotient': {
      q: 'Simplify [f(x + h) - f(x)] / h for f(x) = 3x²:',
      choices: ['6x + 3h', '3x + h', '6x', '3x² + 6xh'],
      answer: '6x + 3h',
      explain: 'f(x+h) = 3(x² + 2xh + h²) = 3x² + 6xh + 3h². Subtracting 3x² and dividing by h leaves 6x + 3h.'
    },
    'calc-power': {
      q: 'Find d/dx [5x³ - 4x² + 7x - 9]:',
      choices: ['15x² - 8x + 7', '15x³ - 8x² + 7', '5x² - 4x + 7', '15x² - 8x'],
      answer: '15x² - 8x + 7',
      explain: 'Power rule: 5(3x²) - 4(2x) + 7(1) - 0 = 15x² - 8x + 7.'
    },
    'calc-product': {
      q: 'What is the derivative of f(x) = x² · sin(x)?',
      choices: ['2x · cos(x)', '2x · sin(x) + x² · cos(x)', 'x² · cos(x)', '2x · sin(x) - x² · cos(x)'],
      answer: '2x · sin(x) + x² · cos(x)',
      explain: 'Product Rule: (f · g)\' = f\'g + fg\' = 2x · sin(x) + x² · cos(x).'
    },
    'calc-chain': {
      q: 'Differentiate y = (3x² - 5)⁴:',
      choices: ['4(3x² - 5)³', '24x(3x² - 5)³', '12x(3x² - 5)³', '24x³'],
      answer: '24x(3x² - 5)³',
      explain: 'Chain Rule: 4(3x² - 5)³ · d/dx[3x² - 5] = 4(3x² - 5)³ · (6x) = 24x(3x² - 5)³.'
    },
    'calc-extrema': {
      q: 'Find the critical numbers of f(x) = x³ - 3x:',
      choices: ['x = 0', 'x = 1 and x = -1', 'x = 3 and x = -3', 'No critical points'],
      answer: 'x = 1 and x = -1',
      explain: 'f\'(x) = 3x² - 3 = 0 => 3(x² - 1) = 0 => x = ±1.'
    },
    'calc-optimization': {
      q: 'Minimize cost C(n) = 2n + 50/n for n > 0 worker threads:',
      choices: ['n = 2', 'n = 5', 'n = 10', 'n = 25'],
      answer: 'n = 5',
      explain: 'C\'(n) = 2 - 50/n² = 0 => 2n² = 50 => n² = 25 => n = 5.'
    },
    'calc-newton': {
      q: 'What is the Newton-Raphson update formula for finding roots of f(x)?',
      choices: [
        'x_{n+1} = x_n - f(x_n) / f\'(x_n)',
        'x_{n+1} = x_n + f\'(x_n) / f(x_n)',
        'x_{n+1} = f(x_n) / 2',
        'x_{n+1} = x_n - f(x_n) · f\'(x_n)'
      ],
      answer: 'x_{n+1} = x_n - f(x_n) / f\'(x_n)',
      explain: 'The formula uses the zero of the tangent line to step closer to the root.'
    },
    // Early foundations fallback
    'place-value': {q:'Build 472', controls:true, answer:'472'},
    'number-line': {q:'Place the marker on 70', range:true, answer:'70'}
  };

  const exercise = standardExercises[type] || standardExercises['calc-power'];

  mount.innerHTML = `
    <div class="math-lab">
      <span class="math-lab__tag">PRACTICE CHALLENGE ${lesson}</span>
      <h3>${exercise.q}</h3>
      <div class="math-lab__work"></div>
      <p class="math-lab__feedback">Make your move when you’re ready.</p>
    </div>
  `;
  const work = mount.querySelector('.math-lab__work');
  const feedback = mount.querySelector('.math-lab__feedback');

  const check = value => {
    const isCorrect = String(value).trim() === exercise.answer.trim();
    if (isCorrect) {
      renderFeedback(feedback, true, exercise.explain || 'Excellent mathematical reasoning!');
    } else {
      renderFeedback(feedback, false, exercise.explain ? `Hint: ${exercise.explain}` : 'Review the worked example above and try again.');
    }
  };

  if (exercise.controls) {
    work.innerHTML = ['Hundreds','Tens','Ones'].map((label,i) => `<label>${label}<input type="number" inputmode="numeric" min="0" max="9" value="0" data-place="${i}"></label>`).join('') + '<button type="button">Check my number</button>';
    work.querySelector('button').onclick = () => check([...work.querySelectorAll('input')].map(input => input.value).join(''));
  } else if (exercise.range) {
    work.innerHTML = '<input aria-label="Number line value" type="range" min="0" max="100" step="10" value="0"><output>0</output><button type="button">Check position</button>';
    const range = work.querySelector('input'), output = work.querySelector('output');
    range.oninput = () => output.textContent = range.value;
    work.querySelector('button').onclick = () => check(range.value);
  } else if (exercise.choices) {
    exercise.choices.forEach(choice => {
      const button = document.createElement('button');
      button.type = 'button';
      button.className = 'choice-btn';
      button.textContent = choice;
      button.onclick = () => check(choice);
      work.append(button);
    });
  }
})();

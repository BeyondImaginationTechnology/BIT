<?php declare(strict_types=1); ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="#07111f">
  <title>Calculus & Computer Science Tools — Beyond Math</title>
  <link rel="stylesheet" href="/beyond-math/assets/css/style.css?v=2.2">
  <style>
    .tool-panel {
      background: rgba(16, 31, 52, 0.85);
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 24px;
      padding: 24px;
      margin-bottom: 24px;
    }
    .tool-panel h2 { font-size: 24px; margin-top: 0; color: #f5f8ff; }
    .tool-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    @media(max-width: 760px) { .tool-grid-2 { grid-template-columns: 1fr; } }
    .input-field {
      width: 100%;
      padding: 12px 14px;
      border-radius: 12px;
      background: #06101f;
      border: 1px solid #1f3757;
      color: #fff;
      font-family: inherit;
      font-size: 15px;
      box-sizing: border-box;
      margin-top: 6px;
    }
    .action-btn {
      padding: 12px 20px;
      border: 0;
      border-radius: 12px;
      background: linear-gradient(90deg, #0ea5ff, #5bdb45);
      color: #03101b;
      font-weight: 800;
      cursor: pointer;
      margin-top: 12px;
    }
    .action-btn:hover { filter: brightness(1.08); }
    .diag-option {
      display: block;
      padding: 12px;
      margin: 8px 0;
      background: #091526;
      border: 1px solid #1c3554;
      border-radius: 10px;
      cursor: pointer;
      color: #d8e5f2;
    }
    .diag-option:hover { background: #112847; }
    .diag-option input { margin-right: 10px; }
    .readout {
      margin-top: 14px;
      padding: 14px;
      border-radius: 12px;
      background: #06101f;
      font-family: monospace;
      color: #0ea5ff;
      font-size: 15px;
      border: 1px solid #162942;
    }
    .badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 800;
      text-transform: uppercase;
      margin-bottom: 10px;
    }
    .badge-blue { background: rgba(14, 165, 255, 0.15); color: #0ea5ff; border: 1px solid rgba(14, 165, 255, 0.3); }
    .badge-green { background: rgba(91, 219, 69, 0.15); color: #5bdb45; border: 1px solid rgba(91, 219, 69, 0.3); }
  </style>
</head>
<body class="tools-page">
<header class="site-header">
  <a class="brand" href="/beyond-math/">
    <img src="/beyond-math/assets/img/beyond-math-logo.webp" alt="Beyond Math logo">
    <span>Beyond Math <b>CS & Calculus Tools</b></span>
  </a>
  <nav class="nav">
    <a href="/beyond-math/">Home</a>
    <a href="/beyond-math/academy.php?age=university-cs">Calculus I–II</a>
    <a href="/beyond-math/academy.php?age=bc-admittance">BC Entrance (MPT)</a>
    <a href="/academy/">Academy</a>
  </nav>
</header>

<main class="section-pad tools-shell">
  <p class="eyebrow">Calculus & CS Degree Interactive Aids · Free & Open</p>
  <h1>Mathematics & Software Engineering Workbench</h1>
  <p class="muted">Interactive calculus visualizers, British Columbia university diagnostic placement testing (VIU, UBC, UVic, SFU), and computer science math engines.</p>

  <div class="tool-grid-2">
    <!-- Tool 1: VIU / BC University Admittance Math Diagnostic -->
    <section class="tool-panel" id="mpt-diagnostic">
      <span class="badge badge-green">Entrance Readiness</span>
      <h2>BC Math Placement Test (MPT) Simulator</h2>
      <p class="muted">Diagnostic assessment evaluating Pre-Calculus 12 mastery required for direct admission to VIU MATH 121 (Calculus I) and BC Science/CS degree tracks (73%+ B threshold).</p>
      
      <div id="mptQuestionContainer">
        <p><strong id="mptQText">Loading diagnostic problem...</strong></p>
        <div id="mptChoices"></div>
        <button type="button" class="action-btn" id="mptSubmitBtn">Submit Answer</button>
        <div id="mptFeedback" class="readout" style="display:none;"></div>
      </div>
    </section>

    <!-- Tool 2: Numerical Derivative & Difference Quotient Calculator -->
    <section class="tool-panel" id="derivative-tool">
      <span class="badge badge-blue">Calculus I / MATH 121</span>
      <h2>Difference Quotient & Derivative Estimator</h2>
      <p class="muted">Enter a function f(x) and evaluate the instantaneous rate of change at point x using the definition of the derivative: lim(h→0) [f(x+h) - f(x)]/h.</p>
      
      <label>Choose Function:
        <select id="diffFunc" class="input-field">
          <option value="x^2">f(x) = x²</option>
          <option value="x^3 - 3x">f(x) = x³ - 3x</option>
          <option value="sin(x)">f(x) = sin(x)</option>
          <option value="e^x">f(x) = eˣ</option>
          <option value="1/x">f(x) = 1/x</option>
        </select>
      </label>
      
      <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px;">
        <label>Point x:
          <input type="number" id="diffX" value="2" step="0.5" class="input-field">
        </label>
        <label>Delta h:
          <input type="number" id="diffH" value="0.0001" step="0.0001" class="input-field">
        </label>
      </div>
      
      <button type="button" class="action-btn" id="diffComputeBtn">Compute Numerical Derivative</button>
      <div id="diffOutput" class="readout">Derivative estimate will appear here...</div>
    </section>
  </div>

  <div class="tool-grid-2">
    <!-- Tool 3: Numerical Definite Integral / Riemann Sum Visualizer -->
    <section class="tool-panel" id="riemann-tool">
      <span class="badge badge-blue">Calculus II / MATH 122</span>
      <h2>Definite Integral & Riemann Sum Engine</h2>
      <p class="muted">Approximate ∫[a to b] f(x) dx by partitioning the interval into N subrectangles (Midpoint Rule).</p>
      
      <label>Function:
        <select id="riemannFunc" class="input-field">
          <option value="x^2">f(x) = x²</option>
          <option value="2x + 1">f(x) = 2x + 1</option>
          <option value="sin(x)">f(x) = sin(x)</option>
        </select>
      </label>
      
      <div style="display:grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-top: 10px;">
        <label>Lower bound a:
          <input type="number" id="riemannA" value="0" class="input-field">
        </label>
        <label>Upper bound b:
          <input type="number" id="riemannB" value="3" class="input-field">
        </label>
        <label>Subintervals N:
          <input type="number" id="riemannN" value="100" min="1" max="10000" class="input-field">
        </label>
      </div>
      
      <button type="button" class="action-btn" id="riemannBtn">Compute Riemann Sum</button>
      <div id="riemannOutput" class="readout">Integral result will appear here...</div>
    </section>

    <!-- Tool 4: 2D Matrix Linear Transformation & Graphics Math -->
    <section class="tool-panel" id="matrix-tool">
      <span class="badge badge-green">3D & Software Graphics Math</span>
      <h2>2D Matrix Transformation Simulator</h2>
      <p class="muted">Apply linear transformation matrix [a, b; c, d] to vector [x; y] = [x'; y'] for game engines and graphics pipelines.</p>
      
      <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px;">
        <div>
          <label>Row 1: [ a , b ]</label>
          <div style="display:flex; gap:6px;">
            <input type="number" id="matA" value="0" step="0.5" class="input-field" placeholder="a">
            <input type="number" id="matB" value="-1" step="0.5" class="input-field" placeholder="b">
          </div>
        </div>
        <div>
          <label>Row 2: [ c , d ]</label>
          <div style="display:flex; gap:6px;">
            <input type="number" id="matC" value="1" step="0.5" class="input-field" placeholder="c">
            <input type="number" id="matD" value="0" step="0.5" class="input-field" placeholder="d">
          </div>
        </div>
      </div>
      
      <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px;">
        <label>Input Vector x:
          <input type="number" id="vecX" value="3" class="input-field">
        </label>
        <label>Input Vector y:
          <input type="number" id="vecY" value="2" class="input-field">
        </label>
      </div>
      
      <button type="button" class="action-btn" id="matComputeBtn">Transform Vector (90° Rotation Preset)</button>
      <div id="matOutput" class="readout">Transformed vector [x', y'] will appear here...</div>
    </section>
  </div>
</main>

<script>
// 1. VIU / BC Placement Diagnostic Script
(function() {
  const mptProblems = [
    {
      q: "1. Simplify the difference quotient [f(x + h) - f(x)] / h for f(x) = 2x² - 3x:",
      choices: ["4x - 3 + 2h", "2x - 3 + h", "4x - 3", "2x² + 4xh - 3"],
      correct: 0,
      explain: "f(x+h) = 2(x+h)² - 3(x+h) = 2x² + 4xh + 2h² - 3x - 3h. Subtract f(x) gives 4xh + 2h² - 3h. Divide by h gives 4x - 3 + 2h."
    },
    {
      q: "2. What is the exact value of cos(5π/6)?",
      choices: ["-√3/2", "-1/2", "√3/2", "1/2"],
      correct: 0,
      explain: "5π/6 is in Quadrant II with reference angle π/6. cos(π/6) = √3/2, so in Quadrant II cos is negative: -√3/2."
    },
    {
      q: "3. Solve for x: log₂(x) + log₂(x - 2) = 3",
      choices: ["x = 4", "x = -2", "x = 4 and x = -2", "x = 8"],
      correct: 0,
      explain: "log₂(x(x - 2)) = 3 => x² - 2x = 2³ = 8 => x² - 2x - 8 = 0 => (x - 4)(x + 2) = 0. Since log argument must be positive, x = 4."
    }
  ];

  let currentProb = 0;
  const qText = document.getElementById('mptQText');
  const choicesContainer = document.getElementById('mptChoices');
  const submitBtn = document.getElementById('mptSubmitBtn');
  const feedback = document.getElementById('mptFeedback');

  function renderProblem(idx) {
    const p = mptProblems[idx];
    qText.textContent = p.q;
    choicesContainer.innerHTML = p.choices.map((c, i) => `
      <label class="diag-option">
        <input type="radio" name="mptChoice" value="${i}"> ${c}
      </label>
    `).join('');
    feedback.style.display = 'none';
  }

  submitBtn.onclick = function() {
    const selected = document.querySelector('input[name="mptChoice"]:checked');
    if (!selected) {
      feedback.textContent = "Please select an answer choice.";
      feedback.style.display = 'block';
      return;
    }
    const val = parseInt(selected.value, 10);
    const p = mptProblems[currentProb];
    feedback.style.display = 'block';
    if (val === p.correct) {
      feedback.innerHTML = `<span style="color:#5bdb45;">✓ Correct!</span> ${p.explain}`;
    } else {
      feedback.innerHTML = `<span style="color:#ff6b5f;">✗ Incorrect.</span> ${p.explain}`;
    }
    // Cycle problem after 3 seconds if correct
    if (val === p.correct && currentProb < mptProblems.length - 1) {
      setTimeout(() => {
        currentProb++;
        renderProblem(currentProb);
      }, 2500);
    }
  };

  renderProblem(0);
})();

// 2. Numerical Derivative Calculator
(function() {
  const funcSelect = document.getElementById('diffFunc');
  const xInput = document.getElementById('diffX');
  const hInput = document.getElementById('diffH');
  const computeBtn = document.getElementById('diffComputeBtn');
  const output = document.getElementById('diffOutput');

  function evalFunc(fn, x) {
    switch(fn) {
      case 'x^2': return x * x;
      case 'x^3 - 3x': return (x * x * x) - (3 * x);
      case 'sin(x)': return Math.sin(x);
      case 'e^x': return Math.exp(x);
      case '1/x': return 1 / x;
      default: return x * x;
    }
  }

  computeBtn.onclick = function() {
    const fn = funcSelect.value;
    const x = parseFloat(xInput.value);
    const h = parseFloat(hInput.value);
    if (isNaN(x) || isNaN(h) || h === 0) {
      output.textContent = "Error: Invalid inputs or h cannot be 0.";
      return;
    }
    const fX = evalFunc(fn, x);
    const fXPlusH = evalFunc(fn, x + h);
    const approxDeriv = (fXPlusH - fX) / h;
    output.innerHTML = `f(${x}) = ${fX.toFixed(4)}<br>f(${x} + ${h}) = ${fXPlusH.toFixed(4)}<br><strong>Estimated f'(${x}) = ${approxDeriv.toFixed(5)}</strong>`;
  };
})();

// 3. Riemann Sum Calculator
(function() {
  const funcSelect = document.getElementById('riemannFunc');
  const aInput = document.getElementById('riemannA');
  const bInput = document.getElementById('riemannB');
  const nInput = document.getElementById('riemannN');
  const btn = document.getElementById('riemannBtn');
  const output = document.getElementById('riemannOutput');

  function evalFunc(fn, x) {
    if (fn === 'x^2') return x * x;
    if (fn === '2x + 1') return 2 * x + 1;
    if (fn === 'sin(x)') return Math.sin(x);
    return x;
  }

  btn.onclick = function() {
    const fn = funcSelect.value;
    const a = parseFloat(aInput.value);
    const b = parseFloat(bInput.value);
    const n = parseInt(nInput.value, 10);
    if (isNaN(a) || isNaN(b) || isNaN(n) || n <= 0) {
      output.textContent = "Error: Invalid bounds or subintervals.";
      return;
    }
    const dx = (b - a) / n;
    let sum = 0;
    for (let i = 0; i < n; i++) {
      const midX = a + (i + 0.5) * dx;
      sum += evalFunc(fn, midX) * dx;
    }
    output.innerHTML = `Partition step Δx = ${dx.toFixed(6)}<br><strong>Midpoint Riemann Sum ≈ ${sum.toFixed(6)}</strong>`;
  };
})();

// 4. Matrix Transformation Simulator
(function() {
  const btn = document.getElementById('matComputeBtn');
  const output = document.getElementById('matOutput');

  btn.onclick = function() {
    const a = parseFloat(document.getElementById('matA').value) || 0;
    const b = parseFloat(document.getElementById('matB').value) || 0;
    const c = parseFloat(document.getElementById('matC').value) || 0;
    const d = parseFloat(document.getElementById('matD').value) || 0;
    const x = parseFloat(document.getElementById('vecX').value) || 0;
    const y = parseFloat(document.getElementById('vecY').value) || 0;

    const xPrime = a * x + b * y;
    const yPrime = c * x + d * y;

    output.innerHTML = `Matrix [ [${a}, ${b}], [${c}, ${d}] ] × [${x}, ${y}]ᵀ<br><strong>Result Vector: [ x': ${xPrime.toFixed(2)}, y': ${yPrime.toFixed(2)} ]</strong>`;
  };
})();
</script>
<script src="/assets/js/visitor-analytics.js" defer></script>
</body>
</html>

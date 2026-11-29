(function () {
  'use strict';

  if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    return;
  }

  var PILLARS = [
    { sel: '.ph', color: [78, 224, 151], hex: '#4ee097', angle: -2.45, threshold: 0.12 }, // Health (green)
    { sel: '.pe', color: [255, 209, 102], hex: '#ffd166', angle: -0.68, threshold: 0.28 }, // Education (gold)
    { sel: '.ps', color: [167, 139, 250], hex: '#a78bfa', angle: 0.05, threshold: 0.46 },  // Protection (purple)
    { sel: '.px', color: [242, 70, 157], hex: '#f2469d', angle: 1.05, threshold: 0.64 },  // Entertainment (pink)
    { sel: '.pf', color: [87, 146, 255], hex: '#5792ff', angle: 2.25, threshold: 0.82 }   // Wallet (blue)
  ];

  var MAX_OMEGA = 36; // rad/s peak Beyblade spin
  var BASE_OMEGA = 0.35; // gentle idle spin

  var state = {
    mode: 'canvas', // 'canvas' | 'webgl' | 'off'
    angle: 0,
    omega: BASE_OMEGA,
    lastDir: 1,
    charge: 0,
    isCharging: false,
    shockwave: 0,
    wobblePhase: 0,
    atomX: window.innerWidth * 0.68,
    atomY: window.innerHeight * 0.46,
    atomRadius: 90,
    pointerX: 0,
    pointerY: 0,
    prevPointerX: 0,
    prevPointerY: 0,
    hasPointer: false,
    time: 0
  };

  var orbitEl = document.querySelector('.orbit');
  var gatewayEl = document.querySelector('.orbit .svg-gateway');
  var atomEl = document.querySelector('.orbit .svg-atom');
  var nucleusEl = document.querySelector('.orbit .svg-nucleus');
  var orbitsEl = document.querySelector('.orbit .svg-orbits');

  if (!orbitEl || !gatewayEl || !atomEl) return;

  var planetEls = PILLARS.map(function (p) {
    return { cfg: p, el: orbitEl.querySelector(p.sel) };
  });

  // Build stage & canvases
  var stage = document.createElement('div');
  stage.className = 'hero-lab-stage';
  stage.setAttribute('aria-hidden', 'true');

  var canvas2d = document.createElement('canvas');
  canvas2d.className = 'hero-lab-canvas';
  var canvasGL = document.createElement('canvas');
  canvasGL.className = 'hero-lab-canvas';
  canvasGL.style.display = 'none';

  stage.appendChild(canvas2d);
  stage.appendChild(canvasGL);
  document.body.insertBefore(stage, document.body.firstChild);

  // Build HUD switcher
  var hud = document.createElement('div');
  hud.className = 'hero-lab-hud';
  hud.innerHTML =
    '<span class="hero-lab-hud__label">Lab Engine</span>' +
    '<button type="button" class="hero-lab-hud__btn is-active" data-mode="canvas">Canvas 2D</button>' +
    '<button type="button" class="hero-lab-hud__btn" data-mode="webgl">WebGL</button>' +
    '<button type="button" class="hero-lab-hud__btn" data-mode="off">Off</button>' +
    '<span class="hero-lab-hud__rpm" id="heroLabRpm">0 RPM</span>';
  document.body.appendChild(hud);

  var rpmReadout = document.getElementById('heroLabRpm');
  var hudBtns = hud.querySelectorAll('.hero-lab-hud__btn');

  function isLightTheme() {
    return document.documentElement.getAttribute('data-theme') === 'light';
  }

  function updateAtomMetrics() {
    var rect = gatewayEl.getBoundingClientRect();
    if (rect.width > 0 && rect.height > 0) {
      state.atomX = rect.left + rect.width * 0.5;
      state.atomY = rect.top + rect.height * 0.5;
      state.atomRadius = Math.max(48, rect.width * 0.5);
    }
  }

  // --- Pointer / Beyblade Rip + Charge & Release ---
  window.addEventListener('pointermove', function (e) {
    var x = e.clientX;
    var y = e.clientY;
    if (!state.hasPointer) {
      state.prevPointerX = x;
      state.prevPointerY = y;
      state.hasPointer = true;
    }

    var vx = x - state.prevPointerX;
    var vy = y - state.prevPointerY;
    state.prevPointerX = x;
    state.prevPointerY = y;
    state.pointerX = x;
    state.pointerY = y;

    if (state.mode === 'off' || state.isCharging) return;

    var dx = x - state.atomX;
    var dy = y - state.atomY;
    var dist = Math.hypot(dx, dy);
    var influenceRadius = Math.max(260, state.atomRadius * 3.8);

    if (dist > 14 && dist < influenceRadius) {
      // Tangential impulse: cross product r x v
      var cross = (dx * vy - dy * vx) / dist;
      var proximity = 1 - dist / influenceRadius;
      var impulse = cross * proximity * 0.085;
      if (Math.abs(impulse) > 0.02) {
        state.omega = Math.max(-MAX_OMEGA, Math.min(MAX_OMEGA, state.omega + impulse));
        state.lastDir = state.omega >= 0 ? 1 : -1;
      }
    }
  }, { passive: true });

  gatewayEl.addEventListener('pointerdown', function (e) {
    if (state.mode === 'off') return;
    e.preventDefault();
    state.isCharging = true;
    gatewayEl.classList.add('is-charging');
    if (gatewayEl.setPointerCapture) {
      try { gatewayEl.setPointerCapture(e.pointerId); } catch (_) {}
    }
  });

  function releaseCharge() {
    if (!state.isCharging) return;
    state.isCharging = false;
    gatewayEl.classList.remove('is-charging');
    var boost = 12 + state.charge * (MAX_OMEGA - 12);
    state.omega = state.lastDir * Math.max(Math.abs(state.omega), boost);
    state.shockwave = Math.max(state.shockwave, 0.45 + state.charge * 0.65);
    state.charge = 0;
  }

  window.addEventListener('pointerup', releaseCharge);
  window.addEventListener('pointercancel', releaseCharge);

  // --- Option A: Canvas 2D Lab Goo Engine ---
  var ctx2d = canvas2d.getContext('2d');
  var drops = [];
  var bubbles = [];

  function initCanvasParticles() {
    drops = [];
    bubbles = [];
    for (var i = 0; i < 5; i++) {
      for (var j = 0; j < 7; j++) {
        drops.push({
          pillar: i,
          progress: j / 7,
          speed: 0.09 + Math.random() * 0.08,
          size: 16 + Math.random() * 24,
          wobble: Math.random() * Math.PI * 2
        });
      }
    }
    for (var b = 0; b < 32; b++) {
      bubbles.push({
        x: Math.random() * window.innerWidth,
        y: Math.random() * window.innerHeight,
        r: 1.5 + Math.random() * 3.5,
        vy: 14 + Math.random() * 24,
        pillar: b % 5,
        alpha: 0.15 + Math.random() * 0.35
      });
    }
  }

  function getConduitOrigin(pillarIdx, w, h) {
    switch (pillarIdx) {
      case 0: return { x: w * 0.08, y: h * 0.06 };  // Health (top-left)
      case 1: return { x: w * 0.94, y: h * 0.08 };  // Education (top-right)
      case 2: return { x: w * 0.98, y: h * 0.52 };  // Protection (right)
      case 3: return { x: w * 0.82, y: h * 0.96 };  // Entertainment (bottom-right)
      default: return { x: w * 0.14, y: h * 0.94 }; // Wallet (bottom-left)
    }
  }

  function renderCanvas2D(dt, rpmNorm) {
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var w = window.innerWidth;
    var h = window.innerHeight;
    if (canvas2d.width !== Math.floor(w * dpr) || canvas2d.height !== Math.floor(h * dpr)) {
      canvas2d.width = Math.floor(w * dpr);
      canvas2d.height = Math.floor(h * dpr);
    }

    ctx2d.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx2d.clearRect(0, 0, w, h);

    var light = isLightTheme();

    // 1. Subtle lab blueprint hex/grid lines
    ctx2d.save();
    ctx2d.strokeStyle = light ? 'rgba(79, 70, 229, 0.055)' : 'rgba(120, 150, 255, 0.055)';
    ctx2d.lineWidth = 1;
    var grid = 56;
    ctx2d.beginPath();
    for (var gx = 0; gx < w; gx += grid) {
      ctx2d.moveTo(gx, 0);
      ctx2d.lineTo(gx, h);
    }
    for (var gy = 0; gy < h; gy += grid) {
      ctx2d.moveTo(0, gy);
      ctx2d.lineTo(w, gy);
    }
    ctx2d.stroke();
    ctx2d.restore();

    // 2. Rising lab micro-bubbles
    for (var b = 0; b < bubbles.length; b++) {
      var bub = bubbles[b];
      bub.y -= bub.vy * (1 + rpmNorm * 1.4) * dt;
      if (bub.y < -12) {
        bub.y = h + 12;
        bub.x = Math.random() * w;
      }
      var col = PILLARS[bub.pillar].color;
      ctx2d.beginPath();
      ctx2d.arc(bub.x, bub.y, bub.r, 0, Math.PI * 2);
      ctx2d.fillStyle = 'rgba(' + col[0] + ',' + col[1] + ',' + col[2] + ',' + (bub.alpha * (light ? 0.5 : 0.85)) + ')';
      ctx2d.fill();
    }

    // 3. Five Pillar Goo Tendrils + Blobs oozing into the Atom
    ctx2d.save();
    ctx2d.globalCompositeOperation = light ? 'multiply' : 'screen';

    for (var p = 0; p < 5; p++) {
      var orig = getConduitOrigin(p, w, h);
      var rgb = PILLARS[p].color;
      var mx = (orig.x + state.atomX) * 0.5 + Math.sin(state.time * 0.9 + p * 1.3) * (45 - rpmNorm * 22);
      var my = (orig.y + state.atomY) * 0.5 + Math.cos(state.time * 0.8 + p * 1.7) * (45 - rpmNorm * 22);

      // Gooey conduit ribbon
      var grad = ctx2d.createLinearGradient(orig.x, orig.y, state.atomX, state.atomY);
      grad.addColorStop(0, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + (light ? 0.14 : 0.24) + ')');
      grad.addColorStop(0.65, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',' + (0.16 + rpmNorm * 0.22) + ')');
      grad.addColorStop(1, 'rgba(' + rgb[0] + ',' + rgb[1] + ',' + rgb[2] + ',0)');

      ctx2d.beginPath();
      ctx2d.moveTo(orig.x, orig.y);
      ctx2d.quadraticCurveTo(mx, my, state.atomX, state.atomY);
      ctx2d.strokeStyle = grad;
      ctx2d.lineWidth = 10 + rpmNorm * 10 + state.charge * 6;
      ctx2d.lineCap = 'round';
      ctx2d.stroke();
    }

    // Oozing metaball droplets along the conduits + swirling into vortex
    for (var d = 0; d < drops.length; d++) {
      var dr = drops[d];
      dr.progress += dr.speed * (1 + rpmNorm * 2.8 + state.charge * 1.5) * dt;
      if (dr.progress >= 1) dr.progress -= 1;

      var t = dr.progress;
      var o = getConduitOrigin(dr.pillar, w, h);
      var cmx = (o.x + state.atomX) * 0.5 + Math.sin(state.time * 0.9 + dr.pillar * 1.3) * 40;
      var cmy = (o.y + state.atomY) * 0.5 + Math.cos(state.time * 0.8 + dr.pillar * 1.7) * 40;

      // Quadratic bezier position
      var inv = 1 - t;
      var px = inv * inv * o.x + 2 * inv * t * cmx + t * t * state.atomX;
      var py = inv * inv * o.y + 2 * inv * t * cmy + t * t * state.atomY;

      // Vortex swirl near atom when RPM is high
      if (t > 0.55 && rpmNorm > 0.05) {
        var swirlAmt = (t - 0.55) / 0.45;
        var ang = swirlAmt * rpmNorm * 2.6 * state.lastDir;
        var rx = px - state.atomX;
        var ry = py - state.atomY;
        px = state.atomX + rx * Math.cos(ang) - ry * Math.sin(ang);
        py = state.atomY + rx * Math.sin(ang) + ry * Math.cos(ang);
      }

      var radius = dr.size * (1 - t * 0.55) * (1 + Math.sin(state.time * 3 + dr.wobble) * 0.15);
      var dc = PILLARS[dr.pillar].color;
      var blobGrad = ctx2d.createRadialGradient(px, py, radius * 0.1, px, py, radius);
      blobGrad.addColorStop(0, 'rgba(' + dc[0] + ',' + dc[1] + ',' + dc[2] + ',' + (0.48 + rpmNorm * 0.3) + ')');
      blobGrad.addColorStop(0.55, 'rgba(' + dc[0] + ',' + dc[1] + ',' + dc[2] + ',0.16)');
      blobGrad.addColorStop(1, 'rgba(' + dc[0] + ',' + dc[1] + ',' + dc[2] + ',0)');

      ctx2d.beginPath();
      ctx2d.arc(px, py, radius, 0, Math.PI * 2);
      ctx2d.fillStyle = blobGrad;
      ctx2d.fill();
    }

    // Shockwave ring on charge release
    if (state.shockwave > 0.01) {
      var swR = state.atomRadius * (1 + (1 - state.shockwave) * 5.2);
      ctx2d.beginPath();
      ctx2d.arc(state.atomX, state.atomY, swR, 0, Math.PI * 2);
      ctx2d.strokeStyle = 'rgba(167, 139, 250,' + (state.shockwave * 0.65) + ')';
      ctx2d.lineWidth = 4 + state.shockwave * 10;
      ctx2d.stroke();
    }

    ctx2d.restore();
  }

  // --- Option B: WebGL GLSL Fluid/Metaball Shader Engine ---
  var gl = null;
  var glProgram = null;
  var glUniforms = {};

  function initWebGL() {
    gl = canvasGL.getContext('webgl', { alpha: true, premultipliedAlpha: false });
    if (!gl) return false;

    var vsSrc = [
      'attribute vec2 a_pos;',
      'varying vec2 v_uv;',
      'void main() {',
      '  v_uv = a_pos * 0.5 + 0.5;',
      '  gl_Position = vec4(a_pos, 0.0, 1.0);',
      '}'
    ].join('\n');

    var fsSrc = [
      'precision mediump float;',
      'varying vec2 v_uv;',
      'uniform vec2 u_res;',
      'uniform vec2 u_atom;',
      'uniform float u_time;',
      'uniform float u_rpm;',
      'uniform float u_dir;',
      'uniform float u_charge;',
      'uniform float u_shock;',
      'uniform float u_light;',
      '',
      'float smin(float a, float b, float k) {',
      '  float h = clamp(0.5 + 0.5 * (b - a) / k, 0.0, 1.0);',
      '  return mix(b, a, h) - k * h * (1.0 - h);',
      '}',
      '',
      'float sdSegment(vec2 p, vec2 a, vec2 b) {',
      '  vec2 pa = p - a, ba = b - a;',
      '  float h = clamp(dot(pa, ba) / dot(ba, ba), 0.0, 1.0);',
      '  return length(pa - ba * h);',
      '}',
      '',
      'void main() {',
      '  vec2 frag = v_uv * u_res;',
      '  float minDim = min(u_res.x, u_res.y);',
      '  vec2 p = (frag - u_atom) / minDim;',
      '',
      '  // Vortex swirl around atom driven by Beyblade RPM',
      '  float r = length(p);',
      '  float swirl = u_rpm * u_dir * 2.2 * exp(-r * 2.6);',
      '  float cs = cos(swirl), sn = sin(swirl);',
      '  vec2 ps = mat2(cs, -sn, sn, cs) * p;',
      '',
      '  // Subtle lab grid',
      '  vec2 grid = abs(fract(frag / 56.0 - 0.5) - 0.5) / (1.0 / 56.0);',
      '  float gridLine = 1.0 - smoothstep(0.0, 1.5, min(grid.x, grid.y));',
      '',
      '  // Five pillar origins normalized around atom',
      '  vec2 o0 = (vec2(u_res.x * 0.08, u_res.y * 0.06) - u_atom) / minDim;',
      '  vec2 o1 = (vec2(u_res.x * 0.94, u_res.y * 0.08) - u_atom) / minDim;',
      '  vec2 o2 = (vec2(u_res.x * 0.98, u_res.y * 0.52) - u_atom) / minDim;',
      '  vec2 o3 = (vec2(u_res.x * 0.82, u_res.y * 0.96) - u_atom) / minDim;',
      '  vec2 o4 = (vec2(u_res.x * 0.14, u_res.y * 0.94) - u_atom) / minDim;',
      '',
      '  // Organic goo wave wobble',
      '  vec2 pw = ps + 0.025 * vec2(sin(ps.y * 8.0 + u_time * 1.8), cos(ps.x * 8.0 - u_time * 1.5));',
      '  float d0 = sdSegment(pw, o0, vec2(0.0));',
      '  float d1 = sdSegment(pw, o1, vec2(0.0));',
      '  float d2 = sdSegment(pw, o2, vec2(0.0));',
      '  float d3 = sdSegment(pw, o3, vec2(0.0));',
      '  float d4 = sdSegment(pw, o4, vec2(0.0));',
      '',
      '  // Moving goo pulses along each tendril',
      '  float f0 = exp(-d0 * 9.5) * (0.65 + 0.35 * sin(length(pw - o0) * 14.0 - u_time * (2.5 + u_rpm * 6.0)));',
      '  float f1 = exp(-d1 * 9.5) * (0.65 + 0.35 * sin(length(pw - o1) * 14.0 - u_time * (2.3 + u_rpm * 6.0) + 1.2));',
      '  float f2 = exp(-d2 * 9.5) * (0.65 + 0.35 * sin(length(pw - o2) * 14.0 - u_time * (2.6 + u_rpm * 6.0) + 2.4));',
      '  float f3 = exp(-d3 * 9.5) * (0.65 + 0.35 * sin(length(pw - o3) * 14.0 - u_time * (2.4 + u_rpm * 6.0) + 3.6));',
      '  float f4 = exp(-d4 * 9.5) * (0.65 + 0.35 * sin(length(pw - o4) * 14.0 - u_time * (2.7 + u_rpm * 6.0) + 4.8));',
      '',
      '  float field = smin(d0, smin(d1, smin(d2, smin(d3, d4, 0.14), 0.14), 0.14), 0.14);',
      '  float gooMask = smoothstep(0.14 + u_rpm * 0.06, 0.015, field);',
      '',
      '  vec3 c0 = vec3(0.31, 0.88, 0.59); // Health',
      '  vec3 c1 = vec3(1.00, 0.82, 0.40); // Education',
      '  vec3 c2 = vec3(0.65, 0.55, 0.98); // Protection',
      '  vec3 c3 = vec3(0.95, 0.27, 0.62); // Entertainment',
      '  vec3 c4 = vec3(0.34, 0.57, 1.00); // Wallet',
      '',
      '  vec3 gooCol = c0 * f0 + c1 * f1 + c2 * f2 + c3 * f3 + c4 * f4;',
      '  gooCol *= (0.45 + u_rpm * 0.75 + u_charge * 0.5);',
      '',
      '  // Core vortex glow + shockwave',
      '  float coreGlow = exp(-r * (4.5 - u_rpm * 1.6)) * (0.28 + u_rpm * 0.55 + u_charge * 0.4);',
      '  float shockRing = exp(-abs(r - (0.12 + (1.0 - u_shock) * 0.65)) * 42.0) * u_shock;',
      '',
      '  vec3 col = gooCol * (0.55 + 0.65 * gooMask) + vec3(0.55, 0.42, 0.98) * (coreGlow + shockRing);',
      '  col += vec3(0.45, 0.58, 1.0) * gridLine * 0.045;',
      '',
      '  float alpha = clamp(length(col) * (u_light > 0.5 ? 0.55 : 0.92), 0.0, 0.92);',
      '  gl_FragColor = vec4(col, alpha);',
      '}'
    ].join('\n');

    function compile(type, src) {
      var s = gl.createShader(type);
      gl.shaderSource(s, src);
      gl.compileShader(s);
      if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) return null;
      return s;
    }

    var vs = compile(gl.VERTEX_SHADER, vsSrc);
    var fs = compile(gl.FRAGMENT_SHADER, fsSrc);
    if (!vs || !fs) return false;

    glProgram = gl.createProgram();
    gl.attachShader(glProgram, vs);
    gl.attachShader(glProgram, fs);
    gl.linkProgram(glProgram);
    if (!gl.getProgramParameter(glProgram, gl.LINK_STATUS)) return false;

    var buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);

    var loc = gl.getAttribLocation(glProgram, 'a_pos');
    gl.enableVertexAttribArray(loc);
    gl.vertexAttribPointer(loc, 2, gl.FLOAT, false, 0, 0);

    glUniforms = {
      res: gl.getUniformLocation(glProgram, 'u_res'),
      atom: gl.getUniformLocation(glProgram, 'u_atom'),
      time: gl.getUniformLocation(glProgram, 'u_time'),
      rpm: gl.getUniformLocation(glProgram, 'u_rpm'),
      dir: gl.getUniformLocation(glProgram, 'u_dir'),
      charge: gl.getUniformLocation(glProgram, 'u_charge'),
      shock: gl.getUniformLocation(glProgram, 'u_shock'),
      light: gl.getUniformLocation(glProgram, 'u_light')
    };

    return true;
  }

  function renderWebGL(rpmNorm) {
    if (!gl && !initWebGL()) {
      setMode('canvas');
      return;
    }

    var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
    var w = Math.floor(window.innerWidth * dpr);
    var h = Math.floor(window.innerHeight * dpr);
    if (canvasGL.width !== w || canvasGL.height !== h) {
      canvasGL.width = w;
      canvasGL.height = h;
    }

    gl.viewport(0, 0, w, h);
    gl.clearColor(0, 0, 0, 0);
    gl.clear(gl.COLOR_BUFFER_BIT);
    gl.useProgram(glProgram);

    gl.uniform2f(glUniforms.res, w, h);
    // WebGL Y is bottom-up
    gl.uniform2f(glUniforms.atom, state.atomX * dpr, h - state.atomY * dpr);
    gl.uniform1f(glUniforms.time, state.time);
    gl.uniform1f(glUniforms.rpm, rpmNorm);
    gl.uniform1f(glUniforms.dir, state.lastDir);
    gl.uniform1f(glUniforms.charge, state.charge);
    gl.uniform1f(glUniforms.shock, state.shockwave);
    gl.uniform1f(glUniforms.light, isLightTheme() ? 1.0 : 0.0);

    gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
  }

  // --- Mode Switching ---
  function setMode(mode) {
    state.mode = mode;
    for (var i = 0; i < hudBtns.length; i++) {
      hudBtns[i].classList.toggle('is-active', hudBtns[i].getAttribute('data-mode') === mode);
    }

    if (mode === 'off') {
      canvas2d.style.display = 'none';
      canvasGL.style.display = 'none';
      atomEl.style.transform = '';
      atomEl.style.filter = '';
      if (nucleusEl) nucleusEl.style.transform = 'scale(0.7)';
      if (orbitsEl) orbitsEl.style.transform = '';
      planetEls.forEach(function (p) {
        if (!p.el) return;
        p.el.style.translate = '';
        p.el.style.scale = '';
        p.el.style.filter = '';
      });
    } else if (mode === 'webgl') {
      canvas2d.style.display = 'none';
      canvasGL.style.display = 'block';
    } else {
      canvas2d.style.display = 'block';
      canvasGL.style.display = 'none';
    }
  }

  for (var i = 0; i < hudBtns.length; i++) {
    hudBtns[i].addEventListener('click', function () {
      setMode(this.getAttribute('data-mode'));
    });
  }

  // --- Main Animation Loop ---
  initCanvasParticles();
  updateAtomMetrics();
  window.addEventListener('resize', updateAtomMetrics, { passive: true });

  var lastTime = performance.now();

  function tick(now) {
    var dt = Math.min(0.05, (now - lastTime) / 1000);
    lastTime = now;
    state.time += dt;

    if (state.mode !== 'off') {
      updateAtomMetrics();

      if (state.isCharging) {
        state.charge = Math.min(1, state.charge + dt * 0.95);
        state.omega *= Math.pow(0.2, dt);
      } else {
        // Beyblade friction coast-down back toward BASE_OMEGA
        var target = BASE_OMEGA * state.lastDir;
        state.omega += (target - state.omega) * Math.min(1, dt * 0.9);
      }

      state.angle += state.omega * dt;
      state.shockwave = Math.max(0, state.shockwave - dt * 1.45);
      state.wobblePhase += dt * (3.2 + Math.abs(state.omega) * 0.25);

      var rpmNorm = Math.min(1, Math.max(0, (Math.abs(state.omega) - BASE_OMEGA) / (MAX_OMEGA - BASE_OMEGA)));

      // Gyroscope: wobbles slightly at mid RPM, stabilizes upright at high RPM
      var wobbleAmt = (1 - rpmNorm * 0.75) * (0.15 + rpmNorm * 0.65) * 10;
      var tiltX = Math.sin(state.wobblePhase) * wobbleAmt;
      var tiltY = Math.cos(state.wobblePhase * 1.13) * wobbleAmt;
      var jitterX = state.isCharging ? (Math.random() - 0.5) * 4 * state.charge : 0;
      var jitterY = state.isCharging ? (Math.random() - 0.5) * 4 * state.charge : 0;
      var atomScale = 1 - state.charge * 0.14 + state.shockwave * 0.08;
      var deg = (state.angle * 180) / Math.PI;

      atomEl.style.transform =
        'translate(' + jitterX.toFixed(2) + 'px,' + jitterY.toFixed(2) + 'px) ' +
        'rotateX(' + tiltX.toFixed(2) + 'deg) rotateY(' + tiltY.toFixed(2) + 'deg) ' +
        'rotate(' + deg.toFixed(2) + 'deg) scale(' + atomScale.toFixed(3) + ')';
      atomEl.style.filter = 'drop-shadow(0 0 ' + (6 + rpmNorm * 20 + state.charge * 14).toFixed(1) + 'px rgba(139, 92, 246, ' + (0.45 + rpmNorm * 0.5).toFixed(2) + '))';

      if (nucleusEl) {
        var nucScale = 0.7 + state.charge * 0.14 + rpmNorm * 0.12;
        nucleusEl.style.transform = 'scale(' + nucScale.toFixed(3) + ')';
      }

      if (orbitsEl) {
        var ringScale = 1 - state.charge * 0.06 - rpmNorm * 0.04;
        orbitsEl.style.transform = 'rotate(' + (deg * 0.18).toFixed(2) + 'deg) scale(' + ringScale.toFixed(3) + ')';
      }

      // Pillar Tachometer: brighten + radial vortex pull/push on the 5 planets
      for (var p = 0; p < planetEls.length; p++) {
        var item = planetEls[p];
        if (!item.el) continue;
        var lit = Math.max(0, Math.min(1, (rpmNorm - item.cfg.threshold * 0.65) / 0.35));
        var pull = (rpmNorm * 14 + state.charge * 12) - state.shockwave * 18;
        var tx = -Math.cos(item.cfg.angle) * pull;
        var ty = -Math.sin(item.cfg.angle) * pull;
        item.el.style.translate = tx.toFixed(1) + 'px ' + ty.toFixed(1) + 'px';
        item.el.style.scale = (1 + lit * 0.09).toFixed(3);
        item.el.style.filter = 'brightness(' + (1 + lit * 0.48 + state.charge * 0.25).toFixed(2) + ')';
      }

      if (rpmReadout) {
        var displayRpm = Math.round(Math.abs(state.omega) * 180);
        rpmReadout.textContent = state.isCharging
          ? 'CHG ' + Math.round(state.charge * 100) + '%'
          : displayRpm + ' RPM';
      }

      if (state.mode === 'webgl') {
        renderWebGL(rpmNorm);
      } else {
        renderCanvas2D(dt, rpmNorm);
      }
    }

    requestAnimationFrame(tick);
  }

  requestAnimationFrame(tick);
})();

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
    mode: 'webgl',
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
    planetPoints: new Float32Array(PILLARS.length * 4),
    shaderPlanets: new Float32Array(PILLARS.length * 4),
    time: 0
  };

  var orbitEl = document.querySelector('.orbit');
  var gatewayEl = document.querySelector('.orbit .svg-gateway');
  var atomEl = document.querySelector('.orbit .svg-atom');
  var motionEl = document.querySelector('.orbit .hero-atom-motion');
  var orbitsEl = document.querySelector('.orbit .svg-orbits');

  if (!orbitEl || !gatewayEl || !atomEl || !motionEl) return;

  var planetEls = PILLARS.map(function (p) {
    return { cfg: p, el: orbitEl.querySelector(p.sel) };
  });

  // Build stage & WebGL canvas
  var stage = document.createElement('div');
  stage.className = 'hero-lab-stage';
  stage.setAttribute('aria-hidden', 'true');

  var canvasGL = document.createElement('canvas');
  canvasGL.className = 'hero-lab-canvas';
  stage.appendChild(canvasGL);
  document.body.insertBefore(stage, document.body.firstChild);

  function isLightTheme() {
    return document.documentElement.getAttribute('data-theme') === 'light';
  }

  function updateAtomMetrics() {
    var rect = gatewayEl.getBoundingClientRect();
    if (rect.width > 0 && rect.height > 0) {
      state.atomX = rect.left + rect.width * 0.5;
      state.atomY = rect.top + rect.height * 0.5;
      state.atomRadius = Math.max(48, rect.width * 0.5);

      for (var i = 0; i < planetEls.length; i++) {
        var planet = planetEls[i].el;
        if (!planet) continue;

        var planetRect = planet.getBoundingClientRect();
        var dx = planetRect.left + planetRect.width * 0.5 - state.atomX;
        var dy = planetRect.top + planetRect.height * 0.5 - state.atomY;
        var distance = Math.max(1, Math.hypot(dx, dy));
        var directionX = dx / distance;
        var directionY = dy / distance;
        var startOffset = Math.min(state.atomRadius * 0.72, distance * 0.35);
        var endOffset = Math.min(planetRect.width * 0.5, distance * 0.35);

        state.planetPoints[i * 4] = state.atomX + directionX * startOffset;
        state.planetPoints[i * 4 + 1] = state.atomY + directionY * startOffset;
        state.planetPoints[i * 4 + 2] = state.atomX + dx - directionX * endOffset;
        state.planetPoints[i * 4 + 3] = state.atomY + dy - directionY * endOffset;
      }
    }
  }

  // --- Pointer & Touch / Beyblade Rip + Charge & Release ---
  function handlePointerDelta(x, y) {
    if (!state.hasPointer) {
      state.prevPointerX = x;
      state.prevPointerY = y;
      state.hasPointer = true;
      return;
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
  }

  var lastMouseMove = -Infinity;
  var wallpaperLight = 0;
  var appliedWallpaperLight = '';

  window.addEventListener('pointermove', function (e) {
    if (e.pointerType === 'mouse' && document.documentElement.dataset.theme === 'forest') {
      lastMouseMove = performance.now();
    }
    handlePointerDelta(e.clientX, e.clientY);
  }, { passive: true });

  window.addEventListener('touchmove', function (e) {
    if (e.touches && e.touches[0]) {
      handlePointerDelta(e.touches[0].clientX, e.touches[0].clientY);
    }
  }, { passive: true });

  function suppressAtomCallout(event) {
    event.preventDefault();
  }
  gatewayEl.addEventListener('contextmenu', suppressAtomCallout);
  gatewayEl.addEventListener('selectstart', suppressAtomCallout);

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
  window.addEventListener('touchend', releaseCharge);
  window.addEventListener('touchcancel', releaseCharge);

  // --- WebGL GLSL Fluid/Metaball Shader Engine ---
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
      'uniform vec4 u_anim;',
      'uniform float u_light;',
      'uniform vec2 u_planets[10];',
      '',
      'float energyDistance(vec2 p, vec2 a, vec2 b, float phase) {',
      '  vec2 axis = b - a;',
      '  float len = max(length(axis), 0.001);',
      '  vec2 direction = axis / len;',
      '  vec2 normal = vec2(-direction.y, direction.x);',
      '  float t = clamp(dot(p - a, direction) / len, 0.0, 1.0);',
      '  float envelope = sin(3.14159 * t);',
      '  float wave = envelope * (sin(t * 8.0 - u_anim.x * 1.8 + phase) * (0.008 + u_anim.y * 0.012 + u_anim.z * 0.012) + sin(t * 19.0 - u_anim.x * 2.7 + phase) * 0.003);',
      '  vec2 center = a + direction * (t * len) + normal * wave;',
      '  return length(p - center);',
      '}',
      '',
      'float energyProgress(vec2 p, vec2 a, vec2 b) {',
      '  vec2 axis = b - a;',
      '  float len = max(length(axis), 0.001);',
      '  return clamp(dot(p - a, axis / len) / len, 0.0, 1.0);',
      '}',
      '',
      'void main() {',
      '  vec2 frag = v_uv * u_res;',
      '  float minDim = min(u_res.x, u_res.y);',
      '  vec2 p = (frag - u_atom) / minDim;',
      '',
      '  float r = length(p);',
      '',
      '  // Subtle lab grid',
      '  vec2 grid = abs(fract(frag / 56.0 - 0.5) - 0.5) / (1.0 / 56.0);',
      '  float gridLine = 1.0 - smoothstep(0.0, 1.5, min(grid.x, grid.y));',
      '  vec2 majorGrid = abs(fract(frag / 224.0 - 0.5) - 0.5) / (1.0 / 224.0);',
      '  float majorLine = 1.0 - smoothstep(0.0, 1.2, min(majorGrid.x, majorGrid.y));',
      '  float gridPulse = 0.78 + 0.22 * sin(u_anim.x * 0.45 + frag.y * 0.004);',
      '',
      '  vec2 o0 = (u_planets[0] - u_atom) / minDim;',
      '  vec2 o1 = (u_planets[1] - u_atom) / minDim;',
      '  vec2 o2 = (u_planets[2] - u_atom) / minDim;',
      '  vec2 o3 = (u_planets[3] - u_atom) / minDim;',
      '  vec2 o4 = (u_planets[4] - u_atom) / minDim;',
      '  vec2 o5 = (u_planets[5] - u_atom) / minDim;',
      '  vec2 o6 = (u_planets[6] - u_atom) / minDim;',
      '  vec2 o7 = (u_planets[7] - u_atom) / minDim;',
      '  vec2 o8 = (u_planets[8] - u_atom) / minDim;',
      '  vec2 o9 = (u_planets[9] - u_atom) / minDim;',
      '',
      '  vec3 c0 = vec3(0.31, 0.88, 0.59); // Health',
      '  vec3 c1 = vec3(1.00, 0.82, 0.40); // Education',
      '  vec3 c2 = vec3(0.65, 0.55, 0.98); // Protection',
      '  vec3 c3 = vec3(0.95, 0.27, 0.62); // Entertainment',
      '  vec3 c4 = vec3(0.34, 0.57, 1.00); // Wallet',
      '',
      '  float d0 = energyDistance(p, o0, o1, 0.0);',
      '  float d1 = energyDistance(p, o2, o3, 1.2);',
      '  float d2 = energyDistance(p, o4, o5, 2.4);',
      '  float d3 = energyDistance(p, o6, o7, 3.6);',
      '  float d4 = energyDistance(p, o8, o9, 4.8);',
      '  float pulse0 = 0.5 + 0.5 * sin(energyProgress(p, o0, o1) * 24.0 - u_anim.x * 5.0);',
      '  float pulse1 = 0.5 + 0.5 * sin(energyProgress(p, o2, o3) * 24.0 - u_anim.x * 5.0 + 1.2);',
      '  float pulse2 = 0.5 + 0.5 * sin(energyProgress(p, o4, o5) * 24.0 - u_anim.x * 5.0 + 2.4);',
      '  float pulse3 = 0.5 + 0.5 * sin(energyProgress(p, o6, o7) * 24.0 - u_anim.x * 5.0 + 3.6);',
      '  float pulse4 = 0.5 + 0.5 * sin(energyProgress(p, o8, o9) * 24.0 - u_anim.x * 5.0 + 4.8);',
      '  float energy0 = exp(-d0 * 180.0) * (0.34 + 0.18 * pulse0 + u_anim.z * 0.16) + exp(-d0 * 26.0) * 0.12;',
      '  float energy1 = exp(-d1 * 180.0) * (0.34 + 0.18 * pulse1 + u_anim.z * 0.16) + exp(-d1 * 26.0) * 0.12;',
      '  float energy2 = exp(-d2 * 180.0) * (0.34 + 0.18 * pulse2 + u_anim.z * 0.16) + exp(-d2 * 26.0) * 0.12;',
      '  float energy3 = exp(-d3 * 180.0) * (0.34 + 0.18 * pulse3 + u_anim.z * 0.16) + exp(-d3 * 26.0) * 0.12;',
      '  float energy4 = exp(-d4 * 180.0) * (0.34 + 0.18 * pulse4 + u_anim.z * 0.16) + exp(-d4 * 26.0) * 0.12;',
      '',
      '  // Core vortex glow + shockwave',
      '  float coreGlow = exp(-r * (4.5 - u_anim.y * 1.6)) * (0.28 + u_anim.y * 0.55 + u_anim.z * 0.4);',
      '  float shockRing = exp(-abs(r - (0.12 + (1.0 - u_anim.w) * 0.65)) * 42.0) * u_anim.w;',
      '',
      '  vec3 col = c0 * energy0 + c1 * energy1 + c2 * energy2 + c3 * energy3 + c4 * energy4;',
      '  col += vec3(0.55, 0.42, 0.98) * (coreGlow + shockRing);',
      '  col += vec3(0.31, 0.48, 0.78) * (gridLine * 0.018 + majorLine * 0.035) * gridPulse;',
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
      planets: gl.getUniformLocation(glProgram, 'u_planets[0]'),
      anim: gl.getUniformLocation(glProgram, 'u_anim'),
      light: gl.getUniformLocation(glProgram, 'u_light')
    };

    return true;
  }

  function renderWebGL(rpmNorm) {
    if (!gl && !initWebGL()) {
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
    for (var i = 0; i < state.planetPoints.length; i += 2) {
      state.shaderPlanets[i] = state.planetPoints[i] * dpr;
      state.shaderPlanets[i + 1] = h - state.planetPoints[i + 1] * dpr;
    }
    gl.uniform2fv(glUniforms.planets, state.shaderPlanets);
    gl.uniform4f(glUniforms.anim, state.time, rpmNorm, state.charge, state.shockwave);
    gl.uniform1f(glUniforms.light, isLightTheme() ? 1.0 : 0.0);

    gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
  }

  // --- Main Animation Loop ---
  updateAtomMetrics();
  window.addEventListener('resize', updateAtomMetrics, { passive: true });
  window.addEventListener('scroll', updateAtomMetrics, { passive: true });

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

      motionEl.style.transform =
        'translate(' + jitterX.toFixed(2) + 'px,' + jitterY.toFixed(2) + 'px) ' +
        'rotateX(' + tiltX.toFixed(2) + 'deg) rotateY(' + tiltY.toFixed(2) + 'deg) scale(' + atomScale.toFixed(3) + ')';
      atomEl.style.transform = 'rotate(' + deg.toFixed(2) + 'deg)';
      atomEl.style.filter = 'drop-shadow(0 0 ' + (6 + rpmNorm * 20 + state.charge * 14).toFixed(1) + 'px rgba(139, 92, 246, ' + (0.45 + rpmNorm * 0.5).toFixed(2) + '))';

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

      renderWebGL(rpmNorm);
    }

    if (document.documentElement.dataset.theme === 'forest') {
      var motionLight = now - lastMouseMove < 160 ? 0.35 : 0;
      var targetLight = motionLight + state.charge * (1 - motionLight);
      wallpaperLight += (targetLight - wallpaperLight) * (1 - Math.exp(-dt * (targetLight > wallpaperLight ? 7 : 2)));
      var lightValue = wallpaperLight.toFixed(3);
      if (lightValue !== appliedWallpaperLight) {
        document.body.style.setProperty('--home-wallpaper-light', lightValue);
        appliedWallpaperLight = lightValue;
      }
    } else if (appliedWallpaperLight !== '') {
      wallpaperLight = 0;
      appliedWallpaperLight = '';
      document.body.style.removeProperty('--home-wallpaper-light');
    }

    requestAnimationFrame(tick);
  }

  requestAnimationFrame(tick);
})();

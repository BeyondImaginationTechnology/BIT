# BIT Homepage & WebGL Atom Design Workspace

A standalone, lightweight frontend workspace designed for editing and improving the **BIT Animated Atom, Beyblade Physics, and WebGL Goo Wallpaper** in modern AI IDEs (such as Gemini, Cursor, Claude, v0, etc.) without requiring the full BIT monorepo backend or mobile app dependencies.

---

## 🚀 Quick Start

You can run and preview this project instantly with zero build steps or dependencies:

### Option 1: Direct File
Simply open `index.html` in any web browser.

### Option 2: Local Static Server
```bash
# Using Node (npx)
npx serve .

# Using Python
python -m http.server 3000
```
Then open `http://localhost:3000` in your browser.

---

## 📂 Project Structure

```text
homepage-design/
├── index.html                       # Standalone homepage HTML with hero stage & vector orbit
├── assets/
│   ├── css/
│   │   ├── hero-lab-prototype.css   # WebGL stage, Beyblade 3D perspective, and mobile layout rules
│   │   ├── bit-3d-glass.css         # 3D glass, lighting, and pillar aesthetics
│   │   ├── bit-fonts.css            # Typography definitions
│   │   ├── stylesheet-1-31.css      # Core system styling
│   │   └── beyond-dark-default.css  # Dark theme tokens
│   ├── js/
│   │   ├── hero-lab-prototype.js    # WebGL GLSL fluid shader, Beyblade physics & tachometer
│   │   ├── beyond-theme-default.js  # Theme management
│   │   └── beyond-locales.js        # Internationalization
│   ├── images/
│   │   └── bos-logo-mark.svg        # Beyond OS vector logo
│   └── icons/
│       └── beyond-os-transparent-192.png
└── README.md
```

---

## 🧪 Core Architecture & Animations

### 1. Beyblade Atom Rip & Gyroscope (`assets/js/hero-lab-prototype.js`)
* **Angular Velocity (`state.omega`)**: Sweeping or flicking your cursor/touch around the atom calculates the tangential cross-product ($r \times v$) to inject spin impulse.
* **Frictional Coast-Down**: The atom smoothly decelerates back to its idle float speed with exponential damping.
* **Gyroscopic Tilt**: Precession wobbles at low/medium RPM and locks upright at high RPM using 3D perspective transforms.
* **Charge & Release**: Press and hold on the center atom keyhole to compress and charge up tension, then release to unleash a burst shockwave.
* **Pillar Tachometer**: As RPM climbs, the 5 pillar nodes (`Health`, `Education`, `Protection`, `Entertainment`, `Wallet`) sequentially brighten and get drawn inward by the vortex.

### 2. WebGL Fluid Wallpaper (`assets/js/hero-lab-prototype.js`)
* Real-time GLSL fragment shader rendering a subtle blueprint grid and 5-pillar organic goo tendrils oozing toward the central atom vortex.
* Reacts dynamically to `u_rpm`, `u_charge`, `u_shock`, and `u_time`.

### 3. Responsive Layout (`assets/css/hero-lab-prototype.css`)
* **Desktop**: Clean 2-column hero with typography on the left and interactive orbit on the right.
* **Mobile (`<= 850px`)**: The **Open Desktop →** and **Dialer** buttons automatically move below the 5-pillar orbit stage, giving the atom and ecosystem full visual focus.

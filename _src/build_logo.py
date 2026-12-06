#!/usr/bin/env python3
"""Génère assets/js/logo.js : le logo animé validé (artifact 1796548054-588f),
reconstruit à partir des tracés de Logo_Rouge.pdf, utilisable plusieurs fois par page."""
import re, sys, json

src = open(sys.argv[1]).read()          # logo.svg (pdftocairo, pleine précision)
out = sys.argv[2]                       # chemin de logo.js

paths = re.findall(r'<path[^>]*d="([^"]+)"', src)
r2 = lambda d: re.sub(r'-?\d+\.\d+|-?\d+', lambda m: '%.2f' % float(m.group()), d).strip()
P = [r2(p) for p in paths]

subs = [s.strip() for s in re.split(r'(?= M )', P[16])]
by = {s[2:17].strip(): s for s in subs}
def sub(start): return next(s for s in subs if s.startswith('M ' + start))

# sous-tracés exclus du corps (intérieurs des roues, redessinés par l'animation)
EXCL = ['165.18 364.66', '153.20 381.71', '139.21 366.87', '138.10 349.42', '160.18 355.30',
        '153.22 350.82', '151.77 333.50', '397.31 269.17', '399.86 278.90', '381.78 296.27',
        '381.00 279.18', '378.86 285.61', '366.77 271.96', '373.71 259.47', '361.92 261.15',
        '172.36 345.30', '186.01 367.51']
outer = sub('394.79 396.12')
inner = [s for s in subs if not any(s.startswith('M ' + e) for e in EXCL) and s is not outer]
ART = ' '.join([outer] + inner + P[17:29])
SIL = outer
STAY = sub('177.28 297.67') + ' ' + sub('193.37 345.41')
FEND = sub('394.54 238.70')
SUN = P[8]
RAYS = P[9:16]
TYPO = ' '.join(P[0:8] + P[29:38])

HR = ("187.22,358.93 187.22,359.76 187.19,360.59 187.14,361.42 187.07,362.26 186.96,363.11 186.83,363.96 186.67,364.83 "
"186.48,365.70 186.26,366.60 186.01,367.51 184.02,371.58 183.57,372.41 183.10,373.22 182.60,373.99 182.07,374.73 181.51,375.44 "
"180.93,376.13 180.32,376.79 179.69,377.43 179.03,378.04 178.35,378.63 177.64,379.20 176.91,379.75 176.15,380.29 175.37,380.80 "
"174.57,381.30 173.74,381.78 169.51,383.11 168.49,383.39 167.47,383.61 166.44,383.78 165.40,383.90 164.37,383.97 163.34,384.00 "
"162.30,383.98 161.27,383.91 160.24,383.79 159.21,383.63 158.19,383.42 157.17,383.16 156.16,382.87 155.16,382.52 154.17,382.14 "
"153.20,381.71 149.31,379.41 148.45,378.82 147.62,378.19 146.83,377.54 146.08,376.85 145.35,376.14 144.66,375.40 144.00,374.63 "
"143.36,373.84 142.76,373.03 142.18,372.20 141.63,371.35 141.10,370.48 140.60,369.60 140.12,368.70 139.66,367.79 139.21,366.87 "
"137.94,362.51 137.77,361.70 137.64,360.89 137.53,360.08 137.45,359.27 137.40,358.46 137.37,357.65 137.36,356.84 137.38,356.02 "
"137.41,355.21 137.47,354.39 137.54,353.57 137.63,352.75 137.73,351.92 137.84,351.09 137.96,350.26 138.10,349.42 139.96,345.12 "
"140.31,344.44 140.67,343.78 141.05,343.12 141.45,342.48 141.87,341.85 142.30,341.23 142.76,340.62 143.23,340.03 143.72,339.44 "
"144.24,338.87 144.78,338.31 145.34,337.77 145.92,337.23 146.52,336.71 147.15,336.20 147.81,335.70 151.77,333.50 152.38,333.28 "
"152.99,333.08 153.59,332.89 154.19,332.71 154.80,332.55 155.40,332.40 156.01,332.26 156.63,332.14 157.25,332.04 157.87,331.95 "
"158.51,331.87 159.16,331.82 159.82,331.78 160.49,331.75 161.18,331.75 161.88,331.76 186.73,353.83 186.86,354.70 186.98,355.56 "
"187.08,356.41 187.15,357.26 187.20,358.09")

ARM = "134.6,205.4 128,205 110,205 101,180 92,150 70,140 -60,140 -60,275 130,275 137.5,247.5 138.75,243 142.2,240.2 144.5,240.5 148.5,237 149,230 144,220 137.6,214"

rays = ''.join(f'<path class="ray" d="{d}"/>' for d in RAYS)
svg = f'''<svg class="olp-logo" viewBox="0 0 566.93 566.93" role="img" aria-label="Logo Olivier le plombier : Olivier sur son triporteur lève la roue avant en brandissant sa clé.">
<defs>
<path id="P-sil" d="{SIL}"/>
<path id="P-gnd" d="{SIL}"/>
<path id="P-art" d="{ART}"/>
<clipPath id="P-cAbove"><rect x="-100" y="-100" width="800" height="492"/></clipPath>
<clipPath id="P-cStay"><circle cx="160.18" cy="358.15" r="27.6"/></clipPath>
<clipPath id="P-cBelow"><polygon points="-100,402.87 700,392.2 700,700 -100,700"/></clipPath>
<clipPath id="P-cSun"><rect x="150" y="250" width="320" height="143.6"/></clipPath>
<clipPath id="P-cArm"><polygon points="{ARM}"/></clipPath>
<clipPath id="P-cBody"><path clip-rule="evenodd" d="M-100-100H700V700H-100Z M{ARM}Z"/></clipPath>
<clipPath id="P-cHr"><polygon points="{HR}"/></clipPath>
<clipPath id="P-cHf"><circle cx="382.34" cy="277.61" r="24.6"/></clipPath>
<clipPath id="P-cFend"><circle cx="382.34" cy="277.61" r="37.3"/></clipPath>
<clipPath id="P-cTire"><rect x="128" y="391.2" width="70" height="20"/></clipPath>
<g id="P-spokes" class="sfg" stroke-width="3.3"><path d="M0 0L32 0M0 0L23.4 21.8M0 0L-1.1 32M0 0L-22.6 22.6M0 0L-32 1.1M0 0L-22.2 -23M0 0L-1.1 -32M0 0L22.6 -22.6"/></g>
</defs>
<g clip-path="url(#P-cSun)"><path id="P-sun" class="fg" d="{SUN}"/></g>
<g id="P-rays" class="fg">{rays}</g>
<g clip-path="url(#P-cBelow)"><use href="#P-gnd" class="fg"/></g>
<path class="fg" d="{TYPO}"/>
<g id="P-trike"><g>
<g clip-path="url(#P-cAbove)"><g clip-path="url(#P-cBody)"><use href="#P-sil" class="bg"/><use href="#P-art" class="fg"/></g></g>
<!--HAT--><g clip-path="url(#P-cTire)"><circle cx="162.82" cy="361.03" r="38.05" class="fg"/></g>
<g clip-path="url(#P-cHr)"><rect x="120" y="320" width="80" height="80" class="bg"/><use id="P-spR" href="#P-spokes" transform="translate(160.18 358.15)"/></g>
<polygon points="{HR}" class="sfg" stroke-width="0.7"/>
<g clip-path="url(#P-cStay)"><path d="{STAY}" class="bg stroke-fg" style="stroke-width:7.6;stroke-linejoin:round;paint-order:stroke"/></g>
<circle cx="160.18" cy="358.15" r="6.4" class="fg"/><circle cx="160.18" cy="358.15" r="2.9" class="bg"/>
<g id="P-fwheel">
<circle cx="382.34" cy="277.61" r="36.3" class="fg"/>
<circle cx="382.34" cy="277.61" r="24.6" class="bg"/>
<g clip-path="url(#P-cHf)"><use id="P-spF" href="#P-spokes" transform="translate(382.34 277.61)"/></g>
<circle cx="382.34" cy="277.61" r="5.6" class="fg"/><circle cx="382.34" cy="277.61" r="2.3" class="bg"/>
<g clip-path="url(#P-cFend)"><path d="{FEND}" class="bg stroke-fg" style="stroke-width:8.4;stroke-linejoin:round;paint-order:stroke"/></g>
</g>
<path id="P-bridge" class="sfg" stroke-width="4.3" stroke-linecap="round"/>
<g id="P-arm"><g clip-path="url(#P-cArm)"><use href="#P-sil" class="bg"/><use href="#P-art" class="fg"/></g></g>
<circle cx="140.5" cy="241.6" r="2.1" class="fg"/>
</g></g>
</svg>'''
svg = re.sub(r'\s*\n\s*', '\n', svg)

js = r'''/* Logo animé « Olivier le plombier » — version validée le 6 décembre 2026.
   Généré par build_logo.py à partir de Logo_Rouge.pdf. Ne pas éditer le SVG à la main.
   Usage : OLPLogo.mount(element) → { play(), pause(), seek(t) }
   Couleurs pilotées par les variables CSS --fg (logo) et --bg (aplat de fond) du conteneur. */
(function () {
  var SVG = __SVG__;
  /* Bonnet de Noël (option { hat: true }) : posé sur la casquette, suit les mouvements d'Olivier */
  var HAT = '<g class="olp-hat" style="stroke-width:4.3;stroke-linejoin:round;stroke-linecap:round">' +
    '<path class="bg stroke-fg" d="M150 76 C 126 64 98 70 82 92 C 79 97 83 101 88 98 C 102 88 120 86 140 92 Z"/>' +
    '<path class="bg stroke-fg" d="M106 130 C 106 98 128 72 158 72 C 180 73 191 92 189 114 Z"/>' +
    '<path class="fg" d="M100 140 C 98 131 103 125 111 123 C 135 117 162 110 185 107 C 193 106 198 111 198 118 C 198 125 194 129 188 130 C 162 133 136 139 112 145 C 106 146 101 145 100 140Z"/>' +
    '<circle class="fg" cx="84" cy="96" r="12"/>' +
    '</g>';
  var count = 0;

  function mount(host, opts) {
    opts = opts || {};
    var p = 'olp' + (++count);
    host.innerHTML = SVG.replace('<!--HAT-->', opts.hat ? HAT : '').replace(/P-/g, p + '-');
    var root = host.querySelector('svg');
    var $ = function (id) { return root.querySelector('#' + p + '-' + id); };

    var T = 8.3, H = 3.3, SHIFT = 28, AX = [160.18, 358.15], TC = [162.82, 361.03], FW = [382.34, 277.61], J = [140.5, 241.6], SUNC = [308, 392];
    var FLAT = 20.57, ARM_DOWN = -32;
    var U0 = 0.9348, U1 = -0.3552, N0 = -0.3552, N1 = -0.9348, LT = 234.84, S0 = 99;
    var trike = $('trike'), arm = $('arm'), spR = $('spR'), spF = $('spF'), sun = $('sun'), bridge = $('bridge'), fwheel = $('fwheel'), raysG = $('rays');
    var seg = function (t, a, b) { return Math.min(1, Math.max(0, (t - a) / (b - a))); };
    var back = function (x, s) { return 1 + (s + 1) * Math.pow(x - 1, 3) + s * Math.pow(x - 1, 2); };
    var io = function (x) { return x < .5 ? 2 * x * x : 1 - Math.pow(-2 * x + 2, 2) / 2; };
    var hump = function (x) { return 4 * x * (1 - x); };

    function lift(t) {
      if (t < 1.25) return 0;
      if (t < 1.95) return back(seg(t, 1.25, 1.95), 1.25);
      if (t < 3.45 + H) return 1 + 0.04 * Math.sin(2 * Math.PI * (t - 1.95) / 0.8) * Math.sin(Math.PI * seg(t, 1.95, 3.45 + H));
      t -= H;
      if (t < 3.95) { var x = seg(t, 3.45, 3.95); return 1 - x * x; }
      if (t < 4.25) return 0.085 * hump(seg(t, 3.95, 4.25));
      if (t < 4.43) return 0.022 * hump(seg(t, 4.25, 4.43));
      return 0;
    }
    function raise(t) {
      if (t < 1.0) return 0;
      if (t < 1.3) return -0.2 * io(seg(t, 1.0, 1.3));
      if (t < 1.95) return -0.2 + 1.2 * back(seg(t, 1.3, 1.95), 2.4);
      if (t < 3.4 + H) return 1 + 0.15 * Math.sin(2 * Math.PI * (t - 1.95) / 0.79) * Math.sin(Math.PI * seg(t, 1.95, 3.4 + H));
      t -= H;
      if (t < 3.95) return 1 - io(seg(t, 3.4, 3.95));
      if (t < 4.35) return -0.1 * hump(seg(t, 3.95, 4.35));
      return 0;
    }
    function sunUp(t) {
      if (t < 1.6) return 0;
      if (t < 2.2) return back(seg(t, 1.6, 2.2), 1.1);
      if (t < 3.2 + H) return 1;
      t -= H;
      if (t < 3.65) { var x = seg(t, 3.2, 3.65); return 1 - x * x; }
      return 0;
    }
    function rayIn(t) {
      if (t < 2.0) return 0;
      if (t < 2.4) return 1 - Math.pow(1 - seg(t, 2.0, 2.4), 3);
      if (t < 3.1 + H) return 1;
      t -= H;
      if (t < 3.3) { var x = seg(t, 3.1, 3.3); return 1 - x * x; }
      return 0;
    }
    function bend(t) {
      if (t < 1.25) return 0;
      if (t < 1.95) return 11 * Math.sin(Math.PI * seg(t, 1.25, 1.95));
      if (t < 2.9) { var u = t - 1.95; return -3.6 * Math.sin(2 * Math.PI * u / 0.42) * Math.exp(-u * 5.5) * (1 - seg(t, 2.6, 2.9)); }
      if (t < 3.45 + H) return 0;
      t -= H;
      if (t < 3.95) return -4.5 * Math.sin(Math.PI * seg(t, 3.45, 3.95));
      if (t < 4.25) return 3.2 * Math.sin(Math.PI * seg(t, 3.95, 4.25));
      return 0;
    }
    var rot = function (q, c, deg) { var r = deg * Math.PI / 180, cs = Math.cos(r), sn = Math.sin(r), x = q[0] - c[0], y = q[1] - c[1]; return [c[0] + x * cs - y * sn, c[1] + x * sn + y * cs]; };
    var f = function (n) { return n.toFixed(2); };

    var warped = ['art', 'sil'].map(function (id) {
      var el = $(id), d = el.getAttribute('d');
      return { el: el, d: d, nums: d.match(/-?[\d.]+/g).map(Number), parts: d.split(/-?[\d.]+/), on: false };
    });
    function warpPt(x, y, c) {
      var dx = x - TC[0], dy = y - TC[1], d = dx * U0 + dy * U1 - S0;
      if (d <= 0 || y > 391.5) return [x, y];
      var n = dx * N0 + dy * N1, ph = c * d, sn = Math.sin(ph), cs = Math.cos(ph), al = S0 + sn / c, up = (1 - cs) / c;
      return [TC[0] + U0 * al + N0 * up + (N0 * cs - U0 * sn) * n, TC[1] + U1 * al + N1 * up + (N1 * cs - U1 * sn) * n];
    }
    function applyBend(k) {
      if (Math.abs(k) < 0.02) {
        warped.forEach(function (w) { if (w.on) { w.el.setAttribute('d', w.d); w.on = false; } });
        fwheel.removeAttribute('transform'); return;
      }
      var c = k * Math.PI / 180 / (LT - S0);
      warped.forEach(function (w) {
        var n = w.nums, pp = w.parts, s = pp[0];
        for (var i = 0; i < n.length; i += 2) { var q = warpPt(n[i], n[i + 1], c); s += q[0].toFixed(2) + pp[i + 1] + q[1].toFixed(2) + pp[i + 2]; }
        w.el.setAttribute('d', s); w.on = true;
      });
      var q = warpPt(FW[0], FW[1], c);
      fwheel.setAttribute('transform', 'translate(' + f(q[0] - FW[0]) + ' ' + f(q[1] - FW[1]) + ') rotate(' + f(-k) + ' ' + FW[0] + ' ' + FW[1] + ')');
    }
    var C0 = [135.9, 209.2], DIR = [0.838, -0.545];

    function draw(t) {
      t = ((t % T) + T) % T;
      var L = lift(t), a = FLAT * (1 - L), b = ARM_DOWN * (1 - raise(t)), spin = 360 * Math.round(T) * t / T;
      trike.setAttribute('transform', 'translate(' + f(-SHIFT * (1 - Math.min(1, Math.max(0, L)))) + ' 0) rotate(' + f(a) + ' ' + TC[0] + ' ' + TC[1] + ')');
      arm.setAttribute('transform', 'rotate(' + f(b) + ' ' + J[0] + ' ' + J[1] + ')');
      spR.setAttribute('transform', 'translate(' + AX[0] + ' ' + AX[1] + ') rotate(' + f(spin % 360) + ')');
      spF.setAttribute('transform', 'translate(' + FW[0] + ' ' + FW[1] + ') rotate(' + f((spin + 20) % 360) + ')');
      var p0 = [C0[0] + DIR[0] * 2.4, C0[1] + DIR[1] * 2.4];
      var p3 = rot([C0[0] - DIR[0] * 2.4, C0[1] - DIR[1] * 2.4], J, b);
      var d = Math.hypot(p3[0] - p0[0], p3[1] - p0[1]) / 3;
      var rd = rot(DIR, [0, 0], b);
      bridge.setAttribute('d', 'M' + f(p0[0]) + ' ' + f(p0[1]) + 'C' + f(p0[0] - DIR[0] * d) + ' ' + f(p0[1] - DIR[1] * d) + ' ' + f(p3[0] + rd[0] * d) + ' ' + f(p3[1] + rd[1] * d) + ' ' + f(p3[0]) + ' ' + f(p3[1]));
      var s = sunUp(t);
      sun.setAttribute('transform', 'translate(0 ' + f((1 - s) * 46) + ')');
      var v = rayIn(t), k = 0.72 + 0.28 * v;
      raysG.setAttribute('transform', 'translate(' + (SUNC[0] * (1 - k)).toFixed(4) + ' ' + (SUNC[1] * (1 - k)).toFixed(4) + ') scale(' + k.toFixed(5) + ')');
      raysG.setAttribute('opacity', Math.min(1, v * 1.5).toFixed(3));
      applyBend(bend(t));
    }

    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var raf = 0, t0 = 0, offset = opts.start || 0, running = false;
    function loop(now) { draw((now - t0) / 1000 + offset); raf = requestAnimationFrame(loop); }
    var api = {
      play: function () { if (running || reduce) return; running = true; t0 = performance.now(); raf = requestAnimationFrame(loop); },
      pause: function () { if (!running) return; running = false; cancelAnimationFrame(raf); offset += (performance.now() - t0) / 1000; },
      seek: draw,
      time: function () { return running ? (performance.now() - t0) / 1000 + offset : offset; },
      sync: function (t) { offset = t; t0 = performance.now(); draw(t); },
      svg: root
    };
    draw(reduce ? 2.7 : offset);
    // Ne tourne que lorsqu'il est visible (économie de batterie)
    if ('IntersectionObserver' in window && !opts.manual) {
      new IntersectionObserver(function (es) { es.forEach(function (e) { e.isIntersecting ? api.play() : api.pause(); }); }).observe(host);
    } else if (!opts.manual) api.play();
    return api;
  }
  window.OLPLogo = { mount: mount };
})();
'''
js = js.replace('__SVG__', json.dumps(svg, ensure_ascii=False))
open(out, 'w').write(js)
print('logo.js', len(js), 'octets')

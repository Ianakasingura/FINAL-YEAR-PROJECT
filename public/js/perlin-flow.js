/* =====================================================================
 *  perlin-flow.js  — Reusable Perlin Noise Flow Field
 *  KIU Smart Queue System
 * =====================================================================
 *  Usage:
 *    PerlinFlow.init(canvasEl, options)
 *
 *  Options (all optional, sensible defaults shown):
 *    particles   : 600      particle count
 *    opacity     : 1.0      master opacity multiplier (0-1)
 *    hue         : 220      base hue for particle colour (degrees)
 *    speed       : 1.0      overall movement speed multiplier
 *    trailAlpha  : 0.10     fade per frame (lower = longer trails)
 *    fieldScale  : 0.0028   noise zoom (smaller = wider, smoother curves)
 *    fieldForce  : 0.10     how strongly the field steers particles
 *    mouse       : true     enable mouse gravity-well
 * ===================================================================== */
window.PerlinFlow = (function () {

    /* ── Classic Perlin noise (gradient noise, Ken Perlin 2002) ───────── */
    var _perm = (function () {
        var p = new Uint8Array(256);
        for (var i = 0; i < 256; i++) p[i] = i;
        /* Fisher-Yates shuffle with fixed seed for deterministic feel  */
        var seed = 42;
        function rand() { seed = (seed * 1664525 + 1013904223) >>> 0; return seed / 4294967296; }
        for (var i = 255; i > 0; i--) {
            var j = (rand() * (i + 1)) | 0;
            var t = p[i]; p[i] = p[j]; p[j] = t;
        }
        var perm = new Uint8Array(512);
        for (var i = 0; i < 512; i++) perm[i] = p[i & 255];
        return perm;
    })();

    var _grad3 = [
        [1,1,0],[-1,1,0],[1,-1,0],[-1,-1,0],
        [1,0,1],[-1,0,1],[1,0,-1],[-1,0,-1],
        [0,1,1],[0,-1,1],[0,1,-1],[0,-1,-1]
    ];

    function _fade(t) { return t * t * t * (t * (t * 6 - 15) + 10); }
    function _lerp(a, b, t) { return a + (b - a) * t; }
    function _dot(g, x, y) { return g[0] * x + g[1] * y; }

    function _noise2(x, y) {
        var X = Math.floor(x) & 255, Y = Math.floor(y) & 255;
        var xf = x - Math.floor(x), yf = y - Math.floor(y);
        var u = _fade(xf), v = _fade(yf);
        var aa = _perm[_perm[X]     + Y];
        var ab = _perm[_perm[X]     + Y + 1];
        var ba = _perm[_perm[X + 1] + Y];
        var bb = _perm[_perm[X + 1] + Y + 1];
        return _lerp(
            _lerp(_dot(_grad3[aa & 11], xf,   yf  ), _dot(_grad3[ba & 11], xf-1, yf  ), u),
            _lerp(_dot(_grad3[ab & 11], xf,   yf-1), _dot(_grad3[bb & 11], xf-1, yf-1), u),
            v
        );
    }

    /* 2-octave FBM for slightly richer curves */
    function _fbm(x, y) {
        return _noise2(x, y) * 0.65 + _noise2(x * 2.0, y * 2.0) * 0.35;
    }

    /* ── Public init ──────────────────────────────────────────────────── */
    function init(canvas, opts) {
        if (!canvas) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        opts = opts || {};
        var N          = opts.particles   || 600;
        var OPACITY    = opts.opacity     !== undefined ? opts.opacity    : 1.0;
        var HUE        = opts.hue         !== undefined ? opts.hue        : 220;
        var SPD        = opts.speed       !== undefined ? opts.speed       : 1.0;
        var TRAIL      = opts.trailAlpha  !== undefined ? opts.trailAlpha  : 0.10;
        var FS         = opts.fieldScale  !== undefined ? opts.fieldScale  : 0.0028;
        var FF         = opts.fieldForce  !== undefined ? opts.fieldForce  : 0.10;
        var MOUSE_ON   = opts.mouse       !== undefined ? opts.mouse       : true;

        var CELL       = 20;              /* flow field grid cell size (px) */
        var DAMPING    = 0.96;
        var MAX_SPEED  = 2.5 * SPD;
        var TIME_RATE  = 0.00018 * SPD;
        var MOUSE_R    = 200;
        var MOUSE_F    = 0.7;


        var ctx = canvas.getContext('2d');
        var W = 0, H = 0, cols = 0, rows = 0;
        var field = null;  /* pre-computed angle grid */
        var time  = Math.random() * 100;
        var mx = -9999, my = -9999;
        var introAlpha = 0;   /* ramps 0→1 over ~2s so particles fade in gently */
        var raf = 0;

        /* Typed arrays for particles */
        var px = new Float32Array(N);
        var py = new Float32Array(N);
        var vx = new Float32Array(N);
        var vy = new Float32Array(N);
        /* Individual hue offset per particle for gentle colour variety */
        var ph = new Float32Array(N);

        function scatter() {
            for (var i = 0; i < N; i++) {
                px[i] = Math.random() * W;
                py[i] = Math.random() * H;
                vx[i] = (Math.random() - 0.5) * 0.8;
                vy[i] = (Math.random() - 0.5) * 0.8;
                ph[i] = (Math.random() - 0.5) * 40;  /* ±20° hue variation */
            }
        }

        function resize() {
            W = canvas.offsetWidth  || window.innerWidth;
            H = canvas.offsetHeight || window.innerHeight;
            canvas.width  = W;
            canvas.height = H;
            cols  = Math.ceil(W / CELL) + 2;
            rows  = Math.ceil(H / CELL) + 2;
            field = new Float32Array(cols * rows);
            scatter();
        }

        function computeField() {
            for (var r = 0; r < rows; r++) {
                for (var c = 0; c < cols; c++) {
                    var n = _fbm(c * FS * CELL + time, r * FS * CELL + time * 0.4);
                    field[r * cols + c] = n * Math.PI * 3.5;
                }
            }
        }

        function tick() {
            time += TIME_RATE;
            computeField();

            /* Ramp opacity on first load so particles don't all burst at once */
            if (introAlpha < 1) introAlpha = Math.min(1, introAlpha + 0.008);

            /* Short fade trail — high alpha so curls stay crisp, not gray-smeared */
            ctx.fillStyle = 'rgba(237,237,238,0.28)';
            ctx.fillRect(0, 0, W, H);

            for (var i = 0; i < N; i++) {
                /* Flow field steering */
                var gc  = Math.min(cols - 1, Math.max(0, (px[i] / CELL) | 0));
                var gr  = Math.min(rows - 1, Math.max(0, (py[i] / CELL) | 0));
                var ang = field[gr * cols + gc];
                vx[i] += Math.cos(ang) * FF;
                vy[i] += Math.sin(ang) * FF;

                /* Mouse gravity */
                if (MOUSE_ON && mx > -999) {
                    var dx = mx - px[i], dy = my - py[i];
                    var d2 = dx*dx + dy*dy;
                    if (d2 < MOUSE_R * MOUSE_R && d2 > 0.01) {
                        var d = Math.sqrt(d2);
                        var pull = MOUSE_F * (1 - d / MOUSE_R);
                        vx[i] += (dx / d) * pull;
                        vy[i] += (dy / d) * pull;
                    }
                }

                /* Speed cap + damping */
                var spd = Math.sqrt(vx[i]*vx[i] + vy[i]*vy[i]);
                if (spd > MAX_SPEED) { var inv = MAX_SPEED/spd; vx[i]*=inv; vy[i]*=inv; }
                vx[i] *= DAMPING; vy[i] *= DAMPING;

                px[i] += vx[i]; py[i] += vy[i];

                /* Wrap */
                if (px[i] < -4)    px[i] += W + 4;
                else if (px[i] > W + 4) px[i] -= W + 4;
                if (py[i] < -4)    py[i] += H + 4;
                else if (py[i] > H + 4) py[i] -= H + 4;

                /* Speed-based alpha and size */
                var t = Math.min(1, spd / MAX_SPEED);
                var alpha = OPACITY * introAlpha * (0.3 + t * 0.55);
                var radius = 1.2 + t * 0.9;
                var hue = HUE + ph[i] + t * 30;   /* slightly warmer when fast */

                ctx.beginPath();
                ctx.arc(px[i], py[i], radius, 0, 6.2832);
                ctx.fillStyle = 'hsla(' + (hue|0) + ',68%,52%,' + alpha.toFixed(3) + ')';
                ctx.fill();
            }

            raf = requestAnimationFrame(tick);
        }

        /* Events */
        window.addEventListener('pointermove', function (e) {
            var rect = canvas.getBoundingClientRect();
            mx = e.clientX - rect.left;
            my = e.clientY - rect.top;
        }, { passive: true });

        window.addEventListener('pointerleave', function () {
            mx = -9999; my = -9999;
        }, { passive: true });

        window.addEventListener('resize', function () { resize(); }, { passive: true });

        resize();
        raf = requestAnimationFrame(tick);

        window.addEventListener('beforeunload', function () { cancelAnimationFrame(raf); });

        return { stop: function () { cancelAnimationFrame(raf); } };
    }

    return { init: init };
})();

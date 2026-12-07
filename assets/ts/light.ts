// La lumière : un fond liquide (WebGL) aux couleurs du thème, puis de la pochette en cours. Il suit le vrai son (sound.js).
// La luminosité est plafonnée dans le shader : le texte garde un contraste AA quelle que soit la pochette.
// Thème Rose : la pochette choisit les couleurs. Autres thèmes : elle ne fait que nuancer celles du thème.
// Expose window.MusicSwipeLight = { cover(url), peek(url), theme(), rest(page, url), pulse(x, y), lean(x), mood(name) }.
(() => {
    const html = document.documentElement;
    if (html.classList.contains('is-framed') && window.parent.MusicSwipeLight) {
        window.MusicSwipeLight = window.parent.MusicSwipeLight; // une seule lumière, celle de la page du lecteur
        window.MusicSwipeLight.adopt(html);
        return;
    }
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const phone = window.matchMedia('(max-width: 767px)').matches;
    const NAMES = ['--light-1', '--light-2', '--light-3', '--light-4'];
    const MOODS = { calm: [0.6, 0.07], normal: [0.85, 0.082], vivid: [1.15, 0.14] }; // quantité de lumière, plafond
    const adopted = [];

    // --- Couleurs ----------------------------------------------------------------
    const probe = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
    const rgb = (css) => {
        probe.canvas.width = 1;
        probe.canvas.height = 1;
        probe.fillStyle = css;
        probe.fillRect(0, 0, 1, 1);
        return [...probe.getImageData(0, 0, 1, 1).data].slice(0, 3).map((v) => v / 255);
    };
    const token = (name) => rgb(getComputedStyle(html).getPropertyValue(name).trim() || 'black');
    const linear = (v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4);
    const luminance = ([r, g, b]) => 0.2126 * linear(r) + 0.7152 * linear(g) + 0.0722 * linear(b);
    const contrast = (a, b) => (Math.max(luminance(a), luminance(b)) + 0.05) / (Math.min(luminance(a), luminance(b)) + 0.05);
    const toHsl = ([r, g, b]: number[]) => {
        const max = Math.max(r, g, b);
        const min = Math.min(r, g, b);
        const l = (max + min) / 2;
        const d = max - min;
        if (d === 0) {
            return [0, 0, l];
        }
        const s = d / (1 - Math.abs(2 * l - 1));
        const h = max === r ? ((g - b) / d + 6) % 6 : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
        return [h / 6, s, l];
    };
    const toRgb = ([h, s, l]: number[]) => {
        const k = (n) => (n + h * 12) % 12;
        const a = s * Math.min(l, 1 - l);
        const f = (n) => l - a * Math.max(-1, Math.min(k(n) - 3, Math.min(9 - k(n), 1)));
        return [f(0), f(8), f(4)];
    };
    const css = (c) => `rgb(${c.map((v) => Math.round(Math.max(0, Math.min(1, v)) * 255)).join(' ')})`;

    // Quatre couleurs d'une pochette : les plus présentes et les plus vives, sans doublon de teinte
    const paletteOf = (image) => {
        const size = 28;
        probe.canvas.width = size;
        probe.canvas.height = size;
        probe.drawImage(image, 0, 0, size, size);
        const { data } = probe.getImageData(0, 0, size, size);
        const bins = new Map();
        for (let i = 0; i < data.length; i += 4) {
            const color = [data[i] / 255, data[i + 1] / 255, data[i + 2] / 255];
            const [h, s, l] = toHsl(color);
            const key = s < 0.12 ? 'g' + Math.round(l * 3) : Math.round(h * 18) + '-' + Math.round(l * 3);
            const bin = bins.get(key) ?? { n: 0, sum: [0, 0, 0], weight: 0 };
            bin.n += 1;
            bin.sum = bin.sum.map((v, c) => v + color[c]);
            bin.weight += 0.25 + s * (1 - Math.abs(l - 0.5));
            bins.set(key, bin);
        }
        const ranked = [...bins.values()].map((bin) => ({ hsl: toHsl(bin.sum.map((v) => v / bin.n)), weight: bin.weight })).sort((a, b) => b.weight - a.weight);
        const kept = [];
        ranked.forEach((item) => {
            const far = kept.every((other) => {
                const turn = Math.abs(other.hsl[0] - item.hsl[0]);
                return Math.min(turn, 1 - turn) > 0.055 || Math.abs(other.hsl[2] - item.hsl[2]) > 0.24;
            });
            if (far && kept.length < 4) {
                kept.push(item);
            }
        });
        while (kept.length < 4) { // pochette unie : on décline la même couleur
            const [h, s, l] = (kept[0] ?? { hsl: [0, 0, 0.5] }).hsl;
            const i = kept.length;
            kept.push({ hsl: [(h + 0.035 * i) % 1, s, Math.min(0.85, Math.max(0.15, l + (i % 2 ? 0.24 : -0.16)))] });
        }
        const seen = kept.filter(({ weight }) => weight > kept[0].weight * 0.12);
        const strongest = seen.reduce((best, item) => (item.hsl[1] > best.hsl[1] ? item : best), kept[0]);
        const strength = strongest.hsl[1];
        const lit = kept.map(({ hsl: [h, s, l] }, i) => {
            const gray = s < 0.14; // un gris prend un peu de la teinte la plus franche : la lumière ne ternit pas
            const vivid = gray ? Math.min(0.5, strength) : Math.min(1, Math.max(0.5, s * 1.5 + 0.16));
            return [gray ? strongest.hsl[0] : h, vivid, [0.5, 0.58, 0.36, 0.76][i] * 0.65 + l * 0.35];
        });
        if (locked()) { // la pochette nuance le thème (clair, foncé, franc, doux) sans quitter ses teintes
            return Object.assign(lit.map(([h, s, l], i) => {
                const [own, vivid, light] = toHsl(themed[i]);
                const turn = ((h - own + 1.5) % 1) - 0.5;
                return toRgb([(own + Math.max(-0.022, Math.min(0.022, turn * 0.12)) + 1) % 1, vivid * 0.8 + s * vivid * 0.2, light * 0.7 + l * 0.3]);
            }), { plain: true });
        }
        const own = Math.min(1, Math.max(0.15, (strength - 0.1) / 0.2)); // pochette noir et blanc : la couleur du thème reste
        return Object.assign(lit.map((color, i) => toRgb(color).map((v, c) => v * own + themed[i][c] * (1 - own))), { plain: own < 0.6 });
    };

    const locked = () => !['', 'rose'].includes(html.dataset.theme ?? '');
    let background = token('--bg-main');
    let themed = NAMES.map(token); // avant que paint() ne les remplace
    let target = themed;
    let shown = target.map((c) => [...c]);
    let last = null;

    // Couleur d'accent lisible tirée de la pochette (contraste ≥ 7:1 sur le fond)
    const accents = (colors) => {
        const [h, s] = colors.map(toHsl).sort((a, b) => b[1] - a[1])[0];
        const pick = (from, saturation) => {
            let l = from;
            let c = toRgb([h, saturation, l]);
            while (l < 0.95 && contrast(c, background) < 7) {
                l += 0.02;
                c = toRgb([h, saturation, l]);
            }
            return c;
        };
        return [pick(0.66, Math.min(1, s * 0.95)), pick(0.86, Math.min(1, s * 0.85))];
    };
    const paint = (root) => {
        if (!last) {
            ['--primary', '--accent', ...NAMES].forEach((name) => root.style.removeProperty(name));
            return;
        }
        ['--primary', '--accent'].forEach((name, i) => {
            if (last.plain) {
                root.style.removeProperty(name); // pas de couleur franche : celles du thème
            } else {
                root.style.setProperty(name, css(accents(last)[i]));
            }
        });
        NAMES.forEach((name, i) => root.style.setProperty(name, css(last[i])));
    };
    const base = () => last ?? themed;
    const apply = (colors) => {
        last = colors;
        [html, ...adopted.filter((root) => root.isConnected)].forEach(paint);
        target = base();
        wake();
        document.dispatchEvent(new CustomEvent('light:change'));
    };

    const read = (key) => {
        try {
            return JSON.parse(sessionStorage.getItem(key));
        } catch {
            return null;
        }
    };
    const write = (key, value) => {
        try {
            sessionStorage.setItem(key, JSON.stringify(value));
        } catch { /* la couleur ne suit pas d'une page à l'autre */ }
    };
    const cache = new Map();
    const palette = (url, done) => {
        const small = url.replace(/\/\d+x\d+-/, '/120x120-');
        if (cache.has(small)) {
            done(cache.get(small));
            return;
        }
        const image = new Image();
        image.crossOrigin = 'anonymous';
        image.onload = () => {
            try {
                cache.set(small, paletteOf(image));
            } catch {
                return; // image protégée : la lumière du thème reste
            }
            done(cache.get(small));
        };
        image.src = small;
    };
    let asked = '';
    let peeked = '';
    const cover = (url) => {
        if (!url || url === asked) {
            return;
        }
        asked = url;
        peeked = '';
        palette(url, (colors) => {
            if (asked === url) {
                apply(colors);
            }
        });
    };
    // Aperçu : la lumière change, pas les couleurs du texte ni des boutons
    const peek = (url) => {
        peeked = url ?? '';
        if (!url) {
            target = base();
            wake();
            return;
        }
        palette(url, (colors) => {
            if (peeked === url) {
                target = colors;
                wake();
            }
        });
    };
    const theme = () => {
        asked = '';
        apply(null);
    };
    // Lumière propre à une page : sa bannière, sinon le thème. Avec url : seulement si cette pochette éclaire encore.
    const rest = (page, url?) => {
        if (url && url !== asked) {
            return;
        }
        const banner = page.querySelector('[data-light-cover]');
        const own = banner && (banner.dataset.lightCover || banner.querySelector('img')?.src);
        if (own) {
            cover(own);
        } else {
            theme();
        }
    };
    // Thème changé pendant que la musique joue : tout est relu, puis la pochette en cours est reprise
    const retheme = (name) => {
        const url = asked;
        html.dataset.theme = name;
        ['--primary', '--accent', ...NAMES].forEach((property) => html.style.removeProperty(property));
        background = token('--bg-main');
        themed = NAMES.map(token);
        cache.clear();
        theme();
        cover(url);
    };
    window.addEventListener('pagehide', () => write('ms-light', shown.map((c) => c.map((v) => Math.round(v * 1000) / 1000))));

    // --- Dessin ------------------------------------------------------------------
    const canvas = document.createElement('canvas');
    canvas.className = 'light';
    canvas.setAttribute('aria-hidden', 'true');
    const gl = canvas.getContext('webgl', { alpha: false, antialias: false, depth: false, powerPreference: 'low-power' });
    const pulses = [];
    let mood = [...MOODS[html.dataset.light] ?? MOODS.normal];
    let moodTarget = MOODS[html.dataset.light] ?? MOODS.normal;
    let pointer = [0.5, 0.35];
    let pointerTarget = [0.5, 0.35];
    let lean = 0;
    let leanTarget = 0;
    let wake = () => {};

    const setup = () => {
        const VERTEX = 'attribute vec2 p;void main(){gl_Position=vec4(p,0.,1.);}';
        const FRAGMENT = `
precision highp float;
uniform vec2 uRes; uniform float uT, uAmt, uCap, uLean; uniform vec3 uC0, uC1, uC2, uC3, uBg, uSnd; uniform vec2 uPtr;
uniform vec4 uP0, uP1, uP2;
vec2 hash(vec2 p){p=vec2(dot(p,vec2(127.1,311.7)),dot(p,vec2(269.5,183.3)));return -1.+2.*fract(sin(p)*43758.5453123);}
float noise(vec2 p){const float K1=.366025404,K2=.211324865;vec2 i=floor(p+(p.x+p.y)*K1);vec2 a=p-i+(i.x+i.y)*K2;
 float m=step(a.y,a.x);vec2 o=vec2(m,1.-m);vec2 b=a-o+K2;vec2 c=a-1.+2.*K2;vec3 h=max(.5-vec3(dot(a,a),dot(b,b),dot(c,c)),0.);
 vec3 n=h*h*h*h*vec3(dot(a,hash(i)),dot(b,hash(i+o)),dot(c,hash(i+1.)));return dot(n,vec3(70.));}
float fbm(vec2 p){float s=0.,a=.55;for(int i=0;i<3;i++){s+=a*noise(p);p=mat2(1.6,1.2,-1.2,1.6)*p;a*=.48;}return s;}
vec3 lin(vec3 c){return pow(c,vec3(2.2));}
float wave(vec4 P,vec2 p,out vec2 dir){vec2 d=p-P.xy;float l=length(d);dir=d/max(l,.001);float k=(l-P.z*1.5)*6.;return exp(-k*k)*P.w*exp(-P.z*1.6);}
void main(){
 vec2 uv=gl_FragCoord.xy/uRes;float asp=uRes.x/uRes.y;vec2 p=(uv-.5)*vec2(asp,1.);
 vec2 d;float ring=0.;vec2 push=vec2(0.);
 float w=wave(uP0,p,d);ring+=w;push+=d*w; w=wave(uP1,p,d);ring+=w;push+=d*w; w=wave(uP2,p,d);ring+=w;push+=d*w;
 vec2 m=(uPtr-.5)*vec2(asp,1.);
 p-=push*.22; p+=(m-p)*.10*exp(-dot(p-m,p-m)*3.);
 p.x-=uLean*.18*(1.-uv.y*.5);
 float bass=uSnd.x,mid=uSnd.y,high=uSnd.z;float t=uT;
 vec2 s=p*(.62-bass*.06);
 vec2 q=vec2(fbm(s+vec2(0.,t*.045)),fbm(s+vec2(5.2,1.3)-vec2(t*.035,0.)));
 vec2 r=vec2(fbm(s+1.25*q+vec2(1.7,9.2)+t*.05),fbm(s+1.25*q+vec2(8.3,2.8)-t*.04));
 float f=fbm(s+1.45*r);
 vec3 col=mix(lin(uC2),lin(uC0),smoothstep(-.35,.55,q.x+f*.5));
 col=mix(col,lin(uC1),smoothstep(.05,.75,r.x+mid*.25));
 col=mix(col,lin(uC3),smoothstep(.28,.85,f+r.y*.55)*.75);
 float silk=.5+.5*sin((f*1.25+q.y*.9+r.x*.55)*6.2831+t*.22);
 silk=pow(silk,1.7);
 col*=.4+.85*silk+high*.35*silk;
 float depth=smoothstep(-.62,.5,f*.9+r.x*.55+(uv.y-.45)*.75);
 float edge=smoothstep(1.35,.15,length(p-vec2(0.,.12)));
 float amt=uAmt*(depth*.85+.12)*mix(.5,1.,edge)*(1.+bass*.75);
 col=col*amt+ring*(lin(uC1)*.9+lin(uC3)*.6);
 float lum=dot(col,vec3(.2126,.7152,.0722));
 float cap=uCap*(1.+bass*.12);
 col*=cap*(1.-exp(-lum/cap))/max(lum,.0001);
 col+=lin(uBg)*(1.-.35*smoothstep(0.,cap,lum));
 col=pow(max(col,0.),vec3(1./2.2));
 float g=fract(sin(dot(gl_FragCoord.xy+fract(t)*61.,vec2(12.9898,78.233)))*43758.5453);
 gl_FragColor=vec4(col+(g-.5)*.022,1.);
}`;
        const compile = (type, source) => {
            const shader = gl.createShader(type);
            gl.shaderSource(shader, source);
            gl.compileShader(shader);
            if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS) && !gl.isContextLost()) {
                throw new Error(gl.getShaderInfoLog(shader));
            }
            return shader;
        };
        const program = gl.createProgram();
        gl.attachShader(program, compile(gl.VERTEX_SHADER, VERTEX));
        gl.attachShader(program, compile(gl.FRAGMENT_SHADER, FRAGMENT));
        gl.linkProgram(program);
        gl.useProgram(program);
        gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
        const at = gl.getAttribLocation(program, 'p');
        gl.enableVertexAttribArray(at);
        gl.vertexAttribPointer(at, 2, gl.FLOAT, false, 0, 0);
        const u: Record<string, WebGLUniformLocation> = {};
        ['uRes', 'uT', 'uAmt', 'uCap', 'uLean', 'uC0', 'uC1', 'uC2', 'uC3', 'uBg', 'uSnd', 'uPtr', 'uP0', 'uP1', 'uP2'].forEach((name) => {
            u[name] = gl.getUniformLocation(program, name);
        });

        const resize = () => {
            const scale = Math.min(1, (phone ? 360 : 760) / Math.max(1, window.innerWidth));
            canvas.width = Math.max(2, Math.round(window.innerWidth * scale));
            canvas.height = Math.max(2, Math.round(window.innerHeight * scale));
            gl.viewport(0, 0, canvas.width, canvas.height);
        };
        resize();
        window.addEventListener('resize', () => { resize(); wake(); });

        let clock = 20 + Math.random() * 60;
        let before = 0;
        let running = false;
        const draw = (now) => {
            const delta = Math.min(0.05, (now - before) / 1000);
            before = now;
            const sound = window.MusicSwipeSound?.level() ?? [0, 0, 0];
            clock += delta * (1 + sound[0] * 1.6 + sound[1]);
            const ease = reduced ? 1 : 1 - Math.exp(-delta * 2.4);
            shown = shown.map((c, i) => c.map((v, k) => v + (target[i][k] - v) * ease));
            mood = mood.map((v, i) => v + (moodTarget[i] - v) * ease);
            pointer = pointer.map((v, i) => v + (pointerTarget[i] - v) * ease);
            lean += (leanTarget - lean) * (reduced ? 1 : 1 - Math.exp(-delta * 9));
            pulses.forEach((pulse) => { pulse[2] += delta; });
            while (pulses.length && pulses[0][2] > 2.4) {
                pulses.shift();
            }
            gl.uniform2f(u.uRes, canvas.width, canvas.height);
            gl.uniform1f(u.uT, clock);
            gl.uniform1f(u.uAmt, mood[0]);
            gl.uniform1f(u.uCap, mood[1]);
            gl.uniform1f(u.uLean, lean);
            shown.forEach((c, i) => gl.uniform3fv(u['uC' + i], c));
            gl.uniform3fv(u.uBg, background);
            gl.uniform3fv(u.uSnd, sound);
            gl.uniform2fv(u.uPtr, pointer);
            [0, 1, 2].forEach((i) => gl.uniform4fv(u['uP' + i], pulses[i] ?? [0, 0, 9, 0]));
            gl.drawArrays(gl.TRIANGLES, 0, 3);
        };
        const loop = (now) => {
            if (!running) {
                return;
            }
            if (now - before > 22) { // environ 40 images par seconde : fluide, sans chauffer
                draw(now);
            }
            requestAnimationFrame(loop);
        };
        wake = () => {
            if (reduced) {
                requestAnimationFrame((now) => draw(now)); // image fixe, mise à jour seulement si la couleur change
            } else if (!running && !document.hidden) {
                running = true;
                before = performance.now();
                requestAnimationFrame(loop);
            }
        };
        document.addEventListener('visibilitychange', () => {
            running = false;
            if (!document.hidden) {
                wake();
            }
        });
        canvas.addEventListener('webglcontextlost', () => {
            running = false;
            canvas.classList.remove('is-on');
            html.classList.remove('has-light');
        });
        draw(performance.now());
        html.classList.add('has-light');
        requestAnimationFrame(() => canvas.classList.add('is-on'));
        wake();
    };

    window.addEventListener('pointermove', (event) => {
        pointerTarget = [event.clientX / window.innerWidth, 1 - event.clientY / window.innerHeight];
    }, { passive: true });

    window.MusicSwipeLight = {
        cover,
        peek,
        theme,
        rest,
        adopt: (root) => { // page du cadre : mêmes couleurs, et sa propre intensité
            adopted.push(root);
            if (root.dataset.theme !== html.dataset.theme) {
                retheme(root.dataset.theme);
            }
            paint(root);
            if (window.MusicSwipeHost && !window.MusicSwipeHost.active()) {
                rest(root); // plus de musique : la page s'éclaire elle-même
            }
            moodTarget = MOODS[root.dataset.light] ?? MOODS.normal;
        },
        colors: () => shown.map((c) => [...c]),
        lean: (x) => { leanTarget = reduced ? 0 : Math.max(-1, Math.min(1, x)); },
        mood: (name) => { moodTarget = MOODS[name] ?? MOODS.normal; wake(); },
        // Onde de lumière depuis un point de l'écran
        pulse: (x = window.innerWidth / 2, y = window.innerHeight / 2, strength = 1) => {
            if (!reduced) {
                pulses.push([(x / window.innerWidth - 0.5) * (window.innerWidth / window.innerHeight), 0.5 - y / window.innerHeight, 0, strength]);
                pulses.splice(0, Math.max(0, pulses.length - 3));
            }
        },
    };

    // D'une page à l'autre, la lumière part de là où elle en était
    const saved = read('ms-light');
    if (Array.isArray(saved) && saved.length === 4 && !reduced) {
        shown = saved;
    }

    document.addEventListener('music:back', () => { moodTarget = MOODS[html.dataset.light] ?? MOODS.normal; });

    const start = () => {
        document.body.prepend(canvas);
        try {
            if (gl) {
                setup();
            }
        } catch (error) {
            console.warn('Lumière indisponible', error);
        }
        if (document.querySelector('[data-light-cover]')) {
            rest(document);
        }
    };
    if (document.body) {
        start();
    } else {
        document.addEventListener('DOMContentLoaded', start);
    }
})();

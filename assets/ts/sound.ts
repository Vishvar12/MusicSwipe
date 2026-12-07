// Le son : lit l'extrait en cours pour en tirer sa vraie forme d'onde et ses basses, médiums et aigus.
// La lecture elle-même n'est pas touchée : si l'analyse échoue, le morceau joue quand même et la lumière suit un battement simple.
// Expose window.MusicSwipeSound = { level(), peaks(audio), follow(audio) } ; dessine les <canvas data-wave>.
(() => {
    if (document.documentElement.classList.contains('is-framed') && window.parent.MusicSwipeSound) {
        const host = window.parent.MusicSwipeSound;
        window.MusicSwipeSound = host;
        document.addEventListener('play', (event) => host.follow(event.target as HTMLMediaElement), true);
        host.draw(document);
        return;
    }
    const RATE = 22050;
    const FPS = 30;
    const BARS = 96;
    const saver = navigator.connection?.saveData === true;
    const results = new Map(); // par adresse : promesse, puis analyse
    let active = null;
    let smooth = [0, 0, 0];

    const analyse = async (source) => {
        const response = await fetch(source, { credentials: 'same-origin' });
        if (!response.ok) {
            throw new Error('extrait');
        }
        const Context = window.OfflineAudioContext ?? window.webkitOfflineAudioContext;
        const buffer = await new Context(1, 1, RATE).decodeAudioData(await response.arrayBuffer());
        const data = buffer.getChannelData(0);
        const length = Math.min(data.length, RATE * 30);

        const step = Math.floor(length / BARS);
        const peaks = new Float32Array(BARS);
        for (let i = 0; i < BARS; i += 1) {
            let sum = 0;
            for (let j = i * step; j < (i + 1) * step; j += 4) {
                sum += data[j] * data[j];
            }
            peaks[i] = Math.sqrt(sum / (step / 4));
        }
        const loudest = Math.max(0.0001, ...peaks);

        // Trois bandes par filtres simples, une mesure par image
        const hop = Math.floor(RATE / FPS);
        const count = Math.floor(length / hop);
        const bands = [new Float32Array(count), new Float32Array(count), new Float32Array(count)];
        let low = 0;
        let body = 0;
        for (let i = 0; i < count; i += 1) {
            const sums = [0, 0, 0];
            for (let j = i * hop; j < (i + 1) * hop; j += 1) {
                low += 0.035 * (data[j] - low);      // sous 120 Hz environ
                body += 0.42 * (data[j] - body);     // sous 2 kHz environ
                sums[0] += low * low;
                sums[1] += (body - low) * (body - low);
                sums[2] += (data[j] - body) * (data[j] - body);
            }
            sums.forEach((sum, band) => { bands[band][i] = Math.sqrt(sum / hop); });
        }
        bands.forEach((band) => {
            const top = [...band].sort((a, b) => a - b)[Math.floor(count * 0.96)] || 1;
            band.forEach((value, i) => { band[i] = Math.min(1.15, (value / top) ** 1.5); });
        });
        return { peaks: peaks.map((value) => Math.max(0.06, value / loudest)), bands, born: performance.now() };
    };

    const ask = (source) => {
        if (!source || saver || results.has(source)) {
            return;
        }
        const url = new URL(source, location.href);
        if (url.origin !== location.origin && !url.hostname.endsWith('.dzcdn.net')) {
            return; // extraits de test : pas d'analyse
        }
        results.set(source, null);
        analyse(source).then((result) => {
            results.set(source, result);
            if (results.size > 24) {
                results.delete(results.keys().next().value);
            }
        }).catch(() => { /* pas d'analyse pour ce titre */ });
    };

    const follow = (audio) => {
        if (!audio?.getAttribute) {
            return;
        }
        active = audio;
        ask(audio.getAttribute('src'));
    };
    document.addEventListener('play', (event) => follow(event.target), true);

    const alive = () => active !== null && !active.paused && !active.ended && active.isConnected;
    const level = () => {
        let now = [0, 0, 0];
        if (alive()) {
            const result = results.get(active.getAttribute('src'));
            const time = active.currentTime;
            if (result) {
                const at = Math.min(result.bands[0].length - 1, Math.floor(time * FPS));
                now = result.bands.map((band) => band[at] ?? 0);
            } else {
                const beat = Math.exp(-((time * 1.9) % 1) * 4);
                now = [beat * 0.5, 0.25, 0.15];
            }
            now = now.map((value) => value * Math.min(1, active.volume * 1.4));
        }
        smooth = smooth.map((value, i) => value + (now[i] - value) * (now[i] > value ? 0.55 : 0.14));
        return smooth;
    };

    // --- Forme d'onde ----------------------------------------------------------------
    const drawn = new Set<{ canvas: HTMLCanvasElement; home: Document }>();
    const render = () => {
        drawn.forEach((item) => {
            const { canvas, home } = item;
            if (!canvas.isConnected || !home.defaultView) {
                drawn.delete(item);
                return;
            }
            const width = canvas.clientWidth;
            const height = canvas.clientHeight;
            if (width === 0) {
                return;
            }
            const ratio = Math.min(2, window.devicePixelRatio || 1);
            if (canvas.width !== Math.round(width * ratio) || canvas.height !== Math.round(height * ratio)) {
                canvas.width = Math.round(width * ratio);
                canvas.height = Math.round(height * ratio);
            }
            const mine = active !== null && active.ownerDocument === home && active.closest('[data-music], [data-swipe]') === canvas.closest('[data-music], [data-swipe]');
            const source = mine ? active.getAttribute('src') : null;
            const result = source ? results.get(source) : null;
            const progress = mine && source ? Math.min(1, (active.currentTime || 0) / Math.min(30, active.duration || 30)) : 0;
            const count = Math.min(BARS, Math.max(16, Math.floor(width / 5)));
            const style = getComputedStyle(canvas);
            const context = canvas.getContext('2d');
            context.setTransform(ratio, 0, 0, ratio, 0, 0);
            context.clearRect(0, 0, width, height);
            const gap = width / count;
            const thick = Math.max(1.5, gap * 0.56);
            const grown = result ? Math.min(1, (performance.now() - result.born) / 700) : 0;
            const beat = mine && alive() ? smooth[0] : 0;
            for (let i = 0; i < count; i += 1) {
                const at = Math.floor((i / count) * BARS);
                const rise = Math.max(0, Math.min(1, grown * 2 - i / count));
                const near = Math.exp(-((((i / count) - progress) * 14) ** 2));
                const peak = result ? result.peaks[at] * (1 - (1 - rise) ** 3) : 0;
                const size = Math.max(thick, Math.min(1, peak * (1 + near * beat * 0.5)) * height);
                context.globalAlpha = i / count <= progress && progress > 0 ? 1 : 0.34;
                context.fillStyle = style.color;
                context.beginPath();
                context.roundRect(i * gap + (gap - thick) / 2, (height - size) / 2, thick, size, thick / 2);
                context.fill();
            }
        });
    };
    let timer = null;
    const tick = () => {
        render();
        if (alive()) {
            timer = requestAnimationFrame(tick);
        } else {
            timer = null;
        }
    };
    const start = () => {
        if (timer === null) {
            timer = requestAnimationFrame(tick);
        }
    };
    const draw = (home) => {
        home.querySelectorAll('canvas[data-wave]').forEach((canvas) => drawn.add({ canvas, home }));
        ['play', 'pause', 'seeked', 'loadeddata', 'emptied'].forEach((name) => home.addEventListener(name, start, true));
        home.defaultView.addEventListener('resize', start);
        document.addEventListener('light:change', start);
        start();
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => draw(document));
    } else {
        draw(document);
    }

    window.MusicSwipeSound = { level, follow, draw, playing: alive };
})();

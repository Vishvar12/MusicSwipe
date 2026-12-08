// Effets du site : titres égaliseurs, cartes qui s'inclinent, étincelles, compteurs, bandes défilantes, pochette qui suit d'une page à l'autre.
// Expose window.MusicSwipeFx = { title(element, texte), burst(x, y), tilt }. Rien ne bouge si le système demande moins d'animations.
(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hovers = window.matchMedia('(hover: hover)').matches;
    const sound = () => window.MusicSwipeSound;
    const light = () => window.MusicSwipeLight;

    // --- Titres égaliseurs -----------------------------------------------------------
    // Chaque lettre a sa largeur (axe « wdth » de la police) ; la somme remplit toujours la ligne.
    const WIDTHS = [50, 100, 150];
    const ruler = document.createElement('div');
    ruler.className = 'eq eq--ruler';
    ruler.setAttribute('aria-hidden', 'true');
    const sizes = new Map(); // lettre → largeurs à 100 px pour 50, 100 et 150
    const measure = (letters: string) => {
        const missing = [...new Set(letters)].filter((letter) => !sizes.has(letter));
        if (missing.length === 0) {
            return;
        }
        const cells = missing.map((letter) => WIDTHS.map((width) => {
            const cell = document.createElement('span');
            cell.className = 'eq__letter';
            cell.textContent = letter === ' ' ? ' ' : letter;
            cell.style.setProperty('--w', String(width));
            ruler.append(cell);
            return cell;
        }));
        document.body.append(ruler);
        missing.forEach((letter, i) => sizes.set(letter, cells[i].map((cell) => cell.getBoundingClientRect().width / 100)));
        ruler.replaceChildren();
        ruler.remove();
    };
    const widthOf = (letter, w) => {
        const [a, b, c] = sizes.get(letter);
        return w <= 100 ? a + (b - a) * ((w - 50) / 50) : b + (c - b) * ((w - 100) / 50);
    };
    const lineWidth = (text, w) => [...text].reduce((sum, letter) => sum + widthOf(letter, w), 0);

    // Toutes les façons de couper les mots en une à quatre lignes
    const splits = (words, most) => {
        const found = [];
        const walk = (from, lines) => {
            if (from === words.length) {
                found.push(lines);
                return;
            }
            if (lines.length === most) {
                return;
            }
            for (let to = from + 1; to <= words.length; to += 1) {
                walk(to, [...lines, words.slice(from, to).join(' ')]);
            }
        };
        walk(0, []);
        return found;
    };
    const titles = new Map();

    const layout = (element) => {
        const title = titles.get(element);
        element.classList.add('is-ready');
        const style = getComputedStyle(element);
        const width = element.clientWidth - parseFloat(style.paddingLeft) - parseFloat(style.paddingRight);
        if (width <= 0) {
            return;
        }
        const tallest = parseFloat(style.maxHeight) || Infinity;
        const leading = 0.92;
        measure(title.text + ' ');
        const choices = title.lines ? [title.lines] : splits(title.text.split(/\s+/).slice(0, 24), title.text.length > 26 ? 4 : 3);
        let best = null;
        choices.forEach((lines) => {
            const size = Math.min(tallest / (lines.length * leading), ...lines.map((line) => width / lineWidth(line, 54)));
            const area = lines.reduce((sum, line) => sum + Math.min(width, size * lineWidth(line, 140)) * size, 0);
            if (!best || area > best.area) {
                best = { lines, size, area };
            }
        });
        const size = Math.floor(best.size * 100) / 100;
        element.style.setProperty('font-size', size + 'px');
        const visual = document.createElement('span');
        visual.setAttribute('aria-hidden', 'true');
        title.rows = best.lines.map((line) => {
            const row = document.createElement('span');
            row.className = 'eq__line';
            const letters = [...line].map((letter) => {
                const span = document.createElement('span');
                span.className = 'eq__letter';
                span.textContent = letter === ' ' ? ' ' : letter;
                row.append(span);
                return { letter, span, bump: 0, want: 0, x: 0, w: 0 };
            });
            visual.append(row);
            return { letters, size, room: Math.min(width, size * lineWidth(line, 140)) };
        });
        const spoken = document.createElement('span');
        spoken.className = 'visually-hidden';
        spoken.textContent = title.text;
        element.replaceChildren(spoken, visual);
        title.rows.forEach(solve);
        title.width = width;
    };

    // Trouve le décalage qui fait exactement tenir la ligne
    const solve = (row) => {
        let low = -60;
        let high = 160;
        const clamp = (w) => Math.max(50, Math.min(150, w));
        for (let i = 0; i < 14; i += 1) {
            const middle = (low + high) / 2;
            const total = row.letters.reduce((sum, item) => sum + widthOf(item.letter, clamp(middle + item.bump)), 0) * row.size;
            if (total > row.room) {
                high = middle;
            } else {
                low = middle;
            }
        }
        let x = 0;
        row.letters.forEach((item) => {
            const w = clamp(low + item.bump);
            const wide = widthOf(item.letter, w) * row.size;
            item.x = x + wide / 2;
            x += wide;
            if (Math.abs(w - item.w) > 0.2) {
                item.w = w;
                item.span.style.setProperty('--w', w.toFixed(1));
            }
        });
    };

    const pointer = { x: -9999, y: -9999, live: false };
    let moving = null;
    const step = (now) => {
        let busy = false;
        const level = sound()?.playing() ? sound().level() : null;
        titles.forEach((title, element) => {
            if (!title.rows || !element.isConnected || !title.visible) {
                return;
            }
            const box = element.getBoundingClientRect();
            const near = pointer.live && pointer.x > box.left - 160 && pointer.x < box.right + 160 && pointer.y > box.top - 140 && pointer.y < box.bottom + 140;
            const passing = (now - title.born) / 1300;
            title.rows.forEach((row, r) => {
                let changed = false;
                const lineY = box.top + (r + 0.5) * row.size * 0.92;
                row.letters.forEach((item, i) => {
                    let want = 0;
                    if (near) {
                        const dx = (pointer.x - box.left - item.x) / (row.size * 0.95);
                        const dy = (pointer.y - lineY) / (row.size * 0.8);
                        want = 95 * Math.exp(-(dx * dx + dy * dy));
                    }
                    if (level) {
                        const place = row.letters.length < 2 ? 0 : i / (row.letters.length - 1);
                        const band = place < 0.34 ? level[0] : place < 0.67 ? level[1] : level[2];
                        want += band * 46 * (0.55 + 0.45 * Math.sin(i * 2.4 + r));
                    }
                    if (passing < 1.25) { // à l'arrivée, un signal traverse le titre une fois
                        const at = i / Math.max(1, row.letters.length) - passing * 1.25 + 0.12 + r * 0.08;
                        want += 80 * Math.exp(-at * at * 60);
                    }
                    item.want = want;
                    const next = item.bump + (want - item.bump) * 0.2;
                    if (Math.abs(next - item.bump) > 0.05) {
                        changed = true;
                    }
                    item.bump = next;
                });
                if (changed) {
                    busy = true;
                    solve(row);
                }
            });
            busy = busy || passing < 1.25 || Boolean(level);
        });
        moving = busy ? requestAnimationFrame(step) : null;
    };
    const wake = () => {
        if (!reduced && moving === null && titles.size > 0) {
            moving = requestAnimationFrame(step);
        }
    };

    const seen = new IntersectionObserver((entries) => entries.forEach((entry) => {
        const title = titles.get(entry.target);
        if (title) {
            title.visible = entry.isIntersecting;
            wake();
        }
    }), { rootMargin: '80px' });
    const resized = new ResizeObserver((entries) => entries.forEach(({ target }) => {
        const title = titles.get(target);
        if (title && Math.abs(target.clientWidth - title.box) > 1) {
            title.box = target.clientWidth;
            layout(target);
        }
    }));
    const title = (element, text?) => {
        if (!element) {
            return;
        }
        // Lignes imposées par des <br> : lues nœud par nœud, sans innerHTML (revue T35)
        const lines = text === undefined && element.querySelector('br')
            ? [...element.childNodes].reduce((parts, node) => {
                if (node.nodeName === 'BR') {
                    parts.push('');
                } else {
                    parts[parts.length - 1] += node.textContent;
                }
                return parts;
            }, ['']).map((part) => part.trim())
            : null;
        const words = (text ?? element.textContent).trim().replace(/\s+/g, ' ');
        if (titles.get(element)?.text === words) {
            return;
        }
        titles.set(element, { text: lines ? lines.join(' ') : words, lines, born: performance.now(), visible: true, box: element.clientWidth });
        if (words === '') {
            element.replaceChildren();
            return;
        }
        layout(element);
        seen.observe(element);
        resized.observe(element);
        wake();
    };
    document.querySelectorAll('[data-eq]').forEach((element) => title(element));
    document.fonts?.load('800 100px Anybody').then(() => { // la vraie police est là : on remesure
        sizes.clear();
        titles.forEach((value, element) => value.text && layout(element));
        wake();
    }).catch(() => {});
    ['play', 'playing'].forEach((name) => document.addEventListener(name, wake, true));
    if (document.documentElement.classList.contains('is-framed')) {
        setInterval(wake, 600); // la musique est dans l'autre page
    }

    // --- Inclinaison et reflets ---------------------------------------------------------
    let tilted = null;
    const rest = () => {
        if (tilted) {
            tilted.classList.remove('is-tilted');
            ['--rx', '--ry', '--mx', '--my'].forEach((name) => tilted.style.removeProperty(name));
            tilted = null;
        }
    };
    window.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'touch') {
            return;
        }
        pointer.x = event.clientX;
        pointer.y = event.clientY;
        pointer.live = true;
        wake();
        const target = (event.target as HTMLElement).closest?.('[data-tilt]') ?? null;
        if (target !== tilted) {
            rest();
            tilted = reduced ? null : target;
        }
        if (tilted) {
            const box = tilted.getBoundingClientRect();
            const x = Math.max(0, Math.min(1, (event.clientX - box.left) / box.width));
            const y = Math.max(0, Math.min(1, (event.clientY - box.top) / box.height));
            tilted.classList.add('is-tilted');
            tilted.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
            tilted.style.setProperty('--my', (y * 100).toFixed(1) + '%');
            tilted.style.setProperty('--ry', ((x - 0.5) * 18).toFixed(2) + 'deg');
            tilted.style.setProperty('--rx', ((0.5 - y) * 14).toFixed(2) + 'deg');
        }
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => {
        pointer.live = false;
        rest();
        wake();
    });

    // --- La pochette survolée éclaire la pièce (si aucune musique ne joue) ----------------
    let hovered = null;
    let hoverTimer = null;
    if (hovers && !reduced) {
        document.addEventListener('pointerover', (event) => {
            const card = (event.target as HTMLElement).closest?.('.tile, .line, .track-row, [data-glow]') ?? null;
            if (card === hovered) {
                return;
            }
            hovered = card;
            clearTimeout(hoverTimer);
            hoverTimer = setTimeout(() => {
                const image = card?.querySelector('img');
                if (!sound()?.playing()) {
                    light()?.peek(image?.currentSrc.includes('dzcdn.net') ? image.currentSrc : null);
                }
            }, card ? 140 : 320);
        }, { passive: true });
    }

    // --- Étincelles ------------------------------------------------------------------------
    const burst = (x, y, amount = 34) => {
        if (reduced) {
            return;
        }
        const canvas = document.createElement('canvas');
        canvas.className = 'sparks';
        canvas.setAttribute('aria-hidden', 'true');
        const ratio = Math.min(2, window.devicePixelRatio || 1);
        canvas.width = window.innerWidth * ratio;
        canvas.height = window.innerHeight * ratio;
        (document.querySelector('dialog[open]') ?? document.body).append(canvas);
        const context = canvas.getContext('2d');
        context.scale(ratio, ratio);
        const style = getComputedStyle(document.documentElement);
        const colors = ['--light-1', '--light-2', '--light-4', '--primary', '--accent'].map((name) => style.getPropertyValue(name).trim());
        const sparks = Array.from({ length: amount }, (_, i) => {
            const angle = (i / amount) * Math.PI * 2 + Math.random() * 0.4;
            const speed = 120 + Math.random() * 520;
            return { x, y, vx: Math.cos(angle) * speed, vy: Math.sin(angle) * speed - 160, size: 2 + Math.random() * 5, color: colors[i % colors.length], life: 0.55 + Math.random() * 0.55 };
        });
        let before = performance.now();
        const born = before;
        const frame = (now) => {
            const delta = Math.min(0.04, (now - before) / 1000);
            before = now;
            const age = (now - born) / 1000;
            context.clearRect(0, 0, window.innerWidth, window.innerHeight);
            context.globalCompositeOperation = 'lighter';
            sparks.forEach((spark) => {
                const left = 1 - age / spark.life;
                if (left <= 0) {
                    return;
                }
                spark.vy += 900 * delta;
                spark.vx *= 1 - 1.6 * delta;
                spark.x += spark.vx * delta;
                spark.y += spark.vy * delta;
                context.globalAlpha = Math.min(1, left * 1.6);
                context.strokeStyle = spark.color;
                context.lineWidth = spark.size * left;
                context.lineCap = 'round';
                context.beginPath();
                context.moveTo(spark.x, spark.y);
                context.lineTo(spark.x - spark.vx * 0.028, spark.y - spark.vy * 0.028);
                context.stroke();
            });
            if (age < 1.15) {
                requestAnimationFrame(frame);
            } else {
                canvas.remove();
            }
        };
        requestAnimationFrame(frame);
    };
    const boom = (element, strength = 0.8) => {
        const box = element.getBoundingClientRect();
        burst(box.left + box.width / 2, box.top + box.height / 2);
        if (window.parent === window) {
            light()?.pulse(box.left + box.width / 2, box.top + box.height / 2, strength);
        }
    };
    document.addEventListener('click', (event) => {
        const heart = (event.target as HTMLElement).closest?.<HTMLButtonElement>('[data-like], [data-full-like]');
        if (heart && !heart.disabled) {
            boom(heart);
        }
    }, true);

    // --- Compteurs -----------------------------------------------------------------------
    const counters = new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) {
            return;
        }
        counters.unobserve(entry.target);
        const end = Number((entry.target as HTMLElement).dataset.countUp);
        const from = performance.now();
        const run = (now) => {
            const part = Math.min(1, (now - from) / 1100);
            entry.target.textContent = String(Math.round(end * (1 - (1 - part) ** 4)));
            if (part < 1) {
                requestAnimationFrame(run);
            }
        };
        requestAnimationFrame(run);
    }));
    if (!reduced) {
        document.querySelectorAll<HTMLElement>('[data-count-up]').forEach((element) => Number(element.dataset.countUp) > 0 && counters.observe(element));
    }

    // --- Onglets : l'onglet de la page reste visible sur un petit écran -------------------------
    document.querySelectorAll<HTMLElement>('.tabs [aria-current]').forEach((tab) => {
        const list = tab.closest<HTMLElement>('.tabs');
        list.scrollLeft = tab.offsetLeft - list.offsetLeft - (list.clientWidth - tab.offsetWidth) / 2;
    });

    // --- Bandes défilantes : elles accélèrent avec la page ------------------------------------
    const bands = [...document.querySelectorAll('[data-marquee]')];
    if (bands.length > 0 && !reduced) {
        let last = window.scrollY;
        let speed = 0;
        let running = false;
        const settle = () => {
            speed *= 0.93;
            bands.forEach((band) => band.getAnimations().forEach((animation) => { animation.playbackRate = 1 + Math.min(7, Math.abs(speed) * 0.12); }));
            running = Math.abs(speed) > 0.4;
            if (running) {
                requestAnimationFrame(settle);
            }
        };
        window.addEventListener('scroll', () => {
            speed += window.scrollY - last;
            last = window.scrollY;
            if (!running) {
                running = true;
                requestAnimationFrame(settle);
            }
        }, { passive: true });
    }

    // --- Objets qui battent avec les basses -------------------------------------------------
    const beats = [...document.querySelectorAll<HTMLElement>('[data-beat]')];
    if (beats.length > 0 && !reduced) {
        let running = false;
        const pulse = () => {
            const playing = sound()?.playing();
            const bass = playing ? sound().level()[0] : 0;
            beats.forEach((element) => element.style.setProperty('--bass', bass.toFixed(3)));
            running = Boolean(playing);
            if (running) {
                requestAnimationFrame(pulse);
            }
        };
        document.addEventListener('playing', () => {
            if (!running) {
                running = true;
                requestAnimationFrame(pulse);
            }
        }, true);
    }

    // --- La pochette cliquée devient celle de la page suivante ---------------------------------
    document.addEventListener('click', (event) => {
        const link = (event.target as HTMLElement).closest?.<HTMLAnchorElement>('a[href]');
        if (!link || !/(album|titre|artiste|playlist|selection|duo|genre)\.php/.test(link.href)) {
            return;
        }
        const card = link.closest('.tile, .line, [data-glow]') ?? link;
        const cover = card.querySelector('.cover, .mosaic');
        document.querySelectorAll('.is-leaving').forEach((element) => element.classList.remove('is-leaving'));
        cover?.classList.add('is-leaving');
    });
    window.addEventListener('pageshow', () => document.querySelectorAll('.is-leaving').forEach((element) => element.classList.remove('is-leaving')));

    window.MusicSwipeFx = { title, burst, boom };
})();

// Wrapped : stories (avance auto sauf mouvement réduit, clavier, toucher), son à la demande, image à télécharger.
(() => {
    const root = document.querySelector<HTMLElement>('[data-stories]');
    if (!root) {
        return;
    }
    const DURATION = 6000;
    const MAX_SECONDS = 30;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const $ = <T extends HTMLElement = HTMLElement>(selector: string) => root.querySelector<T>(selector);
    const stories = [...root.querySelectorAll<HTMLElement>('[data-story]')];
    const bars = stories.map(() => {
        const bar = document.createElement('span');
        const fill = document.createElement('i');
        bar.append(fill);
        $('[data-story-bars]').append(bar);
        return fill;
    });
    const audio = $<HTMLAudioElement>('[data-story-audio]');
    const soundButton = $('[data-story-sound]');
    const toast = $('[data-story-toast]');
    let index = 0;
    let elapsed = 0;
    let last = performance.now();
    let held = false;
    let paused = false;
    let sound = false;
    let source = '';

    const showToast = (message) => {
        toast.textContent = message;
        toast.hidden = false;
        setTimeout(() => { toast.hidden = true; }, 2500);
    };

    const countUp = (element) => {
        const target = Number(element.dataset.count);
        const suffix = element.dataset.suffix ?? '';
        const start = performance.now();
        const step = (now) => {
            const ratio = Math.min(1, (now - start) / 1200);
            element.textContent = Math.round(target * (1 - (1 - ratio) ** 3)) + suffix;
            if (ratio < 1) {
                requestAnimationFrame(step);
            }
        };
        requestAnimationFrame(step);
    };

    const show = (target) => {
        if (target < 0 || target >= stories.length) {
            return;
        }
        index = target;
        elapsed = 0;
        stories.forEach((story, i) => { story.hidden = i !== index; });
        const { cover: glow } = stories[index].dataset; // chaque écran a sa lumière
        if (glow) {
            window.MusicSwipeLight?.cover(glow);
        } else {
            window.MusicSwipeLight?.theme();
        }
        window.MusicSwipeLight?.pulse();
        bars.forEach((bar, i) => { bar.style.width = i < index || (reduced && i === index) ? '100%' : '0'; });
        const number = stories[index].querySelector('[data-count]');
        if (number && !reduced) {
            countUp(number);
        }
        playStory();
    };

    const tick = (now) => {
        const delta = now - last;
        last = now;
        if (!held && !paused && !document.hidden && !('hold' in stories[index].dataset) && index < stories.length - 1) {
            elapsed += delta;
            bars[index].style.width = Math.min(100, (elapsed / DURATION) * 100) + '%';
            if (elapsed >= DURATION) {
                show(index + 1);
            }
        }
        requestAnimationFrame(tick);
    };

    // Quitter l'écran d'accueil est toujours un geste (bouton, toucher, flèche) : c'est lui qui lance la musique
    let begun = false;
    const next = () => {
        if (!begun && audio.paused) {
            sound = true;
            source = '';
            playStory();
        }
        begun = true;
        show(index + 1);
    };
    $('[data-story-next]').addEventListener('click', next);
    $('[data-story-prev]').addEventListener('click', () => show(index - 1));
    root.addEventListener('pointerdown', () => { held = true; });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach((name) => root.addEventListener(name, () => { held = false; }));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') {
            next();
        } else if (event.key === 'ArrowLeft') {
            show(index - 1);
        } else if (event.key === 'Escape') {
            window.location.href = 'accueil.php';
        }
    });

    // Musique : elle change avec les écrans, en fondu ; le bouton haut-parleur la coupe
    const renderSound = () => soundButton.setAttribute('aria-pressed', String(!audio.paused));
    let fade = null;
    function playStory() {
        const clip = stories[index].dataset.src;
        if (!sound || paused || !clip || (clip === source && !audio.paused)) {
            return;
        }
        source = clip;
        clearInterval(fade);
        audio.src = clip;
        audio.volume = reduced ? 1 : 0.05;
        fade = setInterval(() => {
            audio.volume = Math.min(1, audio.volume + 0.1);
            if (audio.volume >= 1) {
                clearInterval(fade);
            }
        }, 80);
        audio.play().catch((error) => {
            if (error.name !== 'AbortError') {
                showToast('Extrait indisponible');
            }
        });
    }
    const lastSource = () => stories.slice(0, index + 1).reverse().find((story) => story.dataset.src)?.dataset.src;
    soundButton.addEventListener('click', () => {
        sound = audio.paused;
        if (!sound) {
            audio.pause();
            return;
        }
        if (paused) { // remettre le son relance aussi les écrans
            $('[data-story-pause]').click();
        }
        source = '';
        const own = stories[index].dataset.src;
        stories[index].dataset.src = own ?? lastSource() ?? stories[0].dataset.src;
        playStory();
        if (!own) {
            delete stories[index].dataset.src;
        }
    });
    $('[data-story-begin]').addEventListener('click', next);
    $('[data-story-pause]').addEventListener('click', (event) => {
        paused = !paused;
        const own = stories[index].dataset.src;
        if (paused) {
            audio.pause();
        } else if (own && own !== source) {
            playStory();
        } else if (sound && source) {
            audio.play().catch(() => {});
        }
        (event.currentTarget as HTMLElement).setAttribute('aria-pressed', String(paused));
        (event.currentTarget as HTMLElement).setAttribute('aria-label', paused ? 'Reprendre' : 'Mettre en pause');
    });

    // Quiz : mon titre n° 1
    const confetti = $('[data-confetti]');
    const choices = [...root.querySelectorAll<HTMLButtonElement>('[data-quiz]')];
    choices.forEach((choice) => choice.addEventListener('click', () => {
        const won = choice.dataset.quiz === '1';
        choices.forEach((other) => {
            other.disabled = true;
            other.classList.toggle('is-right', other.dataset.quiz === '1');
        });
        choice.classList.toggle('is-wrong', !won);
        $('[data-quiz-result]').textContent = won ? 'Bien joué !' : 'Raté… Regarde la suite !';
        if (won && !reduced) {
            confetti.hidden = false;
            window.MusicSwipeFx?.burst(window.innerWidth / 2, window.innerHeight / 2);
            setTimeout(() => { confetti.hidden = true; }, 3000);
        }
        setTimeout(() => {
            if (stories[index].contains(choice)) {
                show(index + 1);
            }
        }, 2200);
    }));

    ['play', 'pause', 'ended'].forEach((name) => audio.addEventListener(name, renderSound));
    audio.addEventListener('timeupdate', () => {
        if (audio.currentTime >= MAX_SECONDS) {
            audio.pause();
        }
    });

    // Images à partager : photos et pochettes Deezer, couleurs de la charte
    const canvas = $<HTMLCanvasElement>('[data-story-canvas]');
    const data = JSON.parse(canvas.dataset.share);
    data.tracks.forEach((track) => { track.title = track.title.replace(/\s*[([].*$/, '') || track.title; }); // titre court sur l'image
    const ctx = canvas.getContext('2d');
    const { width, height } = canvas;
    const style = getComputedStyle(document.documentElement);
    const color = (name) => style.getPropertyValue(name).trim();
    const pictures = new Map();
    const picture = (url) => {
        if (!pictures.has(url)) {
            pictures.set(url, new Promise((resolve) => {
                const image = new Image();
                image.crossOrigin = 'anonymous'; // nécessaire pour pouvoir enregistrer le dessin
                image.onload = () => resolve(image);
                image.onerror = () => resolve(null);
                image.src = url;
            }));
        }
        return pictures.get(url);
    };
    const text = (value, x, y, size, name, { weight = 700, align = 'left', max = width - x - 80 } = {}) => {
        let fit = size;
        let shown = String(value);
        do {
            ctx.font = weight >= 700 ? `850 ${fit}px Anybody, 'Arial Black', sans-serif` : `${weight} ${fit}px 'Instrument Sans', system-ui, sans-serif`;
            ctx.fontStretch = weight >= 700 ? 'condensed' : 'normal';
            fit -= 2;
        } while (ctx.measureText(shown).width > max && fit > size * 0.6);
        while (ctx.measureText(shown).width > max && shown.length > 2) {
            shown = shown.slice(0, -2) + '…';
        }
        ctx.textAlign = align as CanvasTextAlign;
        ctx.fillStyle = color(name);
        ctx.fillText(shown, x, y);
    };
    const cover = (image, x, y, w, h, radius) => {
        ctx.save();
        ctx.beginPath();
        ctx.roundRect(x, y, w, h, radius);
        ctx.clip();
        if (image) {
            const scale = Math.max(w / image.naturalWidth, h / image.naturalHeight);
            const sw = w / scale;
            const sh = h / scale;
            ctx.drawImage(image, (image.naturalWidth - sw) / 2, (image.naturalHeight - sh) / 2, sw, sh, x, y, w, h);
        } else {
            ctx.fillStyle = color('--bg-surface');
            ctx.fillRect(x, y, w, h);
        }
        ctx.restore();
    };
    const background = (from, to) => {
        ctx.fillStyle = color('--bg-main');
        ctx.fillRect(0, 0, width, height);
        [[0.1, 0.05, from], [1, 0.4, '--tile-4'], [0.1, 0.8, to]].forEach(([x, y, name]) => { // trois taches de lumière
            const spot = ctx.createRadialGradient(x * width, y * height, 0, x * width, y * height, width * 0.95);
            spot.addColorStop(0, color(name));
            spot.addColorStop(1, 'transparent');
            ctx.fillStyle = spot;
            ctx.fillRect(0, 0, width, height);
        });
    };
    const signature = (y) => {
        text('MusicSwipe', 80, y, 52, '--accent', { max: 500 });
        text('Wrapped ' + data.period, width - 80, y, 44, '--text-primary', { weight: 600, align: 'right', max: 480 });
    };
    const cards = {
        summary: async () => {
            const [photo, ...covers] = await Promise.all([picture(data.artistPicture), ...data.tracks.map((track) => picture(track.cover))]);
            return () => {
                background('--tile-0', '--tile-1');
                signature(130);
                cover(photo, 190, 200, 700, 700, 48);
                text('Top artistes', 80, 1010, 40, '--accent', { weight: 600, max: 430 });
                data.artists.forEach((name, i) => text(`${i + 1}  ${name}`, 80, 1080 + i * 66, 44, '--text-primary', { max: 430 }));
                text('Top titres', 560, 1010, 40, '--accent', { weight: 600, max: 440 });
                data.tracks.forEach((track, i) => text(`${i + 1}  ${track.title}`, 560, 1080 + i * 66, 44, '--text-primary', { max: 440 }));
                covers.forEach((image, i) => cover(image, 80 + i * 188, 1420, 168, 168, 20));
                text('Écoute', 80, 1690, 36, '--text-secondary', { weight: 600, max: 280 });
                text(data.time, 80, 1760, 60, '--primary', { max: 280 });
                text('Likes', 400, 1690, 36, '--text-secondary', { weight: 600, max: 200 });
                text(data.likes, 400, 1760, 60, '--primary', { max: 200 });
                text('Genre n° 1', 620, 1690, 36, '--text-secondary', { weight: 600, max: 380 });
                text(data.genre, 620, 1760, 60, '--primary', { max: 380 });
                text(`${data.personality} · niveau ${data.level}`, width / 2, 1850, 40, '--text-primary', { weight: 600, align: 'center', max: 900 });
            };
        },
        tracks: async () => {
            const covers = await Promise.all(data.tracks.map((track) => picture(track.cover)));
            return () => {
                background('--tile-3', '--tile-2');
                signature(130);
                text('Mes coups de cœur', 80, 300, 92, '--text-primary');
                data.tracks.forEach((track, i) => {
                    const y = 400 + i * 270;
                    cover(covers[i], 80, y, 230, 230, 28);
                    text(i + 1, 350, y + 145, 92, '--primary', { max: 90 });
                    text(track.title, 450, y + 105, 52, '--text-primary');
                    text(track.artist, 450, y + 170, 40, '--text-secondary', { weight: 400 });
                });
                text('Swipe, découvre, crée ta playlist.', width / 2, 1850, 38, '--text-secondary', { weight: 400, align: 'center', max: 900 });
            };
        },
        artist: async () => {
            const photo = await picture(data.artistPicture);
            return () => {
                ctx.fillStyle = color('--bg-main');
                ctx.fillRect(0, 0, width, height);
                cover(photo, 0, 0, width, 1500, 0);
                const shade = ctx.createLinearGradient(0, 700, 0, 1500);
                shade.addColorStop(0, 'transparent');
                shade.addColorStop(1, color('--bg-main'));
                ctx.fillStyle = shade;
                ctx.fillRect(0, 700, width, 800);
                text('Mon artiste n° 1', 80, 1460, 52, '--accent');
                text(data.artist, 80, 1590, 128, '--text-primary');
                signature(1800);
            };
        },
    };
    let card = 'summary';
    const draw = async () => {
        const asked = card;
        const paint = await cards[asked]();
        await Promise.all(['850 40px Anybody', "600 40px 'Instrument Sans'"].map((font) => document.fonts?.load(font))).catch(() => {});
        if (asked === card) {
            paint();
        }
    };
    draw();
    const cardButtons = [...root.querySelectorAll<HTMLElement>('[data-card]')];
    cardButtons.forEach((button) => button.addEventListener('click', () => {
        card = button.dataset.card;
        cardButtons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        draw();
    }));
    const shareButton = $('[data-story-share]');
    const toFile = () => new Promise<File | null>((resolve) => {
        canvas.toBlob((blob) => resolve(blob ? new File([blob], `musicswipe-wrapped-${card}.png`, { type: 'image/png' }) : null), 'image/png');
    });
    toFile().then((file) => { shareButton.hidden = !(file && navigator.canShare?.({ files: [file] })); }).catch(() => {});
    shareButton.addEventListener('click', async () => {
        try {
            await navigator.share({ files: [await toFile()], title: 'Mon Wrapped MusicSwipe' });
        } catch (error) {
            if ((error as Error).name !== 'AbortError') {
                showToast('Partage impossible. Télécharge plutôt l’image.');
            }
        }
    });
    $('[data-story-download]').addEventListener('click', () => {
        canvas.toBlob((blob) => {
            if (!blob) {
                showToast("L'image n'a pas pu être créée");
                return;
            }
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `musicswipe-wrapped-${card}.png`;
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        }, 'image/png');
    });

    show(0);
    if (!reduced) {
        requestAnimationFrame(tick);
    }
})();

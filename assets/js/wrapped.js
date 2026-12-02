// Wrapped : stories (avance auto sauf mouvement réduit, clavier, toucher), son à la demande, image à télécharger.
(() => {
    const root = document.querySelector('[data-stories]');
    if (!root) {
        return;
    }
    const DURATION = 6000;
    const MAX_SECONDS = 30;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const $ = (selector) => root.querySelector(selector);
    const stories = [...root.querySelectorAll('[data-story]')];
    const bars = [...root.querySelectorAll('.stories__bars i')];
    const audio = $('[data-story-audio]');
    const soundButton = $('[data-story-sound]');
    const toast = $('[data-story-toast]');
    let index = 0;
    let elapsed = 0;
    let last = performance.now();
    let held = false;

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
        bars.forEach((bar, i) => { bar.style.width = i < index || (reduced && i === index) ? '100%' : '0'; });
        const number = stories[index].querySelector('[data-count]');
        if (number && !reduced) {
            countUp(number);
        }
    };

    const tick = (now) => {
        const delta = now - last;
        last = now;
        if (!held && !document.hidden && index < stories.length - 1) {
            elapsed += delta;
            bars[index].style.width = Math.min(100, (elapsed / DURATION) * 100) + '%';
            if (elapsed >= DURATION) {
                show(index + 1);
            }
        }
        requestAnimationFrame(tick);
    };

    $('[data-story-next]').addEventListener('click', () => show(index + 1));
    $('[data-story-prev]').addEventListener('click', () => show(index - 1));
    root.addEventListener('pointerdown', () => { held = true; });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach((name) => root.addEventListener(name, () => { held = false; }));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') {
            show(index + 1);
        } else if (event.key === 'ArrowLeft') {
            show(index - 1);
        } else if (event.key === 'Escape') {
            window.location.href = 'accueil.php';
        }
    });

    // Son : 30 s maximum, seulement si on le demande
    const renderSound = () => soundButton.setAttribute('aria-pressed', String(!audio.paused));
    soundButton.addEventListener('click', () => {
        if (!audio.paused) {
            audio.pause();
            return;
        }
        audio.src = root.dataset.src;
        audio.play().catch((error) => {
            if (error.name !== 'AbortError') {
                showToast('Extrait indisponible');
            }
        });
    });
    ['play', 'pause', 'ended'].forEach((name) => audio.addEventListener(name, renderSound));
    audio.addEventListener('timeupdate', () => {
        if (audio.currentTime >= MAX_SECONDS) {
            audio.pause();
        }
    });

    // Image : texte seulement, couleurs de la charte
    const canvas = $('[data-story-canvas]');
    const draw = () => {
        const ctx = canvas.getContext('2d');
        const style = getComputedStyle(document.documentElement);
        const color = (name) => style.getPropertyValue(name).trim();
        const { width, height } = canvas;
        const gradient = ctx.createLinearGradient(0, 0, width, height);
        gradient.addColorStop(0, color('--tile-0'));
        gradient.addColorStop(0.55, color('--bg-main'));
        gradient.addColorStop(1, color('--tile-1'));
        ctx.fillStyle = gradient;
        ctx.fillRect(0, 0, width, height);
        const text = (value, y, size, name, weight = 700) => {
            let fit = size;
            do {
                ctx.font = `${weight} ${fit}px Inter, system-ui, sans-serif`;
                fit -= 2;
            } while (ctx.measureText(value).width > width - 160 && fit > 24);
            ctx.fillStyle = color(name);
            ctx.fillText(value, width / 2, y);
        };
        ctx.textAlign = 'center';
        const d = canvas.dataset;
        text('MusicSwipe', 180, 56, '--accent');
        text('Wrapped ' + d.year, 310, 110, '--text-primary');
        text(d.emoji, 560, 180, '--text-primary');
        text(d.personality, 700, 84, '--primary');
        text('MON GENRE', 900, 40, '--text-secondary', 600);
        text(d.genre, 990, 84, '--text-primary');
        text('MON ARTISTE', 1140, 40, '--text-secondary', 600);
        text(d.artist, 1230, 84, '--text-primary');
        text(d.likes + ' likes · ' + d.swipes + ' swipes', 1460, 64, '--text-primary');
        text('Niveau ' + d.level, 1570, 56, '--accent');
        text('Swipe, découvre, crée ta playlist.', 1780, 40, '--text-secondary', 400);
    };
    draw();
    document.fonts?.ready.then(draw);
    $('[data-story-download]').addEventListener('click', () => {
        canvas.toBlob((blob) => {
            if (!blob) {
                showToast("L'image n'a pas pu être créée");
                return;
            }
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = `musicswipe-wrapped-${canvas.dataset.year}.png`;
            link.click();
            setTimeout(() => URL.revokeObjectURL(link.href), 1000);
        }, 'image/png');
    });

    show(0);
    if (!reduced) {
        requestAnimationFrame(tick);
    }
})();

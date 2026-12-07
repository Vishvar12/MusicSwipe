// Page publique : démo du swipe (sans compte, rien n'est enregistré) et forme d'onde qui avance avec la page.
(() => {
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const demo = document.querySelector('[data-demo]');
    if (demo) {
        const cards = [...demo.querySelectorAll<HTMLElement>('[data-demo-card]')];
        const status = demo.querySelector('[data-demo-status]');
        const buttons = [...demo.querySelectorAll<HTMLButtonElement>('[data-demo-choice]')];
        const end = demo.querySelector<HTMLElement>('[data-demo-end]');
        const light = () => window.MusicSwipeLight;
        let index = 0;
        let liked = 0;
        let startX = null;

        const show = () => {
            cards.forEach((card, i) => {
                card.classList.toggle('is-far', i === index + 2);
                card.classList.toggle('is-next', i === index + 1);
                card.classList.toggle('is-current', i === index);
            });
            light()?.cover(cards[index]?.dataset.cover); // la carte du dessus éclaire la page
        };
        const choose = (like) => {
            const card = cards[index];
            if (!card) {
                return;
            }
            const box = card.getBoundingClientRect();
            card.style.transform = '';
            card.classList.add(like ? 'is-liked' : 'is-passed');
            liked += like ? 1 : 0;
            index += 1;
            light()?.lean(0);
            light()?.pulse(box.left + box.width / 2, box.top + box.height / 2, like ? 1 : 0.35);
            if (like) {
                window.MusicSwipeFx?.burst(box.left + box.width * 0.6, box.top + box.height / 2);
            }
            show();
            status.textContent = liked + (liked > 1 ? ' coups de cœur' : ' coup de cœur');
            if (index === cards.length) {
                buttons.forEach((button) => { button.disabled = true; });
                end.hidden = false;
            }
        };

        buttons.forEach((button) => button.addEventListener('click', () => choose(button.dataset.demoChoice === 'like')));
        demo.querySelector('[data-demo-again]').addEventListener('click', () => {
            index = 0;
            liked = 0;
            cards.forEach((card) => card.classList.remove('is-liked', 'is-passed'));
            buttons.forEach((button) => { button.disabled = false; });
            end.hidden = true;
            status.textContent = 'À toi de jouer';
            show();
            buttons[0].focus();
        });
        const deck = demo.querySelector<HTMLElement>('[data-demo-deck]');
        deck.addEventListener('pointerdown', (event) => {
            if (cards[index]) {
                startX = event.clientX;
                deck.setPointerCapture(event.pointerId);
                deck.classList.add('is-dragging');
            }
        });
        deck.addEventListener('pointermove', (event) => {
            if (startX !== null) {
                const x = event.clientX - startX;
                cards[index].style.transform = `translateX(${x}px) rotate(${x / 18}deg)`;
                light()?.lean(x / 240);
            }
        });
        const release = (event) => {
            if (startX === null) {
                return;
            }
            const x = event.clientX - startX;
            startX = null;
            deck.classList.remove('is-dragging');
            if (event.type === 'pointerup' && Math.abs(x) > 80) {
                choose(x > 0);
            } else {
                cards[index].style.transform = '';
                light()?.lean(0);
            }
        };
        deck.addEventListener('pointerup', release);
        deck.addEventListener('pointercancel', release);
        show();
    }

    // --- Formes d'onde dessinées ---------------------------------------------------------
    const peak = (i) => { // toujours la même forme
        const beat = Math.exp(-((i % 8) / 8) * 2.6);
        const noise = Math.abs(Math.sin(i * 12.9898) * 43758.5453 % 1);
        return 0.16 + 0.84 * Math.min(1, (0.35 + 0.65 * Math.sin((i / 96) * Math.PI)) * (0.45 * beat + 0.55 * noise) * 1.25);
    };
    const paint = (canvas, progress, time?) => {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        const ratio = Math.min(2, window.devicePixelRatio || 1);
        if (width === 0) {
            return;
        }
        if (canvas.width !== Math.round(width * ratio)) {
            canvas.width = Math.round(width * ratio);
            canvas.height = Math.round(height * ratio);
        }
        const context = canvas.getContext('2d');
        const count = Math.max(24, Math.floor(width / (width > 700 ? 12 : 8)));
        const gap = width / count;
        const color = getComputedStyle(canvas).color;
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, width, height);
        context.fillStyle = color;
        for (let i = 0; i < count; i += 1) {
            const at = i / count;
            const near = Math.exp(-(((at - progress) * 9) ** 2));
            const size = Math.max(gap * 0.5, Math.min(1, peak(Math.floor(at * 96)) * (0.62 + near * 0.5 + (time ? 0.12 * Math.sin(time / 220 + i) : 0))) * height);
            context.globalAlpha = at <= progress ? 1 : 0.28;
            context.beginPath();
            context.roundRect(i * gap + gap * 0.22, (height - size) / 2, gap * 0.56, size, gap * 0.28);
            context.fill();
        }
    };

    const section = document.querySelector('[data-clip]');
    if (section) {
        const wave = section.querySelector('[data-clip-wave]');
        const steps = [...section.querySelectorAll('[data-clip-step]')];
        const marks = [0, 0.4, 0.86]; // 0:00, 0:12, 0:30
        let shown = -1;
        const move = () => {
            const box = section.getBoundingClientRect();
            const room = box.height - window.innerHeight;
            const progress = reduced || room < 40 ? 1 : Math.max(0, Math.min(1, -box.top / room));
            if (progress === shown) {
                return;
            }
            shown = progress;
            paint(wave, progress);
            const active = marks.filter((mark) => progress >= mark).length - 1;
            steps.forEach((step, i) => {
                step.classList.toggle('is-active', i === active);
                step.classList.toggle('is-past', i < active);
            });
        };
        section.classList.toggle('is-scrolled', !reduced);
        window.addEventListener('scroll', move, { passive: true });
        const again = () => { shown = -1; move(); };
        window.addEventListener('resize', again);
        document.addEventListener('light:change', again);
        move();
    }

    const loop = document.querySelector('[data-clip-wave="loop"]');
    if (loop) {
        let visible = false;
        const frame = (now) => {
            paint(loop, (now / 9000) % 1, now);
            if (visible && !reduced) {
                requestAnimationFrame(frame);
            }
        };
        new IntersectionObserver(([entry]) => {
            visible = entry.isIntersecting;
            if (visible) {
                requestAnimationFrame(reduced ? () => paint(loop, 0.4) : frame);
            }
        }).observe(loop);
    }
})();

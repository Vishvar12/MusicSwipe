// Page publique : démo du swipe (sans compte, rien n'est enregistré) et apparition des sections.
(() => {
    const demo = document.querySelector('[data-demo]');
    if (demo) {
        const cards = [...demo.querySelectorAll('[data-demo-card]')];
        const status = demo.querySelector('[data-demo-status]');
        const buttons = [...demo.querySelectorAll('[data-demo-choice]')];
        const end = demo.querySelector('[data-demo-end]');
        let index = 0;
        let liked = 0;
        let startX = null;

        const show = () => cards.forEach((card, i) => {
            card.classList.toggle('is-next', i === index + 1);
            card.classList.toggle('is-current', i === index);
        });
        const choose = (like) => {
            const card = cards[index];
            if (!card) {
                return;
            }
            card.style.transform = '';
            card.classList.add(like ? 'is-liked' : 'is-passed');
            liked += like ? 1 : 0;
            index += 1;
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
        const deck = demo.querySelector('[data-demo-deck]');
        deck.addEventListener('pointerdown', (event) => {
            if (cards[index]) {
                startX = event.clientX;
                deck.setPointerCapture(event.pointerId);
            }
        });
        deck.addEventListener('pointermove', (event) => {
            if (startX !== null) {
                const x = event.clientX - startX;
                cards[index].style.transform = `translateX(${x}px) rotate(${x / 18}deg)`;
            }
        });
        const release = (event) => {
            if (startX === null) {
                return;
            }
            const x = event.clientX - startX;
            startX = null;
            if (event.type === 'pointerup' && Math.abs(x) > 80) {
                choose(x > 0);
            } else {
                cards[index].style.transform = '';
            }
        };
        deck.addEventListener('pointerup', release);
        deck.addEventListener('pointercancel', release);
        show();
    }

    // Sans JavaScript, ou avec les animations réduites, tout est visible directement
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        }), { threshold: 0.12 });
        document.querySelectorAll('[data-reveal]').forEach((section) => {
            section.classList.add('reveal');
            observer.observe(section);
        });
    }
})();

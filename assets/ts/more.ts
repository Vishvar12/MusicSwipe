// « Voir plus » : ajoute la page suivante à la liste, sans couper la musique.
(() => {
    document.addEventListener('click', async (event) => {
        const link = (event.target as HTMLElement).closest<HTMLAnchorElement>('[data-more]');
        if (!link || event.metaKey || event.ctrlKey) {
            return;
        }
        event.preventDefault();
        if (link.getAttribute('aria-busy') === 'true') {
            return;
        }
        link.setAttribute('aria-busy', 'true');
        const label = link.textContent;
        link.textContent = 'Chargement…';
        try {
            const response = await fetch(link.href);
            if (!response.ok || response.redirected) {
                throw new Error();
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const items = page.querySelectorAll('[data-more-list] > li');
            const list = document.querySelector('[data-more-list]');
            if (page.querySelector('[data-load-error]')) {
                throw new Error();
            }
            const first = list.children.length;
            list.append(...[...items].map((item) => document.importNode(item, true)));
            list.children[first]?.querySelector<HTMLElement>('button, a')?.focus();
            const next = page.querySelector('[data-more]');
            if (next) {
                link.href = next.getAttribute('href');
                link.textContent = label;
            } else {
                link.remove();
            }
            document.dispatchEvent(new CustomEvent('music:more'));
        } catch {
            link.textContent = 'Réessayer';
            document.dispatchEvent(new CustomEvent('music:more-failed'));
        }
        link.removeAttribute('aria-busy');
    });
})();

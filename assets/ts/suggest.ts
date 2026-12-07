// Suggestions de recherche pendant la frappe. Textes insérés avec textContent.
(() => {
    document.querySelectorAll<HTMLFormElement>('[data-suggest]').forEach((form) => {
        const input = form.querySelector<HTMLInputElement>('input[type="search"]');
        const box = form.querySelector<HTMLElement>('[data-suggest-list]');
        let timer = null;
        let ticket = 0;

        const close = () => { box.hidden = true; };
        const load = async () => {
            const q = input.value.trim();
            ticket += 1;
            const mine = ticket;
            if (q.length < 2) {
                close();
                return;
            }
            try {
                const response = await fetch('api/suggest.php?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } });
                const payload = await response.json();
                if (mine !== ticket || !payload.ok) {
                    return; // une frappe plus récente a pris le relais
                }
                box.replaceChildren(...payload.data.map((item) => {
                    const row = document.createElement('li');
                    const link = document.createElement('a');
                    link.href = item.href;
                    link.className = 'suggest__item';
                    if (item.image) {
                        const img = document.createElement('img');
                        img.src = item.image;
                        img.alt = '';
                        img.width = 40;
                        img.height = 40;
                        link.append(img);
                    }
                    const text = document.createElement('span');
                    text.className = 'suggest__text';
                    const label = document.createElement('strong');
                    label.className = 'tile__title';
                    label.textContent = item.label;
                    const kind = document.createElement('span');
                    kind.className = 'text-small text-secondary tile__title';
                    kind.textContent = item.kind;
                    text.append(label, kind);
                    link.append(text);
                    row.append(link);
                    return row;
                }));
                box.hidden = payload.data.length === 0;
            } catch {
                close(); // les suggestions sont un confort : Entrée lance toujours la recherche
            }
        };
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(load, 250);
        });
        form.addEventListener('keydown', (event) => {
            const links = [...box.querySelectorAll('a')];
            if (event.key === 'Escape') {
                close();
                input.focus();
            } else if ((event.key === 'ArrowDown' || event.key === 'ArrowUp') && !box.hidden && links.length) {
                event.preventDefault();
                const at = links.indexOf(document.activeElement as HTMLAnchorElement) + (event.key === 'ArrowDown' ? 1 : -1);
                (links[at] ?? input).focus();
            }
        });
        form.addEventListener('focusout', (event) => {
            if (!form.contains(event.relatedTarget as Node)) {
                close();
            }
        });
    });
})();

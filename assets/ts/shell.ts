// Écoute continue : si un titre est en cours, la page suivante s'ouvre dans un cadre sous le mini-lecteur.
// La musique n'est donc jamais coupée. Sans musique, la navigation reste normale.
(() => {
    const host = window.MusicSwipeHost;
    if (window.MusicSwipeFramed) {
        window.parent.MusicSwipeHost.ready?.(); // branchée tout de suite, sans attendre les images
        return;
    }
    if (!host) {
        return;
    }
    const FRAME = 'ms-page';
    const home = location.href.split('#')[0];
    const title = document.title;
    const folder = new URL('.', location.href).pathname;
    const root = document.querySelector<HTMLElement>('[data-music]');
    // Ces pages ont leur propre musique ou terminent la session : navigation normale
    const ALONE = ['wrapped.php', 'logout.php', 'login.php', 'manifest.php', 'index.php', ''];
    let frame = null;
    let sent = false;
    let ready = null; // dernière page du cadre déjà branchée

    const stays = (url) => url.origin === location.origin && url.pathname.startsWith(folder)
        && !ALONE.includes(url.pathname.slice(folder.length)) && url.pathname.endsWith('.php');

    const behind = (hidden) => {
        document.body.classList.toggle('is-shelled', hidden);
        ([...document.body.children, ...root.children] as HTMLElement[]).forEach((element) => {
            if (element !== frame && !element.contains(root) && !host.keep.includes(element)) {
                element.inert = hidden;
            }
        });
    };

    const closeDialogs = () => document.querySelectorAll<HTMLDialogElement>('dialog[open]').forEach((dialog) => dialog.close());

    const loaded = () => {
        let page;
        try {
            page = frame.contentDocument;
            if (!page || page.location.href === 'about:blank') {
                return;
            }
            if (page === ready) {
                return;
            }
        } catch {
            return; // page d'un autre site : elle n'est jamais ouverte dans le cadre
        }
        const url = page.location.href;
        if (!page.body.classList.contains('has-nav')) {
            location.href = url; // session terminée
            return;
        }
        ready = page;
        history.replaceState({ shell: true }, '', url);
        document.title = page.title;
        frame.title = page.title;
        document.documentElement.dataset.theme = page.documentElement.dataset.theme ?? '';
        page.body.classList.toggle('has-mini', host.active());
        page.addEventListener('click', (event) => {
            const link = (event.target as HTMLElement).closest<HTMLAnchorElement>('a[href]');
            if (link && !event.defaultPrevented && !stays(new URL(link.href)) && !link.target) {
                link.target = '_top';
            }
        });
        page.querySelectorAll('form[action="logout.php"]').forEach((form) => { form.target = '_top'; });
        // Un seul son à la fois : swipe, chat… coupent la musique, et l'inverse
        page.addEventListener('play', () => host.pause(), true);
        host.show(page.querySelector('[data-music]'));
        frame.focus();
    };
    host.ready = () => frame && loaded();

    host.players.forEach((player) => player.addEventListener('play', () => {
        frame?.contentDocument?.querySelectorAll('audio').forEach((audio) => audio.pause());
    }));

    const open = (url, push) => {
        closeDialogs();
        if (push) {
            history.pushState({ shell: true }, '', url ?? location.href);
        }
        if (!frame) {
            frame = document.createElement('iframe');
            frame.className = 'shell';
            frame.name = FRAME;
            frame.title = 'Page';
            frame.addEventListener('load', loaded);
            if (url) {
                frame.src = url;
            }
            document.body.append(frame);
            behind(true);
        } else if (url) {
            frame.contentWindow.location.href = url;
        }
    };

    const close = () => {
        behind(false);
        frame.remove();
        frame = null;
        document.title = title;
        host.show(null);
        if (sent) {
            location.reload(); // un formulaire envoyé d'ici a changé cette page
            return;
        }
        document.dispatchEvent(new CustomEvent('music:back')); // la page remet ses champs en état
    };

    document.addEventListener('click', (event) => {
        const link = (event.target as HTMLElement).closest<HTMLAnchorElement>('a[href]');
        if (!link || event.defaultPrevented || !host.active() || link.target || link.hasAttribute('download')
            || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }
        const url = new URL(link.href);
        if (!stays(url) || (url.hash && url.href.split('#')[0] === location.href.split('#')[0])) {
            return;
        }
        event.preventDefault();
        open(url.href, !frame);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target as HTMLFormElement;
        const action = new URL(form.getAttribute('action') || location.href, location.href);
        if (event.defaultPrevented || !host.active() || form.method === 'dialog' || !stays(action)) {
            return;
        }
        open(null, !frame);
        sent = sent || form.method === 'post';
        form.target = FRAME; // formulaire envoyé par le navigateur, réponse affichée dans le cadre
        setTimeout(() => form.removeAttribute('target'));
    });

    window.addEventListener('popstate', (event) => {
        if (event.state?.shell) {
            if (frame) {
                if (frame.contentWindow.location.href !== location.href) {
                    frame.contentWindow.location.replace(location.href);
                }
            } else if (location.href.split('#')[0] !== home) {
                open(location.href, false);
            }
        } else if (frame) {
            close();
        } else if (location.href.split('#')[0] !== home) {
            location.reload();
        }
    });
})();

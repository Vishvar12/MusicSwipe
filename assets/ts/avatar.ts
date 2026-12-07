// Photo de profil : aperçu immédiat et réduction de l'image avant l'envoi (photos de téléphone très lourdes).
// Le serveur refait toutes les vérifications.
(() => {
    const form = document.querySelector('[data-avatar-form]');
    if (!form) {
        return;
    }
    const SIZE = 512;
    const input = form.querySelector<HTMLInputElement>('input[type="file"]');
    const avatar = form.querySelector('.profile__avatar');
    const submit = form.querySelector<HTMLButtonElement>('button[type="submit"]');
    const error = form.querySelector<HTMLElement>('[data-avatar-error]');
    submit.hidden = true;

    const fail = () => {
        error.querySelector('span').textContent = 'Choisis une image JPG, PNG ou WebP.';
        error.hidden = false;
        submit.hidden = true;
        input.value = '';
    };

    input.addEventListener('change', async () => {
        const file = input.files[0];
        error.hidden = true;
        if (!file) {
            submit.hidden = true;
            return;
        }
        try {
            const bitmap = await createImageBitmap(file);
            const side = Math.min(bitmap.width, bitmap.height);
            const canvas = document.createElement('canvas');
            canvas.width = SIZE;
            canvas.height = SIZE;
            const context = canvas.getContext('2d');
            context.fillStyle = 'white';
            context.fillRect(0, 0, SIZE, SIZE);
            context.drawImage(bitmap, (bitmap.width - side) / 2, (bitmap.height - side) / 2, side, side, 0, 0, SIZE, SIZE);

            let img = avatar.querySelector('img');
            if (!img) {
                img = document.createElement('img');
                img.alt = '';
                avatar.append(img);
            }
            img.src = canvas.toDataURL('image/jpeg', 0.9);

            const blob = await new Promise<Blob | null>((resolve) => { canvas.toBlob(resolve, 'image/jpeg', 0.9); });
            if (blob) {
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], 'avatar.jpg', { type: 'image/jpeg' }));
                input.files = transfer.files;
            }
            submit.hidden = false;
        } catch {
            fail();
        }
    });
})();



import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Photos from phones and cameras are far bigger than the site needs and can exceed the
// server's upload limit, so shrink them in the browser before the form is sent.
const MAX_SIDE = 1600;

async function shrink(file) {
    if (!file.type.startsWith('image/') || file.type === 'image/gif' || file.type === 'image/svg+xml') return file;
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, MAX_SIDE / Math.max(bitmap.width, bitmap.height));
        if (scale === 1 && file.size < 700 * 1024) return file;

        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff'; // JPEG has no transparency
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.85));

        return blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file;
    } catch {
        return file; // the server will say what is wrong with it
    }
}

document.querySelectorAll('input[type=file][data-shrink]').forEach((input) => {
    input.addEventListener('change', async () => {
        const buttons = input.form.querySelectorAll('button[type=submit]');
        buttons.forEach((button) => (button.disabled = true));
        const files = new DataTransfer();
        for (const file of input.files) files.items.add(await shrink(file));
        input.files = files.files;
        buttons.forEach((button) => (button.disabled = false));
    });
});

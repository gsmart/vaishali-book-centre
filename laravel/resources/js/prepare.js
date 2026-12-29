/* Asks the server to prepare the next pages of a PDF until all of them are ready. */
const box = document.querySelector('[data-prepare]');

async function prepare() {
    const text = box.querySelector('[data-prepare-text]');
    let failures = 0;
    let last = -1;

    while (failures < 5) {
        try {
            const response = await fetch(box.dataset.prepare, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
            });
            const data = await response.json();

            if (response.status === 422) {
                text.textContent = data.message;
                return;
            }
            if (!response.ok) throw new Error(response.status);
            if (data.ready >= data.total) return window.location.reload();

            box.querySelector('progress').value = data.ready;
            text.textContent = `Preparing the pages: ${data.ready} of ${data.total}`;
            // No progress means another window is doing the work.
            if (data.ready === last) await new Promise((resolve) => setTimeout(resolve, 3000));
            last = data.ready;
            failures = 0;
        } catch {
            failures++;
            await new Promise((resolve) => setTimeout(resolve, 3000));
        }
    }
    text.textContent = 'The pages could not be prepared. Reload this page to try again.';
}

if (box) prepare();

//
// Small toast for Livewire success and error messages. It fades out on its own.
// Alpine.js comes with Livewire; this file stays plain JavaScript.

let toastTimer = null;
let toastRemoveTimer = null;

function showToast(message, type = 'success') {
    const region = document.getElementById('toast-region');

    if (!region || !message) {
        return;
    }

    clearTimeout(toastTimer);
    clearTimeout(toastRemoveTimer);
    region.innerHTML = '';

    const toast = document.createElement('div');
    toast.setAttribute('role', 'status');
    toast.className =
        'anim-toast pointer-events-auto max-w-md rounded-xl px-4 py-3 text-[15px] font-medium shadow-lg ' +
        (type === 'error'
            ? 'border border-warn-ink/30 bg-warn-bg text-warn-ink'
            : 'bg-brand text-white');
    toast.textContent = message;
    region.appendChild(toast);

    toastTimer = setTimeout(() => {
        toast.classList.remove('anim-toast');
        toast.classList.add('anim-toast-out');
        toastRemoveTimer = setTimeout(() => toast.remove(), 200);
    }, 2600);
}

window.addEventListener('toast', (event) => {
    const detail = event.detail || {};
    showToast(detail.message, detail.type);
});

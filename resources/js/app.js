import './bootstrap';
import Swal from 'sweetalert2';

window.Swal = Swal;

window.dqShowLoader = function (label = 'Initializing Sandbox Telemetry...') {
    const loader = document.getElementById('dq-page-loader');
    const textEl = document.getElementById('dq-loader-text');
    if (textEl && label) textEl.textContent = label;
    if (!loader) return;
    loader.classList.remove('opacity-0', 'pointer-events-none');
    loader.classList.add('opacity-100');
};

window.dqHideLoader = function () {
    const loader = document.getElementById('dq-page-loader');
    if (!loader) return;
    loader.classList.add('opacity-0', 'pointer-events-none');
    loader.classList.remove('opacity-100');
};

window.dqNotify = function ({ icon = 'info', title = '', text = '', html = null, delayMs = 280 } = {}) {
    window.dqShowLoader('Processing Telemetry...');
    setTimeout(() => {
        window.dqHideLoader();
        Swal.fire({
            icon,
            title,
            text: html ? undefined : text,
            html: html || undefined,
            background: '#091122',
            color: '#e2e8f0',
            confirmButtonColor: '#06b6d4',
            confirmButtonText: 'Acknowledge',
            customClass: {
                popup: 'border border-cyan-500/35 rounded-3xl shadow-[0_0_40px_rgba(6,182,212,0.25)]',
                title: 'font-extrabold tracking-tight text-white',
                confirmButton: 'rounded-xl font-bold uppercase tracking-wider text-xs px-5 py-2.5',
            },
        });
    }, delayMs);
};

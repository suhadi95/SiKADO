import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.store('toast', {
        items: [],
        show(message, type = 'success') {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => this.dismiss(id), 4000);
        },
        dismiss(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    });

    Alpine.store('loading', {
        active: false,
        message: 'Memproses...',
        show(message = 'Memproses...') {
            this.message = message;
            this.active = true;
        },
        hide() {
            this.active = false;
        },
    });

    Alpine.data('confirmDialog', () => ({
        open: false,
        title: 'Konfirmasi',
        message: 'Apakah Anda yakin?',
        action: null,
        ask(title, message, action) {
            this.title = title;
            this.message = message;
            this.action = action;
            this.open = true;
        },
        confirm() {
            if (typeof this.action === 'function') {
                this.action();
            }
            this.open = false;
        },
        cancel() {
            this.open = false;
            this.action = null;
        },
    }));

    Alpine.data('pwaInstall', () => ({
        deferredPrompt: null,
        canInstall: false,
        installed: window.matchMedia('(display-mode: standalone)').matches,
        init() {
            window.addEventListener('beforeinstallprompt', (event) => {
                event.preventDefault();
                this.deferredPrompt = event;
                this.canInstall = true;
            });

            window.addEventListener('appinstalled', () => {
                this.canInstall = false;
                this.installed = true;
                this.deferredPrompt = null;
                Alpine.store('toast').show('SiKADO berhasil dipasang di perangkat Anda.');
            });
        },
        async install() {
            if (!this.deferredPrompt) {
                return;
            }

            this.deferredPrompt.prompt();
            await this.deferredPrompt.userChoice;
            this.deferredPrompt = null;
            this.canInstall = false;
        },
    }));
});

Alpine.start();

function consumePageFlash() {
    const el = document.getElementById('page-flash');

    if (! el) {
        return;
    }

    try {
        const data = JSON.parse(el.textContent || '{}');

        if (data.success) {
            Alpine.store('toast').show(data.success, 'success');
        }

        if (data.error) {
            Alpine.store('toast').show(data.error, 'error');
        }
    } catch {
        // Abaikan flash yang tidak valid.
    } finally {
        el.remove();
    }
}

document.addEventListener('DOMContentLoaded', () => {
    consumePageFlash();
});

window.copyToClipboard = async function (text, successMessage = 'Tautan berhasil disalin.') {
    try {
        await navigator.clipboard.writeText(text);
        Alpine.store('toast').show(successMessage);
    } catch {
        Alpine.store('toast').show('Gagal menyalin tautan.', 'error');
    }
};

window.submitWithLoading = function (event, message = 'Memproses...') {
    Alpine.store('loading').show(message);
};

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Ignore SW registration errors in local development.
        });
    });
}

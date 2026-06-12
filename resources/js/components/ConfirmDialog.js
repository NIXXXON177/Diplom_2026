class ConfirmDialog {
    static async confirm(message, options = {}) {
        const {
            title = 'Подтверждение',
            confirmText = 'Да',
            cancelText = 'Отмена',
            type = 'warning',
            confirmClass = 'bg-danger text-white hover:bg-danger/80'
        } = options;

        return new Promise(resolve => {
            const modal = document.getElementById('siteModal');
            if (!modal) {
                console.error('Modal element not found');
                resolve(false);
                return;
            }

            const icon = document.getElementById('siteModalIcon');
            const titleEl = document.getElementById('siteModalTitle');
            const msg = document.getElementById('siteModalMessage');
            const actions = document.getElementById('siteModalActions');

            const icons = {
                warning: '<svg class="w-6 h-6 text-warning" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                danger: '<svg class="w-6 h-6 text-danger" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>',
                info: '<svg class="w-6 h-6 text-info" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
            };

            const bgColors = {
                warning: 'bg-warning/20',
                danger: 'bg-danger/20',
                info: 'bg-info/20'
            };

            icon.className = `mx-auto mb-4 w-12 h-12 rounded-full flex items-center justify-center ${bgColors[type] || bgColors.warning}`;
            icon.innerHTML = icons[type] || icons.warning;
            titleEl.textContent = title;
            msg.textContent = message;
            actions.innerHTML = `
                <button class="px-5 py-2 bg-surface-lighter text-text-primary rounded-lg text-sm font-medium hover:bg-surface-border transition-colors" id="siteModalCancel">${cancelText}</button>
                <button class="px-5 py-2 ${confirmClass} rounded-lg text-sm font-medium transition-colors" id="siteModalConfirm">${confirmText}</button>
            `;

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const cleanup = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                document.getElementById('siteModalConfirm')?.removeEventListener('click', onConfirm);
                document.getElementById('siteModalCancel')?.removeEventListener('click', onCancel);
                document.getElementById('siteModalOverlay')?.removeEventListener('click', onCancel);
            };

            const onConfirm = () => {
                cleanup();
                resolve(true);
            };

            const onCancel = () => {
                cleanup();
                resolve(false);
            };

            document.getElementById('siteModalConfirm')?.addEventListener('click', onConfirm);
            document.getElementById('siteModalCancel')?.addEventListener('click', onCancel);
            document.getElementById('siteModalOverlay')?.addEventListener('click', onCancel);
        });
    }

    static initDeleteButtons() {
        document.querySelectorAll('[data-confirm-delete]').forEach(button => {
            button.addEventListener('click', async function(e) {
                e.preventDefault();
                const message = this.dataset.confirmDelete || 'Вы уверены, что хотите удалить этот элемент?';
                const confirmed = await this.constructor.confirm(message, {
                    type: 'danger',
                    title: 'Подтверждение удаления',
                    confirmText: 'Удалить',
                    cancelText: 'Отмена'
                });

                if (confirmed) {
                    const form = this.closest('form') || document.querySelector(this.dataset.formSelector);
                    if (form) {
                        form.submit();
                    } else if (this.dataset.href) {
                        window.location.href = this.dataset.href;
                    }
                }
            });
        });
    }
}

window.ConfirmDialog = ConfirmDialog;

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => ConfirmDialog.initDeleteButtons());
} else {
    ConfirmDialog.initDeleteButtons();
}

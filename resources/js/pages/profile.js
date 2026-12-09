export default function initProfile() {
    const pageRoot = document.querySelector('.profile-page');
    if (!pageRoot) {
        return;
    }

    const openButtons = pageRoot.querySelectorAll('[data-profile-modal-open]');
    let activeModal = null;
    let lastTrigger = null;

    const openModal = (modal, trigger = null) => {
        if (!modal) {
            return;
        }

        lastTrigger = trigger;
        activeModal = modal;
        modal.hidden = false;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';

        const firstInput = modal.querySelector('input:not([type="hidden"]), button, [tabindex]:not([tabindex="-1"])');
        if (firstInput) {
            firstInput.focus();
        }
    };

    const closeModal = (modal = activeModal) => {
        if (!modal) {
            return;
        }

        modal.classList.remove('is-open');
        modal.hidden = true;
        document.body.style.overflow = '';

        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }

        activeModal = null;
        lastTrigger = null;
    };

    openButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const targetId = button.dataset.profileModalOpen;
            const modal = targetId ? document.getElementById(targetId) : null;
            openModal(modal, button);
        });
    });

    pageRoot.querySelectorAll('.profile-modal').forEach((modal) => {
        modal.querySelectorAll('[data-profile-modal-close]').forEach((closeBtn) => {
            closeBtn.addEventListener('click', () => closeModal(modal));
        });

        modal.addEventListener('click', (event) => {
            if (event.target === modal) {
                closeModal(modal);
            }
        });

        if (modal.dataset.openOnLoad === 'true') {
            openModal(modal);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && activeModal) {
            closeModal(activeModal);
        }
    });
}

import Toast from '../components/toastComp/Toast';

export default function InitBiblioteca() {
    const root = document.querySelector('.library-page') || document.getElementById('library-page');
    if (!root) return;

    const filterBtns = Array.from(root.querySelectorAll('.filter-btn'));
    const form = root.querySelector('.library-search-bar');

    // Toggle dropdowns
    filterBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            const filterType = btn.dataset.filter;
            const menu = root.querySelector(`.filter-menu[data-menu="${filterType}"]`);
            if (!menu) return;

            const isAlreadyActive = menu.classList.contains('active');
            
            // Close all other menus
            root.querySelectorAll('.filter-menu').forEach(m => {
                if (m !== menu) m.classList.remove('active');
            });
            filterBtns.forEach(b => {
                if (b !== btn) b.classList.remove('active');
            });

            if (!isAlreadyActive) {
                menu.classList.add('active');
                btn.classList.add('active');
            } else {
                menu.classList.remove('active');
                btn.classList.remove('active');
            }
        });
    });

    // Close menus on click outside
    document.addEventListener('click', () => {
        root.querySelectorAll('.filter-menu').forEach(m => m.classList.remove('active'));
        filterBtns.forEach(b => b.classList.remove('active'));
    });

    // Handle option selection
    const optionBtns = Array.from(root.querySelectorAll('.filter-select-option'));
    optionBtns.forEach(opt => {
        opt.addEventListener('click', (e) => {
            e.stopPropagation();
            const filterName = opt.dataset.filterName;
            const filterValue = opt.dataset.value;

            // Find matching hidden input
            const hiddenInput = form.querySelector(`input[name="${filterName}"]`);
            if (hiddenInput) {
                hiddenInput.value = filterValue;
            }

            // Submit form
            form.submit();
        });
    });
}





// Função para favoritar/desfavoritar (aplica apenas em .favorite-btn)
document.addEventListener('click', async e => {
    const btn = e.target.closest('.favorite-btn[data-filme-id]');
    if (!btn || btn.disabled) return;

    const filmeId = btn.dataset.filmeId;
    const isFavorited = btn.classList.contains('favorited');

    btn.disabled = true;

    try {
        const csrfToken = document
            .querySelector('meta[name="csrf-token"]')
            ?.getAttribute('content');

        const response = await fetch(`/filmes/${filmeId}/favorito`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
            body: JSON.stringify({ favorito: !isFavorited }),
        });

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        const nextState = Boolean(data.favorito);
        btn.classList.toggle('favorited', nextState);
        btn.setAttribute('aria-pressed', String(nextState));
        btn.setAttribute(
            'aria-label',
            nextState ? 'Remover dos favoritos' : 'Adicionar aos favoritos'
        );
    } catch (err) {
        console.error('Falha ao atualizar favorito', err);
        Toast.show({
            type: 'error',
            message: 'Não foi possível atualizar favorito. Tente novamente.',
        });
    } finally {
        btn.disabled = false;
    }
});

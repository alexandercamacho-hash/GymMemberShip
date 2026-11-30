document.addEventListener('DOMContentLoaded', () => {
    // Auto-dismiss alerts after 5 seconds.
    document.querySelectorAll('.alert:not(.alert-danger):not(.alert-static)').forEach((alert) => {
        setTimeout(() => {
            const instance = bootstrap.Alert.getOrCreateInstance(alert);
            instance.close();
        }, 5000);
    });

    // Confirm destructive actions.
    document.querySelectorAll('[data-confirm]').forEach((el) => {
        el.addEventListener('click', (event) => {
            if (!window.confirm(el.dataset.confirm || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    // Filter dashboard tables from the top-bar search.
    const dashSearch = document.querySelector('[data-dashboard-search]');
    const searchRows = Array.from(document.querySelectorAll('[data-search-row]'));
    if (dashSearch && searchRows.length) {
        const applyFilter = () => {
            const term = dashSearch.value.trim().toLowerCase();
            searchRows.forEach((row) => {
                row.hidden = term !== '' && !row.textContent.toLowerCase().includes(term);
            });
        };
        dashSearch.addEventListener('input', applyFilter);
        dashSearch.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                dashSearch.value = '';
                applyFilter();
            }
        });
    }
});

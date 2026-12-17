/**
 * Client-side interactivity for the Book Library application:
 * 1. Automatic progress percentage calculation on cards and Add/Update forms.
 * 2. Live search and reading-status filtering over rendered book cards.
 * 3. Inline edit-form toggles.
 * 4. Delete confirmation dialogs before submitting delete requests.
 */

document.addEventListener('DOMContentLoaded', () => {
    syncCardProgress();
    initFormProgressSync();
    initLiveSearch();
    initEditToggles();
    initDeleteConfirmations();
});

/**
 * Calculates a bounded integer percentage (0-100) from pagesRead and totalPages.
 */
function calculateProgressPercent(pagesRead, totalPages) {
    const read = Number.parseInt(pagesRead, 10);
    const total = Number.parseInt(totalPages, 10);

    if (!Number.isFinite(total) || total <= 0 || !Number.isFinite(read) || read <= 0) {
        return 0;
    }

    const clamped = Math.min(read, total);
    return Math.round((clamped / total) * 100);
}

/**
 * Synchronizes each rendered book card's progress bar width and percentage label
 * from its data-pages-read and data-total-pages attributes.
 */
function syncCardProgress() {
    const cards = document.querySelectorAll('.book-card');
    cards.forEach((card) => {
        const percent = calculateProgressPercent(card.dataset.pagesRead, card.dataset.totalPages);
        const percentEl = card.querySelector('.progress-percent');
        const trackEl = card.querySelector('.progress-track');
        const fillEl = card.querySelector('.progress-fill');

        if (percentEl) {
            percentEl.textContent = `${percent}%`;
        }
        if (trackEl) {
            trackEl.setAttribute('aria-valuenow', String(percent));
        }
        if (fillEl) {
            fillEl.style.width = `${percent}%`;
            fillEl.classList.toggle('is-complete', percent === 100);
        }
    });
}

/**
 * Wires automatic progress calculation and status/page synchronization on every
 * Add Book and Update Book form.
 */
function initFormProgressSync() {
    const forms = document.querySelectorAll('.js-progress-form');

    forms.forEach((form) => {
        const totalInput = form.querySelector('input[name="total_pages"]');
        const readInput = form.querySelector('input[name="pages_read"]');
        const statusSelect = form.querySelector('select[name="status"]');
        const previewText = form.querySelector('.js-progress-preview-text');
        const previewFill = form.querySelector('.js-progress-preview-fill');
        const warningEl = form.querySelector('.js-progress-warning');

        if (!totalInput || !readInput || !statusSelect) {
            return;
        }

        const updatePreview = (source) => {
            const total = Number.parseInt(totalInput.value, 10) || 0;
            if (total > 0) {
                readInput.max = String(total);
            } else {
                readInput.removeAttribute('max');
            }

            // Keep pages_read aligned when the user selects a terminal status or edits total pages while Completed.
            if (source === 'status' || (source === 'total' && statusSelect.value === 'Completed')) {
                if (statusSelect.value === 'Completed' && total > 0) {
                    readInput.value = String(total);
                } else if (statusSelect.value === 'To Read') {
                    readInput.value = '0';
                }
            }

            const read = Number.parseInt(readInput.value, 10) || 0;
            const exceedsTotal = total > 0 && read > total && statusSelect.value === 'Reading';

            if (warningEl) {
                warningEl.hidden = !exceedsTotal;
                warningEl.textContent = exceedsTotal
                    ? 'Pages read cannot exceed total pages.'
                    : '';
            }

            const percent = calculateProgressPercent(read, total);
            if (previewText) {
                previewText.textContent = `${percent}%`;
            }
            if (previewFill) {
                previewFill.style.width = `${percent}%`;
                previewFill.classList.toggle('is-complete', percent === 100);
            }
        };

        totalInput.addEventListener('input', () => updatePreview('total'));
        readInput.addEventListener('input', () => updatePreview('read'));
        statusSelect.addEventListener('change', () => updatePreview('status'));

        updatePreview('init');
    });
}

/**
 * Filters rendered book cards live by title/author query and selected status.
 */
function initLiveSearch() {
    const searchInput = document.getElementById('search-input');
    const statusFilter = document.getElementById('status-filter');
    const resultsCount = document.getElementById('results-count');
    const noResultsMsg = document.getElementById('no-results-message');
    const cards = Array.from(document.querySelectorAll('.book-card'));

    if (!searchInput || !statusFilter || cards.length === 0) {
        return;
    }

    const applyFilters = () => {
        const query = searchInput.value.trim().toLowerCase();
        const selectedStatus = statusFilter.value;
        let visibleCount = 0;

        cards.forEach((card) => {
            const title = card.dataset.title || '';
            const author = card.dataset.author || '';
            const status = card.dataset.status || '';

            const matchesQuery = query === '' || title.includes(query) || author.includes(query);
            const matchesStatus = selectedStatus === '' || status === selectedStatus;
            const isVisible = matchesQuery && matchesStatus;

            card.hidden = !isVisible;
            if (isVisible) {
                visibleCount++;
            }
        });

        if (resultsCount) {
            resultsCount.textContent = `Showing ${visibleCount} of ${cards.length} books`;
        }
        if (noResultsMsg) {
            noResultsMsg.hidden = visibleCount > 0;
        }
    };

    searchInput.addEventListener('input', applyFilters);
    statusFilter.addEventListener('change', applyFilters);
}

/**
 * Toggles inline Update Book forms inside each book card.
 */
function initEditToggles() {
    const toggleButtons = document.querySelectorAll('.js-toggle-edit');

    toggleButtons.forEach((button) => {
        const formId = button.getAttribute('aria-controls');
        const editForm = formId ? document.getElementById(formId) : null;
        if (!editForm) {
            return;
        }

        const setExpanded = (open) => {
            editForm.hidden = !open;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.textContent = open ? 'Close' : 'Edit';
        };

        button.addEventListener('click', () => {
            setExpanded(editForm.hidden);
        });

        const cancelButton = editForm.querySelector('.js-cancel-edit');
        if (cancelButton) {
            cancelButton.addEventListener('click', () => setExpanded(false));
        }
    });
}

/**
 * Intercepts delete form submissions and asks for confirmation with the book title.
 */
function initDeleteConfirmations() {
    const deleteForms = document.querySelectorAll('.delete-book-form');

    deleteForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const title = form.dataset.bookTitle || 'this book';
            const confirmed = window.confirm(
                `Delete "${title}" and all of its notes? This action cannot be undone.`
            );

            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
}

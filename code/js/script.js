/**
 * Client-side interactivity for the Book Library application:
 * 1. Automatic progress percentage calculation on rows and Add/Update forms.
 * 2. Live search and reading-status filtering over rendered book rows.
 * 3. Collapsible Add Book, Edit, and Notes drawers with Escape and focus management.
 * 4. Delete confirmation dialogs, submit loading states, and flash dismissal.
 */

document.addEventListener('DOMContentLoaded', () => {
    syncCardProgress();
    initFormProgressSync();
    initLiveSearch();
    initAddBookToggle();
    initEditToggles();
    initNotesToggles();
    initDeleteConfirmations();
    initSubmitLoadingStates();
    initFlashMessage();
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
 * Synchronizes each rendered book row's progress bar width and percentage label
 * from its data-pages-read and data-total-pages attributes.
 */
function syncCardProgress() {
    const rows = document.querySelectorAll('.book-row');
    rows.forEach((row) => {
        const percent = calculateProgressPercent(row.dataset.pagesRead, row.dataset.totalPages);
        const percentEl = row.querySelector('.progress-percent');
        const trackEl = row.querySelector('.progress-track');
        const fillEl = row.querySelector('.progress-fill');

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

            // Keep pages_read aligned on initial render, status change, or total edit while Completed.
            if (
                source === 'init' ||
                source === 'status' ||
                (source === 'total' && statusSelect.value === 'Completed')
            ) {
                if (statusSelect.value === 'Completed' && total > 0) {
                    readInput.value = String(total);
                } else if (statusSelect.value === 'To Read') {
                    readInput.value = '0';
                }
            }

            const currentRead = Number.parseInt(readInput.value, 10) || 0;

            // Keep reading status bidirectionally consistent when the user edits pages_read.
            if (source === 'read') {
                if (currentRead <= 0) {
                    if (statusSelect.value === 'Completed') {
                        statusSelect.value = 'To Read';
                    }
                } else if (total > 0 && currentRead === total) {
                    statusSelect.value = 'Completed';
                } else if (total > 0 && currentRead > total) {
                    if (statusSelect.value !== 'Reading') {
                        statusSelect.value = 'Reading';
                    }
                } else if (statusSelect.value === 'To Read' || statusSelect.value === 'Completed') {
                    statusSelect.value = 'Reading';
                }
            }

            const read = Number.parseInt(readInput.value, 10) || 0;
            const exceedsTotal = total > 0 && read > total;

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
        form.addEventListener('reset', () => {
            window.setTimeout(() => updatePreview('init'), 0);
        });
        // Re-sync terminal status/pages if the browser restores form inputs from bfcache.
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                updatePreview('init');
            }
        });

        updatePreview('init');
    });
}

/**
 * Filters rendered book rows live by title/author query and selected status.
 */
function initLiveSearch() {
    const searchInput = document.getElementById('search-input');
    const statusFilter = document.getElementById('status-filter');
    const resultsCount = document.getElementById('results-count');
    const noResultsMsg = document.getElementById('no-results-message');
    const clearFiltersBtn = document.querySelector('.js-clear-filters');
    const rows = Array.from(document.querySelectorAll('.book-row'));

    if (!searchInput || !statusFilter || rows.length === 0) {
        return;
    }

    const applyFilters = () => {
        const query = searchInput.value.trim().toLowerCase();
        const selectedStatus = statusFilter.value;
        let visibleCount = 0;

        rows.forEach((row) => {
            const title = row.dataset.title || '';
            const author = row.dataset.author || '';
            const status = row.dataset.status || '';

            const matchesQuery = query === '' || title.includes(query) || author.includes(query);
            const matchesStatus = selectedStatus === '' || status === selectedStatus;
            const isVisible = matchesQuery && matchesStatus;

            row.hidden = !isVisible;
            if (isVisible) {
                visibleCount++;
            }
        });

        if (resultsCount) {
            const noun = rows.length === 1 ? 'book' : 'books';
            resultsCount.textContent = `Showing ${visibleCount} of ${rows.length} ${noun}`;
        }
        if (noResultsMsg) {
            noResultsMsg.hidden = visibleCount > 0;
        }
    };

    searchInput.addEventListener('input', applyFilters);
    statusFilter.addEventListener('change', applyFilters);

    if (clearFiltersBtn) {
        clearFiltersBtn.addEventListener('click', () => {
            searchInput.value = '';
            statusFilter.value = '';
            applyFilters();
            searchInput.focus();
        });
    }
}

/**
 * Toggles the collapsible Add Book drawer from the masthead CTA.
 */
function initAddBookToggle() {
    const toggleButton = document.querySelector('.js-toggle-add');
    const addPanel = document.getElementById('add-book-panel');

    if (!toggleButton || !addPanel) {
        return;
    }

    const addForm = addPanel.querySelector('form');
    const cancelButton = addPanel.querySelector('.js-cancel-add');

    const setExpanded = (open, restoreFocus = false) => {
        if (!open && addForm) {
            addForm.reset();
        }
        addPanel.hidden = !open;
        toggleButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggleButton.textContent = open ? 'Close Form' : 'Add Book';

        if (open) {
            const titleInput = addPanel.querySelector('input[name="title"]');
            if (titleInput) {
                titleInput.focus();
            }
        } else if (restoreFocus) {
            toggleButton.focus();
        }
    };

    toggleButton.addEventListener('click', () => {
        setExpanded(addPanel.hidden);
    });

    if (cancelButton) {
        cancelButton.addEventListener('click', () => setExpanded(false, true));
    }

    addPanel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            setExpanded(false, true);
        }
    });
}

/**
 * Toggles inline Update Book drawers inside each book row.
 */
function initEditToggles() {
    const toggleButtons = document.querySelectorAll('.js-toggle-edit');

    toggleButtons.forEach((button) => {
        const formId = button.getAttribute('aria-controls');
        const editForm = formId ? document.getElementById(formId) : null;
        if (!editForm) {
            return;
        }

        const setExpanded = (open, restoreFocus = false) => {
            if (!open) {
                editForm.reset();
            }
            editForm.hidden = !open;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');
            button.textContent = open ? 'Close' : 'Edit';

            if (open) {
                const titleInput = editForm.querySelector('input[name="title"]');
                if (titleInput) {
                    titleInput.focus();
                }
            } else if (restoreFocus) {
                button.focus();
            }
        };

        button.addEventListener('click', () => {
            setExpanded(editForm.hidden);
        });

        const cancelButton = editForm.querySelector('.js-cancel-edit');
        if (cancelButton) {
            cancelButton.addEventListener('click', () => setExpanded(false, true));
        }

        editForm.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                setExpanded(false, true);
            }
        });
    });
}

/**
 * Toggles inline Reading Notes drawers inside each book row.
 */
function initNotesToggles() {
    const toggleButtons = document.querySelectorAll('.js-toggle-notes');

    toggleButtons.forEach((button) => {
        const panelId = button.getAttribute('aria-controls');
        const notesPanel = panelId ? document.getElementById(panelId) : null;
        if (!notesPanel) {
            return;
        }

        const setExpanded = (open, restoreFocus = false) => {
            notesPanel.hidden = !open;
            button.setAttribute('aria-expanded', open ? 'true' : 'false');

            if (!open && restoreFocus) {
                button.focus();
            }
        };

        button.addEventListener('click', () => {
            setExpanded(notesPanel.hidden);
        });

        notesPanel.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                setExpanded(false, true);
            }
        });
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

/**
 * Prevents duplicate submissions and shows a loading label while POST forms submit.
 */
function initSubmitLoadingStates() {
    const forms = document.querySelectorAll('.book-form, .update-book-form, .add-note-form');

    forms.forEach((form) => {
        form.addEventListener('submit', () => {
            const submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton || submitButton.disabled) {
                return;
            }
            submitButton.disabled = true;
            if (form.dataset.loadingText) {
                submitButton.textContent = form.dataset.loadingText;
            }
        });
    });
}

/**
 * Wires flash banner dismissal and removes transient msg/type query parameters
 * from the URL so reloads do not replay stale feedback.
 */
function initFlashMessage() {
    const flash = document.querySelector('.flash-message');
    const dismissBtn = document.querySelector('.js-dismiss-flash');

    if (dismissBtn && flash) {
        dismissBtn.addEventListener('click', () => {
            flash.remove();
        });
    }

    const url = new URL(window.location.href);
    if (url.searchParams.has('msg') || url.searchParams.has('type')) {
        url.searchParams.delete('msg');
        url.searchParams.delete('type');
        const cleanSearch = url.searchParams.toString();
        const cleanUrl = url.pathname + (cleanSearch ? `?${cleanSearch}` : '') + url.hash;
        window.history.replaceState(null, '', cleanUrl);
    }
}

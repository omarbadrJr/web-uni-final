<?php
/**
 * Main Book Library page.
 * Queries books and notes from MySQL, groups notes per book, and renders the
 * add-book drawer, live search/filter controls, reading ledger rows, edit forms, and notes.
 */

require_once __DIR__ . '/db.php';

/**
 * Escapes text safely for HTML attribute and element output.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Maps a reading status string to its CSS modifier class.
 */
function statusTagClass(string $status): string
{
    $map = [
        'To Read' => 'status-to-read',
        'Reading' => 'status-reading',
        'Completed' => 'status-completed',
    ];

    return $map[$status] ?? 'status-to-read';
}

// Fetch all books newest-first so newly added entries appear immediately at the top.
$booksStmt = $pdo->query(
    'SELECT id, title, author, total_pages, pages_read, status, created_at
     FROM books
     ORDER BY id DESC'
);
$books = $booksStmt->fetchAll();

// Fetch all notes newest-first and group them by book_id for O(1) lookup per row.
$notesStmt = $pdo->query(
    'SELECT id, book_id, note_content, created_at
     FROM notes
     ORDER BY created_at DESC, id DESC'
);
$allNotes = $notesStmt->fetchAll();

$notesByBook = [];
foreach ($allNotes as $note) {
    $notesByBook[(int) $note['book_id']][] = $note;
}

// Compute summary counts across reading states for the masthead summary line.
$counts = [
    'total' => count($books),
    'To Read' => 0,
    'Reading' => 0,
    'Completed' => 0,
];
foreach ($books as $book) {
    $bookStatus = $book['status'];
    if (isset($counts[$bookStatus])) {
        $counts[$bookStatus]++;
    }
}

// Read and validate optional flash feedback returned after a POST/Redirect/Get action.
$flashMessage = trim($_GET['msg'] ?? '');
$flashType = ($_GET['type'] ?? '') === 'error' ? 'error' : 'success';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Library</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="page-shell">
        <header class="site-header">
            <div class="header-copy">
                <h1>Book Library</h1>
                <ul class="summary-line" aria-label="Library summary">
                    <li><strong><?= $counts['total'] ?></strong> <?= $counts['total'] === 1 ? 'book' : 'books' ?></li>
                    <li class="summary-reading"><strong><?= $counts['Reading'] ?></strong> reading</li>
                    <li class="summary-completed"><strong><?= $counts['Completed'] ?></strong> completed</li>
                    <li class="summary-to-read"><strong><?= $counts['To Read'] ?></strong> to read</li>
                </ul>
            </div>
            <button
                type="button"
                class="btn btn-primary js-toggle-add"
                aria-expanded="<?= empty($books) ? 'true' : 'false' ?>"
                aria-controls="add-book-panel"
            ><?= empty($books) ? 'Close Form' : 'Add Book' ?></button>
        </header>

        <main>
            <?php if ($flashMessage !== ''): ?>
                <div class="flash-message <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>">
                    <span><?= e($flashMessage) ?></span>
                    <button type="button" class="flash-dismiss js-dismiss-flash" aria-label="Dismiss notification">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Collapsible Add Book Drawer -->
            <section
                id="add-book-panel"
                class="drawer add-book-drawer"
                aria-labelledby="add-book-heading"
                <?= empty($books) ? '' : 'hidden' ?>
            >
                <h2 id="add-book-heading">Add a Book</h2>
                <form action="add_book.php" method="POST" class="book-form js-progress-form" data-loading-text="Adding...">
                    <div class="form-grid">
                        <div class="field field-wide">
                            <label for="add-title">Title</label>
                            <input id="add-title" name="title" type="text" maxlength="255" required placeholder="e.g., Clean Code">
                        </div>
                        <div class="field field-wide">
                            <label for="add-author">Author</label>
                            <input id="add-author" name="author" type="text" maxlength="255" required placeholder="e.g., Robert C. Martin">
                        </div>
                        <div class="field">
                            <label for="add-total-pages">Total Pages</label>
                            <input id="add-total-pages" name="total_pages" type="number" min="1" step="1" required placeholder="464">
                        </div>
                        <div class="field">
                            <label for="add-pages-read">Pages Read</label>
                            <input id="add-pages-read" name="pages_read" type="number" min="0" step="1" value="0" required>
                        </div>
                        <div class="field">
                            <label for="add-status">Status</label>
                            <select id="add-status" name="status">
                                <option value="To Read">To Read</option>
                                <option value="Reading">Reading</option>
                                <option value="Completed">Completed</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-footer">
                        <div class="progress-preview">
                            <div class="progress-preview-meta">
                                <span>Progress preview</span>
                                <strong class="js-progress-preview-text">0%</strong>
                            </div>
                            <div class="progress-track">
                                <div class="progress-fill js-progress-preview-fill" style="width: 0%;"></div>
                            </div>
                            <p class="form-warning js-progress-warning" hidden></p>
                        </div>
                        <div class="drawer-actions">
                            <button type="submit" class="btn btn-primary">Add Book</button>
                            <button type="button" class="btn btn-ghost js-cancel-add">Cancel</button>
                        </div>
                    </div>
                </form>
            </section>

            <!-- Live Search and Status Filter Toolbar -->
            <section class="controls-bar" aria-label="Search and filter books">
                <div class="search-field">
                    <label for="search-input">Search</label>
                    <input id="search-input" type="search" placeholder="Title or author...">
                </div>
                <div class="filter-field">
                    <label for="status-filter">Status</label>
                    <select id="status-filter">
                        <option value="">All Statuses</option>
                        <option value="To Read">To Read</option>
                        <option value="Reading">Reading</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
                <p id="results-count" class="results-count" aria-live="polite" aria-atomic="true">
                    Showing <?= $counts['total'] ?> of <?= $counts['total'] ?> <?= $counts['total'] === 1 ? 'book' : 'books' ?>
                </p>
            </section>

            <!-- Ruled Reading Ledger -->
            <?php if (empty($books)): ?>
                <div class="empty-state">
                    <p>Your library is empty. Add your first book above.</p>
                </div>
            <?php else: ?>
                <section class="book-list" id="book-grid" aria-labelledby="library-heading">
                    <h2 id="library-heading" class="sr-only">Books in Library</h2>
                    <?php foreach ($books as $book): ?>
                        <?php
                        $bookId = (int) $book['id'];
                        $totalPages = (int) $book['total_pages'];
                        $pagesRead = (int) $book['pages_read'];
                        $progressPercent = $totalPages > 0
                            ? (int) round(min($pagesRead, $totalPages) / $totalPages * 100)
                            : 0;
                        $bookNotes = $notesByBook[$bookId] ?? [];
                        $statusClass = statusTagClass($book['status']);
                        ?>
                        <article
                            class="book-row"
                            id="book-<?= $bookId ?>"
                            data-title="<?= e(strtolower($book['title'])) ?>"
                            data-author="<?= e(strtolower($book['author'])) ?>"
                            data-status="<?= e($book['status']) ?>"
                            data-total-pages="<?= $totalPages ?>"
                            data-pages-read="<?= $pagesRead ?>"
                        >
                            <div class="book-row-top">
                                <div class="book-identity">
                                    <h3><?= e($book['title']) ?></h3>
                                    <p class="book-author"><?= e($book['author']) ?></p>
                                </div>
                                <div class="book-meta">
                                    <span class="status-tag <?= e($statusClass) ?>"><?= e($book['status']) ?></span>
                                    <span class="progress-summary">
                                        <?= $pagesRead ?> / <?= $totalPages ?> pages (<strong class="progress-percent"><?= $progressPercent ?>%</strong>)
                                    </span>
                                </div>
                            </div>

                            <div
                                class="progress-track"
                                role="progressbar"
                                aria-label="Reading progress for <?= e($book['title']) ?>"
                                aria-valuenow="<?= $progressPercent ?>"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                <div
                                    class="progress-fill<?= $progressPercent === 100 ? ' is-complete' : '' ?>"
                                    style="width: <?= $progressPercent ?>%;"
                                ></div>
                            </div>

                            <div class="book-actions">
                                <button
                                    type="button"
                                    class="btn-link js-toggle-notes"
                                    aria-expanded="false"
                                    aria-controls="notes-panel-<?= $bookId ?>"
                                >
                                    Notes (<?= count($bookNotes) ?>)
                                </button>
                                <button
                                    type="button"
                                    class="btn-link js-toggle-edit"
                                    aria-expanded="false"
                                    aria-controls="edit-form-<?= $bookId ?>"
                                >
                                    Edit
                                </button>
                                <form
                                    action="delete_book.php"
                                    method="POST"
                                    class="delete-book-form"
                                    data-book-title="<?= e($book['title']) ?>"
                                >
                                    <input type="hidden" name="id" value="<?= $bookId ?>">
                                    <button type="submit" class="btn-link btn-link-danger">Delete</button>
                                </form>
                            </div>

                            <!-- Collapsible Edit Book Drawer -->
                            <form
                                id="edit-form-<?= $bookId ?>"
                                action="update_book.php"
                                method="POST"
                                class="drawer update-book-form js-progress-form"
                                data-loading-text="Saving..."
                                hidden
                            >
                                <input type="hidden" name="id" value="<?= $bookId ?>">
                                <div class="edit-grid">
                                    <div class="field field-span-2">
                                        <label for="edit-title-<?= $bookId ?>">Title</label>
                                        <input
                                            id="edit-title-<?= $bookId ?>"
                                            name="title"
                                            type="text"
                                            maxlength="255"
                                            required
                                            value="<?= e($book['title']) ?>"
                                        >
                                    </div>
                                    <div class="field field-span-2">
                                        <label for="edit-author-<?= $bookId ?>">Author</label>
                                        <input
                                            id="edit-author-<?= $bookId ?>"
                                            name="author"
                                            type="text"
                                            maxlength="255"
                                            required
                                            value="<?= e($book['author']) ?>"
                                        >
                                    </div>
                                    <div class="field">
                                        <label for="edit-total-<?= $bookId ?>">Total Pages</label>
                                        <input
                                            id="edit-total-<?= $bookId ?>"
                                            name="total_pages"
                                            type="number"
                                            min="1"
                                            step="1"
                                            required
                                            value="<?= $totalPages ?>"
                                        >
                                    </div>
                                    <div class="field">
                                        <label for="edit-read-<?= $bookId ?>">Pages Read</label>
                                        <input
                                            id="edit-read-<?= $bookId ?>"
                                            name="pages_read"
                                            type="number"
                                            min="0"
                                            max="<?= $totalPages ?>"
                                            step="1"
                                            required
                                            value="<?= $pagesRead ?>"
                                        >
                                    </div>
                                    <div class="field field-span-2">
                                        <label for="edit-status-<?= $bookId ?>">Status</label>
                                        <select id="edit-status-<?= $bookId ?>" name="status">
                                            <option value="To Read" <?= $book['status'] === 'To Read' ? 'selected' : '' ?>>To Read</option>
                                            <option value="Reading" <?= $book['status'] === 'Reading' ? 'selected' : '' ?>>Reading</option>
                                            <option value="Completed" <?= $book['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="progress-preview edit-preview">
                                    <div class="progress-preview-meta">
                                        <span>Updated progress</span>
                                        <strong class="js-progress-preview-text"><?= $progressPercent ?>%</strong>
                                    </div>
                                    <div class="progress-track">
                                        <div
                                            class="progress-fill js-progress-preview-fill<?= $progressPercent === 100 ? ' is-complete' : '' ?>"
                                            style="width: <?= $progressPercent ?>%;"
                                        ></div>
                                    </div>
                                    <p class="form-warning js-progress-warning" hidden></p>
                                </div>

                                <div class="drawer-actions">
                                    <button type="submit" class="btn btn-primary">Save Changes</button>
                                    <button type="button" class="btn btn-ghost js-cancel-edit">Cancel</button>
                                </div>
                            </form>

                            <!-- Collapsible Notes Drawer -->
                            <section
                                id="notes-panel-<?= $bookId ?>"
                                class="drawer notes-panel"
                                aria-label="Notes for <?= e($book['title']) ?>"
                                hidden
                            >
                                <h4 class="notes-heading">Reading Notes (<?= count($bookNotes) ?>)</h4>

                                <?php if (empty($bookNotes)): ?>
                                    <p class="notes-empty">No notes yet.</p>
                                <?php else: ?>
                                    <ul class="notes-list">
                                        <?php foreach ($bookNotes as $note): ?>
                                            <li class="note-item">
                                                <p class="note-text"><?= nl2br(e($note['note_content'])) ?></p>
                                                <time class="note-time" datetime="<?= e($note['created_at']) ?>">
                                                    <?= e(date('M j, Y H:i', strtotime($note['created_at']))) ?>
                                                </time>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>

                                <form action="add_note.php" method="POST" class="add-note-form" data-loading-text="Saving...">
                                    <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                    <div class="field">
                                        <label for="note-input-<?= $bookId ?>">Add a note</label>
                                        <textarea
                                            id="note-input-<?= $bookId ?>"
                                            name="note_content"
                                            rows="2"
                                            required
                                            placeholder="Write a reading note..."
                                        ></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-secondary">Save Note</button>
                                </form>
                            </section>
                        </article>
                    <?php endforeach; ?>
                </section>
                <div id="no-results-message" class="empty-state" hidden>
                    <p>No books match your search or filter.</p>
                    <button type="button" class="btn btn-outline js-clear-filters">Clear filters</button>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="js/script.js?v=<?= filemtime(__DIR__ . '/js/script.js') ?>"></script>
</body>
</html>

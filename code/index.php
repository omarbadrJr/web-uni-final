<?php
/**
 * Main Book Library page.
 * Queries books and notes from MySQL, groups notes per book, and renders the
 * add-book form, live search/filter controls, book cards, edit forms, and notes.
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
function statusBadgeClass(string $status): string
{
    $map = [
        'To Read' => 'badge-to-read',
        'Reading' => 'badge-reading',
        'Completed' => 'badge-completed',
    ];

    return $map[$status] ?? 'badge-to-read';
}

// Fetch all books newest-first so newly added entries appear immediately at the top.
$booksStmt = $pdo->query(
    'SELECT id, title, author, total_pages, pages_read, status, created_at
     FROM books
     ORDER BY id DESC'
);
$books = $booksStmt->fetchAll();

// Fetch all notes newest-first and group them by book_id for O(1) lookup per card.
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

// Compute summary counts across reading states for the header overview strip.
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
                <p class="eyebrow">Personal Reading Tracker</p>
                <h1>Book Library</h1>
                <p class="subtitle">Track titles, monitor page progress, and keep reading notes organized by book.</p>
            </div>
            <div class="stats-strip" aria-label="Library summary">
                <div class="stat-pill">
                    <span class="stat-value"><?= $counts['total'] ?></span>
                    <span class="stat-label">Total</span>
                </div>
                <div class="stat-pill stat-reading">
                    <span class="stat-value"><?= $counts['Reading'] ?></span>
                    <span class="stat-label">Reading</span>
                </div>
                <div class="stat-pill stat-completed">
                    <span class="stat-value"><?= $counts['Completed'] ?></span>
                    <span class="stat-label">Completed</span>
                </div>
                <div class="stat-pill stat-to-read">
                    <span class="stat-value"><?= $counts['To Read'] ?></span>
                    <span class="stat-label">To Read</span>
                </div>
            </div>
        </header>

        <?php if ($flashMessage !== ''): ?>
            <div class="flash-message <?= $flashType === 'error' ? 'flash-error' : 'flash-success' ?>" role="status">
                <?= e($flashMessage) ?>
            </div>
        <?php endif; ?>

        <!-- Add Book Form Panel -->
        <section class="panel add-book-panel" aria-labelledby="add-book-heading">
            <div class="panel-header">
                <h2 id="add-book-heading">Add a New Book</h2>
                <p class="panel-hint">Progress percentage calculates automatically as you enter pages and status.</p>
            </div>
            <form action="add_book.php" method="POST" class="book-form js-progress-form">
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
                    <button type="submit" class="btn btn-primary">Add Book</button>
                </div>
            </form>
        </section>

        <!-- Live Search and Status Filter Controls -->
        <section class="controls-bar" aria-label="Search and filter books">
            <div class="search-field">
                <label for="search-input">Search Library</label>
                <input id="search-input" type="search" placeholder="Search by title or author...">
            </div>
            <div class="filter-field">
                <label for="status-filter">Filter by Status</label>
                <select id="status-filter">
                    <option value="">All Statuses</option>
                    <option value="To Read">To Read</option>
                    <option value="Reading">Reading</option>
                    <option value="Completed">Completed</option>
                </select>
            </div>
            <p id="results-count" class="results-count">
                Showing <?= $counts['total'] ?> of <?= $counts['total'] ?> books
            </p>
        </section>

        <!-- Library Card Grid -->
        <?php if (empty($books)): ?>
            <p class="empty-state">Your library is empty. Add your first book using the form above.</p>
        <?php else: ?>
            <section class="book-grid" id="book-grid" aria-label="Books in library">
                <?php foreach ($books as $book): ?>
                    <?php
                    $bookId = (int) $book['id'];
                    $totalPages = (int) $book['total_pages'];
                    $pagesRead = (int) $book['pages_read'];
                    $progressPercent = $totalPages > 0
                        ? (int) round(min($pagesRead, $totalPages) / $totalPages * 100)
                        : 0;
                    $bookNotes = $notesByBook[$bookId] ?? [];
                    $badgeClass = statusBadgeClass($book['status']);
                    ?>
                    <article
                        class="book-card"
                        id="book-<?= $bookId ?>"
                        data-title="<?= e(strtolower($book['title'])) ?>"
                        data-author="<?= e(strtolower($book['author'])) ?>"
                        data-status="<?= e($book['status']) ?>"
                        data-total-pages="<?= $totalPages ?>"
                        data-pages-read="<?= $pagesRead ?>"
                    >
                        <div class="card-header">
                            <div class="card-title-group">
                                <h3><?= e($book['title']) ?></h3>
                                <p class="book-author">by <?= e($book['author']) ?></p>
                            </div>
                            <span class="status-badge <?= e($badgeClass) ?>">
                                <?= e($book['status']) ?>
                            </span>
                        </div>

                        <div class="progress-block">
                            <div class="progress-meta">
                                <span><?= $pagesRead ?> / <?= $totalPages ?> pages</span>
                                <strong class="progress-percent"><?= $progressPercent ?>%</strong>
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
                        </div>

                        <div class="card-actions">
                            <button
                                type="button"
                                class="btn btn-outline js-toggle-edit"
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
                                <button type="submit" class="btn btn-danger">Delete</button>
                            </form>
                        </div>

                        <!-- Inline Update Book Form (toggled via JS) -->
                        <form
                            id="edit-form-<?= $bookId ?>"
                            action="update_book.php"
                            method="POST"
                            class="update-book-form js-progress-form"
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

                            <div class="edit-actions">
                                <button type="submit" class="btn btn-primary">Save Changes</button>
                                <button type="button" class="btn btn-outline js-cancel-edit">Cancel</button>
                            </div>
                        </form>

                        <!-- Notes Section for this Book -->
                        <section class="notes-section" aria-label="Notes for <?= e($book['title']) ?>">
                            <h4 class="notes-heading">Notes (<?= count($bookNotes) ?>)</h4>

                            <?php if (empty($bookNotes)): ?>
                                <p class="notes-empty">No notes yet for this book.</p>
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

                            <form action="add_note.php" method="POST" class="add-note-form">
                                <input type="hidden" name="book_id" value="<?= $bookId ?>">
                                <label class="sr-only" for="note-input-<?= $bookId ?>">
                                    Add a note for <?= e($book['title']) ?>
                                </label>
                                <textarea
                                    id="note-input-<?= $bookId ?>"
                                    name="note_content"
                                    rows="2"
                                    required
                                    placeholder="Write a reading note..."
                                ></textarea>
                                <button type="submit" class="btn btn-secondary">Add Note</button>
                            </form>
                        </section>
                    </article>
                <?php endforeach; ?>
            </section>
            <p id="no-results-message" class="empty-state" hidden>No books match your search or filter criteria.</p>
        <?php endif; ?>
    </div>

    <script src="js/script.js"></script>
</body>
</html>

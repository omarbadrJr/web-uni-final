<?php
/**
 * Handles POST submissions from a book card's inline Update Book form.
 * Validates the target book ID and fields, enforces progress rules, updates MySQL, and redirects.
 */

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$totalPages = filter_input(INPUT_POST, 'total_pages', FILTER_VALIDATE_INT);
$pagesReadRaw = $_POST['pages_read'] ?? '0';
$pagesRead = filter_var($pagesReadRaw === '' ? '0' : $pagesReadRaw, FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? 'To Read';
$allowedStatuses = ['To Read', 'Reading', 'Completed'];

if ($id === false || $id <= 0) {
    header('Location: index.php?type=error&msg=' . urlencode('Invalid book identifier.'));
    exit;
}

if ($title === '' || $author === '') {
    header('Location: index.php?type=error&msg=' . urlencode('Title and author are required.') . "#book-{$id}");
    exit;
}

if ($totalPages === false || $totalPages <= 0) {
    header('Location: index.php?type=error&msg=' . urlencode('Total pages must be a positive whole number.') . "#book-{$id}");
    exit;
}

if ($pagesRead === false || $pagesRead < 0) {
    header('Location: index.php?type=error&msg=' . urlencode('Pages read must be zero or a positive whole number.') . "#book-{$id}");
    exit;
}

if (!in_array($status, $allowedStatuses, true)) {
    header('Location: index.php?type=error&msg=' . urlencode('Invalid reading status selected.') . "#book-{$id}");
    exit;
}

// Keep pages_read synchronized with Completed and To Read states.
if ($status === 'Completed') {
    $pagesRead = $totalPages;
} elseif ($status === 'To Read') {
    $pagesRead = 0;
} elseif ($pagesRead > $totalPages) {
    header('Location: index.php?type=error&msg=' . urlencode('Pages read cannot exceed total pages.') . "#book-{$id}");
    exit;
}

try {
    // Verify the record exists so nonexistent IDs produce an explicit error message.
    $existsStmt = $pdo->prepare('SELECT id FROM books WHERE id = :id');
    $existsStmt->execute([':id' => $id]);
    if (!$existsStmt->fetch()) {
        header('Location: index.php?type=error&msg=' . urlencode('Book not found.'));
        exit;
    }

    $stmt = $pdo->prepare(
        'UPDATE books
         SET title = :title,
             author = :author,
             total_pages = :total_pages,
             pages_read = :pages_read,
             status = :status
         WHERE id = :id'
    );
    $stmt->execute([
        ':id' => $id,
        ':title' => $title,
        ':author' => $author,
        ':total_pages' => $totalPages,
        ':pages_read' => $pagesRead,
        ':status' => $status,
    ]);

    header('Location: index.php?type=success&msg=' . urlencode('Book updated successfully.') . "#book-{$id}");
    exit;
} catch (PDOException $e) {
    header('Location: index.php?type=error&msg=' . urlencode('Failed to update book. Please try again.') . "#book-{$id}");
    exit;
}

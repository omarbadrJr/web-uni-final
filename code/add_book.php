<?php
/**
 * Handles POST submissions from the Add Book form.
 * Validates inputs, enforces status/page consistency, inserts via PDO, and redirects (PRG).
 */

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$title = trim($_POST['title'] ?? '');
$author = trim($_POST['author'] ?? '');
$totalPages = filter_input(INPUT_POST, 'total_pages', FILTER_VALIDATE_INT);
$pagesReadRaw = $_POST['pages_read'] ?? '0';
$pagesRead = filter_var($pagesReadRaw === '' ? '0' : $pagesReadRaw, FILTER_VALIDATE_INT);
$status = $_POST['status'] ?? 'To Read';
$allowedStatuses = ['To Read', 'Reading', 'Completed'];

if ($title === '' || $author === '') {
    header('Location: index.php?type=error&msg=' . urlencode('Title and author are required.'));
    exit;
}

if ($totalPages === false || $totalPages <= 0) {
    header('Location: index.php?type=error&msg=' . urlencode('Total pages must be a positive whole number.'));
    exit;
}

if ($pagesRead === false || $pagesRead < 0) {
    header('Location: index.php?type=error&msg=' . urlencode('Pages read must be zero or a positive whole number.'));
    exit;
}

if (!in_array($status, $allowedStatuses, true)) {
    header('Location: index.php?type=error&msg=' . urlencode('Invalid reading status selected.'));
    exit;
}

// Keep pages_read synchronized with terminal reading states on the server as well.
if ($status === 'Completed') {
    $pagesRead = $totalPages;
} elseif ($status === 'To Read') {
    $pagesRead = 0;
} elseif ($pagesRead > $totalPages) {
    header('Location: index.php?type=error&msg=' . urlencode('Pages read cannot exceed total pages.'));
    exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO books (title, author, total_pages, pages_read, status)
         VALUES (:title, :author, :total_pages, :pages_read, :status)'
    );
    $stmt->execute([
        ':title' => $title,
        ':author' => $author,
        ':total_pages' => $totalPages,
        ':pages_read' => $pagesRead,
        ':status' => $status,
    ]);

    header('Location: index.php?type=success&msg=' . urlencode('Book added successfully.'));
    exit;
} catch (PDOException $e) {
    header('Location: index.php?type=error&msg=' . urlencode('Failed to add book. Please try again.'));
    exit;
}

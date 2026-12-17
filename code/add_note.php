<?php
/**
 * Handles POST submissions to attach a new note to an existing book.
 */

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$bookId = filter_input(INPUT_POST, 'book_id', FILTER_VALIDATE_INT);
$noteContent = trim($_POST['note_content'] ?? '');

if ($bookId === false || $bookId <= 0) {
    header('Location: index.php?type=error&msg=' . urlencode('Invalid book identifier for note.'));
    exit;
}

if ($noteContent === '') {
    header('Location: index.php?type=error&msg=' . urlencode('Note content cannot be empty.') . "#book-{$bookId}");
    exit;
}

try {
    // Confirm parent book exists before inserting so foreign-key failures stay user-friendly.
    $bookStmt = $pdo->prepare('SELECT id FROM books WHERE id = :book_id');
    $bookStmt->execute([':book_id' => $bookId]);
    if (!$bookStmt->fetch()) {
        header('Location: index.php?type=error&msg=' . urlencode('Selected book does not exist.'));
        exit;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO notes (book_id, note_content)
         VALUES (:book_id, :note_content)'
    );
    $stmt->execute([
        ':book_id' => $bookId,
        ':note_content' => $noteContent,
    ]);

    header('Location: index.php?type=success&msg=' . urlencode('Note added successfully.') . "#book-{$bookId}");
    exit;
} catch (PDOException $e) {
    header('Location: index.php?type=error&msg=' . urlencode('Failed to add note. Please try again.') . "#book-{$bookId}");
    exit;
}

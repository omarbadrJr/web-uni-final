<?php
/**
 * Handles POST requests to delete a book from the library.
 * Associated notes are removed automatically via the ON DELETE CASCADE foreign key.
 */

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id <= 0) {
    header('Location: index.php?type=error&msg=' . urlencode('Invalid book identifier.'));
    exit;
}

try {
    // ON DELETE CASCADE on notes.book_id automatically clears child notes for this book.
    $stmt = $pdo->prepare('DELETE FROM books WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        header('Location: index.php?type=error&msg=' . urlencode('Book not found.'));
        exit;
    }

    header('Location: index.php?type=success&msg=' . urlencode('Book deleted successfully.'));
    exit;
} catch (PDOException $e) {
    header('Location: index.php?type=error&msg=' . urlencode('Failed to delete book. Please try again.'));
    exit;
}

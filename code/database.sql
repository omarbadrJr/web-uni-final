-- Book Library Database Schema and Seed Data
-- Fresh setup script: removes any prior database instance and creates a clean schema.

DROP DATABASE IF EXISTS book_library;

CREATE DATABASE book_library
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE book_library;

-- Stores library books along with page progress and reading state.
CREATE TABLE books (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    total_pages INT UNSIGNED NOT NULL,
    pages_read INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('To Read', 'Reading', 'Completed') NOT NULL DEFAULT 'To Read',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- Enforce valid positive page counts and keep pages_read bounded by total_pages.
    CONSTRAINT chk_total_pages CHECK (total_pages > 0),
    CONSTRAINT chk_pages_read CHECK (pages_read <= total_pages)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stores reader notes linked to a parent book; deleting a book cascades to its notes.
CREATE TABLE notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    book_id INT UNSIGNED NOT NULL,
    note_content TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notes_book
        FOREIGN KEY (book_id) REFERENCES books(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Initial seed books covering all three reading statuses (IDs 1-4).
INSERT INTO books (title, author, total_pages, pages_read, status) VALUES
    ('Pride and Prejudice', 'Jane Austen', 432, 432, 'Completed'),
    ('1984', 'George Orwell', 328, 148, 'Reading'),
    ('Dune', 'Frank Herbert', 412, 206, 'Reading'),
    ('The Great Gatsby', 'F. Scott Fitzgerald', 180, 0, 'To Read');

-- Initial seed notes associated with seeded books.
INSERT INTO notes (book_id, note_content) VALUES
    (1, 'Sharp social commentary; Elizabeth Bennet\'s dialogue stays memorable throughout.'),
    (2, 'Part One sets up the surveillance atmosphere effectively; watch how Newspeak narrows thought.'),
    (2, 'Chapter 4 highlights Winston\'s work rewriting historical records at the Ministry of Truth.'),
    (3, 'Strong world-building around Arrakis ecology and water scarcity.');

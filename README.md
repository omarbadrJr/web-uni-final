# Book Library

An archival reading ledger for tracking books, monitoring page-by-page reading progress, and keeping notes organized by title. Built with PHP 8 (PDO), MySQL, HTML5, CSS3, and vanilla ES6 JavaScript with zero external dependencies.

![PHP 8+](https://img.shields.io/badge/PHP-8%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL 8+](https://img.shields.io/badge/MySQL-8%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)
![HTML5 / CSS3](https://img.shields.io/badge/Frontend-HTML5%20%2F%20CSS3-E34F26?style=flat-square&logo=html5&logoColor=white)
![Vanilla JavaScript](https://img.shields.io/badge/JavaScript-ES6-F7DF1E?style=flat-square&logo=javascript&logoColor=black)

[Features](#features) · [Architecture](#architecture--request-flow) · [Database Schema](#database-schema) · [Quick Start](#quick-start) · [Endpoints](#http-endpoints) · [Project Report](#project-report)

---

## Features

- **Archival Reading Ledger UI** ([`code/index.php`](code/index.php), [`code/css/style.css`](code/css/style.css)): Ruled book ledger with an oxblood (`#7c1d2c`) masthead rule, live status totals, color-coded status dots (`To Read`, `Reading`, `Completed`), hairline progress bars, collapsible drawers for **Add Book**, **Edit**, and **Reading Notes**, `Escape`-key drawer dismissal with focus restoration, and `prefers-reduced-motion` support.
- **Bidirectional Progress & Status Sync** ([`code/js/script.js`](code/js/script.js), [`code/add_book.php`](code/add_book.php), [`code/update_book.php`](code/update_book.php)): Automatically computes completion percentage (`Math.round((min(read, total) / total) * 100)`), aligns `Pages Read` and `Status` in both directions as you type or switch states, flags `pages_read > total_pages` inline, re-syncs terminal states on `pageshow` bfcache restore, and enforces identical rules on the server.
- **Live Search & Status Filtering** ([`code/js/script.js`](code/js/script.js)): Filters rendered `.book-row` entries instantaneously by title or author substring and reading status without page reloads, updating an `aria-live="polite"` result counter with one-click filter clearing.
- **Relational Book Notes** ([`code/add_note.php`](code/add_note.php), [`code/index.php`](code/index.php)): Associates notes with books via `notes.book_id -> books.id` (`ON DELETE CASCADE`), groups notes newest-first into `$notesByBook` using a PHP `foreach` loop, and renders each book's notes inside a collapsible per-row drawer.
- **Security & Request Hygiene**: Native server-side PDO prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`), strict integer/enum/range validation, `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')` output escaping, Post/Redirect/Get (PRG) redirects with `history.replaceState` URL cleanup, duplicate-submit locking, and `window.confirm` delete guards.

---

## Architecture & Request Flow

Every mutation runs through a dedicated PHP endpoint using native PDO prepared statements, redirects back to [`code/index.php`](code/index.php) via Post/Redirect/Get (PRG), and hydrates the ledger and grouped notes via PHP `foreach` loops.

```mermaid
flowchart LR
    subgraph Browser["Client Browser (HTML5 / CSS3 / Vanilla JS)"]
        UI["Library Ledger UI<br/>index.php + style.css"]
        JS["script.js<br/>Live Search & Filter<br/>Bidirectional Progress Sync<br/>Drawer Toggles & Delete Confirm"]
        UI <--> JS
    end

    subgraph Server["PHP 8 Endpoints (PDO via db.php)"]
        Index["GET index.php<br/>Fetch books & notes<br/>Group notes & foreach render"]
        AddBook["POST add_book.php"]
        UpdateBook["POST update_book.php"]
        DeleteBook["POST delete_book.php"]
        AddNote["POST add_note.php"]
    end

    subgraph DB["MySQL 8: book_library (InnoDB / utf8mb4)"]
        Tables["books (1) ── (N) notes<br/>ON DELETE CASCADE"]
    end

    Index -->|"Escaped HTML + Grouped Notes"| UI
    UI -->|"POST Create Book"| AddBook
    UI -->|"POST Update Book"| UpdateBook
    UI -->|"Confirmed POST Delete"| DeleteBook
    UI -->|"POST Add Note"| AddNote
    Tables -->|"SELECT ORDER BY id DESC"| Index
    AddBook -->|"Prepared INSERT"| Tables
    UpdateBook -->|"Prepared UPDATE"| Tables
    DeleteBook -->|"Prepared DELETE"| Tables
    AddNote -->|"Prepared INSERT"| Tables
    AddBook -->|"PRG Redirect"| Index
    UpdateBook -->|"PRG Redirect (#book-id)"| Index
    DeleteBook -->|"PRG Redirect"| Index
    AddNote -->|"PRG Redirect (#book-id)"| Index
```

---

## Project Structure

```text
├── README.md
├── report.pdf                  # 9-page report covering schema, implementation, flow diagram & live screenshots
└── code/
    ├── index.php               # Main library ledger, PHP data retrieval, foreach rendering & drawers
    ├── add_book.php            # POST handler for adding books with progress/status validation
    ├── update_book.php         # POST handler for updating book details & reading progress
    ├── delete_book.php         # POST handler for deleting books (cascades to notes)
    ├── add_note.php            # POST handler for attaching notes to a parent book
    ├── db.php                  # Shared PDO MySQL connection (native prepared statements)
    ├── database.sql            # Clean schema DDL (books, notes) and initial seed data
    ├── css/
    │   └── style.css           # Archival Reading Ledger stylesheet & status tokens
    └── js/
        └── script.js           # Live search/filter, progress calculation, drawers & confirmations
```

---

## Database Schema

Defined in [`code/database.sql`](code/database.sql) using `InnoDB` and `utf8mb4_unicode_ci`. Importing the script recreates `book_library` from scratch and seeds 4 books (`Pride and Prejudice`, `1984`, `Dune`, `The Great Gatsby`) alongside 4 reading notes.

```mermaid
erDiagram
    books ||--o{ notes : "has many (ON DELETE CASCADE)"
    books {
        INT_UNSIGNED id PK "AUTO_INCREMENT"
        VARCHAR_255 title "NOT NULL"
        VARCHAR_255 author "NOT NULL"
        INT_UNSIGNED total_pages "NOT NULL, CHECK (total_pages > 0)"
        INT_UNSIGNED pages_read "NOT NULL DEFAULT 0, CHECK (pages_read <= total_pages)"
        ENUM status "To Read | Reading | Completed"
        TIMESTAMP created_at "DEFAULT CURRENT_TIMESTAMP"
    }
    notes {
        INT_UNSIGNED id PK "AUTO_INCREMENT"
        INT_UNSIGNED book_id FK "REFERENCES books(id) ON DELETE CASCADE"
        TEXT note_content "NOT NULL"
        TIMESTAMP created_at "DEFAULT CURRENT_TIMESTAMP"
    }
```

### Integrity Rules

- **Database constraints**: `chk_total_pages` requires `total_pages > 0`; `chk_pages_read` enforces `pages_read <= total_pages`; `fk_notes_book` deletes child notes automatically when a book is deleted (`ON DELETE CASCADE`).
- **Server-side normalization**: Selecting `Completed` sets `pages_read = total_pages`, selecting `To Read` resets `pages_read = 0`, and submitting `Reading` with `pages_read > total_pages` redirects with a validation error.

---

## Quick Start

### Prerequisites

- **PHP 8.0+** with `pdo_mysql` enabled
- **MySQL 8.0+** running locally on port `3306`

### 1. Install Dependencies & Start MySQL (Homebrew)

```bash
# Install PHP and MySQL
brew install php mysql

# Start MySQL as a background service
brew services start mysql
```

Homebrew's `php` includes `pdo_mysql` enabled by default, and MySQL initializes `root@localhost` with an empty password matching [`code/db.php`](code/db.php).

### 2. Clone the Repository

```bash
git clone https://github.com/omarbadrJr/web-uni-final.git
cd web-uni-final
```

### 3. Initialize the Database

```bash
mysql -u root < code/database.sql
```

> **Note:** [`code/db.php`](code/db.php) connects to `127.0.0.1:3306`, database `book_library`, user `root`, with an empty password by default. If your MySQL `root` user requires a password, pass `-p` when importing (`mysql -u root -p < code/database.sql`) and update `$dbHost`, `$dbPort`, `$dbName`, `$dbUser`, or `$dbPass` in [`code/db.php`](code/db.php).

### 4. Start the Application

```bash
php -S 127.0.0.1:8000 -t code
```

Open **[http://127.0.0.1:8000](http://127.0.0.1:8000)** in your browser.

- **Stop the server:** press `Ctrl+C` in the terminal (and optionally run `brew services stop mysql` when finished).
- **Reset demo data:** re-run Step 3 (`mysql -u root < code/database.sql`) at any time to restore the 4 seeded books and 4 notes.

---

## HTTP Endpoints

| Endpoint | Method | Inputs | SQL Operation | PRG Redirect Target |
| :--- | :--- | :--- | :--- | :--- |
| [`code/index.php`](code/index.php) | `GET` | Optional `msg`, `type` | `SELECT` all `books` (`ORDER BY id DESC`) & `notes` (`ORDER BY created_at DESC, id DESC`) | — |
| [`code/add_book.php`](code/add_book.php) | `POST` | `title`, `author`, `total_pages`, `pages_read`, `status` | `INSERT INTO books (...)` | `index.php?type=...&msg=...` |
| [`code/update_book.php`](code/update_book.php) | `POST` | `id`, `title`, `author`, `total_pages`, `pages_read`, `status` | `SELECT id` existence check + `UPDATE books SET ... WHERE id = :id` | `index.php?type=...&msg=...#book-{id}` |
| [`code/delete_book.php`](code/delete_book.php) | `POST` | `id` | `DELETE FROM books WHERE id = :id` (cascades to `notes`) | `index.php?type=...&msg=...` |
| [`code/add_note.php`](code/add_note.php) | `POST` | `book_id`, `note_content` | `SELECT id` parent check + `INSERT INTO notes (...)` | `index.php?type=...&msg=...#book-{book_id}` |

---

## Project Report

Full technical documentation—covering system overview, Mermaid project flow, relational schema, PHP/SQL implementation details, JavaScript logic, CSS color tokens, and screenshots from the running application—is available in [`report.pdf`](report.pdf).

---

## Author

**Omar Hany Badr** (Student ID: `2405728`)  
Web Programming Final Project

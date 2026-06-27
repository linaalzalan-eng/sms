<?php


// Start the session on every page that includes this file.
// Must happen before any HTML output.
session_start();

// ---------- Database configuration ----------
define('DB_HOST', 'localhost');
define('DB_NAME', 'student_management');
define('DB_USER', 'root');
define('DB_PASS', '');        // default XAMPP/WAMP root password is empty
define('DB_CHARSET', 'utf8mb4');

/**
 * Open (or reuse) a PDO connection.
 * Returns a PDO instance or stops execution with a friendly error.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // throw on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // arrays, not objects
            PDO::ATTR_EMULATE_PREPARES   => false,                   // real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Don't leak credentials/connection details to the browser in production.
            die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
        }
    }

    return $pdo;
}

/* =======================================================
   Flash message helpers
   Used to show a one-time success/error banner after a
   redirect (e.g. after add/edit/delete), then disappear.
   ======================================================= */

/**
 * Store a flash message in the session.
 * @param string $type 'success' | 'error'
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the flash message (if any).
 * Returns ['type' => ..., 'message' => ...] or null.
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']); // one-time use
        return $flash;
    }
    return null;
}

/**
 * Render the flash message HTML (if one is queued).
 * Call this right under the page header in every view.
 */
function renderFlash(): string
{
    $flash = getFlash();
    if (!$flash) {
        return '';
    }
    $class = $flash['type'] === 'success' ? 'alert alert-success' : 'alert alert-error';
    return '<div class="' . $class . '">' . htmlspecialchars($flash['message']) . '</div>';
}

/**
 * Small helper to safely echo escaped output in templates.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

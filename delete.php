<?php

require_once 'db.php';

$pdo = getDB();

$id = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    setFlash('error', 'Invalid student id.');
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM students WHERE id = :id");
$stmt->execute(['id' => $id]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('error', 'Student not found. It may have already been deleted.');
    header('Location: index.php');
    exit;
}

// ---------- Handle the actual deletion ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Basic CSRF-ish guard: confirm the hidden token matches the session
    $tokenOk = isset($_POST['confirm_token'], $_SESSION['delete_token'])
        && hash_equals($_SESSION['delete_token'], $_POST['confirm_token']);

    if (!$tokenOk) {
        setFlash('error', 'This delete request could not be verified. Please try again.');
        header('Location: index.php');
        exit;
    }

    try {
        $del = $pdo->prepare("DELETE FROM students WHERE id = :id");
        $del->execute(['id' => $id]);
        unset($_SESSION['delete_token']);

        setFlash('success', 'Student "' . $student['first_name'] . ' ' . $student['last_name'] . '" was deleted.');
    } catch (PDOException $e) {
        setFlash('error', 'Could not delete student. Please try again.');
    }

    header('Location: index.php');
    exit;
}

// ---------- GET: show confirmation page ----------
// Generate a one-time token to verify the next POST really came from this page.
$_SESSION['delete_token'] = bin2hex(random_bytes(16));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Student | Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <div class="container">
        <h1>🎓 Student <span class="badge">Management</span></h1>
        <nav class="nav-links">
            <a href="index.php">All Students</a>
            <a href="add.php">+ Add Student</a>
            <a href="search.php">Search</a>
        </nav>
    </div>
</header>

<div class="container">
    <div class="card confirm-box">
        <div class="warn-icon">⚠️</div>
        <h2>Delete this student?</h2>
        <p>
            You're about to permanently delete
            <span class="student-name"><?= e($student['first_name'] . ' ' . $student['last_name']) ?></span>
            (<?= e($student['email']) ?>). This action cannot be undone.
        </p>

        <form method="POST" action="delete.php">
            <input type="hidden" name="id" value="<?= (int) $student['id'] ?>">
            <input type="hidden" name="confirm_token" value="<?= e($_SESSION['delete_token']) ?>">
            <div class="confirm-actions">
                <button type="submit" class="btn btn-danger">Yes, delete permanently</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>

<?php

require_once 'db.php';

$pdo = getDB();

// ---------- Pagination setup ----------
$perPage = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

// Total number of students (for total page count)
$totalStudents = (int) $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalPages = (int) max(1, ceil($totalStudents / $perPage));

// Clamp page if someone requests a page beyond the last one
if ($page > $totalPages) {
    $page = $totalPages;
    $offset = ($page - 1) * $perPage;
}

// ---------- Fetch this page's rows ----------
$stmt = $pdo->prepare("SELECT * FROM students ORDER BY id DESC LIMIT :limit OFFSET :offset");
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$students = $stmt->fetchAll();

// Helper to build a pagination link preserving the page number
function pageUrl(int $p): string
{
    return '?page=' . $p;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students | Student Management System</title>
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

    <?= renderFlash() ?>

    <div class="actions-bar">
        <div class="results-count" style="margin:0;">
            Showing <?= count($students) ?> of <?= $totalStudents ?> student<?= $totalStudents == 1 ? '' : 's' ?>
        </div>
        <a href="add.php" class="btn">+ Add New Student</a>
    </div>

    <?php if (empty($students)): ?>
        <div class="card empty-state">
            <p>No students found yet.</p>
            <a href="add.php" class="btn">Add your first student</a>
        </div>
    <?php else: ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Major</th>
                        <th>GPA</th>
                        <th>Enrolled</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td>#<?= e((string)$s['id']) ?></td>
                        <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
                        <td><?= e($s['email']) ?></td>
                        <td><?= e($s['phone'] ?: '—') ?></td>
                        <td><?= e($s['major']) ?></td>
                        <td><span class="gpa-pill"><?= e(number_format((float)$s['gpa'], 2)) ?></span></td>
                        <td><?= e(date('M j, Y', strtotime($s['enrollment_date']))) ?></td>
                        <td>
                            <div class="cell-actions">
                                <a class="btn btn-secondary btn-sm" href="edit.php?id=<?= (int)$s['id'] ?>">Edit</a>
                                <a class="btn btn-danger btn-sm" href="delete.php?id=<?= (int)$s['id'] ?>">Delete</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <a href="<?= pageUrl(max(1, $page - 1)) ?>" class="<?= $page <= 1 ? 'disabled' : '' ?>">‹ Prev</a>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="<?= pageUrl($i) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <a href="<?= pageUrl(min($totalPages, $page + 1)) ?>" class="<?= $page >= $totalPages ? 'disabled' : '' ?>">Next ›</a>
            </div>
        <?php endif; ?>

    <?php endif; ?>

</div>
</body>
</html>

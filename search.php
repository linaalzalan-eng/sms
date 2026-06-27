<?php

require_once 'db.php';

$pdo = getDB();

$query = trim($_GET['q'] ?? '');
$perPage = 10;
$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $perPage;

$students = [];
$totalResults = 0;
$totalPages = 1;
$hasSearched = $query !== '';

if ($hasSearched) {
    // Escape LIKE wildcards the user might type literally (% or _)
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query);
    $likeTerm = '%' . $escaped . '%';

    // ---------- Count total matches first (for pagination) ----------
    $countStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM students
         WHERE first_name LIKE :term
            OR last_name LIKE :term
            OR CONCAT(first_name, ' ', last_name) LIKE :term
            OR email LIKE :term
            OR major LIKE :term"
    );
    $countStmt->execute(['term' => $likeTerm]);
    $totalResults = (int) $countStmt->fetchColumn();
    $totalPages = (int) max(1, ceil($totalResults / $perPage));

    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // ---------- Fetch the matching rows for this page ----------
    $stmt = $pdo->prepare(
        "SELECT * FROM students
         WHERE first_name LIKE :term
            OR last_name LIKE :term
            OR CONCAT(first_name, ' ', last_name) LIKE :term
            OR email LIKE :term
            OR major LIKE :term
         ORDER BY first_name ASC
         LIMIT :limit OFFSET :offset"
    );
    $stmt->bindValue(':term', $likeTerm, PDO::PARAM_STR);
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $students = $stmt->fetchAll();
}

function searchPageUrl(int $p, string $q): string
{
    return '?q=' . urlencode($q) . '&page=' . $p;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Students | Student Management System</title>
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

    <h2 style="margin-top:0;color:#fff;">Search Students</h2>

    <form method="GET" action="search.php" class="search-bar">
        <input type="search" name="q" placeholder="Search by name, email, or major..."
               value="<?= e($query) ?>" autofocus>
        <button type="submit" class="btn">Search</button>
        <?php if ($hasSearched): ?>
            <a href="search.php" class="btn btn-secondary">Clear</a>
        <?php endif; ?>
    </form>

    <?php if ($hasSearched): ?>

        <div class="results-count">
            <?= $totalResults ?> result<?= $totalResults == 1 ? '' : 's' ?> for "<?= e($query) ?>"
        </div>

        <?php if (empty($students)): ?>
            <div class="card empty-state">
                <p>No students match "<?= e($query) ?>".</p>
                <p class="helper-text">Try a different name, email, or major.</p>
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
                    <a href="<?= searchPageUrl(max(1, $page - 1), $query) ?>" class="<?= $page <= 1 ? 'disabled' : '' ?>">‹ Prev</a>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="<?= searchPageUrl($i, $query) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <a href="<?= searchPageUrl(min($totalPages, $page + 1), $query) ?>" class="<?= $page >= $totalPages ? 'disabled' : '' ?>">Next ›</a>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    <?php else: ?>
        <div class="card empty-state">
            <p>Type a name, email, or major above to search.</p>
        </div>
    <?php endif; ?>

</div>
</body>
</html>

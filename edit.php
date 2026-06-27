<?php

require_once 'db.php';

$pdo = getDB();

// ---------- Get + validate the id ----------
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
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

// Pre-fill form values from the database row
$values = [
    'first_name'      => $student['first_name'],
    'last_name'       => $student['last_name'],
    'email'           => $student['email'],
    'phone'           => $student['phone'],
    'major'           => $student['major'],
    'gpa'             => $student['gpa'],
    'enrollment_date' => $student['enrollment_date'],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($values as $key => $_) {
        $values[$key] = trim($_POST[$key] ?? '');
    }

    // ---------- Validation (same rules as add.php) ----------
    if ($values['first_name'] === '') {
        $errors['first_name'] = 'First name is required.';
    } elseif (mb_strlen($values['first_name']) > 50) {
        $errors['first_name'] = 'First name must be 50 characters or fewer.';
    }

    if ($values['last_name'] === '') {
        $errors['last_name'] = 'Last name is required.';
    } elseif (mb_strlen($values['last_name']) > 50) {
        $errors['last_name'] = 'Last name must be 50 characters or fewer.';
    }

    if ($values['email'] === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($values['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $values['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number.';
    }

    if ($values['major'] === '') {
        $errors['major'] = 'Major is required.';
    }

    if ($values['gpa'] === '') {
        $errors['gpa'] = 'GPA is required.';
    } elseif (!is_numeric($values['gpa']) || $values['gpa'] < 0 || $values['gpa'] > 4.0) {
        $errors['gpa'] = 'GPA must be a number between 0.00 and 4.00.';
    }

    if ($values['enrollment_date'] === '') {
        $errors['enrollment_date'] = 'Enrollment date is required.';
    } elseif (!DateTime::createFromFormat('Y-m-d', $values['enrollment_date'])) {
        $errors['enrollment_date'] = 'Please enter a valid date.';
    }

    // Email must be unique, but ignore this student's own current row
    if (empty($errors['email'])) {
        $check = $pdo->prepare("SELECT id FROM students WHERE email = :email AND id != :id");
        $check->execute(['email' => $values['email'], 'id' => $id]);
        if ($check->fetch()) {
            $errors['email'] = 'Another student already uses this email.';
        }
    }

    // ---------- Update if no errors ----------
    if (empty($errors)) {
        try {
            $update = $pdo->prepare(
                "UPDATE students
                 SET first_name = :first_name,
                     last_name = :last_name,
                     email = :email,
                     phone = :phone,
                     major = :major,
                     gpa = :gpa,
                     enrollment_date = :enrollment_date
                 WHERE id = :id"
            );
            $update->execute([
                'first_name'      => $values['first_name'],
                'last_name'       => $values['last_name'],
                'email'           => $values['email'],
                'phone'           => $values['phone'] !== '' ? $values['phone'] : null,
                'major'           => $values['major'],
                'gpa'             => $values['gpa'],
                'enrollment_date' => $values['enrollment_date'],
                'id'              => $id,
            ]);

            setFlash('success', 'Student "' . $values['first_name'] . ' ' . $values['last_name'] . '" was updated successfully.');
            header('Location: index.php');
            exit;

        } catch (PDOException $e) {
            $errors['general'] = 'Could not update student. Please try again.';
        }
    }
}

$majorOptions = [
    'Computer Science', 'Business Administration', 'Mechanical Engineering',
    'Civil Engineering', 'Pharmacy', 'Medicine', 'Law', 'Architecture',
    'Electrical Engineering', 'Psychology', 'Other',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Student | Student Management System</title>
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

    <div class="actions-bar">
        <h2 style="margin:0;color:#fff;">Edit Student — <?= e($student['first_name'] . ' ' . $student['last_name']) ?></h2>
        <a href="index.php" class="btn btn-secondary">← Back to list</a>
    </div>

    <?php if (!empty($errors['general'])): ?>
        <div class="alert alert-error"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="POST" action="edit.php?id=<?= (int) $id ?>" novalidate>
            <div class="form-grid">

                <div class="form-group">
                    <label for="first_name">First Name <span class="req">*</span></label>
                    <input type="text" id="first_name" name="first_name"
                           class="<?= isset($errors['first_name']) ? 'invalid' : '' ?>"
                           value="<?= e($values['first_name']) ?>" maxlength="50">
                    <?php if (isset($errors['first_name'])): ?>
                        <div class="field-error"><?= e($errors['first_name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name <span class="req">*</span></label>
                    <input type="text" id="last_name" name="last_name"
                           class="<?= isset($errors['last_name']) ? 'invalid' : '' ?>"
                           value="<?= e($values['last_name']) ?>" maxlength="50">
                    <?php if (isset($errors['last_name'])): ?>
                        <div class="field-error"><?= e($errors['last_name']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email"
                           class="<?= isset($errors['email']) ? 'invalid' : '' ?>"
                           value="<?= e($values['email']) ?>" maxlength="100">
                    <?php if (isset($errors['email'])): ?>
                        <div class="field-error"><?= e($errors['email']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone"
                           class="<?= isset($errors['phone']) ? 'invalid' : '' ?>"
                           value="<?= e($values['phone']) ?>" maxlength="20" placeholder="e.g. 0599-111-222">
                    <?php if (isset($errors['phone'])): ?>
                        <div class="field-error"><?= e($errors['phone']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="major">Major <span class="req">*</span></label>
                    <select id="major" name="major" class="<?= isset($errors['major']) ? 'invalid' : '' ?>">
                        <option value="">— Select a major —</option>
                        <?php foreach ($majorOptions as $m): ?>
                            <option value="<?= e($m) ?>" <?= $values['major'] === $m ? 'selected' : '' ?>><?= e($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['major'])): ?>
                        <div class="field-error"><?= e($errors['major']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="gpa">GPA <span class="req">*</span></label>
                    <input type="number" id="gpa" name="gpa" step="0.01" min="0" max="4"
                           class="<?= isset($errors['gpa']) ? 'invalid' : '' ?>"
                           value="<?= e((string)$values['gpa']) ?>" placeholder="e.g. 3.50">
                    <?php if (isset($errors['gpa'])): ?>
                        <div class="field-error"><?= e($errors['gpa']) ?></div>
                    <?php else: ?>
                        <div class="helper-text">Scale of 0.00 – 4.00</div>
                    <?php endif; ?>
                </div>

                <div class="form-group full">
                    <label for="enrollment_date">Enrollment Date <span class="req">*</span></label>
                    <input type="date" id="enrollment_date" name="enrollment_date"
                           class="<?= isset($errors['enrollment_date']) ? 'invalid' : '' ?>"
                           value="<?= e($values['enrollment_date']) ?>">
                    <?php if (isset($errors['enrollment_date'])): ?>
                        <div class="field-error"><?= e($errors['enrollment_date']) ?></div>
                    <?php endif; ?>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn">Save Changes</button>
                <a href="index.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>

</div>
</body>
</html>

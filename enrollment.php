<?php
require 'db.php';

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $conn->prepare('SELECT student_id, student_name, student_email FROM student WHERE student_name LIKE ? OR student_email LIKE ? ORDER BY student_name');
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $students = $conn->query('SELECT student_id, student_name, student_email FROM student ORDER BY student_name')->fetch_all(MYSQLI_ASSOC);
}

$subjects = $conn->query("SELECT subject_id, subject_code, subject_name FROM subject ORDER BY subject_code")->fetch_all(MYSQLI_ASSOC);

$faculties = $conn->query("SELECT faculty_id, faculty_name FROM faculty ORDER BY faculty_name")->fetch_all(MYSQLI_ASSOC);

$day_options = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];

$query = "
    SELECT e.enrollment_id, s.student_name, sub.subject_code, sub.schedule_day, sub.schedule_time, f.faculty_name
    FROM enrollment e
    JOIN student s ON e.student_id = s.student_id
    JOIN subject sub ON e.subject_id = sub.subject_id
    LEFT JOIN faculty_subject_assignment fsa ON sub.subject_id = fsa.subject_id
    LEFT JOIN faculty f ON fsa.faculty_id = f.faculty_id
    WHERE 1=1
";

$params = [];
$param_types = '';

$search_student = trim($_GET['search_student'] ?? '');
if ($search_student !== '') {
    $query .= " AND s.student_name LIKE ?";
    $params[] = '%' . $search_student . '%';
    $param_types .= 's';
}

$filter_faculty = (int) ($_GET['filter_faculty'] ?? 0);
if ($filter_faculty > 0) {
    $query .= " AND f.faculty_id = ?";
    $params[] = $filter_faculty;
    $param_types .= 'i';
}

$filter_day = trim($_GET['filter_day'] ?? '');
if ($filter_day !== '') {
    $query .= " AND sub.schedule_day LIKE ?";
    $params[] = '%' . $filter_day . '%';
    $param_types .= 's';
}

$query .= " ORDER BY s.student_name ASC, e.enrollment_id DESC LIMIT 20";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $enrollments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $enrollments = $conn->query($query)->fetch_all(MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Enrollment</title>
</head>
<body>
    <header class="header">
        <div class="header_content">
            <h2>Enrollment System</h2>
        </div>
    </header>
    <div class="page_container">
        <div class="page_header">
            <a class="btn_back" href="index.php">← Back</a>
            <h1>ENROLLMENT</h1>
        </div>

        <div class="enrollment">
            <div class="enrollment_form">
                <form method="POST" action="process_enrollment.php">
                    <h2>ENROLL STUDENT</h2>
                    <div class="enrollment_grid_col">
                        <label for="student_id">Select Student:</label>
                        <select name="student_id" required>
                            <option value="">-- Choose Student --</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= $student['student_id'] ?>">
                                    <?= htmlspecialchars($student['student_name']) ?> (<?= htmlspecialchars($student['student_email']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="enrollment_grid_col">
                        <label for="subject_id">Select Subject:</label>
                        <select name="subject_id" required>
                            <option value="">-- Choose Subject --</option>
                            <?php foreach ($subjects as $subject): ?>
                                <option value="<?= $subject['subject_id'] ?>">
                                    <?= htmlspecialchars($subject['subject_code']) ?> - <?= htmlspecialchars($subject['subject_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="buttons">
                    <button type="reset" class="btn btn_clear">Clear</button>
                    <button type="submit" name="action" value="enroll" class="btn btn_add">Enroll Student</button>
                    </div>
                </form>
            </div>

            <div class="student_list">
                <h2>RECENT ENROLLMENTS</h2>

                <div class="filter_section">
                    <form method="GET" class="filter_form">
                        <input type="text" name="search_student" placeholder="Search Student Name..." value="<?= htmlspecialchars($_GET['search_student'] ?? '') ?>">

                        <select name="filter_faculty">
                            <option value="">-- All Faculty --</option>
                            <?php foreach ($faculties as $fac): ?>
                                <option value="<?= $fac['faculty_id'] ?>" <?= (isset($_GET['filter_faculty']) && $_GET['filter_faculty'] == $fac['faculty_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($fac['faculty_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select name="filter_day">
                            <option value="">-- All Days --</option>
                            <?php foreach ($day_options as $day): ?>
                                <option value="<?= $day ?>" <?= (isset($_GET['filter_day']) && $_GET['filter_day'] == $day) ? 'selected' : '' ?>>
                                    <?= $day ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit" class="btn btn_add">Apply Filters</button>
                        <a href="enrollment.php" class="btn btn_clear">Reset</a>
                    </form>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Subject</th>
                            <th>Schedule</th>
                            <th>Faculty</th>
                            <th class="fit-content">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($enrollments as $enrolled): ?>
                        <tr>
                            <td><?= htmlspecialchars($enrolled['student_name']) ?></td>
                            <td><?= htmlspecialchars($enrolled['subject_code']) ?></td>
                            <td>
                                <?= htmlspecialchars($enrolled['schedule_day']) ?><br>
                                <?= htmlspecialchars($enrolled['schedule_time']) ?>
                            </td>
                            <td><?= htmlspecialchars($enrolled['faculty_name'] ?? 'None') ?></td>
                            <td class="student_actions fit-content">
                                <form method="POST" action="process_enrollment.php" onsubmit="return confirm('Remove this enrollment?');">
                                    <input type="hidden" name="enrollment_id" value="<?= $enrolled['enrollment_id'] ?>">
                                    <button type="submit" name="action" value="delete" class="btn btn_delete">Remove</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
        </div>
    </div>

    <script>
        const urlParams = new URLSearchParams(window.location.search);
        
        if (urlParams.has('exists')) {
            alert('This student is already enrolled in this subject.');
        } else if (urlParams.has('error')) {
            alert('An error occurred. Please try again.');
        }
    </script>
</body>
</html>
<?php
require 'db.php';

$subject_id = 0;
$subject_code = '';
$subject_name = '';
$schedule_day = '';
$schedule_time = '';
$start_time = '';
$end_time = '';
$assigned_faculty_id = '';
$form_action = 'add';

$faculties_result = $conn->query('SELECT faculty_id, faculty_name FROM faculty ORDER BY faculty_name');
$faculties = $faculties_result ? $faculties_result->fetch_all(MYSQLI_ASSOC) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $schedule_day = implode(', ', $_POST['schedule_day'] ?? []);
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $assigned_faculty_id = (int) ($_POST['assigned_faculty'] ?? 0);

    if ($subject_code !== '' && $subject_name !== '' && $schedule_day !== '' && $start_time !== '' && $end_time !== '' && $assigned_faculty_id > 0) {
        $start = date("h:i A", strtotime($start_time));
        $end = date("h:i A", strtotime($end_time));
        $schedule_time = $start . " - " . $end;
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('INSERT INTO subject (subject_code, subject_name, schedule_day, schedule_time) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $subject_code, $subject_name, $schedule_day, $schedule_time);
            $stmt->execute();
            $subject_id = $conn->insert_id;
            $stmt->close();

            $stmt = $conn->prepare('INSERT INTO faculty_subject_assignment (faculty_id, subject_id) VALUES (?, ?)');
            $stmt->bind_param('ii', $assigned_faculty_id, $subject_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            header('Location: subject.php?success=1');
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            echo 'Error: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $subject_id = (int) ($_POST['subject_id'] ?? 0);
    $subject_code = trim($_POST['subject_code'] ?? '');
    $subject_name = trim($_POST['subject_name'] ?? '');
    $schedule_day = implode(', ', $_POST['schedule_day'] ?? []);
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $assigned_faculty_id = (int) ($_POST['assigned_faculty'] ?? 0);

    if ($subject_id > 0 && $subject_code !== '' && $subject_name !== '' && $schedule_day !== '' && $start_time !== '' && $end_time !== '' && $assigned_faculty_id > 0) {
        $start = date("h:i A", strtotime($start_time));
        $end = date("h:i A", strtotime($end_time));
        $schedule_time = $start . " - " . $end;
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare('UPDATE subject SET subject_code = ?, subject_name = ?, schedule_day = ?, schedule_time = ? WHERE subject_id = ?');
            $stmt->bind_param('ssssi', $subject_code, $subject_name, $schedule_day, $schedule_time, $subject_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('DELETE FROM faculty_subject_assignment WHERE subject_id = ?');
            $stmt->bind_param('i', $subject_id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare('INSERT INTO faculty_subject_assignment (faculty_id, subject_id) VALUES (?, ?)');
            $stmt->bind_param('ii', $assigned_faculty_id, $subject_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            header('Location: subject.php?updated=1');
            exit();
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            echo 'Error: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $subject_id = (int) ($_POST['subject_id'] ?? 0);
    if ($subject_id > 0) {
        $stmt = $conn->prepare('DELETE FROM subject WHERE subject_id = ?');
        $stmt->bind_param('i', $subject_id);
        $stmt->execute();
        $stmt->close();

        header('Location: subject.php?deleted=1');
        exit();
    }
}

$subjects = [];
$result = $conn->query('
    SELECT s.subject_id, s.subject_code, s.subject_name, s.schedule_day, s.schedule_time, f.faculty_name, f.faculty_id
    FROM subject s
    LEFT JOIN faculty_subject_assignment fa ON fa.subject_id = s.subject_id
    LEFT JOIN faculty f ON f.faculty_id = fa.faculty_id
    ORDER BY s.subject_id ASC
');
if ($result) {
    $subjects = $result->fetch_all(MYSQLI_ASSOC);
}

$day_options = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'];
$selected_days = array_map('trim', array_filter(explode(',', $schedule_day)));

function parseScheduleTime($schedule_time) {
    if (preg_match('/(\d{1,2}):(\d{2})\s(AM|PM)\s-\s(\d{1,2}):(\d{2})\s(AM|PM)/', $schedule_time, $matches)) {
        $start_12hr = $matches[1] . ':' . $matches[2] . ' ' . $matches[3];
        $end_12hr = $matches[4] . ':' . $matches[5] . ' ' . $matches[6];
        return [
            'start' => date('H:i', strtotime($start_12hr)),
            'end' => date('H:i', strtotime($end_12hr))
        ];
    }
    return ['start' => '', 'end' => ''];
}

function abbreviateDay($fullDay) {
    $abbr = ['Monday' => 'Mon', 'Tuesday' => 'Tue', 'Wednesday' => 'Wed', 'Thursday' => 'Thu', 'Friday' => 'Fri'];
    return $abbr[trim($fullDay)] ?? trim($fullDay);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Subject</title>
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
            <h1>SUBJECTS</h1>
        </div>

        <div class="add_subject">
            <form method="post">
                <h2>ADD SUBJECT</h2>
                <input type="hidden" name="subject_id" value="<?= $subject_id ?>">
                <div class="subject_grid_col">
                    <label for="subject_code">Subject Code:</label>
                    <input type="text" id="subject_code" name="subject_code" placeholder="Subject Code" value="<?= htmlspecialchars($subject_code) ?>" required>

                    <label for="subject_name">Subject Name:</label>
                    <input type="text" id="subject_name" name="subject_name" placeholder="Subject Name" value="<?= htmlspecialchars($subject_name) ?>" required>
                
                    <label for="assigned_faculty">Assigned Faculty:</label>
                    <select id="assigned_faculty" name="assigned_faculty" required>
                        <option value="">-- Select Faculty --</option>
                        <?php foreach ($faculties as $faculty): ?>
                            <option value="<?= $faculty['faculty_id'] ?>" <?= (string)$assigned_faculty_id === (string)$faculty['faculty_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($faculty['faculty_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="subject_grid_col">
                    <label>Day:</label>
                    <div class="subject_days">
                        <?php foreach ($day_options as $day): ?>
                            <label class="subject_day_item">
                                <input type="checkbox" name="schedule_day[]" value="<?= $day ?>" <?= in_array($day, $selected_days, true) ? 'checked' : '' ?>>
                                <span><?= $day ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <label for="start_time">Time (Start - End):</label>
                    <input type="time" id="start_time" name="start_time" value="<?= htmlspecialchars($start_time) ?>" required>
                    <input type="time" id="end_time" name="end_time" value="<?= htmlspecialchars($end_time) ?>" required>

                    <div class="buttons">
                    <button type="reset" class="btn btn_clear">Clear</button>
                    <button type="submit" name="action" value="<?= $form_action ?>" class="btn btn_add"><?= $form_action === 'update' ? 'Update Subject' : 'Add Subject' ?></button>
                    </div>
                </div>
            </form>        
        </div>
        <div class="subject_list">
            <h2>SUBJECT LIST</h2>
            <table>
                <thead>
                    <tr>
                        <th class="fit-content">ID</th>
                        <th class="fit-content">Code</th>
                        <th>Subject</th>
                        <th>Day</th>
                        <th class="fit-content">Time</th>
                        <th>Faculty</th>
                        <th class="fit-content">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?= $subject['subject_id'] ?></td>
                        <td class="fit-content"><?= htmlspecialchars($subject['subject_code']) ?></td>
                        <td><?= htmlspecialchars($subject['subject_name']) ?></td>
                        <td><?php echo implode(', ', array_map('abbreviateDay', explode(',', $subject['schedule_day']))); ?></td>
                        <td class="fit-content"><?= htmlspecialchars($subject['schedule_time']) ?></td>
                        <td><?= htmlspecialchars($subject['faculty_name'] ?? 'None') ?></td>
                        <td class="subject_actions">
                            <?php
                                $times = parseScheduleTime($subject['schedule_time']);
                                $subject_days = array_map('trim', array_filter(explode(',', $subject['schedule_day'])));
                            ?>
                            <button
                                type="button"
                                class="btn btn_edit edit_trigger"
                                data-subject-id="<?= $subject['subject_id'] ?>"
                                data-subject-code="<?= htmlspecialchars($subject['subject_code']) ?>"
                                data-subject-name="<?= htmlspecialchars($subject['subject_name']) ?>"
                                data-start-time="<?= $times['start'] ?>"
                                data-end-time="<?= $times['end'] ?>"
                                data-faculty-id="<?= $subject['faculty_id'] ?>"
                                data-schedule-days='<?= json_encode($subject_days) ?>' 
                            >Edit</button>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="subject_id" value="<?= $subject['subject_id'] ?>">
                                <button type="submit" name="action" value="delete" class="btn btn_delete" onclick="return confirm('Delete this subject?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal_overlay" id="editModal">
        <div class="modal_card">
            <div class="modal_header">
            <h2>EDIT SUBJECT</h2>
            </div>
            <form method="post" class="add_subject modal_form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" id="modal_subject_id" name="subject_id">
                
                <div class="subject_grid_col">
                    <label for="modal_subject_code">Subject Code:</label>
                    <input type="text" id="modal_subject_code" name="subject_code" required>

                    <label for="modal_subject_name">Subject Name:</label>
                    <input type="text" id="modal_subject_name" name="subject_name" required>
                
                    <label for="modal_assigned_faculty">Assigned Faculty:</label>
                    <select id="modal_assigned_faculty" name="assigned_faculty" required>
                        <option value="">-- Select Faculty --</option>
                        <?php foreach ($faculties as $faculty): ?>
                            <option value="<?= $faculty['faculty_id'] ?>"><?= htmlspecialchars($faculty['faculty_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="subject_grid_col">
                    <label>Day:</label>
                    <div class="subject_days">
                        <?php foreach ($day_options as $day): ?>
                            <label class="subject_day_item">
                                <input type="checkbox" name="schedule_day[]" value="<?= $day ?>">
                                <span><?= $day ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <label for="modal_start_time">Time (Start - End):</label>
                    <input type="time" id="modal_start_time" name="start_time" required>
                    <input type="time" id="modal_end_time" name="end_time" required>

                    <div class="buttons">
                        <button type="button" class="btn btn_clear" onclick="closeEditModal()">Cancel</button>
                        <button type="submit" class="btn btn_add">Update Subject</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(button) {
            document.querySelectorAll('.subject_days input[type="checkbox"]').forEach(cb => cb.checked = false);

            const subjectId = button.getAttribute('data-subject-id');
            const subjectCode = button.getAttribute('data-subject-code');
            const subjectName = button.getAttribute('data-subject-name');
            const startTime = button.getAttribute('data-start-time');
            const endTime = button.getAttribute('data-end-time');
            const facultyId = button.getAttribute('data-faculty-id');
            
            const rawDays = button.getAttribute('data-schedule-days');
            const scheduleDays = rawDays ? JSON.parse(rawDays) : [];

            document.getElementById('modal_subject_id').value = subjectId;
            document.getElementById('modal_subject_code').value = subjectCode;
            document.getElementById('modal_subject_name').value = subjectName;
            document.getElementById('modal_start_time').value = startTime;
            document.getElementById('modal_end_time').value = endTime;
            document.getElementById('modal_assigned_faculty').value = facultyId;

            document.querySelectorAll('.subject_days input[type="checkbox"]').forEach(checkbox => {
                if (scheduleDays.includes(checkbox.value)) {
                    checkbox.checked = true;
                }
            });

            document.getElementById('editModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        document.querySelectorAll('.edit_trigger').forEach(button => {
            button.addEventListener('click', function() {
                openEditModal(this);
            });
        });
    </script>
</body>
</html>
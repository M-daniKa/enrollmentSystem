<?php
require 'db.php'; 

$student_course = ''; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    
    $name = $_POST['student_name'];
    $email = $_POST['student_email'];
    $course = $_POST['student_course'];
    $target_dir = "uploads/";

    $file_name = time() . '_' . basename($_FILES["student_picture"]["name"]);
    $target_file = $target_dir . $file_name;
    $upload_ok = true;

    if (move_uploaded_file($_FILES["student_picture"]["tmp_name"], $target_file)) {
        $stmt = $conn->prepare("INSERT INTO student (student_name, student_email, student_course, student_picture) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $course, $target_file);
        
        if ($stmt->execute()) {
            header("Location: student.php?success=1");
            exit();
        } else {
            echo "Error: " . $conn->error;
        }
    } else {
        echo "Sorry, there was an error uploading your file.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $student_id = (int) ($_POST['student_id'] ?? 0);
    $student_name = $_POST['student_name'] ?? '';
    $student_email = $_POST['student_email'] ?? '';
    $student_course = $_POST['student_course'] ?? '';
    $existing_picture = $_POST['existing_picture'] ?? '';

    if ($student_id > 0) {
        $new_picture = $existing_picture;

        if (!empty($_FILES['student_picture']['name'])) {
            $target_dir = 'uploads/';
            $file_name = time() . '_' . basename($_FILES['student_picture']['name']);
            $target_file = $target_dir . $file_name;

            if (move_uploaded_file($_FILES['student_picture']['tmp_name'], $target_file)) {
                if (!empty($existing_picture) && file_exists($existing_picture)) {
                    unlink($existing_picture);
                }
                $new_picture = $target_file;
            }
        }

        $stmt = $conn->prepare('UPDATE student SET student_name = ?, student_email = ?, student_course = ?, student_picture = ? WHERE student_id = ?');
        $stmt->bind_param('ssssi', $student_name, $student_email, $student_course, $new_picture, $student_id);

        if ($stmt->execute()) {
            header('Location: student.php?updated=1');
            exit();
        } else {
            echo 'Error: ' . $conn->error;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $student_id = (int) ($_POST['student_id'] ?? 0);

    if ($student_id > 0) {
        $stmt = $conn->prepare("SELECT student_picture FROM student WHERE student_id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $stmt->bind_result($student_picture);
        $stmt->fetch();
        $stmt->close();

        if (!empty($student_picture) && file_exists($student_picture)) {
            unlink($student_picture);
        }

        $stmt = $conn->prepare("DELETE FROM student WHERE student_id = ?");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $stmt->close();

        header("Location: student.php?deleted=1");
        exit();
    }
}

$query = "SELECT * FROM student";
$result = $conn->query($query);
$students = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Student</title>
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
            <h1>STUDENTS</h1>
        </div>

        <form method="post" enctype="multipart/form-data">
            <div class="add_student">
                <h2>ADD STUDENT</h2>
                <div class="student_grid_col">
                    <label for="student_name">Student Name:</label>
                    <input type="text" id="student_name" name="student_name" placeholder="Enter Student Name">

                    <label for="student_email">Student Email:</label>
                    <input type="email" id="student_email" name="student_email" placeholder="Enter Student Email">
                </div>

                <div class="student_grid_col">
                    <label for="student_course">Student Course:</label>
                    <select id="student_course" name="student_course">
                        <option value="BSIT" <?= $student_course === 'BSIT' ? 'selected' : '' ?>>BSIT</option>
                        <option value="BTVTED" <?= $student_course === 'BTVTED' ? 'selected' : '' ?>>BTVTED</option>
                        <option value="BSNED" <?= $student_course === 'BSNED' ? 'selected' : '' ?>>BSNED</option>
                        <option value="BECED" <?= $student_course === 'BECED' ? 'selected' : '' ?>>BECED</option>
                        <option value="BEED" <?= $student_course === 'BEED' ? 'selected' : '' ?>>BEED</option>
                        <option value="BSED" <?= $student_course === 'BSED' ? 'selected' : '' ?>>BSED</option>
                        <option value="BSABE" <?= $student_course === 'BSABE' ? 'selected' : '' ?>>BSABE</option>
                    </select>

                    <label for="student_picture">Student Picture:</label>
                    <input type="file" id="student_picture" name="student_picture" accept="image/*">
                </div>

                <div class="buttons">
                    <button type="reset" class="btn btn_clear">Clear</button>
                    <button type="submit" name="action" value="add" class="btn btn_add">Add Student</button>
                </div>
            </div>
        </form>

        <div class="student_list">
            <h2>STUDENT LIST</h2>
            <table>
                <thead>
                    <tr>
                        <th class="fit-content">ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th class="fit-content">Course</th>
                        <th class="fit-content">Picture</th>
                        <th class="fit-content">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= $student['student_id'] ?></td>
                        <td><?= $student['student_name'] ?></td>
                        <td><?= $student['student_email'] ?></td>
                        <td><?= $student['student_course'] ?></td>
                        <td>
                            <?php if (!empty($student['student_picture'])): ?>
                                <img src="<?= $student['student_picture'] ?>" alt="Student Picture" width="100">
                            <?php else: ?>
                                <p>No Picture</p>
                            <?php endif; ?>
                        </td>
                        <td class="student_actions">
                            <form method="post">
                                <input type="hidden" name="student_id" value="<?= $student['student_id'] ?>">
                                <button
                                    type="button"
                                    class="btn btn_edit edit_trigger"
                                    data-student-id="<?= (int) $student['student_id'] ?>"
                                    data-student-name="<?= htmlspecialchars($student['student_name'], ENT_QUOTES) ?>"
                                    data-student-email="<?= htmlspecialchars($student['student_email'], ENT_QUOTES) ?>"
                                    data-student-course="<?= htmlspecialchars($student['student_course'], ENT_QUOTES) ?>"
                                    data-student-picture="<?= htmlspecialchars($student['student_picture'], ENT_QUOTES) ?>"
                                >Edit</button>
                                <button type="submit" name="action" value="delete" class="btn btn_delete" onclick="return confirm('Are you sure you want to delete records of this student?')">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="edit_modal" class="modal_overlay">
        <div class="modal_card">
            <div class="modal_header">
                <h2>Edit Student</h2>
            </div>

            <form method="post" enctype="multipart/form-data" class="add_student modal_form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="student_id" id="edit_student_id">
                <input type="hidden" name="existing_picture" id="edit_existing_picture">

                <div class="student_grid_col">
                    <label for="edit_student_name">Student Name:</label>
                    <input type="text" id="edit_student_name" name="student_name" required>

                    <label for="edit_student_email">Student Email:</label>
                    <input type="email" id="edit_student_email" name="student_email" required>
                </div>

                <div class="student_grid_col">
                    <label for="edit_student_course">Student Course:</label>
                    <select id="edit_student_course" name="student_course" required>
                        <option value="BSIT">BSIT</option>
                        <option value="BTVTED">BTVTED</option>
                        <option value="BSNED">BSNED</option>
                        <option value="BECED">BECED</option>
                        <option value="BEED">BEED</option>
                        <option value="BSED">BSED</option>
                        <option value="BSABE">BSABE</option>
                    </select>

                    <label for="edit_student_picture">Student Picture:</label>
                    <input type="file" id="edit_student_picture" name="student_picture" accept="image/*">
                </div>

                <div class="modal_actions">
                    <button type="button" class="btn btn_clear" id="edit_cancel">Cancel</button>
                    <button type="submit" class="btn btn_add">Update Student</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('edit_modal');
            const closeBtn = document.getElementById('edit_modal_close');
            const cancelBtn = document.getElementById('edit_cancel');
            const triggers = document.querySelectorAll('.edit_trigger');

            const idInput = document.getElementById('edit_student_id');
            const existingPictureInput = document.getElementById('edit_existing_picture');
            const nameInput = document.getElementById('edit_student_name');
            const emailInput = document.getElementById('edit_student_email');
            const courseInput = document.getElementById('edit_student_course');

            function openModal(button) {
                idInput.value = button.dataset.studentId || '';
                existingPictureInput.value = button.dataset.studentPicture || '';
                nameInput.value = button.dataset.studentName || '';
                emailInput.value = button.dataset.studentEmail || '';
                courseInput.value = button.dataset.studentCourse || '';
                modal.classList.add('is_open');
            }

            function closeModal() {
                modal.classList.remove('is_open');
            }

            triggers.forEach(function (button) {
                button.addEventListener('click', function () {
                    openModal(button);
                });
            });

            cancelBtn.addEventListener('click', closeModal);

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    closeModal();
                }
            });
        })();
    </script>
</body>
</html>
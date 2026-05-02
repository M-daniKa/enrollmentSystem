<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = $_POST['faculty_name'] ?? '';
    $email = $_POST['faculty_email'] ?? '';

    $stmt = $conn->prepare('INSERT INTO faculty (faculty_name, faculty_email) VALUES (?, ?)');
    $stmt->bind_param('ss', $name, $email);
    if ($stmt->execute()) {
        header('Location: faculty.php?success=1');
        exit();
    } else {
        echo 'Error: ' . $conn->error;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $faculty_id = (int) ($_POST['faculty_id'] ?? 0);
    $name = $_POST['faculty_name'] ?? '';
    $email = $_POST['faculty_email'] ?? '';

    if ($faculty_id > 0) {
        $stmt = $conn->prepare('UPDATE faculty SET faculty_name = ?, faculty_email = ? WHERE faculty_id = ?');
        $stmt->bind_param('ssi', $name, $email, $faculty_id);
        if ($stmt->execute()) {
            header('Location: faculty.php?updated=1');
            exit();
        } else {
            echo 'Error: ' . $conn->error;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $faculty_id = (int) ($_POST['faculty_id'] ?? 0);

    if ($faculty_id > 0) {
        $stmt = $conn->prepare('DELETE FROM faculty WHERE faculty_id = ?');
        $stmt->bind_param('i', $faculty_id);
        $stmt->execute();
        $stmt->close();

        header('Location: faculty.php?deleted=1');
        exit();
    }
}

$query = 'SELECT * FROM faculty';
$result = $conn->query($query);
$faculties = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Faculty</title>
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
            <h1>FACULTY</h1>
        </div>

        <form method="post">
            <div class="add_faculty">
                <h2>ADD FACULTY</h2>
                <div class="faculty_grid_col">
                    <label for="faculty_name">Faculty Name:</label>
                    <input type="text" id="faculty_name" name="faculty_name" placeholder="Enter Faculty Name" required>
                </div>

                <div class="faculty_grid_col">
                    <label for="faculty_email">Faculty Email:</label>
                    <input type="email" id="faculty_email" name="faculty_email" placeholder="Enter Faculty Email" required>
                </div>

                <div class="buttons">
                    <button type="reset" class="btn btn_clear">Clear</button>
                    <button type="submit" name="action" value="add" class="btn btn_add">Add Faculty</button>
                </div>
            </div>
        </form>

        <div class="faculty_list">
            <h2>FACULTY LIST</h2>
            <table>
                <thead>
                    <tr>
                        <th class="fit-content">ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th class="fit-content">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($faculties as $faculty): ?>
                    <tr>
                        <td><?= $faculty['faculty_id'] ?></td>
                        <td><?= $faculty['faculty_name'] ?></td>
                        <td><?= $faculty['faculty_email'] ?></td>
                        <td class="fit-content">
                            <form method="post">
                                <input type="hidden" name="faculty_id" value="<?= $faculty['faculty_id'] ?>">
                                <button
                                    type="button"
                                    class="btn btn_edit edit_trigger"
                                    data-faculty-id="<?= (int) $faculty['faculty_id'] ?>"
                                    data-faculty-name="<?= htmlspecialchars($faculty['faculty_name'], ENT_QUOTES) ?>"
                                    data-faculty-email="<?= htmlspecialchars($faculty['faculty_email'], ENT_QUOTES) ?>"
                                >Edit</button>
                                <button type="submit" name="action" value="delete" class="btn btn_delete" onclick="return confirm('Are you sure you want to delete this faculty?')">Delete</button>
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
                <h2>Edit Faculty</h2>
            </div>

            <form method="post" class="add_faculty modal_form">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="faculty_id" id="edit_faculty_id">

                <div class="faculty_grid_col">
                    <label for="edit_faculty_name">Faculty Name:</label>
                    <input type="text" id="edit_faculty_name" name="faculty_name" required>
                </div>

                <div class="faculty_grid_col">
                    <label for="edit_faculty_email">Faculty Email:</label>
                    <input type="email" id="edit_faculty_email" name="faculty_email" required>
                </div>

                <div class="modal_actions">
                    <button type="button" class="btn btn_clear" id="edit_cancel">Cancel</button>
                    <button type="submit" class="btn btn_add">Update Faculty</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('edit_modal');
            const cancelBtn = document.getElementById('edit_cancel');
            const triggers = document.querySelectorAll('.edit_trigger');

            const idInput = document.getElementById('edit_faculty_id');
            const nameInput = document.getElementById('edit_faculty_name');
            const emailInput = document.getElementById('edit_faculty_email');

            function openModal(button) {
                idInput.value = button.dataset.facultyId || '';
                nameInput.value = button.dataset.facultyName || '';
                emailInput.value = button.dataset.facultyEmail || '';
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
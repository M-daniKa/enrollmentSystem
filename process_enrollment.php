<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: enrollment.php');
    exit();
}

$action = $_POST['action'] ?? '';

if ($action === 'enroll') {
    $student_id = (int) ($_POST['student_id'] ?? 0);
    $subject_id = (int) ($_POST['subject_id'] ?? 0);

    if ($student_id > 0 && $subject_id > 0) {
        // prevent duplicate enrollments
        $stmt = $conn->prepare('SELECT COUNT(*) FROM enrollment WHERE student_id = ? AND subject_id = ?');
        $stmt->bind_param('ii', $student_id, $subject_id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count == 0) {
            $stmt = $conn->prepare('INSERT INTO enrollment (student_id, subject_id) VALUES (?, ?)');
            $stmt->bind_param('ii', $student_id, $subject_id);
            $stmt->execute();
            $stmt->close();
            header('Location: enrollment.php?enrolled=1');
            exit();
        } else {
            header('Location: enrollment.php?exists=1');
            exit();
        }
    }
    header('Location: enrollment.php?error=1');
    exit();
}

if ($action === 'delete') {
    $enrollment_id = (int) ($_POST['enrollment_id'] ?? 0);
    if ($enrollment_id > 0) {
        $stmt = $conn->prepare('DELETE FROM enrollment WHERE enrollment_id = ?');
        $stmt->bind_param('i', $enrollment_id);
        $stmt->execute();
        $stmt->close();
        header('Location: enrollment.php?removed=1');
        exit();
    }
    header('Location: enrollment.php?error=1');
    exit();
}

header('Location: enrollment.php');
exit();

?>

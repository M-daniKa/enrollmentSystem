<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css">
    <title>Enrollment System</title>
</head>
<body>
    <header class="header">
        <div class="header_content">
            <h2>Enrollment System</h2>
        </div>
    </header>
    <form class="main_menu">
        <div class="container">
            <h1>MAIN MENU</h1>
            <button type="button" class="menu_btn" onclick="window.location.href='student.php'">Student</button>
            <button type="button" class="menu_btn" onclick="window.location.href='faculty.php'">Faculty</button>
            <button type="button" class="menu_btn" onclick="window.location.href='subject.php'">Subject</button>
            <button type="button" class="menu_btn menu_btn_primary" onclick="window.location.href='enrollment.php'">Enrollment</button>
        </div>
    </form>
</body>
</html>
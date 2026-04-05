<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'learner') {
    header("Location: ../auth/login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Join a Class</title>
</head>
<body>

<h2>Join a Class</h2>

<form method="POST" action="join_class_process.php">
    <label>Class Code</label><br>
    <input type="text" name="class_code" required><br><br>

    <button type="submit">Join Class</button>
</form>

</body>
</html>

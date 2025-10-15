<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $title = trim($_POST['title']);
    $subject = trim($_POST['subject']);
    $priority = $_POST['priority'];
    $due_date = $_POST['due_date'];

    $allowed_priorities = ['Low', 'Medium', 'High'];

    if (!in_array($priority, $allowed_priorities)) {
        $error = "Invalid priority value.";
    } elseif (empty($title) || empty($due_date)) {
        $error = "Title and Due Date are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, subject, priority, due_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $user_id, $title, $subject, $priority, $due_date);

        if($stmt->execute()){
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Failed to add task: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Task</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="form-container">
    <h2>Add Task</h2>
    <?php if($error) echo "<p style='color:red;'>".htmlspecialchars($error)."</p>"; ?>
    <form method="POST">
        <input type="text" name="title" placeholder="Title" value="<?= isset($title) ? htmlspecialchars($title) : '' ?>" required><br>
        <input type="text" name="subject" placeholder="Subject" value="<?= isset($subject) ? htmlspecialchars($subject) : '' ?>"><br>
        <select name="priority" required>
            <option value="Low" <?= (isset($priority) && $priority=='Low')?'selected':'' ?>>Low</option>
            <option value="Medium" <?= (!isset($priority) || $priority=='Medium')?'selected':'' ?>>Medium</option>
            <option value="High" <?= (isset($priority) && $priority=='High')?'selected':'' ?>>High</option>
        </select><br>
        <input type="date" name="due_date" value="<?= isset($due_date) ? htmlspecialchars($due_date) : '' ?>" required><br>
        <button type="submit">Add Task</button>
    </form>
    <p><a href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>

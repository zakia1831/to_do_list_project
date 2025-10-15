<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$error = '';
$allowed_priorities = ['Low', 'Medium', 'High'];
$allowed_statuses = ['Pending', 'In Progress', 'Completed'];

if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$task_id = (int)$_GET['id'];

// Fetch existing task for this user
$stmt = $conn->prepare("SELECT id, title, subject, priority, due_date, status FROM tasks WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $task_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Task not found or does not belong to user
    header("Location: dashboard.php");
    exit();
}

$task = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $title = trim($_POST['title'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $priority = $_POST['priority'] ?? '';
    $due_date = $_POST['due_date'] ?? '';
    $status = $_POST['status'] ?? $task['status'];

    if (!in_array($priority, $allowed_priorities, true)) {
        $error = "Invalid priority value.";
    } elseif (!in_array($status, $allowed_statuses, true)) {
        $error = "Invalid status value.";
    } elseif (empty($title) || empty($due_date)) {
        $error = "Title and Due Date are required.";
    } else {
        $stmt = $conn->prepare("UPDATE tasks SET title = ?, subject = ?, priority = ?, due_date = ?, status = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssssii", $title, $subject, $priority, $due_date, $status, $task_id, $user_id);
        if ($stmt->execute()) {
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Failed to update task: " . $conn->error;
        }
    }

    // Keep form values on error
    $task['title'] = $title;
    $task['subject'] = $subject;
    $task['priority'] = $priority;
    $task['due_date'] = $due_date;
    $task['status'] = $status;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Task</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="form-container">
    <h2>Edit Task</h2>
    <?php if($error) echo "<p style='color:red;'>".htmlspecialchars($error)."</p>"; ?>
    <form method="POST">
        <input type="text" name="title" placeholder="Title" value="<?= htmlspecialchars($task['title']) ?>" required><br>
        <input type="text" name="subject" placeholder="Subject" value="<?= htmlspecialchars($task['subject']) ?>"><br>
        <select name="priority" required>
            <option value="Low" <?= ($task['priority']==='Low')?'selected':'' ?>>Low</option>
            <option value="Medium" <?= ($task['priority']==='Medium')?'selected':'' ?>>Medium</option>
            <option value="High" <?= ($task['priority']==='High')?'selected':'' ?>>High</option>
        </select><br>
        <input type="date" name="due_date" value="<?= htmlspecialchars($task['due_date']) ?>" required><br>
        <select name="status" required>
            <option value="Pending" <?= ($task['status']==='Pending')?'selected':'' ?>>Pending</option>
            <option value="In Progress" <?= ($task['status']==='In Progress')?'selected':'' ?>>In Progress</option>
            <option value="Completed" <?= ($task['status']==='Completed')?'selected':'' ?>>Completed</option>
        </select><br>
        <button type="submit">Save Changes</button>
    </form>
    <p><a href="dashboard.php">Back to Dashboard</a></p>
</div>
</body>
</html>

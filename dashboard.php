<?php
session_start();
include 'includes/db.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare("SELECT * FROM tasks WHERE user_id = ? ORDER BY due_date");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$tasks = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My To-Do List</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>My To-Do List</h2>
    <a href="add_task.php" class="btn">Add Task</a>
    
    <?php if($tasks->num_rows > 0): ?>
    <table>
        <tr>
            <th>Title</th>
            <th>Subject</th>
            <th>Priority</th>
            <th>Due</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
        <?php while($row = $tasks->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['title']) ?></td>
            <td><?= htmlspecialchars($row['subject']) ?></td>
            <td><?= htmlspecialchars($row['priority']) ?></td>
            <td>
                <?php
                    $due = new DateTime($row['due_date']);
                    $today = new DateTime('today');
                    $diffDays = (int)$today->diff($due)->format('%r%a');
                    $badgeText = '';
                    $badgeClass = '';
                    if ($diffDays < 0) { $badgeText = 'Overdue'; $badgeClass = 'badge badge-overdue'; }
                    elseif ($diffDays === 0) { $badgeText = 'Due Today'; $badgeClass = 'badge badge-today'; }
                    elseif ($diffDays <= 3) { $badgeText = 'Due Soon'; $badgeClass = 'badge badge-soon'; }
                ?>
                <?= htmlspecialchars($row['due_date']) ?>
                <?php if ($badgeText): ?>
                    <span class="<?= $badgeClass ?>"><?= $badgeText ?></span>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($row['status']) ?></td>
            <td>
                <a href="edit_task.php?id=<?= $row['id'] ?>">Edit</a> |
                <a href="delete_task.php?id=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this task?')">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
        <p style="margin-top:20px;">You have no tasks yet. Click <a href="add_task.php">here</a> to add your first task!</p>
    <?php endif; ?>

    <p style="margin-top:20px;"><a href="dashboard.php?logout=1" onclick="return confirm('Are you sure you want to logout?');">Logout</a></p>
</div>
</body>
</html>

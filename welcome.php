<?php
// Initialize the session
session_start();

// Check if the user is logged in; if not, redirect to login page
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="card dashboard-card">
        <div class="avatar">
            <?php echo strtoupper(substr(htmlspecialchars($_SESSION["username"]), 0, 1)); ?>
        </div>
        <span class="badge badge-success">Active Session</span>
        <h2>Hi, <?php echo htmlspecialchars($_SESSION["username"]); ?>!</h2>
        <p class="subtitle">You are securely authenticated via PHP sessions. Your session remains protected until you sign out.</p>
        <a href="logout.php" class="btn btn-danger">Sign Out</a>
    </div>
</body>
</html>
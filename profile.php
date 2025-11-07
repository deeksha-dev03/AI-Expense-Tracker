<?php
session_start();
include 'config.php'; // Ensure database connection is included

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php"); // Redirect to login if not logged in
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user details
$query = "SELECT id, name, username, email FROM users WHERE id = '$user_id'";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Fetch total income and total expense
$query_income = "SELECT SUM(amount) AS total_income FROM income WHERE user_id = '$user_id'";
$query_expense = "SELECT SUM(amount) AS total_expense FROM expenses WHERE user_id = '$user_id'";

$result_income = mysqli_query($conn, $query_income);
$result_expense = mysqli_query($conn, $query_expense);

$income = mysqli_fetch_assoc($result_income)['total_income'] ?? 0;
$expense = mysqli_fetch_assoc($result_expense)['total_expense'] ?? 0;
$balance = $income - $expense;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile</title>
    <link rel="stylesheet" href="profile.css"> <!-- Ensure your CSS file is linked -->
</head>
<body>

<div class="profile-container">
    <h2>User Profile</h2>
    <div class="profile-details">
        <p><strong>ID:</strong> <?php echo $user['id']; ?></p>
        <p><strong>Username:</strong> <?php echo $user['username']; ?></p>
        <p><strong>Email:</strong> <?php echo $user['email']; ?></p>
        <p><strong>Balance Remaining:</strong> ₹<?php echo $balance; ?></p>
    </div>
    <a href="logout.php" class="logout-btn">Logout</a>
</div>

</body>
</html>

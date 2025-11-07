<?php
session_start();
$conn = new mysqli("localhost", "root", "", "expense");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("❌ User not authenticated. Please log in.");
}

$user_id = $_SESSION['user_id'];
$user_message = strtolower(trim($_POST['message'] ?? ''));

if (empty($user_message)) {
    die("❌ Invalid input. Please provide a message.");
}

// ✅ Retrieve Total Balance
$sql_balance = "SELECT (SELECT SUM(amount) FROM income WHERE user_id = ?) - (SELECT SUM(amount) FROM expenses WHERE user_id = ?) AS total_balance";
$stmt_balance = $conn->prepare($sql_balance);
$stmt_balance->bind_param("ii", $user_id, $user_id);
$stmt_balance->execute();
$result_balance = $stmt_balance->get_result();
$row_balance = $result_balance->fetch_assoc();
$total_balance = $row_balance['total_balance'] ?? 0;

$api_key = "AIzaSyAma9XymcUfnbg5yw86MyjH0M-tHAjTfOQ";
$api_url = "https://generativelanguage.googleapis.com/v1/models/gemini-1.5-pro:generateContent?key=$api_key";

if (preg_match('/\binvest\b|\binvestment\b|\bwhere to invest\b|\bhow to invest\b/', $user_message)) {
    // ✅ Fetch investment advice from Gemini API
    $prompt = "Provide investment advice based on a balance of ₹$total_balance. Format the response with bold headings, bullet points, and line breaks for readability.";
} elseif (preg_match('/\ball expenses\b/', $user_message)) {
    // ✅ Fetch all expenses
    $sql_expenses = "SELECT category, amount, date FROM expenses WHERE user_id = ? ORDER BY date DESC";
    $stmt_expenses = $conn->prepare($sql_expenses);
    $stmt_expenses->bind_param("i", $user_id);
    $stmt_expenses->execute();
    $result_expenses = $stmt_expenses->get_result();
    
    if ($result_expenses->num_rows > 0) {
        echo "<b>All Expenses:</b><br>";
        while ($row = $result_expenses->fetch_assoc()) {
            echo "<b>Category:</b> " . $row['category'] . " | <b>Amount:</b> ₹" . $row['amount'] . " | <b>Date:</b> " . $row['date'] . "<br>";
        }
    } else {
        echo "No expenses found.";
    }
    exit;
} elseif (preg_match('/\bexpenses in food\b/', $user_message)) {
    // ✅ Fetch expenses in food category
    $sql_food_expenses = "SELECT amount, date FROM expenses WHERE user_id = ? AND category = 'food' ORDER BY date DESC";
    $stmt_food_expenses = $conn->prepare($sql_food_expenses);
    $stmt_food_expenses->bind_param("i", $user_id);
    $stmt_food_expenses->execute();
    $result_food_expenses = $stmt_food_expenses->get_result();
    
    if ($result_food_expenses->num_rows > 0) {
        echo "<b>Food Expenses:</b><br>";
        while ($row = $result_food_expenses->fetch_assoc()) {
            echo "<b>Amount:</b> ₹" . $row['amount'] . " | <b>Date:</b> " . $row['date'] . "<br>";
        }
    } else {
        echo "No expenses found in the food category.";
    }
    exit;
}
elseif (preg_match('/\bmy all income\b/', $user_message)) {
    // ✅ Fetch all income records
    $sql_income = "SELECT source, amount, date FROM income WHERE user_id = ? ORDER BY date DESC";
    $stmt_income = $conn->prepare($sql_income);
    $stmt_income->bind_param("i", $user_id);
    $stmt_income->execute();
    $result_income = $stmt_income->get_result();
    
    if ($result_income->num_rows > 0) {
        echo "<b>All Income Records:</b><br>";
        while ($row = $result_income->fetch_assoc()) {
            echo "<b>Source:</b> " . $row['source'] . " | <b>Amount:</b> ₹" . $row['amount'] . " | <b>Date:</b> " . $row['date'] . "<br>";
        }
    } else {
        echo "No income records found.";
    }
    exit;
} elseif (preg_match('/\bexpenses in (january|february|march|april|may|june|july|august|september|october|november|december)\b/', $user_message, $matches)) {
    // ✅ Fetch expenses for a specific month
    $month = ucfirst($matches[1]);
    $sql_month_expenses = "SELECT category, amount, date FROM expenses WHERE user_id = ? AND MONTHNAME(date) = ? ORDER BY date DESC";
    $stmt_month_expenses = $conn->prepare($sql_month_expenses);
    $stmt_month_expenses->bind_param("is", $user_id, $month);
    $stmt_month_expenses->execute();
    $result_month_expenses = $stmt_month_expenses->get_result();
    
    if ($result_month_expenses->num_rows > 0) {
        echo "<b>Expenses in $month:</b><br>";
        while ($row = $result_month_expenses->fetch_assoc()) {
            echo "<b>Category:</b> " . $row['category'] . " | <b>Amount:</b> ₹" . $row['amount'] . " | <b>Date:</b> " . $row['date'] . "<br>";
        }
    } else {
        echo "No expenses found for $month.";
    }
    exit;
} elseif (preg_match('/\bincome in (january|february|march|april|may|june|july|august|september|october|november|december)\b/', $user_message, $matches)) {
    // ✅ Fetch income for a specific month
    $month = ucfirst($matches[1]);
    $sql_month_income = "SELECT source, amount, date FROM income WHERE user_id = ? AND MONTHNAME(date) = ? ORDER BY date DESC";
    $stmt_month_income = $conn->prepare($sql_month_income);
    $stmt_month_income->bind_param("is", $user_id, $month);
    $stmt_month_income->execute();
    $result_month_income = $stmt_month_income->get_result();
    
    if ($result_month_income->num_rows > 0) {
        echo "<b>Income in $month:</b><br>";
        while ($row = $result_month_income->fetch_assoc()) {
            echo "<b>Source:</b> " . $row['source'] . " | <b>Amount:</b> ₹" . $row['amount'] . " | <b>Date:</b> " . $row['date'] . "<br>";
        }
    } else {
        echo "No income records found for $month.";
    }
    exit;
}elseif (preg_match('/\bnext month expense prediction\b|\bexpense prediction\b|\bprediction\b|\bpredict\b/', $user_message)) {
    // ✅ Fetch last 6 months' expenses
    $sql_expenses = "SELECT DATE_FORMAT(date, '%Y-%m') AS month, SUM(amount) AS amount 
                     FROM expenses WHERE user_id = ? 
                     GROUP BY month ORDER BY month DESC LIMIT 6";
    $stmt_expenses = $conn->prepare($sql_expenses);
    $stmt_expenses->bind_param("i", $user_id);
    $stmt_expenses->execute();
    $result_expenses = $stmt_expenses->get_result();
    
    $expense_data = [];
    while ($row = $result_expenses->fetch_assoc()) {
        $expense_data[] = $row;
    }

    if (empty($expense_data)) {
        echo "❌ Not enough data for prediction.";
        exit;
    }

    // ✅ Call Python script for prediction
    $command = "python predict_expense.py";
    $process = proc_open($command, [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w']
    ], $pipes);

    fwrite($pipes[0], json_encode($expense_data));  // Send JSON data to Python
    fclose($pipes[0]);

    $python_output = stream_get_contents($pipes[1]); // Get output from Python
    fclose($pipes[1]);

    $error_output = stream_get_contents($pipes[2]); // Get error if any
    fclose($pipes[2]);

    proc_close($process);

    $prediction = json_decode($python_output, true);

    if (isset($prediction['predicted_expense'])) {
        echo "<b>📊 Next Month Expense Prediction:</b><br>";
        echo "Based on past trends, you are expected to spend approximately <b>₹" . $prediction['predicted_expense'] . "</b> next month.";
    } else {
        echo "❌ Failed to generate prediction.";
    }

    exit;
} else {
    // ✅ Fetch general AI response from Gemini API
    $prompt = "Answer the following question: '$user_message'. Format the response properly for readability.";
}

$data = json_encode(["contents" => [["parts" => [["text" => $prompt]]]]]);

$options = [
    "http" => [
        "method"  => "POST",
        "header"  => "Content-Type: application/json",
        "content" => $data
    ]
];

$context  = stream_context_create($options);
$response = file_get_contents($api_url, false, $context);

if ($response === FALSE) {
    die("❌ Error fetching response from AI.");
}

$response_data = json_decode($response, true);

if (!isset($response_data['candidates'][0]['content']['parts'][0]['text'])) {
    die("❌ Error processing AI response.");
}

$ai_response = nl2br($response_data['candidates'][0]['content']['parts'][0]['text']);

echo $ai_response;

$conn->close();
?>
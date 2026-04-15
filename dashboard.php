<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}
$username = $_SESSION['user'];

$totalIncome = 0;
$totalExpense = 0;

// Read transactions
if (file_exists('xml/transactions.xml')) {
    $transactions = simplexml_load_file('xml/transactions.xml');
    foreach ($transactions->transaction as $tx) {
        if ((string)$tx->user === $username) {
            $amount = (float)$tx->amount;
            if ((string)$tx->type === 'income') {
                $totalIncome += $amount;
            } else if ((string)$tx->type === 'expense') {
                $totalExpense += $amount;
            }
        }
    }
}
$balance = $totalIncome - $totalExpense;

$budget_success = '';
if (isset($_GET['success']) && $_GET['success'] == 1) {
    $budget_success = 'Budget saved successfully';
}

// Handle budget setting
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['set_budget'])) {
    $newBudget = (float)$_POST['budget_amount'];
    
    $xmlFile = 'xml/budget.xml';
    if (!file_exists($xmlFile)) {
        if (!is_dir('xml')) mkdir('xml', 0777, true);
        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;
        $root = $xml->createElement('budgets');
        $xml->appendChild($root);
        $xml->save($xmlFile);
    }
    
    $budgets = simplexml_load_file($xmlFile);
    $found = false;
    foreach ($budgets->budget as $b) {
        // Checking for user_id to match updated structure, fallback to user for backwards compatibility
        if ((string)$b->user_id === $username || (string)$b->user === $username) {
            $b->amount = $newBudget;
            if (!isset($b->user_id)) {
                $b->addChild('user_id', htmlspecialchars($username));
                unset($b->user);
            }
            $found = true;
            break;
        }
    }
    if (!$found) {
        $budget = $budgets->addChild('budget');
        $budget->addChild('user_id', htmlspecialchars($username));
        $budget->addChild('amount', htmlspecialchars((string)$newBudget));
    }
    $budgets->asXML($xmlFile);
    
    // Reload page
    header("Location: dashboard.php?success=1");
    exit();
}

// Read current budget
$currentBudget = 0;
if (file_exists('xml/budget.xml')) {
    $budgets = simplexml_load_file('xml/budget.xml');
    foreach ($budgets->budget as $b) {
        if ((string)$b->user_id === $username || (string)$b->user === $username) {
            $currentBudget = (float)$b->amount;
            break;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Smart Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">Smart Expense Tracker</div>
        <div class="nav-links">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="add_transaction.php">Add Transaction</a>
            <a href="view_transactions.php">View Transactions</a>
            <a href="logout.php">Logout (<?php echo htmlspecialchars($username); ?>)</a>
        </div>
    </nav>
    <div class="container">
        <h2 class="mb-4">Welcome, <?php echo htmlspecialchars($username); ?>!</h2>
        
        <?php if ($budget_success): ?>
            <div class="alert success"><?php echo $budget_success; ?></div>
        <?php endif; ?>

        <?php if ($currentBudget > 0 && $totalExpense > $currentBudget): ?>
            <div class="alert error" style="color: red;">
                <strong>Warning: You exceeded your budget!</strong> (Expenses: ₹<?php echo number_format($totalExpense, 2); ?> / Budget: ₹<?php echo number_format($currentBudget, 2); ?>)
            </div>
        <?php endif; ?>

        <div class="summary-grid">
            <div class="card summary-card income">
                <h3>Total Income</h3>
                <p class="amount">₹<?php echo number_format($totalIncome, 2); ?></p>
            </div>
            <div class="card summary-card expense">
                <h3>Total Expenses</h3>
                <p class="amount">₹<?php echo number_format($totalExpense, 2); ?></p>
            </div>
            <div class="card summary-card balance">
                <h3>Remaining Balance</h3>
                <p class="amount">₹<?php echo number_format($balance, 2); ?></p>
            </div>
        </div>

        <div class="card mt-4">
            <div class="budget-display mb-4">
                <h3 style="font-size: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                    Current Monthly Budget: 
                    <span class="text-primary" style="font-size: 1.8rem;">₹<?php echo number_format($currentBudget, 2); ?></span>
                </h3>
            </div>
            <hr>
            <h4 class="mt-4 mb-3">Update Budget</h4>
            <form method="POST" action="dashboard.php" class="form-inline">
                <input type="number" step="0.01" name="budget_amount" placeholder="Enter Amount" value="<?php echo htmlspecialchars((string)$currentBudget); ?>" required>
                <button type="submit" name="set_budget" class="btn btn-primary">Save Budget</button>
            </form>
        </div>
    </div>
</body>
</html>

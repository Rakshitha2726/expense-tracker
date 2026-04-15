<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}
$username = $_SESSION['user'];

// Load categories for filter
$categories = [];
if (file_exists('xml/categories.xml')) {
    $cats = simplexml_load_file('xml/categories.xml');
    foreach ($cats->category as $c) {
        $categories[] = (string)$c->name;
    }
}

$filter_category = isset($_GET['category']) ? $_GET['category'] : '';
$filter_date = isset($_GET['date']) ? $_GET['date'] : '';

$myTransactions = [];
if (file_exists('xml/transactions.xml')) {
    $transactions = simplexml_load_file('xml/transactions.xml');
    foreach ($transactions->transaction as $tx) {
        if ((string)$tx->user === $username) {
            $cat = ltrim(rtrim((string)$tx->category));
            $dt = (string)$tx->date;
            
            // Category filter logic - Match "All", empty, or exact category match
            $matchCat = ($filter_category === "" || $filter_category === "All" || $cat === $filter_category);
            
            // Date filter logic
            $matchDate = empty($filter_date) || $dt === $filter_date;
            
            if ($matchCat && $matchDate) {
                $myTransactions[] = [
                    'type' => (string)$tx->type,
                    'amount' => (float)$tx->amount,
                    'category' => $cat,
                    'date' => $dt,
                    'description' => (string)$tx->description
                ];
            }
        }
    }
}

// Sort by date DESC
usort($myTransactions, function($a, $b) {
    return strtotime($b['date']) - strtotime($a['date']);
});

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Transactions - Smart Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">Smart Expense Tracker</div>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="add_transaction.php">Add Transaction</a>
            <a href="view_transactions.php" class="active">View Transactions</a>
            <a href="logout.php">Logout (<?php echo htmlspecialchars($username); ?>)</a>
        </div>
    </nav>
    <div class="container">
        <h2 class="mb-4">Your Transactions</h2>
        
        <div class="card filter-card">
            <form method="GET" action="view_transactions.php" class="form-inline">
                <select name="category">
                    <option value="All" <?php if ($filter_category === 'All' || $filter_category === '') echo 'selected'; ?>>All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php if ($filter_category === $cat) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($cat); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="view_transactions.php" class="btn btn-outline">Clear</a>
            </form>
        </div>

        <div class="card table-card overflow-x">
            <table class="table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($myTransactions) > 0): ?>
                        <?php foreach ($myTransactions as $t): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($t['date']); ?></td>
                                <td>
                                    <span class="badge <?php echo $t['type'] === 'income' ? 'badge-income' : 'badge-expense'; ?>">
                                        <?php echo ucfirst($t['type']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($t['category']); ?></td>
                                <td><?php echo htmlspecialchars($t['description']); ?></td>
                                <td class="<?php echo $t['type'] === 'income' ? 'text-success' : 'text-danger'; ?>">
                                    <?php echo $t['type'] === 'income' ? '+' : '-'; ?>₹<?php echo number_format($t['amount'], 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center">No transactions found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

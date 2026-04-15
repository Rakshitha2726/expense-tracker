<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit();
}
$username = $_SESSION['user'];
$success = '';

// Load categories
$categories = [];
if (file_exists('xml/categories.xml')) {
    $cats = simplexml_load_file('xml/categories.xml');
    foreach ($cats->category as $c) {
        $categories[] = [
            'name' => (string)$c->name,
            'type' => (string)$c->type
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type'];
    $amount = $_POST['amount'];
    $category = $_POST['category'];
    $date = $_POST['date'];
    $description = $_POST['description'];

    $xmlFile = 'xml/transactions.xml';
    if (!file_exists($xmlFile)) {
        if (!is_dir('xml')) mkdir('xml', 0777, true);
        $xml = new DOMDocument('1.0', 'UTF-8');
        $xml->formatOutput = true;
        $root = $xml->createElement('transactions');
        $xml->appendChild($root);
        $xml->save($xmlFile);
    }

    $transactions = simplexml_load_file($xmlFile);
    $tx = $transactions->addChild('transaction');
    $tx->addChild('user', htmlspecialchars($username));
    $tx->addChild('type', htmlspecialchars($type));
    $tx->addChild('amount', htmlspecialchars($amount));
    $tx->addChild('category', htmlspecialchars($category));
    $tx->addChild('date', htmlspecialchars($date));
    $tx->addChild('description', htmlspecialchars($description));
    
    $transactions->asXML($xmlFile);
    $success = "Transaction added successfully!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Transaction - Smart Expense Tracker</title>
    <link rel="stylesheet" href="css/style.css">
    <script>
        function updateCategories() {
            var allCategories = <?php echo json_encode($categories); ?>;
            var type = document.getElementById("type").value;
            var categorySelect = document.getElementById("category");
            
            categorySelect.innerHTML = "";
            for (var i = 0; i < allCategories.length; i++) {
                if (allCategories[i].type == type || allCategories[i].type == 'both') {
                    var option = document.createElement("option");
                    option.text = allCategories[i].name;
                    option.value = allCategories[i].name;
                    categorySelect.add(option);
                }
            }
        }
    </script>
</head>
<body onload="updateCategories()">
    <nav class="navbar">
        <div class="nav-brand">Smart Expense Tracker</div>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="add_transaction.php" class="active">Add Transaction</a>
            <a href="view_transactions.php">View Transactions</a>
            <a href="logout.php">Logout (<?php echo htmlspecialchars($username); ?>)</a>
        </div>
    </nav>
    <div class="container form-container">
        <div class="card form-card">
            <h2 class="mb-4">Add New Transaction</h2>
            <?php if ($success): ?>
                <div class="alert success"><?php echo $success; ?></div>
            <?php endif; ?>
            <form method="POST" action="add_transaction.php">
                <div class="form-group">
                    <label>Type</label>
                    <select name="type" id="type" onchange="updateCategories()" required>
                        <option value="expense">Expense</option>
                        <option value="income">Income</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Amount (₹)</label>
                    <input type="number" step="0.01" name="amount" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="category" required>
                        <!-- Populated dynamically by JS -->
                    </select>
                </div>
                <div class="form-group">
                    <label>Date</label>
                    <input type="date" name="date" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100">Add Transaction</button>
            </form>
        </div>
    </div>
</body>
</html>

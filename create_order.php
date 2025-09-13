
<?php
require_once 'config.php';

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Validate input
        $employee_id = (int)$_POST['employee_id'];
        $customer_id = (int)$_POST['customer_id'];
        $products = $_POST['products'] ?? [];
        $quantities = $_POST['quantities'] ?? [];
        
        if (empty($employee_id) || empty($customer_id) || empty($products)) {
            throw new Exception("Please fill all required fields");
        }
        
        // Insert order
        $stmt = $pdo->prepare("INSERT INTO `Order` (Employee_id, Customer_id, Order_Date) VALUES (?, ?, NOW())");
        $stmt->execute([$employee_id, $customer_id]);
        $order_id = $pdo->lastInsertId();
        
        // Insert order details
        $total_amount = 0;
        for ($i = 0; $i < count($products); $i++) {
            if (!empty($products[$i]) && !empty($quantities[$i])) {
                $product_id = (int)$products[$i];
                $qty = (int)$quantities[$i];
                
                // Get product price
                $stmt = $pdo->prepare("SELECT Price FROM Product WHERE Product_id = ?");
                $stmt->execute([$product_id]);
                $product = $stmt->fetch();
                
                if ($product) {
                    // Insert order detail
                    $stmt = $pdo->prepare("INSERT INTO Order_Detail (Order_id, Product_id, Qty) VALUES (?, ?, ?)");
                    $stmt->execute([$order_id, $product_id, $qty]);
                    
                    $total_amount += $product['Price'] * $qty;
                }
            }
        }
        
        // Insert payment record
        $stmt = $pdo->prepare("INSERT INTO Payment (Order_id, Employee_id, Amount, Date) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$order_id, $employee_id, $total_amount]);
        
        $pdo->commit();
        $message = "Order #$order_id created successfully! Total amount: " . format_currency($total_amount);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $error = "Error creating order: " . $e->getMessage();
    }
}

// Get employees, customers, and products for dropdowns
try {
    $employees = $pdo->query("SELECT Employee_id, Name FROM Employee ORDER BY Name")->fetchAll();
    $customers = $pdo->query("SELECT Customer_id, Name FROM Customer ORDER BY Name")->fetchAll();
    $products = $pdo->query("SELECT Product_id, Name, Price FROM Product ORDER BY Name")->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading data: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create New Order</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
            color: #333;
        }
        
        .header {
            background-color: #2c3e50;
            color: white;
            padding: 1rem;
            text-align: center;
        }
        
        .nav {
            background-color: #34495e;
            padding: 0;
        }
        
        .nav ul {
            list-style: none;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .nav li {
            margin: 0;
        }
        
        .nav a {
            display: block;
            color: white;
            padding: 15px 20px;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .nav a:hover {
            background-color: #2c3e50;
        }
        
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .form-container {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        select, input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .product-row {
            display: grid;
            grid-template-columns: 2fr 1fr auto;
            gap: 1rem;
            align-items: end;
            margin-bottom: 0.5rem;
        }
        
        .btn {
            background-color: #3498db;
            color: white;
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: background-color 0.3s;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .btn-secondary {
            background-color: #95a5a6;
        }
        
        .btn-secondary:hover {
            background-color: #7f8c8d;
        }
        
        .btn-danger {
            background-color: #e74c3c;
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .message {
            background-color: #27ae60;
            color: white;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .error {
            background-color: #e74c3c;
            color: white;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .products-section {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .products-section h3 {
            margin-bottom: 1rem;
            color: #2c3e50;
        }
        
        @media (max-width: 768px) {
            .nav ul {
                flex-direction: column;
            }
            
            .product-row {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Create New Order</h1>
    </div>
    
    <nav class="nav">
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="orders.php">Orders</a></li>
            <li><a href="customers.php">Customers</a></li>
            <li><a href="products.php">Products</a></li>
            <li><a href="employees.php">Employees</a></li>
            <li><a href="payments.php">Payments</a></li>
            <li><a href="create_order.php" style="background-color: #2c3e50;">New Order</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <?php if($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="form-container">
            <form method="POST" id="orderForm">
                <div class="form-group">
                    <label for="employee_id">Employee *</label>
                    <select name="employee_id" id="employee_id" required>
                        <option value="">Select Employee</option>
                        <?php foreach($employees as $employee): ?>
                            <option value="<?php echo $employee['Employee_id']; ?>">
                                <?php echo htmlspecialchars($employee['Name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="customer_id">Customer *</label>
                    <select name="customer_id" id="customer_id" required>
                        <option value="">Select Customer</option>
                        <?php foreach($customers as $customer): ?>
                            <option value="<?php echo $customer['Customer_id']; ?>">
                                <?php echo htmlspecialchars($customer['Name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="products-section">
                    <h3>Order Items</h3>
                    <div id="productRows">
                        <div class="product-row">
                            <div>
                                <label>Product</label>
                                <select name="products[]" required>
                                    <option value="">Select Product</option>
                                    <?php foreach($products as $product): ?>
                                        <option value="<?php echo $product['Product_id']; ?>" data-price="<?php echo $product['Price']; ?>">
                                            <?php echo htmlspecialchars($product['Name']); ?> - <?php echo format_currency($product['Price']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label>Quantity</label>
                                <input type="number" name="quantities[]" min="1" value="1" required>
                            </div>
                            <div>
                                <button type="button" class="btn btn-danger" onclick="removeProductRow(this)">Remove</button>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="addProductRow()">Add Product</button>
                </div>
                
                <button type="submit" class="btn">Create Order</button>
            </form>
        </div>
    </div>
    
    <script>
        function addProductRow() {
            const productRows = document.getElementById('productRows');
            const newRow = document.createElement('div');
            newRow.className = 'product-row';
            newRow.innerHTML = `
                <div>
                    <label>Product</label>
                    <select name="products[]">
                        <option value="">Select Product</option>
                        <?php foreach($products as $product): ?>
                            <option value="<?php echo $product['Product_id']; ?>" data-price="<?php echo $product['Price']; ?>">
                                <?php echo htmlspecialchars($product['Name']); ?> - <?php echo format_currency($product['Price']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Quantity</label>
                    <input type="number" name="quantities[]" min="1" value="1">
                </div>
                <div>
                    <button type="button" class="btn btn-danger" onclick="removeProductRow(this)">Remove</button>
                </div>
            `;
            productRows.appendChild(newRow);
        }
        
        function removeProductRow(button) {
            const productRows = document.getElementById('productRows');
            if (productRows.children.length > 1) {
                button.closest('.product-row').remove();
            } else {
                alert('At least one product is required');
            }
        }
    </script>
</body>
</html>

<?php
require_once 'config.php';

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'add':
                    $name = sanitize_input($_POST['name']);
                    $price = (float)$_POST['price'];
                    $other = sanitize_input($_POST['other']);
                    
                    if ($price <= 0) {
                        throw new Exception("Price must be greater than 0");
                    }
                    
                    $stmt = $pdo->prepare("INSERT INTO Product (Name, Price, Other) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $price, $other]);
                    
                    $message = "Product added successfully!";
                    break;
                    
                case 'update':
                    $product_id = (int)$_POST['product_id'];
                    $name = sanitize_input($_POST['name']);
                    $price = (float)$_POST['price'];
                    $other = sanitize_input($_POST['other']);
                    
                    if ($price <= 0) {
                        throw new Exception("Price must be greater than 0");
                    }
                    
                    $stmt = $pdo->prepare("UPDATE Product SET Name = ?, Price = ?, Other = ? WHERE Product_id = ?");
                    $stmt->execute([$name, $price, $other, $product_id]);
                    
                    $message = "Product updated successfully!";
                    break;
            }
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $product_id = (int)$_GET['delete'];
        
        // Check if product is used in orders
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Order_Detail WHERE Product_id = ?");
        $stmt->execute([$product_id]);
        $usage_count = $stmt->fetchColumn();
        
        if ($usage_count > 0) {
            $error = "Cannot delete product. It is used in existing orders.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM Product WHERE Product_id = ?");
            $stmt->execute([$product_id]);
            $message = "Product deleted successfully!";
        }
    } catch (PDOException $e) {
        $error = "Error deleting product: " . $e->getMessage();
    }
}

// Get product for editing
$edit_product = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM Product WHERE Product_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_product = $stmt->fetch();
}

// Get all products with sales statistics
try {
    $stmt = $pdo->query("
        SELECT 
            p.*,
            COALESCE(SUM(od.Qty), 0) as Total_Sold,
            COALESCE(SUM(od.Qty * p.Price), 0) as Total_Revenue,
            COUNT(DISTINCT od.Order_id) as Order_Count
        FROM Product p
        LEFT JOIN Order_Detail od ON p.Product_id = od.Product_id
        GROUP BY p.Product_id
        ORDER BY p.Name
    ");
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading products: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products Management</title>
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
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .form-container {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .products-container {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1rem;
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }
        
        input, textarea {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        textarea {
            height: 80px;
            resize: vertical;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        
        th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        
        .text-right {
            text-align: right;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 1rem;
            transition: background-color 0.3s;
        }
        
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #7f8c8d;
        }
        
        .btn-warning {
            background-color: #f39c12;
            color: white;
        }
        
        .btn-warning:hover {
            background-color: #e67e22;
        }
        
        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .btn-small {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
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
        
        .actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .stat-item {
            text-align: center;
            padding: 1rem;
            background-color: #f8f9fa;
            border-radius: 5px;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #3498db;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.875rem;
        }
        
        @media (max-width: 768px) {
            .nav ul {
                flex-direction: column;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .actions {
                flex-direction: column;
            }
            
            th, td {
                padding: 8px;
                font-size: 0.875rem;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Products Management</h1>
        <p>Manage product inventory and pricing</p>
    </div>
    
    <nav class="nav">
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="orders.php">Orders</a></li>
            <li><a href="customers.php">Customers</a></li>
            <li><a href="products.php" style="background-color: #2c3e50;">Products</a></li>
            <li><a href="employees.php">Employees</a></li>
            <li><a href="payments.php">Payments</a></li>
            <li><a href="create_order.php">New Order</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <?php if($message): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Product Form -->
        <div class="form-container">
            <h2><?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?php echo $edit_product ? 'update' : 'add'; ?>">
                <?php if($edit_product): ?>
                    <input type="hidden" name="product_id" value="<?php echo $edit_product['Product_id']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Product Name *</label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo $edit_product ? htmlspecialchars($edit_product['Name']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="price">Price *</label>
                        <input type="number" id="price" name="price" step="0.01" min="0.01"
                               value="<?php echo $edit_product ? $edit_product['Price'] : ''; ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="other">Description/Notes</label>
                    <textarea id="other" name="other" placeholder="Product description or additional notes"><?php echo $edit_product ? htmlspecialchars($edit_product['Other']) : ''; ?></textarea>
                </div>
                
                <div class="actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_product ? 'Update Product' : 'Add Product'; ?>
                    </button>
                    <?php if($edit_product): ?>
                        <a href="products.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Products List -->
        <div class="products-container">
            <h2>All Products</h2>
            
            <!-- Summary Stats -->
            <div class="stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($products); ?></div>
                    <div class="stat-label">Total Products</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo format_currency(array_sum(array_column($products, 'Total_Revenue'))); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo array_sum(array_column($products, 'Total_Sold')); ?></div>
                    <div class="stat-label">Items Sold</div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Price</th>
                            <th>Description</th>
                            <th class="text-right">Sold</th>
                            <th class="text-right">Revenue</th>
                            <th class="text-right">Orders</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($products)): ?>
                            <?php foreach($products as $product): ?>
                                <tr>
                                    <td><?php echo $product['Product_id']; ?></td>
                                    <td><?php echo htmlspecialchars($product['Name']); ?></td>
                                    <td><?php echo format_currency($product['Price']); ?></td>
                                    <td><?php echo htmlspecialchars($product['Other']); ?></td>
                                    <td class="text-right"><?php echo $product['Total_Sold']; ?></td>
                                    <td class="text-right"><?php echo format_currency($product['Total_Revenue']); ?></td>
                                    <td class="text-right"><?php echo $product['Order_Count']; ?></td>
                                    <td>
                                        <div class="actions">
                                            <a href="?edit=<?php echo $product['Product_id']; ?>" class="btn btn-warning btn-small">Edit</a>
                                            <a href="?delete=<?php echo $product['Product_id']; ?>" 
                                               class="btn btn-danger btn-small" 
                                               onclick="return confirm('Are you sure you want to delete this product?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center;">No products found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-hide messages after 5 seconds
        setTimeout(function() {
            var messages = document.querySelectorAll('.message, .error');
            messages.forEach(function(message) {
                message.style.opacity = '0';
                setTimeout(function() {
                    message.style.display = 'none';
                }, 300);
            });
        }, 5000);
    </script>
</body>
</html>
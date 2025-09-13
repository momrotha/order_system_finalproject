
<?php
require_once 'config.php';

// Handle delete order
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $order_id = (int)$_GET['delete'];
        
        // Delete order (cascade will handle order_detail and payment)
        $stmt = $pdo->prepare("DELETE FROM `Order` WHERE Order_id = ?");
        $stmt->execute([$order_id]);
        
        $message = "Order deleted successfully!";
    } catch (PDOException $e) {
        $error = "Error deleting order: " . $e->getMessage();
    }
}

// Get orders with customer and employee info
try {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $limit = 10;
    $offset = ($page - 1) * $limit;
    
    // Count total orders
    $stmt = $pdo->query("SELECT COUNT(*) FROM `Order`");
    $total_orders = $stmt->fetchColumn();
    $total_pages = ceil($total_orders / $limit);
    
    // Get orders with pagination
    $stmt = $pdo->prepare("
        SELECT 
            o.Order_id,
            o.Order_Date,
            c.Name as Customer_Name,
            e.Name as Employee_Name,
            COALESCE(p.Amount, 0) as Total_Amount,
            (SELECT COUNT(*) FROM Order_Detail od WHERE od.Order_id = o.Order_id) as Item_Count
        FROM `Order` o
        LEFT JOIN Customer c ON o.Customer_id = c.Customer_id
        LEFT JOIN Employee e ON o.Employee_id = e.Employee_id
        LEFT JOIN Payment p ON o.Order_id = p.Order_id
        ORDER BY o.Order_Date DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$limit, $offset]);
    $orders = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $error = "Error loading orders: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Management</title>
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
        
        .orders-container {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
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
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 3px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 0.875rem;
            transition: background-color 0.3s;
        }
        
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .btn-danger {
            background-color: #e74c3c;
            color: white;
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
        }
        
        .btn-success {
            background-color: #27ae60;
            color: white;
        }
        
        .btn-success:hover {
            background-color: #229954;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 1rem;
        }
        
        .pagination a {
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            background-color: #3498db;
            color: white;
            text-decoration: none;
            border-radius: 3px;
        }
        
        .pagination a:hover {
            background-color: #2980b9;
        }
        
        .pagination .current {
            background-color: #2c3e50;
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
        
        @media (max-width: 768px) {
            .nav ul {
                flex-direction: column;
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
        <h1>Orders Management</h1>
        <p>View and manage all orders</p>
    </div>
    
    <nav class="nav">
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="orders.php" style="background-color: #2c3e50;">Orders</a></li>
            <li><a href="customers.php">Customers</a></li>
            <li><a href="products.php">Products</a></li>
            <li><a href="employees.php">Employees</a></li>
            <li><a href="payments.php">Payments</a></li>
            <li><a href="create_order.php">New Order</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <?php if(isset($message)): ?>
            <div class="message"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="orders-container">
            <div style="display: flex; justify-content: between; align-items: center; margin-bottom: 1rem;">
                <h2>All Orders</h2>
                <a href="create_order.php" class="btn btn-success">+ New Order</a>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Employee</th>
                            <th>Items</th>
                            <th>Total Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($orders)): ?>
                            <?php foreach($orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['Order_id']; ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($order['Order_Date'])); ?></td>
                                    <td><?php echo htmlspecialchars($order['Customer_Name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['Employee_Name']); ?></td>
                                    <td><?php echo $order['Item_Count']; ?> items</td>
                                    <td><?php echo format_currency($order['Total_Amount']); ?></td>
                                    <td>
                                        <div class="actions">
                                            <a href="order_details.php?id=<?php echo $order['Order_id']; ?>" class="btn btn-primary">View</a>
                                            <a href="?delete=<?php echo $order['Order_id']; ?>" 
                                               class="btn btn-danger" 
                                               onclick="return confirm('Are you sure you want to delete this order?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No orders found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if($total_pages > 1): ?>
                <div class="pagination">
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>" 
                           class="<?php echo ($page == $i) ? 'current' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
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
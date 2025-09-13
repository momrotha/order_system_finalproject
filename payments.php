
<?php
require_once 'config.php';

// Get dashboard statistics
try {
    $stats = [];
    
    // Total Orders
    $stmt = $pdo->query("SELECT COUNT(*) as total_orders FROM `Order`");
    $stats['total_orders'] = $stmt->fetchColumn();
    
    // Total Customers
    $stmt = $pdo->query("SELECT COUNT(*) as total_customers FROM Customer");
    $stats['total_customers'] = $stmt->fetchColumn();
    
    // Total Products
    $stmt = $pdo->query("SELECT COUNT(*) as total_products FROM Product");
    $stats['total_products'] = $stmt->fetchColumn();
    
    // Total Revenue
    $stmt = $pdo->query("SELECT SUM(Amount) as total_revenue FROM Payment");
    $stats['total_revenue'] = $stmt->fetchColumn() ?? 0;
    
    // Recent Orders
    $stmt = $pdo->query("
        SELECT o.Order_id, o.Order_Date, c.Name as Customer_Name, e.Name as Employee_Name
        FROM `Order` o
        JOIN Customer c ON o.Customer_id = c.Customer_id
        JOIN Employee e ON o.Employee_id = e.Employee_id
        ORDER BY o.Order_Date DESC
        LIMIT 5
    ");
    $recent_orders = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $error = "Error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management System - Dashboard</title>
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
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #3498db;
        }
        
        .stat-label {
            color: #666;
            margin-top: 0.5rem;
        }
        
        .recent-orders {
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
        
        .error {
            background-color: #e74c3c;
            color: white;
            padding: 1rem;
            border-radius: 5px;
            margin: 1rem 0;
        }
        
        @media (max-width: 768px) {
            .nav ul {
                flex-direction: column;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Order Management System</h1>
        <p>Dashboard Overview</p>
    </div>
    
    <nav class="nav">
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="orders.php">Orders</a></li>
            <li><a href="customers.php">Customers</a></li>
            <li><a href="products.php">Products</a></li>
            <li><a href="employees.php">Employees</a></li>
            <li><a href="payments.php">Payments</a></li>
            <li><a href="create_order.php">New Order</a></li>
        </ul>
    </nav>
    
    <div class="container">
        <?php if(isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_customers']; ?></div>
                <div class="stat-label">Total Customers</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_products']; ?></div>
                <div class="stat-label">Total Products</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number"><?php echo format_currency($stats['total_revenue']); ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>
        
        <div class="recent-orders">
            <h2>Recent Orders</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Employee</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($recent_orders)): ?>
                            <?php foreach($recent_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['Order_id']; ?></td>
                                    <td><?php echo date('M d, Y H:i', strtotime($order['Order_Date'])); ?></td>
                                    <td><?php echo htmlspecialchars($order['Customer_Name']); ?></td>
                                    <td><?php echo htmlspecialchars($order['Employee_Name']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">No orders found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <h1>Hello world</h1>
</body>
</html>
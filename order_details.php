
<?php
require_once 'config.php';

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$order_id) {
    header('Location: orders.php');
    exit;
}

try {
    // Get order information
    $stmt = $pdo->prepare("
        SELECT 
            o.Order_id,
            o.Order_Date,
            c.Customer_id,
            c.Name as Customer_Name,
            c.Address as Customer_Address,
            e.Employee_id,
            e.Name as Employee_Name,
            p.Amount as Payment_Amount,
            p.Date as Payment_Date
        FROM `Order` o
        LEFT JOIN Customer c ON o.Customer_id = c.Customer_id
        LEFT JOIN Employee e ON o.Employee_id = e.Employee_id
        LEFT JOIN Payment p ON o.Order_id = p.Order_id
        WHERE o.Order_id = ?
    ");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header('Location: orders.php');
        exit;
    }
    
    // Get order details (products)
    $stmt = $pdo->prepare("
        SELECT 
            od.Detail_id,
            od.Qty,
            p.Name as Product_Name,
            p.Price as Product_Price,
            (od.Qty * p.Price) as Line_Total
        FROM Order_Detail od
        JOIN Product p ON od.Product_id = p.Product_id
        WHERE od.Order_id = ?
        ORDER BY od.Detail_id
    ");
    $stmt->execute([$order_id]);
    $order_details = $stmt->fetchAll();
    
    // Calculate totals
    $subtotal = 0;
    foreach ($order_details as $detail) {
        $subtotal += $detail['Line_Total'];
    }
    
} catch (PDOException $e) {
    $error = "Error loading order details: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - #<?php echo $order_id; ?></title>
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
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .order-header {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .order-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 1rem;
        }
        
        .info-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
        }
        
        .info-section h3 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
            border-bottom: 2px solid #3498db;
            padding-bottom: 0.25rem;
        }
        
        .info-item {
            margin-bottom: 0.5rem;
        }
        
        .info-label {
            font-weight: bold;
            color: #555;
        }
        
        .order-items {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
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
        
        .text-right {
            text-align: right;
        }
        
        .total-section {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-top: 1rem;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .total-row.grand-total {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c3e50;
            border-top: 2px solid #3498db;
            padding-top: 0.5rem;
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
        
        .btn-secondary {
            background-color: #95a5a6;
            color: white;
        }
        
        .btn-secondary:hover {
            background-color: #7f8c8d;
        }
        
        .btn-primary {
            background-color: #3498db;
            color: white;
        }
        
        .btn-primary:hover {
            background-color: #2980b9;
        }
        
        .actions {
            margin-top: 1rem;
            display: flex;
            gap: 1rem;
        }
        
        .error {
            background-color: #e74c3c;
            color: white;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .status {
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.875rem;
            font-weight: bold;
        }
        
        .status-paid {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        @media (max-width: 768px) {
            .nav ul {
                flex-direction: column;
            }
            
            .order-info {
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
        <h1>Order Details - #<?php echo $order_id; ?></h1>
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
        <?php if(isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php else: ?>
            
            <div class="order-header">
                <div class="order-info">
                    <div class="info-section">
                        <h3>Order Information</h3>
                        <div class="info-item">
                            <span class="info-label">Order ID:</span> #<?php echo $order['Order_id']; ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Order Date:</span> <?php echo date('F d, Y H:i:s', strtotime($order['Order_Date'])); ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status:</span> 
                            <?php if($order['Payment_Amount'] > 0): ?>
                                <span class="status status-paid">Paid</span>
                            <?php else: ?>
                                <span class="status status-pending">Pending Payment</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="info-section">
                        <h3>Customer Information</h3>
                        <div class="info-item">
                            <span class="info-label">Name:</span> <?php echo htmlspecialchars($order['Customer_Name']); ?>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Address:</span> <?php echo htmlspecialchars($order['Customer_Address']); ?>
                        </div>
                    </div>
                    
                    <div class="info-section">
                        <h3>Employee Information</h3>
                        <div class="info-item">
                            <span class="info-label">Employee:</span> <?php echo htmlspecialchars($order['Employee_Name']); ?>
                        </div>
                        <?php if($order['Payment_Date']): ?>
                            <div class="info-item">
                                <span class="info-label">Payment Date:</span> <?php echo date('F d, Y H:i:s', strtotime($order['Payment_Date'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <div class="order-items">
                <h2>Order Items</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Product Name</th>
                                <th class="text-right">Price</th>
                                <th class="text-right">Quantity</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($order_details as $detail): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($detail['Product_Name']); ?></td>
                                    <td class="text-right"><?php echo format_currency($detail['Product_Price']); ?></td>
                                    <td class="text-right"><?php echo $detail['Qty']; ?></td>
                                    <td class="text-right"><?php echo format_currency($detail['Line_Total']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="total-section">
                    <div class="total-row">
                        <span>Subtotal:</span>
                        <span><?php echo format_currency($subtotal); ?></span>
                    </div>
                    <div class="total-row grand-total">
                        <span>Grand Total:</span>
                        <span><?php echo format_currency($subtotal); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="actions">
                <a href="orders.php" class="btn btn-secondary">← Back to Orders</a>
                <a href="javascript:window.print()" class="btn btn-primary">Print Order</a>
            </div>
            
        <?php endif; ?>
    </div>
</body>
</html>
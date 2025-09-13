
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
                    $dob = $_POST['dob'] ?: null;
                    $address = sanitize_input($_POST['address']);
                    
                    $stmt = $pdo->prepare("INSERT INTO Customer (Name, DOB, Address) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $dob, $address]);
                    
                    $message = "Customer added successfully!";
                    break;
                    
                case 'update':
                    $customer_id = (int)$_POST['customer_id'];
                    $name = sanitize_input($_POST['name']);
                    $dob = $_POST['dob'] ?: null;
                    $address = sanitize_input($_POST['address']);
                    
                    $stmt = $pdo->prepare("UPDATE Customer SET Name = ?, DOB = ?, Address = ? WHERE Customer_id = ?");
                    $stmt->execute([$name, $dob, $address, $customer_id]);
                    
                    $message = "Customer updated successfully!";
                    break;
            }
        }
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle delete
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    try {
        $customer_id = (int)$_GET['delete'];
        
        // Check if customer has orders
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `Order` WHERE Customer_id = ?");
        $stmt->execute([$customer_id]);
        $order_count = $stmt->fetchColumn();
        
        if ($order_count > 0) {
            $error = "Cannot delete customer. They have existing orders.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM Customer WHERE Customer_id = ?");
            $stmt->execute([$customer_id]);
            $message = "Customer deleted successfully!";
        }
    } catch (PDOException $e) {
        $error = "Error deleting customer: " . $e->getMessage();
    }
}

// Get customer for editing
$edit_customer = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM Customer WHERE Customer_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_customer = $stmt->fetch();
}

// Get all customers
try {
    $stmt = $pdo->query("
        SELECT 
            c.*,
            COUNT(o.Order_id) as Order_Count,
            COALESCE(SUM(p.Amount), 0) as Total_Spent
        FROM Customer c
        LEFT JOIN `Order` o ON c.Customer_id = o.Customer_id
        LEFT JOIN Payment p ON o.Order_id = p.Order_id
        GROUP BY c.Customer_id
        ORDER BY c.Name
    ");
    $customers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading customers: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers Management</title>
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
        
        .customers-container {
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
        
        .btn-success {
            background-color: #27ae60;
            color: white;
        }
        
        .btn-success:hover {
            background-color: #229954;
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
        <h1>Customers Management</h1>
        <p>Manage customer information</p>
    </div>
    
    <nav class="nav">
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="orders.php">Orders</a></li>
            <li><a href="customers.php" style="background-color: #2c3e50;">Customers</a></li>
            <li><a href="products.php">Products</a></li>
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
        
        <!-- Customer Form -->
        <div class="form-container">
            <h2><?php echo $edit_customer ? 'Edit Customer' : 'Add New Customer'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?php echo $edit_customer ? 'update' : 'add'; ?>">
                <?php if($edit_customer): ?>
                    <input type="hidden" name="customer_id" value="<?php echo $edit_customer['Customer_id']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Customer Name *</label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo $edit_customer ? htmlspecialchars($edit_customer['Name']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" 
                               value="<?php echo $edit_customer ? $edit_customer['DOB'] : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea id="address" name="address" placeholder="Enter customer address"><?php echo $edit_customer ? htmlspecialchars($edit_customer['Address']) : ''; ?></textarea>
                </div>
                
                <div class="actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_customer ? 'Update Customer' : 'Add Customer'; ?>
                    </button>
                    <?php if($edit_customer): ?>
                        <a href="customers.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Customers List -->
        <div class="customers-container">
            <h2>All Customers</h2>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Date of Birth</th>
                            <th>Address</th>
                            <th>Orders</th>
                            <th>Total Spent</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($customers)): ?>
                            <?php foreach($customers as $customer): ?>
                                <tr>
                                    <td><?php echo $customer['Customer_id']; ?></td>
                                    <td><?php echo htmlspecialchars($customer['Name']); ?></td>
                                    <td><?php echo $customer['DOB'] ? date('M d, Y', strtotime($customer['DOB'])) : 'N/A'; ?></td>
                                    <td><?php echo htmlspecialchars($customer['Address']); ?></td>
                                    <td><?php echo $customer['Order_Count']; ?></td>
                                    <td><?php echo format_currency($customer['Total_Spent']); ?></td>
                                    <td>
                                        <div class="actions">
                                            <a href="?edit=<?php echo $customer['Customer_id']; ?>" class="btn btn-warning btn-small">Edit</a>
                                            <a href="?delete=<?php echo $customer['Customer_id']; ?>" 
                                               class="btn btn-danger btn-small" 
                                               onclick="return confirm('Are you sure you want to delete this customer?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No customers found</td>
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
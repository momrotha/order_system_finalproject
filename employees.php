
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
                    $position = sanitize_input($_POST['position']);
                    $dob = $_POST['dob'] ?: null;
                    
                    $stmt = $pdo->prepare("INSERT INTO Employee (Name, Position, DOB) VALUES (?, ?, ?)");
                    $stmt->execute([$name, $position, $dob]);
                    
                    $message = "Employee added successfully!";
                    break;
                    
                case 'update':
                    $employee_id = (int)$_POST['employee_id'];
                    $name = sanitize_input($_POST['name']);
                    $position = sanitize_input($_POST['position']);
                    $dob = $_POST['dob'] ?: null;
                    
                    $stmt = $pdo->prepare("UPDATE Employee SET Name = ?, Position = ?, DOB = ? WHERE Employee_id = ?");
                    $stmt->execute([$name, $position, $dob, $employee_id]);
                    
                    $message = "Employee updated successfully!";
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
        $employee_id = (int)$_GET['delete'];
        
        // Check if employee has orders or payments
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `Order` WHERE Employee_id = ?");
        $stmt->execute([$employee_id]);
        $order_count = $stmt->fetchColumn();
        
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM Payment WHERE Employee_id = ?");
        $stmt->execute([$employee_id]);
        $payment_count = $stmt->fetchColumn();
        
        if ($order_count > 0 || $payment_count > 0) {
            $error = "Cannot delete employee. They have existing orders or payments.";
        } else {
            $stmt = $pdo->prepare("DELETE FROM Employee WHERE Employee_id = ?");
            $stmt->execute([$employee_id]);
            $message = "Employee deleted successfully!";
        }
    } catch (PDOException $e) {
        $error = "Error deleting employee: " . $e->getMessage();
    }
}

// Get employee for editing
$edit_employee = null;
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM Employee WHERE Employee_id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $edit_employee = $stmt->fetch();
}

// Get all employees with statistics
try {
    $stmt = $pdo->query("
        SELECT 
            e.*,
            COUNT(DISTINCT o.Order_id) as Order_Count,
            COUNT(DISTINCT p.Payment_id) as Payment_Count,
            COALESCE(SUM(p.Amount), 0) as Total_Payments_Processed
        FROM Employee e
        LEFT JOIN `Order` o ON e.Employee_id = o.Employee_id
        LEFT JOIN Payment p ON e.Employee_id = p.Employee_id
        GROUP BY e.Employee_id
        ORDER BY e.Name
    ");
    $employees = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading employees: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees Management</title>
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
        
        .employees-container {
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
        
        input, select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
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
        
        .text-center {
            text-align: center;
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
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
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
        
        .position-badge {
            background-color: #3498db;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: bold;
        }
        
        .position-manager {
            background-color: #e67e22;
        }
        
        .position-associate {
            background-color: #27ae60;
        }
        
        .position-cashier {
            background-color: #9b59b6;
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
        <h1>Employees Management</h1>
        <p>Manage employee information and performance</p>
    </div>
    
    <nav class="nav">
        <ul>
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="orders.php">Orders</a></li>
            <li><a href="customers.php">Customers</a></li>
            <li><a href="products.php">Products</a></li>
            <li><a href="employees.php" style="background-color: #2c3e50;">Employees</a></li>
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
        
        <!-- Employee Form -->
        <div class="form-container">
            <h2><?php echo $edit_employee ? 'Edit Employee' : 'Add New Employee'; ?></h2>
            <form method="POST">
                <input type="hidden" name="action" value="<?php echo $edit_employee ? 'update' : 'add'; ?>">
                <?php if($edit_employee): ?>
                    <input type="hidden" name="employee_id" value="<?php echo $edit_employee['Employee_id']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Employee Name *</label>
                        <input type="text" id="name" name="name" 
                               value="<?php echo $edit_employee ? htmlspecialchars($edit_employee['Name']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="position">Position *</label>
                        <select id="position" name="position" required>
                            <option value="">Select Position</option>
                            <option value="Sales Manager" <?php echo ($edit_employee && $edit_employee['Position'] == 'Sales Manager') ? 'selected' : ''; ?>>Sales Manager</option>
                            <option value="Sales Associate" <?php echo ($edit_employee && $edit_employee['Position'] == 'Sales Associate') ? 'selected' : ''; ?>>Sales Associate</option>
                            <option value="Cashier" <?php echo ($edit_employee && $edit_employee['Position'] == 'Cashier') ? 'selected' : ''; ?>>Cashier</option>
                            <option value="Store Manager" <?php echo ($edit_employee && $edit_employee['Position'] == 'Store Manager') ? 'selected' : ''; ?>>Store Manager</option>
                            <option value="Assistant Manager" <?php echo ($edit_employee && $edit_employee['Position'] == 'Assistant Manager') ? 'selected' : ''; ?>>Assistant Manager</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob" 
                               value="<?php echo $edit_employee ? $edit_employee['DOB'] : ''; ?>">
                    </div>
                </div>
                
                <div class="actions">
                    <button type="submit" class="btn btn-primary">
                        <?php echo $edit_employee ? 'Update Employee' : 'Add Employee'; ?>
                    </button>
                    <?php if($edit_employee): ?>
                        <a href="employees.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Employees List -->
        <div class="employees-container">
            <h2>All Employees</h2>
            
            <!-- Summary Stats -->
            <div class="stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($employees); ?></div>
                    <div class="stat-label">Total Employees</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo array_sum(array_column($employees, 'Order_Count')); ?></div>
                    <div class="stat-label">Orders Processed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo format_currency(array_sum(array_column($employees, 'Total_Payments_Processed'))); ?></div>
                    <div class="stat-label">Payments Processed</div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Position</th>
                            <th>Date of Birth</th>
                            <th class="text-center">Orders</th>
                            <th class="text-center">Payments</th>
                            <th class="text-right">Total Processed</th>
                            <th class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($employees)): ?>
                            <?php foreach($employees as $employee): ?>
                                <tr>
                                    <td><?php echo $employee['Employee_id']; ?></td>
                                    <td><?php echo htmlspecialchars($employee['Name']); ?></td>
                                    <td>
                                        <span class="position-badge <?php 
                                            echo strtolower(str_replace(' ', '-', $employee['Position'])); 
                                        ?>">
                                            <?php echo htmlspecialchars($employee['Position']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $employee['DOB'] ? date('M d, Y', strtotime($employee['DOB'])) : 'N/A'; ?></td>
                                    <td class="text-center"><?php echo $employee['Order_Count']; ?></td>
                                    <td class="text-center"><?php echo $employee['Payment_Count']; ?></td>
                                    <td class="text-right"><?php echo format_currency($employee['Total_Payments_Processed']); ?></td>
                                    <td class="text-center">
                                        <div class="actions">
                                            <a href="?edit=<?php echo $employee['Employee_id']; ?>" class="btn btn-warning btn-small">Edit</a>
                                            <a href="?delete=<?php echo $employee['Employee_id']; ?>" 
                                               class="btn btn-danger btn-small" 
                                               onclick="return confirm('Are you sure you want to delete this employee?')">Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" style="text-align: center;">No employees found</td>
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
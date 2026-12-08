<?php
require_once 'config.php';
requireAdmin();

// Handle user addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $full_name = $_POST['full_name'];
    $phone = $_POST['phone'];
    $start_date = $_POST['start_date'];
    $months = (int)$_POST['months'];
    $daily_rate = 10000;
    
    // Calculate end date from start date + months
    $start = new DateTime($start_date);
    $end = clone $start;
    $end->modify("+{$months} months");
    $end_date = $end->format('Y-m-d');
    
    // Calculate days and total amount
    $interval = $start->diff($end);
    $total_days = $interval->days + 1;
    $total_amount = $total_days * $daily_rate;
    
    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, phone, role) VALUES (?, ?, ?, ?, 'worker')");
    $stmt->bind_param("ssss", $username, $password, $full_name, $phone);
    
    if ($stmt->execute()) {
        $user_id = $conn->insert_id;
        
        // Create agreement
        $stmt = $conn->prepare("INSERT INTO agreements (user_id, start_date, end_date, daily_rate, total_amount, total_days) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issddi", $user_id, $start_date, $end_date, $daily_rate, $total_amount, $total_days);
        $stmt->execute();
        
        header('Location: admin_users.php?success=1');
        exit;
    }
}

// Handle user deletion
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'worker'");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    header('Location: admin_users.php?deleted=1');
    exit;
}

// Get all workers with their agreements
$users = $conn->query("
    SELECT u.*, a.start_date, a.end_date, a.total_amount, a.total_days, a.status as agreement_status
    FROM users u
    LEFT JOIN agreements a ON u.id = a.user_id AND a.status = 'active'
    WHERE u.role = 'worker'
    ORDER BY u.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #0f0622;
            color: #e5e7eb;
            min-height: 100vh;
        }
        .navbar {
            background: linear-gradient(135deg, rgba(30, 20, 50, 0.95) 0%, rgba(20, 10, 40, 0.95) 100%);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(139, 92, 246, 0.2);
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        .navbar-brand {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .navbar-brand .icon {
            font-size: 32px;
            filter: drop-shadow(0 0 10px rgba(139, 92, 246, 0.5));
        }
        .navbar h2 { 
            font-size: 20px;
            color: #fff;
            font-weight: 600;
        }
        .nav-links {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        .nav-links a {
            color: #c4b5fd;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 14px;
        }
        .nav-links a:hover {
            background: rgba(139, 92, 246, 0.2);
            color: #fff;
        }
        .nav-links a.active {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: #fff;
        }
        .nav-links .logout {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: #fff;
        }
        .nav-links .logout:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
        }
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 30px;
        }
        .card {
            background: linear-gradient(135deg, rgba(30, 20, 50, 0.8) 0%, rgba(20, 10, 40, 0.8) 100%);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid rgba(139, 92, 246, 0.2);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            margin-bottom: 30px;
        }
        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 25px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 0;
        }
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #c4b5fd;
            font-size: 14px;
        }
        input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid rgba(139, 92, 246, 0.3);
            border-radius: 10px;
            background: rgba(10, 5, 20, 0.6);
            color: #fff;
            font-size: 15px;
            transition: all 0.3s;
        }
        input:focus {
            outline: none;
            border-color: #8b5cf6;
            background: rgba(10, 5, 20, 0.8);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
        }
        button {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
            padding: 14px 28px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            font-weight: 600;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3);
        }
        button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(139, 92, 246, 0.5);
            background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
        }
        table {
            width: 100%;
            background: linear-gradient(135deg, rgba(30, 20, 50, 0.8) 0%, rgba(20, 10, 40, 0.8) 100%);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(139, 92, 246, 0.2);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }
        th, td {
            padding: 18px 20px;
            text-align: left;
        }
        th {
            background: rgba(139, 92, 246, 0.15);
            color: #c4b5fd;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid rgba(139, 92, 246, 0.2);
        }
        td {
            color: #e5e7eb;
            border-bottom: 1px solid rgba(139, 92, 246, 0.1);
        }
        tr:last-child td {
            border-bottom: none;
        }
        tr:hover {
            background: rgba(139, 92, 246, 0.05);
        }
        .btn-delete {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
        }
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
        }
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <span class="icon">🏍️</span>
            <h2>Manage Users</h2>
        </div>
        <div class="nav-links">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php" class="active">Users</a>
            <a href="admin_payments.php">Payments</a>
            <a href="admin_balances.php">Balances</a>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <span>✓</span> User added successfully!
            </div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">
                <span>✓</span> User deleted successfully!
            </div>
        <?php endif; ?>
        
        <div class="card">
            <h3 class="section-title">➕ Add New Worker</h3>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone">
                    </div>
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" id="start_date" required>
                    </div>
                    <div class="form-group">
                        <label>Number of Months</label>
                        <input type="number" name="months" id="months" min="1" max="60" value="8" required>
                    </div>
                    <div class="form-group" style="grid-column: 1/-1;">
                        <label>End Date (Auto-calculated)</label>
                        <input type="text" id="end_date_display" readonly style="background: rgba(139, 92, 246, 0.1); cursor: not-allowed;" placeholder="Select start date and months">
                    </div>
                </div>
                <button type="submit" name="add_user">Add Worker</button>
            </form>
        </div>
        
        <h3 class="section-title">👥 All Workers</h3>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Phone</th>
                    <th>Agreement Period</th>
                    <th>Total Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #9ca3af;">
                            No workers added yet
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($users as $user): ?>
                        <tr>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone'] ?? '-'); ?></td>
                            <td>
                                <?php if ($user['start_date']): ?>
                                    <?php echo date('d M Y', strtotime($user['start_date'])); ?> - 
                                    <?php echo date('d M Y', strtotime($user['end_date'])); ?>
                                    <br><small style="color: #a78bfa;">(<?php echo $user['total_days']; ?> days)</small>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td style="font-weight: 600;">
                                <?php echo $user['total_amount'] ? formatMoney($user['total_amount']) : '-'; ?>
                            </td>
                            <td>
                                <a href="?delete=<?php echo $user['id']; ?>" class="btn-delete" 
                                   onclick="return confirm('Are you sure you want to delete this worker?')">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <script>
        // Auto-calculate end date
        function calculateEndDate() {
            const startDate = document.getElementById('start_date').value;
            const months = parseInt(document.getElementById('months').value);
            const display = document.getElementById('end_date_display');
            
            if (startDate && months > 0) {
                const start = new Date(startDate);
                const end = new Date(start);
                end.setMonth(end.getMonth() + months);
                
                // Calculate total days
                const timeDiff = end.getTime() - start.getTime();
                const totalDays = Math.ceil(timeDiff / (1000 * 3600 * 24)) + 1;
                
                // Format the date
                const options = { year: 'numeric', month: 'short', day: 'numeric' };
                const endDateFormatted = end.toLocaleDateString('en-US', options);
                
                // Calculate total amount
                const totalAmount = (totalDays * 10000).toLocaleString();
                
                display.value = `${endDateFormatted} (${totalDays} days, ${totalAmount} TSH)`;
                display.style.color = '#10b981';
                display.style.fontWeight = '600';
            } else {
                display.value = 'Select start date and months';
                display.style.color = '#9ca3af';
                display.style.fontWeight = 'normal';
            }
        }
        
        document.getElementById('start_date').addEventListener('change', calculateEndDate);
        document.getElementById('months').addEventListener('input', calculateEndDate);
        
        // Calculate on page load if values exist
        calculateEndDate();
    </script>
</body>
</html>

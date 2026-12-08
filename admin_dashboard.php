<?php
require_once 'config.php';
requireAdmin();

// Get statistics
$stmt = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'worker'");
$total_users = $stmt->fetch_assoc()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM agreements WHERE status = 'active'");
$active_agreements = $stmt->fetch_assoc()['total'];

$stmt = $conn->query("SELECT COUNT(*) as total FROM payments WHERE verified = 'pending'");
$pending_payments = $stmt->fetch_assoc()['total'];

$stmt = $conn->query("SELECT SUM(amount) as total FROM payments WHERE verified = 'verified'");
$total_verified = $stmt->fetch_assoc()['total'] ?? 0;

// Get recent payments
$recent_payments = $conn->query("
    SELECT p.*, u.full_name, u.username 
    FROM payments p 
    JOIN users u ON p.user_id = u.id 
    ORDER BY p.created_at DESC 
    LIMIT 10
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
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
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: linear-gradient(135deg, rgba(30, 20, 50, 0.8) 0%, rgba(20, 10, 40, 0.8) 100%);
            backdrop-filter: blur(10px);
            padding: 30px;
            border-radius: 16px;
            border: 1px solid rgba(139, 92, 246, 0.2);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            transition: all 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: rgba(139, 92, 246, 0.4);
            box-shadow: 0 12px 40px rgba(0,0,0,0.4);
        }
        .stat-card .icon {
            font-size: 40px;
            margin-bottom: 15px;
            filter: drop-shadow(0 0 10px rgba(139, 92, 246, 0.3));
        }
        .stat-card h3 {
            font-size: 13px;
            color: #a78bfa;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        .stat-card .value {
            font-size: 36px;
            font-weight: 700;
            color: #fff;
        }
        .stat-card.purple { border-color: rgba(139, 92, 246, 0.3); }
        .stat-card.blue { border-color: rgba(59, 130, 246, 0.3); }
        .stat-card.yellow { border-color: rgba(245, 158, 11, 0.3); }
        .stat-card.green { border-color: rgba(16, 185, 129, 0.3); }
        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #fff;
            display: flex;
            align-items: center;
            gap: 12px;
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
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .status-verified {
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .status-pending {
            background: rgba(245, 158, 11, 0.2);
            color: #f59e0b;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .status-rejected {
            background: rgba(239, 68, 68, 0.2);
            color: #ef4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <span class="icon">🏍️</span>
            <h2>Admin Dashboard</h2>
        </div>
        <div class="nav-links">
            <a href="admin_dashboard.php" class="active">Dashboard</a>
            <a href="admin_users.php">Users</a>
            <a href="admin_payments.php">Payments</a>
            <a href="admin_balances.php">Balances</a>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="dashboard-grid">
            <div class="stat-card purple">
                <div class="icon">👥</div>
                <h3>Total Workers</h3>
                <div class="value"><?php echo $total_users; ?></div>
            </div>
            <div class="stat-card blue">
                <div class="icon">📋</div>
                <h3>Active Agreements</h3>
                <div class="value"><?php echo $active_agreements; ?></div>
            </div>
            <div class="stat-card yellow">
                <div class="icon">⏳</div>
                <h3>Pending Payments</h3>
                <div class="value"><?php echo $pending_payments; ?></div>
            </div>
            <div class="stat-card green">
                <div class="icon">💰</div>
                <h3>Total Verified</h3>
                <div class="value"><?php echo formatMoney($total_verified); ?></div>
            </div>
        </div>
        
        <h3 class="section-title">📊 Recent Payments</h3>
        <table>
            <thead>
                <tr>
                    <th>Worker</th>
                    <th>Payment Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_payments)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 40px; color: #9ca3af;">
                            No payments recorded yet
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($recent_payments as $payment): ?>
                        <tr>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($payment['full_name']); ?></td>
                            <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                            <td style="font-weight: 600;"><?php echo formatMoney($payment['amount']); ?></td>
                            <td>
                                <?php if ($payment['verified'] === 'verified'): ?>
                                    <span class="status-badge status-verified">✓ Verified</span>
                                <?php elseif ($payment['verified'] === 'rejected'): ?>
                                    <span class="status-badge status-rejected">✗ Rejected</span>
                                <?php else: ?>
                                    <span class="status-badge status-pending">⏳ Pending</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d M Y H:i', strtotime($payment['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>

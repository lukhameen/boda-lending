<?php
require_once 'config.php';
requireAdmin();

// Get all users with balances
$users_data = $conn->query("
    SELECT 
        u.id,
        u.full_name,
        u.username,
        a.start_date,
        a.end_date,
        a.total_amount,
        a.total_days,
        COALESCE(SUM(CASE WHEN p.verified = 'verified' THEN p.amount ELSE 0 END), 0) as paid_amount
    FROM users u
    LEFT JOIN agreements a ON u.id = a.user_id AND a.status = 'active'
    LEFT JOIN payments p ON u.id = p.user_id AND a.id = p.agreement_id
    WHERE u.role = 'worker'
    GROUP BY u.id, u.full_name, u.username, a.start_date, a.end_date, a.total_amount, a.total_days
    ORDER BY u.full_name
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Balances</title>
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
        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 25px;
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
        .progress-bar {
            width: 100%;
            height: 8px;
            background: rgba(139, 92, 246, 0.2);
            border-radius: 10px;
            overflow: hidden;
            margin-top: 5px;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #10b981 0%, #059669 100%);
            border-radius: 10px;
            transition: width 0.3s;
        }
        .balance-positive {
            color: #10b981;
            font-weight: 700;
        }
        .balance-negative {
            color: #ef4444;
            font-weight: 700;
        }
        .days-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <span class="icon">🏍️</span>
            <h2>User Balances</h2>
        </div>
        <div class="nav-links">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php">Users</a>
            <a href="admin_payments.php">Payments</a>
            <a href="admin_balances.php" class="active">Balances</a>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <h3 class="section-title">💰 All User Balances</h3>
        
        <table>
            <thead>
                <tr>
                    <th>Worker</th>
                    <th>Total Amount</th>
                    <th>Paid Amount</th>
                    <th>Remaining Balance</th>
                    <th>Payment Progress</th>
                    <th>Days Remaining</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users_data)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #9ca3af;">
                            No workers with agreements
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($users_data as $user): ?>
                        <?php
                        $remaining = $user['total_amount'] - $user['paid_amount'];
                        $progress = $user['total_amount'] > 0 ? ($user['paid_amount'] / $user['total_amount']) * 100 : 0;
                        
                        $days_left = 0;
                        if ($user['end_date']) {
                            $end = new DateTime($user['end_date']);
                            $today = new DateTime();
                            $days_left = $today->diff($end)->days;
                            if ($end < $today) $days_left = 0;
                        }
                        ?>
                        <tr>
                            <td style="font-weight: 600;"><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo $user['total_amount'] ? formatMoney($user['total_amount']) : '-'; ?></td>
                            <td style="color: #10b981; font-weight: 600;">
                                <?php echo formatMoney($user['paid_amount']); ?>
                            </td>
                            <td class="<?php echo $remaining > 0 ? 'balance-negative' : 'balance-positive'; ?>">
                                <?php echo formatMoney($remaining); ?>
                            </td>
                            <td>
                                <div><?php echo number_format($progress, 1); ?>%</div>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo min($progress, 100); ?>%"></div>
                                </div>
                            </td>
                            <td>
                                <?php if ($user['end_date']): ?>
                                    <span class="days-badge">📅 <?php echo $days_left; ?> days</span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>

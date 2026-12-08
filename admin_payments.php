<?php
require_once 'config.php';
requireAdmin();

// Handle payment verification
if (isset($_GET['verify'])) {
    $payment_id = $_GET['verify'];
    $status = $_GET['status']; // 'verified' or 'rejected'
    $admin_id = $_SESSION['user_id'];
    
    $stmt = $conn->prepare("UPDATE payments SET verified = ?, verified_by = ?, verified_at = NOW() WHERE id = ?");
    $stmt->bind_param("sii", $status, $admin_id, $payment_id);
    $stmt->execute();
    
    header('Location: admin_payments.php?updated=1');
    exit;
}

// Get all payments
$payments = $conn->query("
    SELECT p.*, u.full_name, u.username, a.daily_rate
    FROM payments p
    JOIN users u ON p.user_id = u.id
    JOIN agreements a ON p.agreement_id = a.id
    ORDER BY p.created_at DESC
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments</title>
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
        .btn-action {
            padding: 8px 16px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            margin-right: 8px;
        }
        .btn-verify {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }
        .btn-verify:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
        }
        .btn-reject {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
            color: white;
        }
        .btn-reject:hover {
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
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }
        .filter-tabs button {
            background: rgba(30, 20, 50, 0.8);
            color: #c4b5fd;
            padding: 10px 20px;
            border: 1px solid rgba(139, 92, 246, 0.2);
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s;
        }
        .filter-tabs button.active {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: #fff;
            border-color: transparent;
        }
        .filter-tabs button:hover {
            border-color: rgba(139, 92, 246, 0.4);
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <span class="icon">🏍️</span>
            <h2>Manage Payments</h2>
        </div>
        <div class="nav-links">
            <a href="admin_dashboard.php">Dashboard</a>
            <a href="admin_users.php">Users</a>
            <a href="admin_payments.php" class="active">Payments</a>
            <a href="admin_balances.php">Balances</a>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">
                <span>✓</span> Payment status updated successfully!
            </div>
        <?php endif; ?>
        
        <h3 class="section-title">💳 All Payments</h3>
        
        <table>
            <thead>
                <tr>
                    <th>Worker</th>
                    <th>Payment Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Submitted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 40px; color: #9ca3af;">
                            No payments recorded yet
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach($payments as $payment): ?>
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
                            <td>
                                <?php if ($payment['verified'] === 'pending'): ?>
                                    <a href="?verify=<?php echo $payment['id']; ?>&status=verified" 
                                       class="btn-action btn-verify"
                                       onclick="return confirm('Verify this payment?')">
                                        ✓ Verify
                                    </a>
                                    <a href="?verify=<?php echo $payment['id']; ?>&status=rejected" 
                                       class="btn-action btn-reject"
                                       onclick="return confirm('Reject this payment?')">
                                        ✗ Reject
                                    </a>
                                <?php else: ?>
                                    <span style="color: #9ca3af; font-size: 13px;">
                                        <?php echo ucfirst($payment['verified']); ?>
                                    </span>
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

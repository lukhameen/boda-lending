<?php
require_once 'config.php';
requireLogin();

if (isAdmin()) {
    header('Location: admin_dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get active agreement
$agreement = null;
$stmt = $conn->prepare("SELECT * FROM agreements WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$agreement = $result->fetch_assoc();

// Get all payments
$payments = [];
if ($agreement) {
    $stmt = $conn->prepare("SELECT * FROM payments WHERE user_id = ? AND agreement_id = ? ORDER BY payment_date DESC");
    $stmt->bind_param("ii", $user_id, $agreement['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $payments = $result->fetch_all(MYSQLI_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment History</title>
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
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #a78bfa;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
            font-size: 14px;
            margin-bottom: 25px;
            background: rgba(139, 92, 246, 0.1);
            border: 1px solid rgba(139, 92, 246, 0.2);
        }
        .back-link:hover {
            background: rgba(139, 92, 246, 0.2);
            color: #fff;
            border-color: rgba(139, 92, 246, 0.4);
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
        .card {
            background: linear-gradient(135deg, rgba(30, 20, 50, 0.8) 0%, rgba(20, 10, 40, 0.8) 100%);
            backdrop-filter: blur(10px);
            padding: 60px 40px;
            border-radius: 16px;
            border: 1px solid rgba(139, 92, 246, 0.2);
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <span class="icon">🏍️</span>
            <h2>Payment History - <?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
        </div>
        <div class="nav-links">
            <a href="worker_dashboard.php">Dashboard</a>
            <a href="logout.php" class="logout">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <a href="worker_dashboard.php" class="back-link">← Back to Dashboard</a>
        
        <?php if ($agreement && !empty($payments)): ?>
            <h3 class="section-title">📋 All Payments</h3>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Payment Date</th>
                        <th>Amount</th>
                        <th>Verification Status</th>
                        <th>Submitted At</th>
                        <th>Verified At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $counter = 1; ?>
                    <?php foreach($payments as $payment): ?>
                        <tr>
                            <td style="font-weight: 600; color: #a78bfa;"><?php echo $counter++; ?></td>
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
                            <td><?php echo $payment['verified_at'] ? date('d M Y H:i', strtotime($payment['verified_at'])) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="card">
                <div style="font-size: 64px; margin-bottom: 20px;">📋</div>
                <h3 style="color: #fff; font-size: 24px; margin-bottom: 15px;">No Payments Yet</h3>
                <p style="color: #9ca3af; margin-bottom: 30px;">You haven't submitted any payments yet.</p>
                <a href="worker_dashboard.php" style="display: inline-block; padding: 14px 28px; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; text-decoration: none; border-radius: 10px; font-weight: 600; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3); transition: all 0.3s;">
                    Go to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

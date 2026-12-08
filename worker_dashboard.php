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

// Calculate total paid
$total_paid = 0;
$verified_paid = 0;
if ($agreement) {
    $stmt = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE user_id = ? AND agreement_id = ?");
    $stmt->bind_param("ii", $user_id, $agreement['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $total_paid = $row['total'] ?? 0;

    $stmt = $conn->prepare("SELECT SUM(amount) as total FROM payments WHERE user_id = ? AND agreement_id = ? AND verified = 'verified'");
    $stmt->bind_param("ii", $user_id, $agreement['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $verified_paid = $row['total'] ?? 0;
}

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_payment'])) {
    $payment_date = $_POST['payment_date'];
    $amount = $_POST['amount'];
    if ($agreement) {
        $stmt = $conn->prepare("INSERT INTO payments (user_id, agreement_id, payment_date, amount) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iisd", $user_id, $agreement['id'], $payment_date, $amount);
        if ($stmt->execute()) {
            header('Location: worker_dashboard.php?success=1');
            exit;
        }
    }
}

// Get all payments
$payments = [];
if ($agreement) {
    $stmt = $conn->prepare("SELECT * FROM payments WHERE user_id = ? AND agreement_id = ? ORDER BY payment_date DESC");
    $stmt->bind_param("ii", $user_id, $agreement['id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $payments = $result->fetch_all(MYSQLI_ASSOC);
}

// Calculate days without payment
$unpaid_dates = [];
if ($agreement) {
    $daily_rate = (float)($agreement['daily_rate'] ?? 0) ?: 10000;
    $days_paid = floor($verified_paid / $daily_rate);
    $start = new DateTime($agreement['start_date']);
    $paid_until = clone $start;
    $paid_until->modify("+{$days_paid} days");
    $today = new DateTime();
    $end = new DateTime($agreement['end_date']);
    
    // Only show unpaid dates if paid_until is before today
    if ($paid_until < $today) {
        $interval = new DateInterval('P1D');
        $daterange = new DatePeriod($paid_until, $interval, $today);
        foreach($daterange as $date) {
            $unpaid_dates[] = $date->format('Y-m-d');
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #0f0622; color: #e5e7eb; min-height: 100vh; }
        .navbar { background: linear-gradient(135deg, rgba(30, 20, 50, 0.95) 0%, rgba(20, 10, 40, 0.95) 100%); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(139, 92, 246, 0.2); padding: 20px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 4px 20px rgba(0,0,0,0.3); }
        .navbar-brand { display: flex; align-items: center; gap: 15px; }
        .navbar-brand .icon { font-size: 32px; filter: drop-shadow(0 0 10px rgba(139, 92, 246, 0.5)); }
        .navbar h2 { font-size: 20px; color: #fff; font-weight: 600; }
        .navbar a { color: #fff; text-decoration: none; padding: 10px 20px; background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%); border-radius: 8px; transition: all 0.3s; font-weight: 500; }
        .navbar a:hover { transform: translateY(-2px); box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4); }
        .container { max-width: 1400px; margin: 30px auto; padding: 0 30px; }
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .card { background: linear-gradient(135deg, rgba(30, 20, 50, 0.8) 0%, rgba(20, 10, 40, 0.8) 100%); backdrop-filter: blur(10px); padding: 30px; border-radius: 16px; border: 1px solid rgba(139, 92, 246, 0.2); box-shadow: 0 8px 32px rgba(0,0,0,0.3); transition: all 0.3s; }
        .card:hover { transform: translateY(-5px); border-color: rgba(139, 92, 246, 0.4); box-shadow: 0 12px 40px rgba(0,0,0,0.4); }
        .card h3 { font-size: 13px; color: #a78bfa; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; }
        .card .value { font-size: 32px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 10px; }
        .card .icon-badge { font-size: 24px; }
        .card.green .value { color: #10b981; }
        .card.green { border-color: rgba(16, 185, 129, 0.2); }
        .card.red .value { color: #ef4444; }
        .card.red { border-color: rgba(239, 68, 68, 0.2); }
        .card.blue .value { color: #3b82f6; }
        .card.blue { border-color: rgba(59, 130, 246, 0.2); }
        .card.purple .value { color: #a78bfa; }
        .card.purple { border-color: rgba(167, 139, 250, 0.3); }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #c4b5fd; font-size: 14px; }
        input, select { width: 100%; padding: 12px 16px; border: 1px solid rgba(139, 92, 246, 0.3); border-radius: 10px; background: rgba(10, 5, 20, 0.6); color: #fff; font-size: 15px; transition: all 0.3s; }
        input:focus, select:focus { outline: none; border-color: #8b5cf6; background: rgba(10, 5, 20, 0.8); box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1); }
        button { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; padding: 14px 28px; border: none; border-radius: 10px; cursor: pointer; font-size: 15px; font-weight: 600; transition: all 0.3s; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3); }
        button:hover { transform: translateY(-2px); box-shadow: 0 6px 25px rgba(139, 92, 246, 0.5); background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%); }
        table { width: 100%; background: linear-gradient(135deg, rgba(30, 20, 50, 0.8) 0%, rgba(20, 10, 40, 0.8) 100%); backdrop-filter: blur(10px); border-radius: 16px; overflow: hidden; border: 1px solid rgba(139, 92, 246, 0.2); box-shadow: 0 8px 32px rgba(0,0,0,0.3); }
        th, td { padding: 18px 20px; text-align: left; }
        th { background: rgba(139, 92, 246, 0.15); color: #c4b5fd; font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid rgba(139, 92, 246, 0.2); }
        td { color: #e5e7eb; border-bottom: 1px solid rgba(139, 92, 246, 0.1); }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: rgba(139, 92, 246, 0.05); }
        .status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 20px; font-size: 13px; font-weight: 600; }
        .status-verified { background: rgba(16, 185, 129, 0.2); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); }
        .status-pending { background: rgba(245, 158, 11, 0.2); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3); }
        .status-rejected { background: rgba(239, 68, 68, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.3); }
        .alert { padding: 16px 20px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; gap: 12px; font-weight: 500; }
        .alert-success { background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); }
        .unpaid-dates { background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); padding: 20px; border-radius: 12px; margin-bottom: 25px; }
        .unpaid-dates h4 { color: #f59e0b; margin-bottom: 15px; font-size: 16px; display: flex; align-items: center; gap: 10px; }
        .unpaid-dates ul { list-style: none; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 10px; }
        .unpaid-dates li { padding: 8px 12px; color: #fbbf24; background: rgba(245, 158, 11, 0.1); border-radius: 8px; font-size: 14px; }
        .section-title { font-size: 22px; font-weight: 700; margin-bottom: 20px; color: #fff; display: flex; align-items: center; gap: 12px; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .navbar { flex-direction: column; gap: 15px; } }
        /* Calendar Styles */
        .calendar-container { background: linear-gradient(135deg, rgba(30, 20, 50, 0.98) 0%, rgba(20, 10, 40, 0.98) 100%); backdrop-filter: blur(20px); border: 1px solid rgba(139, 92, 246, 0.3); border-radius: 16px; padding: 20px; box-shadow: 0 12px 40px rgba(0,0,0,0.5); width: 320px; }
        .calendar-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .calendar-header button { background: rgba(139, 92, 246, 0.2); border: 1px solid rgba(139, 92, 246, 0.3); color: #c4b5fd; width: 35px; height: 35px; border-radius: 8px; cursor: pointer; font-size: 18px; display: flex; align-items: center; justify-content: center; padding: 0; transition: all 0.3s; }
        .calendar-header button:hover { background: rgba(139, 92, 246, 0.4); border-color: rgba(139, 92, 246, 0.5); transform: scale(1.1); }
        .calendar-header span { color: #fff; font-weight: 600; font-size: 16px; }
        .calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; }
        .calendar-day-header { text-align: center; color: #a78bfa; font-size: 12px; font-weight: 600; padding: 8px 0; }
        .calendar-day { aspect-ratio: 1; display: flex; align-items: center; justify-content: center; border-radius: 8px; cursor: pointer; transition: all 0.2s; color: #e5e7eb; font-size: 14px; background: rgba(139, 92, 246, 0.05); border: 1px solid transparent; }
        .calendar-day:hover:not(.disabled):not(.empty) { background: rgba(139, 92, 246, 0.2); border-color: rgba(139, 92, 246, 0.4); transform: scale(1.1); }
        .calendar-day.selected { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: #fff; font-weight: 700; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.5); }
        .calendar-day.today { border-color: #10b981; color: #10b981; font-weight: 600; }
        .calendar-day.disabled { color: #4b5563; cursor: not-allowed; opacity: 0.4; }
        .calendar-day.empty { cursor: default; background: transparent; }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="navbar-brand">
            <span class="icon">🏍️</span>
            <h2>Worker Dashboard - <?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
        </div>
        <a href="logout.php">Logout</a>
    </div>
    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <span>✓</span> Payment submitted successfully! Waiting for admin verification.
            </div>
        <?php endif; ?>
        
        <?php if ($agreement): ?>
            <div class="dashboard-grid">
                <div class="card purple">
                    <h3>Total Amount to Pay</h3>
                    <div class="value">
                        <span class="icon-badge">💰</span>
                        <?php echo formatMoney($agreement['total_amount']); ?>
                    </div>
                </div>
                <div class="card green">
                    <h3>Verified Payments</h3>
                    <div class="value">
                        <span class="icon-badge">✓</span>
                        <?php echo formatMoney($verified_paid); ?>
                    </div>
                </div>
                <div class="card red">
                    <h3>Remaining Balance</h3>
                    <div class="value">
                        <span class="icon-badge">⚠️</span>
                        <?php echo formatMoney($agreement['total_amount'] - $verified_paid); ?>
                    </div>
                </div>
                <div class="card blue">
                    <h3>Unpaid Days Remaining</h3>
                    <div class="value">
                        <span class="icon-badge">📅</span>
                        <?php
                        // Calculate unpaid days based on verified payments
                        $daily_rate = (float)($agreement['daily_rate'] ?? 0) ?: 10000;
                        $days_paid = floor($verified_paid / $daily_rate);
                        // Calculate from start date + days paid to today
                        $start = new DateTime($agreement['start_date']);
                        $paid_until = clone $start;
                        $paid_until->modify("+{$days_paid} days");
                        $today = new DateTime();
                        $end = new DateTime($agreement['end_date']);
                        // If paid until date is before today, calculate unpaid days
                        if ($paid_until < $today) {
                            $unpaid_days = $paid_until->diff($today)->days;
                        } else {
                            $unpaid_days = 0;
                        }
                        echo $unpaid_days . ' days';
                        ?>
                    </div>
                    <small style="color: #a78bfa; font-size: 12px; margin-top: 8px; display: block;">
                        <?php
                        if ($days_paid > 0) {
                            echo "Paid until: " . $paid_until->format('d M Y');
                        } else {
                            echo "No payments verified yet";
                        }
                        ?>
                    </small>
                </div>
            </div>

            <?php if (!empty($unpaid_dates)): ?>
                <div class="unpaid-dates">
                    <h4>⚠️ Unpaid Dates (<?php echo count($unpaid_dates); ?> days)</h4>
                    <ul>
                        <?php foreach(array_slice($unpaid_dates, 0, 12) as $date): ?>
                            <li>📅 <?php echo date('d M Y', strtotime($date)); ?></li>
                        <?php endforeach; ?>
                        <?php if (count($unpaid_dates) > 12): ?>
                            <li style="grid-column: 1/-1; text-align: center; background: transparent;">
                                ... and <?php echo count($unpaid_dates) - 12; ?> more dates
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card" style="margin-bottom: 30px;">
                <h3 class="section-title" style="margin-bottom: 25px;">💳 Add Payment</h3>
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Payment Date</label>
                            <div style="position: relative;">
                                <input type="text" id="payment_date_display" readonly style="cursor: pointer; background: rgba(10, 5, 20, 0.6);" placeholder="Click to select date" required>
                                <input type="hidden" name="payment_date" id="payment_date" required>
                                <div id="calendar" style="display: none; position: absolute; z-index: 1000; margin-top: 5px;"></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Amount (TSH)</label>
                            <input type="number" name="amount" value="<?php echo (int)($agreement['daily_rate'] ?? 10000); ?>" step="0.01" required>
                        </div>
                    </div>
                    <button type="submit" name="add_payment">Submit Payment</button>
                </form>
            </div>

            <div style="text-align: center; margin: 30px 0;">
                <a href="worker_payments.php" style="display: inline-block; padding: 14px 28px; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; text-decoration: none; border-radius: 10px; font-weight: 600; box-shadow: 0 4px 15px rgba(139, 92, 246, 0.3); transition: all 0.3s;">
                    📋 View Payment History
                </a>
            </div>
        <?php else: ?>
            <div class="card" style="text-align: center; padding: 60px 40px;">
                <div style="font-size: 64px; margin-bottom: 20px;">🏍️</div>
                <h3 style="color: #fff; font-size: 24px; margin-bottom: 15px;">No Active Agreement</h3>
                <p style="color: #9ca3af;">You don't have any active rental agreement. Please contact the administrator.</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        class Calendar {
            constructor(elementId, maxDate) {
                this.element = document.getElementById(elementId);
                this.currentDate = new Date();
                this.selectedDate = null;
                this.maxDate = maxDate;
                this.render();
            }

            render() {
                const year = this.currentDate.getFullYear();
                const month = this.currentDate.getMonth();
                const firstDay = new Date(year, month, 1).getDay();
                const daysInMonth = new Date(year, month + 1, 0).getDate();
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

                let html = '<div class="calendar-container">';
                html += '<div class="calendar-header">';
                html += '<button type="button" onclick="calendar.prevMonth()">‹</button>';
                html += `<span>${monthNames[month]} ${year}</span>`;
                html += '<button type="button" onclick="calendar.nextMonth()">›</button>';
                html += '</div>';
                html += '<div class="calendar-grid">';

                const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                dayNames.forEach(day => {
                    html += `<div class="calendar-day-header">${day}</div>`;
                });

                for (let i = 0; i < firstDay; i++) {
                    html += '<div class="calendar-day empty"></div>';
                }

                for (let day = 1; day <= daysInMonth; day++) {
                    const date = new Date(year, month, day);
                    date.setHours(0, 0, 0, 0);
                    let classes = 'calendar-day';
                    let disabled = false;

                    if (date > this.maxDate) {
                        classes += ' disabled';
                        disabled = true;
                    }
                    if (date.getTime() === today.getTime()) {
                        classes += ' today';
                    }
                    if (this.selectedDate && date.getTime() === this.selectedDate.getTime()) {
                        classes += ' selected';
                    }

                    if (disabled) {
                        html += `<div class="${classes}">${day}</div>`;
                    } else {
                        html += `<div class="${classes}" onclick="calendar.selectDate(${year}, ${month}, ${day})">${day}</div>`;
                    }
                }

                html += '</div></div>';
                this.element.innerHTML = html;
            }

            prevMonth() {
                this.currentDate.setMonth(this.currentDate.getMonth() - 1);
                this.render();
            }

            nextMonth() {
                this.currentDate.setMonth(this.currentDate.getMonth() + 1);
                this.render();
            }

            selectDate(year, month, day) {
                this.selectedDate = new Date(year, month, day);
                const formatted = this.selectedDate.toISOString().split('T')[0];
                document.getElementById('payment_date').value = formatted;
                document.getElementById('payment_date_display').value = this.selectedDate.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
                document.getElementById('calendar').style.display = 'none';
                this.render();
            }
        }

        let calendar;
        const maxDate = new Date();
        document.getElementById('payment_date_display').addEventListener('click', function() {
            const calendarEl = document.getElementById('calendar');
            if (calendarEl.style.display === 'none') {
                if (!calendar) {
                    calendar = new Calendar('calendar', maxDate);
                }
                calendarEl.style.display = 'block';
            } else {
                calendarEl.style.display = 'none';
            }
        });

        document.addEventListener('click', function(e) {
            const calendarEl = document.getElementById('calendar');
            const displayInput = document.getElementById('payment_date_display');
            if (!calendarEl.contains(e.target) && e.target !== displayInput) {
                calendarEl.style.display = 'none';
            }
        });
    </script>
</body>
</html>

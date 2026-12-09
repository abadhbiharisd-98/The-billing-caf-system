<?php
include 'db_connect.php';

$todaySales = 0.0;
$totalOrders = 0;
$paidOrders = 0;
$availableProducts = 0;
$totalCategories = 0;
$recentOrders = [];

if ($conn instanceof mysqli && $conn->connect_errno === 0) {
    $q1 = $conn->query("SELECT COALESCE(SUM(total_amount), 0) AS total FROM orders WHERE amount_tendered > 0 AND DATE(date_created) = CURDATE()");
    if ($q1 && $q1 instanceof mysqli_result) {
        $r1 = $q1->fetch_assoc();
        $todaySales = (float) ($r1['total'] ?? 0);
    }

    $q2 = $conn->query("SELECT COUNT(*) AS cnt, SUM(CASE WHEN amount_tendered > 0 THEN 1 ELSE 0 END) AS paid_cnt FROM orders");
    if ($q2 && $q2 instanceof mysqli_result) {
        $r2 = $q2->fetch_assoc();
        $totalOrders = (int) ($r2['cnt'] ?? 0);
        $paidOrders = (int) ($r2['paid_cnt'] ?? 0);
    }

    $q3 = $conn->query("SELECT COUNT(*) AS cnt FROM products WHERE status = 1");
    if ($q3 && $q3 instanceof mysqli_result) {
        $r3 = $q3->fetch_assoc();
        $availableProducts = (int) ($r3['cnt'] ?? 0);
    }

    $q4 = $conn->query("SELECT COUNT(*) AS cnt FROM categories");
    if ($q4 && $q4 instanceof mysqli_result) {
        $r4 = $q4->fetch_assoc();
        $totalCategories = (int) ($r4['cnt'] ?? 0);
    }

    $q5 = $conn->query("SELECT id, ref_no, order_number, total_amount, amount_tendered, date_created FROM orders ORDER BY id DESC LIMIT 5");
    if ($q5 && $q5 instanceof mysqli_result) {
        while ($row = $q5->fetch_assoc()) {
            $recentOrders[] = $row;
        }
    }
}
?>

<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card cafe-hero-card">
                <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center">
                    <div class="mb-2 mb-md-0">
                        <span class="badge badge-warning text-dark px-3 py-1 mb-2" style="border-radius: 999px; font-weight: 600;">
                            <i class="fas fa-mug-hot mr-1"></i> <?php echo htmlspecialchars($_SESSION['system']['name'] ?? 'Simple Cafe Billing System', ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                        <h3 class="mb-1 font-weight-bold text-white">
                            Welcome back, <?php echo htmlspecialchars($_SESSION['login_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?>!
                        </h3>
                        <p class="mb-0" style="color: #f3e5d8; font-size: 0.94rem;">
                            Manage counter orders, cafe menu items, and daily revenue from one place.
                        </p>
                    </div>
                    <div class="d-flex flex-wrap" style="gap: 10px;">
                        <a href="billing/index.php" class="btn btn-warning font-weight-bold text-dark px-3">
                            <i class="fas fa-cash-register mr-1"></i> Take Order
                        </a>
                        <a href="index.php?page=orders" class="btn btn-outline-light px-3">
                            <i class="fas fa-clipboard-list mr-1"></i> View Orders
                        </a>
                        <a href="index.php?page=sales_report" class="btn btn-outline-light px-3">
                            <i class="fas fa-chart-line mr-1"></i> Sales Report
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card cafe-stat-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase mb-1">Today's Sales</div>
                        <h4 class="mb-0 font-weight-bold" style="color: #2c1810;"><?php echo number_format($todaySales, 2); ?></h4>
                        <small class="text-muted">Paid orders today</small>
                    </div>
                    <div class="stat-icon-box" style="background: #fef3c7; color: #b45309;">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card cafe-stat-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase mb-1">Total Orders</div>
                        <h4 class="mb-0 font-weight-bold" style="color: #2c1810;"><?php echo $totalOrders; ?></h4>
                        <small class="text-success font-weight-bold"><?php echo $paidOrders; ?> Paid</small>
                        <small class="text-muted"> / <?php echo max(0, $totalOrders - $paidOrders); ?> Unpaid</small>
                    </div>
                    <div class="stat-icon-box" style="background: #dbeafe; color: #1d4ed8;">
                        <i class="fas fa-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card cafe-stat-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase mb-1">Menu Products</div>
                        <h4 class="mb-0 font-weight-bold" style="color: #2c1810;"><?php echo $availableProducts; ?></h4>
                        <small class="text-muted">Available items</small>
                    </div>
                    <div class="stat-icon-box" style="background: #dcfce7; color: #15803d;">
                        <i class="fas fa-coffee"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-3 col-sm-6 mb-3">
            <div class="card cafe-stat-card h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small font-weight-bold text-uppercase mb-1">Categories</div>
                        <h4 class="mb-0 font-weight-bold" style="color: #2c1810;"><?php echo $totalCategories; ?></h4>
                        <small class="text-muted">Active menu groups</small>
                    </div>
                    <div class="stat-icon-box" style="background: #fae8ff; color: #7e22ce;">
                        <i class="fas fa-tags"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="fas fa-clock mr-2 text-warning"></i> Recent Orders</span>
                    <a href="index.php?page=orders" class="btn btn-sm btn-primary">Manage All Orders</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead style="background: #faf5ef;">
                                <tr>
                                    <th class="pl-4">Date</th>
                                    <th>Invoice / Ref</th>
                                    <th>Order #</th>
                                    <th class="text-right">Amount</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center pr-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentOrders)): ?>
                                    <?php foreach ($recentOrders as $ord): ?>
                                        <tr>
                                            <td class="pl-4"><?php echo date('M d, Y h:i A', strtotime($ord['date_created'])); ?></td>
                                            <td><b><?php echo $ord['amount_tendered'] > 0 ? htmlspecialchars($ord['ref_no'], ENT_QUOTES, 'UTF-8') : 'N/A'; ?></b></td>
                                            <td>#<?php echo (int) $ord['order_number']; ?></td>
                                            <td class="text-right font-weight-bold"><?php echo number_format((float) $ord['total_amount'], 2); ?></td>
                                            <td class="text-center">
                                                <?php if ((float) $ord['amount_tendered'] > 0): ?>
                                                    <span class="badge badge-success px-2 py-1">Paid</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning text-dark px-2 py-1">Unpaid</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center pr-4">
                                                <a href="billing/index.php?id=<?php echo (int) $ord['id']; ?>" class="btn btn-sm btn-outline-primary">Open</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No orders yet. Click <b>Take Order</b> to create your first bill!</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

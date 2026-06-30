<?php
/**
 * Dashboard — Ringkasan inventory: total produk, total stok, transaksi hari ini, stok menipis
 */
$pageTitle = 'Dashboard — Inventory Management System';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

// Total produk
$totalProducts = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();

// Total stok
$totalStock = $pdo->query("SELECT COALESCE(SUM(stock_quantity), 0) FROM products")->fetchColumn();

// Transaksi hari ini
$stmtToday = $pdo->prepare("SELECT COUNT(*) FROM stock_transactions WHERE DATE(transaction_date) = CURDATE()");
$stmtToday->execute();
$todayTransactions = $stmtToday->fetchColumn();

// Produk stok menipis (< 50)
$lowStockCount = $pdo->query("SELECT COUNT(*) FROM products WHERE stock_quantity < 50")->fetchColumn();

// Total nilai inventory
$totalValue = $pdo->query("SELECT COALESCE(SUM(unit_price * stock_quantity), 0) FROM products")->fetchColumn();

// Produk stok menipis — detail
$lowStockItems = $pdo->query("
    SELECT p.product_name, p.stock_quantity, p.unit, c.category_name
    FROM products p
    JOIN categories c ON p.category_id = c.category_id
    WHERE p.stock_quantity < 50
    ORDER BY p.stock_quantity ASC
    LIMIT 10
")->fetchAll();

// Transaksi terakhir
$recentTx = $pdo->query("
    SELECT t.transaction_id, p.product_name, t.transaction_type, t.quantity,
           t.transaction_date, w.warehouse_name, e.full_name
    FROM stock_transactions t
    JOIN products p ON t.product_id = p.product_id
    JOIN warehouses w ON t.warehouse_id = w.warehouse_id
    JOIN employees e ON t.employee_id = e.employee_id
    ORDER BY t.transaction_date DESC
    LIMIT 5
")->fetchAll();
?>

<h1 class="h3 mb-4"><i class="bi bi-speedometer2"></i> Dashboard</h1>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card blue p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Total Produk</div>
                    <div class="fs-3 fw-bold"><?= number_format($totalProducts) ?></div>
                </div>
                <i class="bi bi-box fs-1 text-primary opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card green p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Total Stok</div>
                    <div class="fs-3 fw-bold"><?= number_format($totalStock) ?></div>
                </div>
                <i class="bi bi-stack fs-1 text-success opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card orange p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Transaksi Hari Ini</div>
                    <div class="fs-3 fw-bold"><?= number_format($todayTransactions) ?></div>
                </div>
                <i class="bi bi-arrow-left-right fs-1 text-warning opacity-25"></i>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="card stat-card red p-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small">Stok Menipis</div>
                    <div class="fs-3 fw-bold"><?= number_format($lowStockCount) ?></div>
                </div>
                <i class="bi bi-exclamation-triangle fs-1 text-danger opacity-25"></i>
            </div>
        </div>
    </div>
</div>

<!-- Total Nilai Inventory -->
<div class="card mb-4 p-3">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <div class="text-muted small">Total Nilai Inventory</div>
            <div class="fs-4 fw-bold text-primary">Rp <?= number_format($totalValue, 0, ',', '.') ?></div>
        </div>
        <i class="bi bi-cash-stack fs-1 text-primary opacity-25"></i>
    </div>
</div>

<div class="row g-4">
    <!-- Stok Menipis -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-danger text-white">
                <i class="bi bi-exclamation-triangle"></i> Produk Stok Menipis (&lt; 50)
            </div>
            <div class="card-body p-0">
                <?php if (empty($lowStockItems)): ?>
                    <p class="p-3 mb-0 text-muted">Semua stok aman.</p>
                <?php else: ?>
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>Produk</th><th>Kategori</th><th class="text-end">Stok</th><th>Satuan</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lowStockItems as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['product_name']) ?></td>
                            <td><?= htmlspecialchars($item['category_name']) ?></td>
                            <td class="text-end fw-bold text-danger"><?= $item['stock_quantity'] ?></td>
                            <td><?= htmlspecialchars($item['unit']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Transaksi Terakhir -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <i class="bi bi-clock-history"></i> Transaksi Terakhir
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentTx)): ?>
                    <p class="p-3 mb-0 text-muted">Belum ada transaksi.</p>
                <?php else: ?>
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>Produk</th><th>Tipe</th><th class="text-end">Qty</th><th>Gudang</th><th>Tanggal</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentTx as $tx): ?>
                        <tr>
                            <td><?= htmlspecialchars($tx['product_name']) ?></td>
                            <td>
                                <span class="badge <?= $tx['transaction_type'] === 'IN' ? 'badge-in' : 'badge-out' ?>">
                                    <?= $tx['transaction_type'] ?>
                                </span>
                            </td>
                            <td class="text-end"><?= $tx['quantity'] ?></td>
                            <td><?= htmlspecialchars($tx['warehouse_name']) ?></td>
                            <td><small><?= date('d/m/Y', strtotime($tx['transaction_date'])) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$money = static fn($v): string => '₱' . number_format((float)$v, 2);

// Safe KPI loader so missing optional tables never crash the dashboard
function dsafe_fetch(PDO $pdo, string $sql, array $params = [], $default = 0) {
    try {
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $val = $q->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

// Role & period helpers
$userRole = (string)($_SESSION['role'] ?? 'Viewer');
$canPost  = in_array($userRole, ['Administrator', 'Finance Manager', 'Accountant'], true);

// Current fiscal period status check
$activePeriod = null;
try {
    $pq = $pdo->prepare('SELECT period_code, start_date, end_date, status FROM fiscal_periods WHERE CURDATE() BETWEEN start_date AND end_date ORDER BY id DESC LIMIT 1');
    $pq->execute();
    $activePeriod = $pq->fetch() ?: null;
} catch (Throwable $e) {
    $activePeriod = null;
}

// Core KPIs
$totalPostedVouchers = (float)dsafe_fetch($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted'", [], 0.0);
$pendingVouchers     = (int)dsafe_fetch($pdo, "SELECT COUNT(*) FROM vouchers WHERE status IN ('Draft','Submitted','Approved')", [], 0);
$submittedVouchers   = (int)dsafe_fetch($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Submitted'", [], 0);
$approvedVouchers    = (int)dsafe_fetch($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Approved'", [], 0);
$draftVouchers       = (int)dsafe_fetch($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Draft'", [], 0);
$draftJournals       = (int)dsafe_fetch($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Draft'", [], 0);
$postedJournals      = (int)dsafe_fetch($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Posted'", [], 0);

// Month-to-date cash flow
$mtdInflow  = (float)dsafe_fetch($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted' AND voucher_type IN ('Cash Collection','Check Collection') AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
$mtdOutflow = (float)dsafe_fetch($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted' AND voucher_type NOT IN ('Cash Collection','Check Collection') AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
$mtdNet     = $mtdInflow - $mtdOutflow;

// Last 6 months voucher volume (guaranteed 6 slots so the chart never collapses)
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("-{$i} month");
    $ym = date('Y-m', $ts);
    $months[$ym] = ['ym' => $ym, 'label' => date('M', $ts), 'inflow' => 0.0, 'outflow' => 0.0];
}
try {
    $q = $pdo->query("
        SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS ym,
               COALESCE(SUM(CASE WHEN voucher_type IN ('Cash Collection','Check Collection') THEN gross_amount ELSE 0 END), 0) AS inflow,
               COALESCE(SUM(CASE WHEN voucher_type NOT IN ('Cash Collection','Check Collection') THEN gross_amount ELSE 0 END), 0) AS outflow
        FROM vouchers
        WHERE status = 'Posted'
          AND transaction_date >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
        GROUP BY ym
        ORDER BY ym ASC
    ");
    foreach ($q->fetchAll() as $row) {
        if (isset($months[$row['ym']])) {
            $months[$row['ym']]['inflow']  = (float)$row['inflow'];
            $months[$row['ym']]['outflow'] = (float)$row['outflow'];
        }
    }
} catch (Throwable $e) {
    // keep zero-filled months
}

$maxBar = 1.0;
foreach ($months as $m) {
    $maxBar = max($maxBar, $m['inflow'], $m['outflow']);
}

// Voucher status filter for recent table
$allowedStatuses = ['All', 'Draft', 'Submitted', 'Approved', 'Posted', 'Rejected', 'Voided'];
$filterStatus = (string)($_GET['status'] ?? 'All');
if (!in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = 'All';
}

// Recent activity feed
$recentVouchers = [];
try {
    if ($filterStatus === 'All') {
        $q = $pdo->query("
            SELECT id, voucher_no, voucher_type, transaction_date, payee, gross_amount, status
            FROM vouchers
            ORDER BY id DESC
            LIMIT 8
        ");
        $recentVouchers = $q->fetchAll();
    } else {
        $q = $pdo->prepare("
            SELECT id, voucher_no, voucher_type, transaction_date, payee, gross_amount, status
            FROM vouchers
            WHERE status = ?
            ORDER BY id DESC
            LIMIT 8
        ");
        $q->execute([$filterStatus]);
        $recentVouchers = $q->fetchAll();
    }
} catch (Throwable $e) {
    $recentVouchers = [];
}

$totalAttention = $submittedVouchers + $approvedVouchers + $draftJournals;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Data Entry Hub | NEXTWAVE FMS</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        :root {
            --qb-green: #2ca01c;
            --qb-green-dark: #218315;
            --qb-blue: #0077c5;
            --qb-amber: #d97706;
            --qb-red: #dc2626;
            --qb-border: var(--border, #e2e8f0);
            --qb-panel: var(--panel, #ffffff);
            --qb-bg: var(--bg, #f4f5f8);
        }
        .hub-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 18px;
        }
        .hub-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .period-badge {
            font-size: 12px;
            font-weight: 600;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid var(--qb-border);
            background: var(--qb-panel);
        }
        .period-badge.open { color: #166534; background: #dcfce7; border-color: #bbf7d0; }
        .period-badge.locked { color: #991b1b; background: #fee2e2; border-color: #fecaca; }

        .btn-new-qb {
            background: var(--qb-green);
            color: #fff;
            border: 0;
            border-radius: 999px;
            padding: 10px 22px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(44, 160, 28, 0.25);
            transition: transform 0.15s ease, background 0.15s ease;
        }
        .btn-new-qb:hover { background: var(--qb-green-dark); transform: translateY(-1px); }

        /* Action Queue Alert Strip */
        .queue-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .queue-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            border-radius: 12px;
            border: 1px solid var(--qb-border);
            background: var(--qb-panel);
            text-decoration: none;
            color: inherit;
            transition: border-color .15s, transform .15s;
        }
        .queue-item:hover { border-color: var(--qb-blue); transform: translateY(-1px); }
        .queue-item span { font-size: 12px; color: var(--muted, #64748b); }
        .queue-item strong { font-size: 18px; }
        .queue-badge {
            min-width: 28px;
            height: 28px;
            border-radius: 999px;
            display: grid;
            place-items: center;
            font-size: 12px;
            font-weight: 700;
            background: #f1f5f9;
            color: #334155;
        }
        .queue-badge.amber { background: #fef3c7; color: #b45309; }
        .queue-badge.blue  { background: #dbeafe; color: #1d4ed8; }
        .queue-badge.teal  { background: #ccfbf1; color: #0f766e; }

        /* KPI Strip */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(170px, 1fr));
            gap: 14px;
            margin-bottom: 20px;
        }
        .kpi-card {
            background: var(--qb-panel);
            border: 1px solid var(--qb-border);
            border-radius: 12px;
            padding: 16px;
        }
        .kpi-card small { color: var(--muted, #6b7280); font-size: 11px; text-transform: uppercase; letter-spacing: .05em; }
        .kpi-card strong { display: block; font-size: 22px; margin-top: 6px; color: var(--text, #111827); }
        .kpi-card .kpi-sub { font-size: 12px; color: var(--qb-green); margin-top: 4px; }
        .kpi-card .kpi-sub.neg { color: var(--qb-red); }
        .kpi-card .kpi-sub.muted { color: var(--muted, #64748b); }

        /* QuickBooks Flowchart Lanes */
        .flow-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 18px;
            margin-bottom: 20px;
        }
        .flow-panel {
            background: var(--qb-panel);
            border: 1px solid var(--qb-border);
            border-radius: 14px;
            padding: 18px;
        }
        .flow-panel h2 { font-size: 16px; margin: 0 0 14px; }
        .lane {
            border: 1px dashed var(--qb-border);
            border-radius: 12px;
            padding: 12px 14px;
            margin-bottom: 12px;
            background: rgba(244, 245, 248, 0.55);
        }
        .lane:last-child { margin-bottom: 0; }
        .lane-title {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
            color: var(--muted, #64748b);
            margin-bottom: 10px;
        }
        .lane-nodes {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .node {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 104px;
            padding: 10px 8px;
            background: var(--qb-panel);
            border: 1px solid var(--qb-border);
            border-radius: 10px;
            text-decoration: none;
            color: inherit;
            font-size: 12px;
            text-align: center;
            transition: border-color .15s, box-shadow .15s, transform .15s;
        }
        .node:hover {
            border-color: var(--qb-blue);
            box-shadow: 0 6px 16px rgba(0, 119, 197, 0.12);
            transform: translateY(-2px);
        }
        .node .ico {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 16px;
            margin-bottom: 6px;
            background: #e8f4fd;
            color: var(--qb-blue);
        }
        .node.vendor .ico { background: #fef3c7; color: #b45309; }
        .node.acct .ico   { background: #dcfce7; color: #15803d; }
        .arrow { color: #94a3b8; font-weight: 700; font-size: 16px; }

        /* 6-Month Bar Chart */
        .chart-bars {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 10px;
            align-items: end;
            height: 205px;
            padding: 14px 4px 6px;
            border-bottom: 1px solid var(--qb-border);
        }
        .bar-group {
            display: flex;
            flex-direction: column;
            align-items: center;
            height: 100%;
            justify-content: flex-end;
            cursor: default;
        }
        .bar-pair {
            display: flex;
            align-items: flex-end;
            gap: 4px;
            height: 165px;
            width: 100%;
            justify-content: center;
        }
        .bar {
            width: 15px;
            border-radius: 4px 4px 0 0;
            min-height: 3px;
            transition: height .3s ease, opacity .15s ease;
        }
        .bar:hover { opacity: 0.8; }
        .bar.inflow { background: var(--qb-green); }
        .bar.outflow { background: var(--qb-blue); }
        .bar-label { font-size: 11px; color: var(--muted, #64748b); margin-top: 6px; }
        .chart-legend { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; font-size: 12px; margin-top: 10px; color: var(--muted, #64748b); }
        .chart-legend .items { display: flex; gap: 14px; }
        .chart-legend .items span::before {
            content: ''; display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin-right: 6px;
        }
        .chart-legend .l-in::before { background: var(--qb-green); }
        .chart-legend .l-out::before { background: var(--qb-blue); }

        /* Recent Table Toolbar */
        .table-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 12px;
        }
        .filter-pills { display: flex; gap: 6px; flex-wrap: wrap; }
        .filter-pills a {
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 999px;
            text-decoration: none;
            color: var(--muted, #475569);
            border: 1px solid var(--qb-border);
        }
        .filter-pills a.active,
        .filter-pills a:hover {
            background: var(--qb-blue);
            color: #fff;
            border-color: var(--qb-blue);
        }
        .search-input {
            padding: 7px 12px;
            border: 1px solid var(--qb-border);
            border-radius: 8px;
            font-size: 13px;
            background: var(--qb-panel);
            color: inherit;
            min-width: 210px;
        }

        /* Quick Create Modal */
        .qc-backdrop {
            position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45);
            display: none; place-items: center; z-index: 999;
        }
        .qc-backdrop.open { display: grid; }
        .qc-modal {
            width: min(720px, 94vw);
            background: var(--qb-panel);
            border-radius: 16px;
            padding: 22px;
            box-shadow: 0 25px 60px rgba(0,0,0,0.25);
        }
        .qc-cols { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 14px; }
        .qc-cols h4 { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted, #64748b); margin: 0 0 8px; }
        .qc-cols a {
            display: block; padding: 8px 10px; border-radius: 8px;
            text-decoration: none; color: inherit; font-size: 13px;
        }
        .qc-cols a:hover { background: rgba(0, 119, 197, 0.08); color: var(--qb-blue); }

        .status-pill { font-size: 11px; padding: 3px 8px; border-radius: 999px; background: #f1f5f9; }
        .status-Posted { background: #dcfce7; color: #166534; }
        .status-Draft { background: #e2e8f0; color: #475569; }
        .status-Submitted { background: #dbeafe; color: #1e40af; }
        .status-Approved { background: #ccfbf1; color: #115e59; }
        .status-Rejected, .status-Voided { background: #fee2e2; color: #991b1b; }
        .right { text-align: right; }

        @media (max-width: 980px) {
            .queue-strip, .kpi-grid { grid-template-columns: repeat(2, 1fr); }
            .flow-grid { grid-template-columns: 1fr; }
            .qc-cols { grid-template-columns: 1fr; }
        }
        @media (max-width: 560px) {
            .queue-strip, .kpi-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body data-module-base="../modules/">
<div class="app">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <strong>Data Entry Hub</strong>
                <span class="breadcrumb">Home / QuickBooks-Style Workflow</span>
            </div>
            <div class="user-area">
                <button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button>
                <span><?php echo e($_SESSION['user_name'] ?? 'User'); ?> · <?php echo e($userRole); ?></span>
                <a href="../logout.php">Sign out</a>
            </div>
        </header>

        <div class="content">
            <div class="hub-header">
                <div>
                    <h1 style="margin:0">Financial Command Center</h1>
                    <p style="margin:4px 0 0;color:var(--muted)">
                        Click any workflow icon to enter transactions, or press <strong>N</strong> to open Quick Create.
                    </p>
                </div>
                <div class="hub-actions">
                    <?php if ($activePeriod): ?>
                        <span class="period-badge <?php echo strtoupper((string)$activePeriod['status']) === 'OPEN' ? 'open' : 'locked'; ?>">
                            Period <?php echo e($activePeriod['period_code']); ?> · <?php echo e($activePeriod['status']); ?>
                        </span>
                    <?php else: ?>
                        <span class="period-badge">Current Date: <?php echo e(date('M d, Y')); ?></span>
                    <?php endif; ?>
                    <button type="button" class="btn-new-qb" id="openQuickCreate">＋ New Transaction</button>
                </div>
            </div>

            <!-- Action Queue -->
            <section class="queue-strip" aria-label="Pending actions">
                <a class="queue-item" href="vouchers.php?status=Draft">
                    <div><span>Draft Vouchers</span><br><strong>Finish &amp; Submit</strong></div>
                    <span class="queue-badge"><?php echo $draftVouchers; ?></span>
                </a>
                <a class="queue-item" href="vouchers.php?status=Submitted">
                    <div><span>For Approval</span><br><strong><?php echo $canPost ? 'Review Now' : 'Submitted'; ?></strong></div>
                    <span class="queue-badge blue"><?php echo $submittedVouchers; ?></span>
                </a>
                <a class="queue-item" href="vouchers.php?status=Approved">
                    <div><span>Ready to Post</span><br><strong>Post to GL</strong></div>
                    <span class="queue-badge teal"><?php echo $approvedVouchers; ?></span>
                </a>
                <a class="queue-item" href="journal.php?status=Draft">
                    <div><span>Draft Journals</span><br><strong>Review &amp; Post</strong></div>
                    <span class="queue-badge amber"><?php echo $draftJournals; ?></span>
                </a>
            </section>

            <!-- KPI Strip -->
            <section class="kpi-grid">
                <div class="kpi-card">
                    <small>MTD Collections</small>
                    <strong><?php echo $money($mtdInflow); ?></strong>
                    <div class="kpi-sub">Posted CRV / CCV this month</div>
                </div>
                <div class="kpi-card">
                    <small>MTD Disbursements</small>
                    <strong><?php echo $money($mtdOutflow); ?></strong>
                    <div class="kpi-sub muted">Posted outflows this month</div>
                </div>
                <div class="kpi-card">
                    <small>MTD Net Cash Flow</small>
                    <strong><?php echo $money($mtdNet); ?></strong>
                    <div class="kpi-sub <?php echo $mtdNet < 0 ? 'neg' : ''; ?>">
                        <?php echo $mtdNet >= 0 ? 'Net positive' : 'Net outflow'; ?>
                    </div>
                </div>
                <div class="kpi-card">
                    <small>Total Posted Vouchers</small>
                    <strong><?php echo $money($totalPostedVouchers); ?></strong>
                    <div class="kpi-sub muted"><?php echo $postedJournals; ?> posted journal(s) · <?php echo $totalAttention; ?> open item(s)</div>
                </div>
            </section>

            <!-- Graphical Flowchart + 6-Month Chart -->
            <section class="flow-grid">
                <div class="flow-panel">
                    <h2>Business Workflow &amp; Data Entry Map</h2>

                    <div class="lane">
                        <div class="lane-title">Vendors &amp; Disbursements</div>
                        <div class="lane-nodes">
                            <a class="node vendor" href="procurement.php"><span class="ico">🛒</span>Purchase Order</a>
                            <span class="arrow">→</span>
                            <a class="node vendor" href="vouchers.php#voucher-entry"><span class="ico">🧾</span>Enter Bill / CDV</a>
                            <span class="arrow">→</span>
                            <a class="node vendor" href="checks.php"><span class="ico">✓</span>Pay Checks</a>
                            <span class="arrow">→</span>
                            <a class="node vendor" href="tax.php"><span class="ico">₱</span>BIR Tax / WHT</a>
                        </div>
                    </div>

                    <div class="lane">
                        <div class="lane-title">Customers &amp; Collections</div>
                        <div class="lane-nodes">
                            <a class="node" href="sales.php"><span class="ico">📄</span>Invoice / Sales</a>
                            <span class="arrow">→</span>
                            <a class="node" href="receivables.php"><span class="ico">₱</span>Receive Payment</a>
                            <span class="arrow">→</span>
                            <a class="node" href="vouchers.php#voucher-entry"><span class="ico">▤</span>Collection Voucher</a>
                            <span class="arrow">→</span>
                            <a class="node" href="banking.php"><span class="ico">🏦</span>Bank Deposit</a>
                        </div>
                    </div>

                    <div class="lane">
                        <div class="lane-title">Accounting &amp; Month-End</div>
                        <div class="lane-nodes">
                            <a class="node acct" href="journal.php"><span class="ico">≡</span>Journal Entry</a>
                            <span class="arrow">→</span>
                            <a class="node acct" href="ledger.php"><span class="ico">▥</span>General Ledger</a>
                            <span class="arrow">→</span>
                            <a class="node acct" href="trial.php"><span class="ico">Σ</span>Trial Balance</a>
                            <span class="arrow">→</span>
                            <a class="node acct" href="financial.php"><span class="ico">📊</span>Financial Statements</a>
                        </div>
                    </div>
                </div>

                <div class="flow-panel">
                    <h2>6-Month Cash &amp; Voucher Flow</h2>
                    <div class="chart-bars">
                        <?php foreach ($months as $m):
                            $inH  = $m['inflow']  > 0 ? max(5, (int)round(($m['inflow']  / $maxBar) * 155)) : 3;
                            $outH = $m['outflow'] > 0 ? max(5, (int)round(($m['outflow'] / $maxBar) * 155)) : 3;
                        ?>
                            <div class="bar-group" title="<?php echo e($m['label'] . ': In ' . $money($m['inflow']) . ' | Out ' . $money($m['outflow'])); ?>">
                                <div class="bar-pair">
                                    <div class="bar inflow" style="height:<?php echo $inH; ?>px"></div>
                                    <div class="bar outflow" style="height:<?php echo $outH; ?>px"></div>
                                </div>
                                <div class="bar-label"><?php echo e($m['label']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="chart-legend">
                        <div class="items">
                            <span class="l-in">Collections (CRV / CCV)</span>
                            <span class="l-out">Disbursements &amp; Others</span>
                        </div>
                        <small>Hover bars for exact totals</small>
                    </div>
                </div>
            </section>

            <!-- Recent Transactions Table -->
            <section class="flow-panel">
                <div class="table-toolbar">
                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                        <h2 style="margin:0">Recent Vouchers</h2>
                        <div class="filter-pills">
                            <?php foreach (['All', 'Draft', 'Submitted', 'Approved', 'Posted'] as $st): ?>
                                <a class="<?php echo $filterStatus === $st ? 'active' : ''; ?>" href="?status=<?php echo rawurlencode($st); ?>">
                                    <?php echo e($st); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <input type="search" class="search-input" id="tableSearch" placeholder="Quick filter payee / ref...">
                        <a class="btn secondary" href="vouchers.php">Open Full Register</a>
                    </div>
                </div>
                <div class="table-wrap">
                    <table id="recentVouchersTable">
                        <thead>
                            <tr>
                                <th>Voucher No.</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Payee</th>
                                <th class="right">Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$recentVouchers): ?>
                                <tr><td colspan="6" style="color:var(--muted)">No vouchers match this filter. Click <strong>＋ New Transaction</strong> to start.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($recentVouchers as $rv): ?>
                                <tr>
                                    <td><a href="vouchers.php?view=<?php echo (int)$rv['id']; ?>"><strong><?php echo e($rv['voucher_no']); ?></strong></a></td>
                                    <td><?php echo e($rv['transaction_date']); ?></td>
                                    <td><?php echo e($rv['voucher_type']); ?></td>
                                    <td><?php echo e($rv['payee']); ?></td>
                                    <td class="right"><?php echo $money($rv['gross_amount']); ?></td>
                                    <td><span class="status-pill status-<?php echo e($rv['status']); ?>"><?php echo e($rv['status']); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>

<!-- QuickBooks-Style "+ New" Quick Create Modal -->
<div class="qc-backdrop" id="quickCreateModal" aria-hidden="true">
    <div class="qc-modal" role="dialog" aria-labelledby="qcTitle">
        <div style="display:flex;justify-content:space-between;align-items:center;">
            <h3 id="qcTitle" style="margin:0">Create New</h3>
            <button type="button" class="btn secondary" id="closeQuickCreate">✕</button>
        </div>
        <div class="qc-cols">
            <div>
                <h4>Customers</h4>
                <a href="sales.php">Sales / Invoice</a>
                <a href="receivables.php">Receive Payment</a>
                <a href="vouchers.php#voucher-entry">Cash Collection (CRV)</a>
                <a href="subscriber.php">Subscriber Revenue</a>
            </div>
            <div>
                <h4>Vendors</h4>
                <a href="procurement.php">Purchase Order</a>
                <a href="vouchers.php#voucher-entry">Cash Disbursement (CDV)</a>
                <a href="checks.php">Check Disbursement</a>
                <a href="payroll.php">Payroll Entry</a>
            </div>
            <div>
                <h4>Other / Accounting</h4>
                <a href="journal.php">Journal Entry</a>
                <a href="banking.php">Bank Transfer / Deposit</a>
                <a href="accounts.php">New Account (COA)</a>
                <a href="tax.php">BIR Tax Entry</a>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/app.js"></script>
<script>
(function () {
    const modal = document.getElementById('quickCreateModal');
    const openBtn = document.getElementById('openQuickCreate');
    const closeBtn = document.getElementById('closeQuickCreate');

    if (modal && openBtn && closeBtn) {
        const open = () => { modal.classList.add('open'); modal.setAttribute('aria-hidden', 'false'); };
        const close = () => { modal.classList.remove('open'); modal.setAttribute('aria-hidden', 'true'); };
        openBtn.addEventListener('click', open);
        closeBtn.addEventListener('click', close);
        modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') close();
            if ((e.key === 'n' || e.key === 'N') && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) {
                open();
            }
        });
    }

    // Instant client-side search filter for the recent vouchers table
    const search = document.getElementById('tableSearch');
    const table = document.getElementById('recentVouchersTable');
    if (search && table) {
        search.addEventListener('input', () => {
            const q = search.value.trim().toLowerCase();
            table.querySelectorAll('tbody tr').forEach((row) => {
                if (row.cells.length < 2) return;
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
})();
</script>
</body>
</html>

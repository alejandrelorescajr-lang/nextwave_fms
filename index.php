<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$db = db();

function dmoney($n): string { return '₱' . number_format((float)$n, 2); }
function dsafe(callable $fn, $fallback = 0) {
    try { return $fn(); } catch (Throwable $e) { return $fallback; }
}

$now = new DateTimeImmutable('now');
$thisMonthStart = $now->format('Y-m-01');
$lastMonthStart = $now->modify('first day of last month')->format('Y-m-01');
$lastMonthEnd = $now->modify('last day of last month')->format('Y-m-t');
$today = date('Y-m-d');

/* Core voucher / journal KPIs */
$totalVouchers = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM vouchers")->fetchColumn());
$forReview = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM vouchers WHERE status IN ('Submitted','For review')")->fetchColumn());
$postedJournals = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM journal_entries WHERE status='Posted'")->fetchColumn());
$unposted = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM vouchers WHERE status IN ('Draft','Submitted','For review')")->fetchColumn());
$postedVouchers = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM vouchers WHERE status='Posted'")->fetchColumn());

$thisMonthCount = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM vouchers WHERE transaction_date >= '$thisMonthStart'")->fetchColumn());
$lastMonthCount = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM vouchers WHERE transaction_date BETWEEN '$lastMonthStart' AND '$lastMonthEnd'")->fetchColumn());
$voucherTrendPct = $lastMonthCount > 0
    ? round((($thisMonthCount - $lastMonthCount) / $lastMonthCount) * 100)
    : ($thisMonthCount > 0 ? 100 : 0);

/* Voucher status mix for doughnut */
$statusRows = dsafe(fn() => $db->query("SELECT status, COUNT(*) c FROM vouchers GROUP BY status")->fetchAll(), []);
$statusMap = [];
foreach ($statusRows as $r) $statusMap[$r['status']] = (int)$r['c'];
$statusLabels = array_keys($statusMap) ?: ['No data'];
$statusData = array_values($statusMap) ?: [1];

/* Collections vs disbursements — last 6 months */
$months = [];
$collections = [];
$disbursements = [];
$revenue = [];
$expenses = [];
for ($i = 5; $i >= 0; $i--) {
    $dt = new DateTimeImmutable("first day of -$i month");
    $label = $dt->format('M Y');
    $ym = $dt->format('Y-m');
    $months[] = $label;

    $col = (float)dsafe(fn() => $db->query("SELECT COALESCE(SUM(gross_amount),0) FROM vouchers
        WHERE status='Posted' AND DATE_FORMAT(transaction_date,'%Y-%m')='$ym'
        AND voucher_type LIKE '%Collection%'")->fetchColumn());
    $dis = (float)dsafe(fn() => $db->query("SELECT COALESCE(SUM(gross_amount),0) FROM vouchers
        WHERE status='Posted' AND DATE_FORMAT(transaction_date,'%Y-%m')='$ym'
        AND (voucher_type LIKE '%Disbursement%' OR voucher_type LIKE '%Petty%')")->fetchColumn());

    $collections[] = $col;
    $disbursements[] = $dis;
    /* Proxy revenue/expense from collections/disbursements when no full GL P&L */
    $revenue[] = $col;
    $expenses[] = $dis;
}

/* Expense breakdown by voucher type (posted disbursements) */
$expRows = dsafe(fn() => $db->query("SELECT voucher_type, COALESCE(SUM(gross_amount),0) total
    FROM vouchers WHERE status='Posted'
    AND (voucher_type LIKE '%Disbursement%' OR voucher_type LIKE '%Petty%' OR voucher_type LIKE '%Journal%')
    GROUP BY voucher_type ORDER BY total DESC LIMIT 6")->fetchAll(), []);
$expLabels = [];
$expData = [];
foreach ($expRows as $r) {
    $expLabels[] = $r['voucher_type'];
    $expData[] = (float)$r['total'];
}
if (!$expLabels) { $expLabels = ['No posted expenses']; $expData = [0]; }

/* Recent vouchers */
$recent = dsafe(fn() => $db->query("SELECT voucher_no, voucher_type, payee, gross_amount, status, transaction_date
    FROM vouchers ORDER BY id DESC LIMIT 8")->fetchAll(), []);

/* Secondary module stats (tables may not exist yet on older installs) */
$activeProjects = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM capex_projects WHERE stage NOT IN ('Completed','Cancelled')")->fetchColumn());
$projectBudget = (float)dsafe(fn() => $db->query("SELECT COALESCE(SUM(approved_budget),0) FROM capex_projects WHERE stage NOT IN ('Cancelled')")->fetchColumn());
$projectActual = (float)dsafe(fn() => $db->query("SELECT COALESCE(SUM(actual_amount),0) FROM capex_projects WHERE stage NOT IN ('Cancelled')")->fetchColumn());

$outputVat = (float)dsafe(fn() => $db->query("SELECT COALESCE(SUM(vat_amount),0) FROM tax_register WHERE direction='Sales' AND status<>'Cancelled' AND YEAR(doc_date)=YEAR(CURDATE())")->fetchColumn());
$inputVat = (float)dsafe(fn() => $db->query("SELECT COALESCE(SUM(vat_amount),0) FROM tax_register WHERE direction='Purchase' AND status<>'Cancelled' AND YEAR(doc_date)=YEAR(CURDATE())")->fetchColumn());
$ewtPayable = (float)dsafe(fn() => $db->query("SELECT COALESCE(SUM(withholding_tax),0) FROM tax_register WHERE direction='Purchase' AND status<>'Cancelled' AND YEAR(doc_date)=YEAR(CURDATE())")->fetchColumn());

$overdueObligations = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM compliance_obligations WHERE status='Overdue' OR (status IN ('Scheduled','In Progress') AND due_date < CURDATE())")->fetchColumn());
$upcomingObligations = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM compliance_obligations WHERE status IN ('Scheduled','In Progress') AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)")->fetchColumn());

$coaCount = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM chart_of_accounts WHERE is_active=1")->fetchColumn());
$userCount = (int)dsafe(fn() => $db->query("SELECT COUNT(*) FROM users")->fetchColumn());

$companyName = (string)dsafe(fn() => $db->query("SELECT setting_value FROM company_settings WHERE setting_key='company_name' LIMIT 1")->fetchColumn() ?: 'NEXTWAVE', 'NEXTWAVE');
$periodLabel = $now->format('F Y');

$statusClass = static function (string $s): string {
    $s = strtolower($s);
    if (in_array($s, ['draft'], true)) return 'draft';
    if (in_array($s, ['submitted', 'for review', 'pending'], true)) return 'pending';
    if (in_array($s, ['voided', 'rejected', 'cancelled'], true)) return 'void';
    return '';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>NEXTWAVE Financial Management System v1.7 — Dashboard</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="assets/css/styles.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8/hammer.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
</head>
<body data-module-base="modules/">
<div class="app">
<aside class="sidebar">
<div class="brand"><div class="brand-title"><div class="logo">NW</div>NEXTWAVE</div><small>Financial Management System</small></div>
<nav class="nav">
<div class="nav-label">Workspace</div>
<a class="active" href="index.php" data-page="dashboard"><span class="icon">▦</span>Dashboard</a>
<a class="active" href="modules/dashboard_entry.php" data-page="dashboard"><span class="icon">▦</span>Data Entry</a>
<a class="active" href="modules/role_dashboards.php" data-page="dashboard"><span class="icon">▦</span>Workload</a>
<a class="active" href="modules/export_center.php" data-page="dashboard"><span class="icon">▦</span>Lists</a>
<div class="nav-label">Process & Controls</div>
<a class="active" href="modules/workflow.php" data-page="workflow"><span class="icon">⇢</span>Workflow Diagram</a>
<div class="nav-label">Transactions</div>
<a href="modules/vouchers.php" data-page="vouchers"><span class="icon">▤</span>Voucher Management</a>
<a href="modules/journal.php" data-page="journal"><span class="icon">≡</span>Journal Entries</a>
<div class="nav-label">Operations & Treasury</div>
<a href="modules/receivables.php" data-page="receivables"><span class="icon">₱</span>Receivables & Payables</a>
<a href="modules/banking.php" data-page="banking"><span class="icon">⇄</span>Bank & Cash Management</a>
<a href="modules/treasury.php" data-page="treasury"><span class="icon">₱</span>Treasury & Cash Control</a>
<a href="modules/checks.php" data-page="checks"><span class="icon">▣</span>Check Register & Custody</a>
<a href="modules/subscriber.php" data-page="subscriber"><span class="icon">⌁</span>Subscriber Revenue</a>
<a href="modules/budget.php" data-page="budget"><span class="icon">▤</span>Budget & Forecast</a>
<a href="modules/payroll.php" data-page="payroll"><span class="icon">♙</span>Payroll & Benefits</a>
<a href="modules/assets.php" data-page="assets"><span class="icon">▣</span>Fixed Assets & CAPEX</a>
<a href="modules/procurement.php" data-page="procurement"><span class="icon">🛒</span>Procurement & Purchasing</a>
<a href="modules/inventory.php" data-page="inventory"><span class="icon">▦</span>Inventory & Warehouse</a>
<a href="modules/branches.php" data-page="branches"><span class="icon">⌖</span>Branches & Area Operators</a>
<a href="modules/projects.php" data-page="projects"><span class="icon">⌁</span>Project Costing</a>
<a href="modules/financing.php" data-page="financing"><span class="icon">🏦</span>Loans & Financing</a>
<a href="modules/documents.php" data-page="documents"><span class="icon">▤</span>Document Center</a>
<div class="nav-label">Accounting</div>
<a href="modules/accounts.php" data-page="accounts"><span class="icon">◎</span>Chart of Accounts</a>
<a href="modules/ledger.php" data-page="ledger"><span class="icon">▥</span>General Ledger</a>
<a href="modules/books.php" data-page="books"><span class="icon">▤</span>Books of Accounts</a>
<a href="modules/trial.php" data-page="trial"><span class="icon">Σ</span>Trial Balance</a>
<a href="modules/financial.php" data-page="financial"><span class="icon">▥</span>Financial Statements</a>
<a href="modules/ratios.php" data-page="ratios"><span class="icon">%</span>Ratios & Reports</a>
<div class="nav-label">Tax & Compliance</div>
<a href="modules/tax.php" data-page="tax"><span class="icon">₱</span>Tax Center</a>
<a href="modules/sales.php" data-page="sales"><span class="icon">↗</span>Sales & Purchases</a>
<a href="modules/alphalist.php" data-page="alphalist"><span class="icon">▧</span>Alphalist / SAWT / QAP</a>
<div class="nav-label">Administration</div>
<a href="modules/settings.php" data-page="settings"><span class="icon">⬡</span>Company & Settings</a>
<a href="modules/users.php" data-page="users"><span class="icon">⚙</span>Users & Audit Trail</a>
</nav>
<div class="sidebar-footer">v1.7 · PHP + MySQL · Database-backed</div>
</aside>
<main class="main">
<header class="topbar">
  <div class="topbar-left">
    <strong id="topTitle">Dashboard</strong>
    <span class="breadcrumb" id="breadcrumb">Overview</span>
  </div>
  <div class="user-area">
    <button aria-label="Toggle dark mode" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button>
    <span class="period-badge">Period: <?php echo e($periodLabel); ?></span>
    <span><?php echo e($_SESSION['user_name'] ?? 'User'); ?></span><a href="logout.php" style="margin-left:10px">Sign out</a>
    <div class="avatar"><?php echo e(strtoupper(substr((string)($_SESSION['user_name'] ?? 'U'), 0, 2))); ?></div>
  </div>
</header>
<div class="content">
<section class="page" id="dashboard">
<div class="page-head">
<div>
<h1>Financial Overview</h1>
<p><?php echo e($companyName); ?> — voucher, accounting, tax, and operations workspace.</p>
</div>
<a class="btn" href="modules/vouchers.php" style="text-decoration:none">＋ Create Voucher</a>
</div>

<div class="cards">
<div class="card">
<div class="metric-label">Total Vouchers <span class="metric-icon" style="background:var(--report-icon-bg);color:var(--blue)">▤</span></div>
<div class="metric" id="metricVouchers"><?php echo $totalVouchers; ?></div>
<div class="metric-note">All-time in system</div>
<div class="metric-trend <?php echo $voucherTrendPct >= 0 ? 'trend-up' : 'trend-down'; ?>">
  <?php echo $voucherTrendPct >= 0 ? '↑' : '↓'; ?> <?php echo abs($voucherTrendPct); ?>% vs last month (<?php echo $thisMonthCount; ?> this month)
</div>
</div>
<div class="card">
<div class="metric-label">For Accountant Review <span class="metric-icon" style="background:var(--orange-bg);color:var(--orange)">⏳</span></div>
<div class="metric"><?php echo $forReview; ?></div>
<div class="metric-note">Submitted / For review</div>
<div class="metric-trend"><?php echo $forReview > 0 ? 'Needs attention' : 'Queue clear'; ?></div>
</div>
<div class="card">
<div class="metric-label">Posted Journal Entries <span class="metric-icon" style="background:var(--green-bg);color:var(--green)">✓</span></div>
<div class="metric"><?php echo $postedJournals; ?></div>
<div class="metric-note">Posted to the general ledger</div>
<div class="metric-trend trend-up"><?php echo $postedVouchers; ?> posted vouchers</div>
</div>
<div class="card">
<div class="metric-label">Unposted Vouchers <span class="metric-icon" style="background:var(--secondary-btn);color:var(--muted)">○</span></div>
<div class="metric"><?php echo $unposted; ?></div>
<div class="metric-note">Draft or pending posting</div>
<div class="metric-trend"><?php echo $unposted > 0 ? 'Needs attention' : 'All clear'; ?></div>
</div>
</div>

<div class="v14-kpis" style="margin-top:4px">
  <div class="v14-kpi"><small>Active projects</small><strong><?php echo $activeProjects; ?></strong><span>Budget <?php echo dmoney($projectBudget); ?> · Actual <?php echo dmoney($projectActual); ?></span></div>
  <div class="v14-kpi"><small>Output VAT (YTD)</small><strong><?php echo dmoney($outputVat); ?></strong><span>From tax register</span></div>
  <div class="v14-kpi"><small>Input VAT (YTD)</small><strong><?php echo dmoney($inputVat); ?></strong><span>Net <?php echo dmoney($outputVat - $inputVat); ?></span></div>
  <div class="v14-kpi"><small>Compliance</small><strong><?php echo $overdueObligations; ?> overdue</strong><span><?php echo $upcomingObligations; ?> due in 30 days · EWT <?php echo dmoney($ewtPayable); ?></span></div>
</div>

<div class="chart-grid">
<div class="panel">
<div class="chart-toolbar">
<h2>Collections vs Disbursements <span class="muted" style="font-weight:500;font-size:12px">Last 6 months · posted vouchers</span></h2>
<button class="btn secondary sm" onclick="resetChartZoom('revExp')" type="button">Reset zoom</button>
</div>
<div class="chart-box"><canvas id="chartRevenueExpense"></canvas></div>
<div class="chart-hint">Scroll to zoom · Drag to pan · Double-click or Reset to restore</div>
</div>
<div class="panel">
<h2>Voucher Status Mix</h2>
<div class="chart-box"><canvas id="chartVoucherStatus"></canvas></div>
</div>
</div>

<div class="chart-grid">
<div class="panel">
<div class="chart-toolbar">
<h2>Cash Flow Trend <span class="muted" style="font-weight:500;font-size:12px">Collections vs Disbursements</span></h2>
<button class="btn secondary sm" onclick="resetChartZoom('cashFlow')" type="button">Reset zoom</button>
</div>
<div class="chart-box"><canvas id="chartCashFlow"></canvas></div>
<div class="chart-hint">Scroll to zoom · Drag to pan · Double-click or Reset to restore</div>
</div>
<div class="panel">
<div class="chart-toolbar">
<h2>Expense Breakdown <span class="muted" style="font-weight:500;font-size:12px">By voucher type</span></h2>
<button class="btn secondary sm" onclick="resetChartZoom('expense')" type="button">Reset zoom</button>
</div>
<div class="chart-box"><canvas id="chartExpenseBreakdown"></canvas></div>
<div class="chart-hint">Scroll to zoom · Drag to pan · Double-click or Reset to restore</div>
</div>
</div>

<div class="grid2">
<div class="panel">
<h2>Recent Vouchers <a class="btn secondary sm" href="modules/vouchers.php" style="text-decoration:none;float:right">View all</a></h2>
<div class="table-wrap">
<table>
<thead>
<tr>
<th>Voucher No.</th>
<th>Type</th>
<th>Payee / Source</th>
<th class="num">Amount</th>
<th>Status</th>
</tr>
</thead>
<tbody id="recentRows">
<?php if (!$recent): ?>
<tr><td colspan="5" class="muted">No vouchers yet. <a href="modules/vouchers.php">Create the first voucher</a>.</td></tr>
<?php endif; ?>
<?php foreach ($recent as $v):
  $cls = $statusClass((string)$v['status']);
?>
<tr>
<td><?php echo e($v['voucher_no']); ?></td>
<td><?php echo e($v['voucher_type']); ?></td>
<td><?php echo e($v['payee']); ?></td>
<td class="num"><?php echo dmoney($v['gross_amount']); ?></td>
<td><span class="status<?php echo $cls !== '' ? ' ' . e($cls) : ''; ?>"><?php echo e($v['status']); ?></span></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<div class="panel">
<h2>Accounting Controls</h2>
<ul class="controls-list">
<li><span class="check-icon">✓</span> Chart of Accounts: <strong><?php echo $coaCount; ?></strong> active accounts</li>
<li><span class="check-icon">✓</span> Users configured: <strong><?php echo $userCount; ?></strong></li>
<li><span class="check-icon"><?php echo $forReview === 0 ? '✓' : '!'; ?></span> Review queue: <strong><?php echo $forReview; ?></strong> awaiting review</li>
<li><span class="check-icon"><?php echo $unposted === 0 ? '✓' : '!'; ?></span> Unposted vouchers: <strong><?php echo $unposted; ?></strong></li>
<li><span class="check-icon"><?php echo $overdueObligations === 0 ? '✓' : '!'; ?></span> Tax/compliance overdue: <strong><?php echo $overdueObligations; ?></strong></li>
<li><span class="check-icon">✓</span> Posted journals: <strong><?php echo $postedJournals; ?></strong></li>
<li><span class="check-icon">✓</span> Session user: <strong><?php echo e($_SESSION['user_name'] ?? 'User'); ?></strong> (<?php echo e($_SESSION['role'] ?? ''); ?>)</li>
</ul>
<div class="v14-actions" style="margin-top:14px;flex-wrap:wrap">
  <a class="btn secondary" href="modules/vouchers.php">Vouchers</a>
  <a class="btn secondary" href="modules/tax.php">Tax Center</a>
  <a class="btn secondary" href="modules/projects.php">Projects</a>
  <a class="btn secondary" href="modules/sales.php">Sales &amp; Purchases</a>
</div>
</div>
</div>
</section>
<div class="footer">NEXTWAVE Financial Management System · v1.7 · PHP + MySQL edition · Database-backed dashboard</div>
</div>
</main>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script>
window.NW_DASHBOARD = {
  months: <?php echo json_encode($months); ?>,
  revenue: <?php echo json_encode($revenue); ?>,
  expenses: <?php echo json_encode($expenses); ?>,
  collections: <?php echo json_encode($collections); ?>,
  disbursements: <?php echo json_encode($disbursements); ?>,
  statusLabels: <?php echo json_encode($statusLabels); ?>,
  statusData: <?php echo json_encode($statusData); ?>,
  expLabels: <?php echo json_encode($expLabels); ?>,
  expData: <?php echo json_encode($expData); ?>
};
</script>
<script src="assets/js/app.js"></script>
<script>
(function(){
  const d = window.NW_DASHBOARD;
  if (!d || typeof Chart === 'undefined') return;
  function apply(){
    if (!window.chartInstances) return;
    if (chartInstances.revExp) {
      chartInstances.revExp.data.labels = d.months;
      chartInstances.revExp.data.datasets[0].label = 'Collections';
      chartInstances.revExp.data.datasets[0].data = d.collections;
      chartInstances.revExp.data.datasets[1].label = 'Disbursements';
      chartInstances.revExp.data.datasets[1].data = d.disbursements;
      chartInstances.revExp.update();
    }
    if (chartInstances.voucherStatus) {
      chartInstances.voucherStatus.data.labels = d.statusLabels;
      chartInstances.voucherStatus.data.datasets[0].data = d.statusData;
      chartInstances.voucherStatus.update();
    } else if (chartInstances.status) {
      chartInstances.status.data.labels = d.statusLabels;
      chartInstances.status.data.datasets[0].data = d.statusData;
      chartInstances.status.update();
    }
    if (chartInstances.cashFlow) {
      chartInstances.cashFlow.data.labels = d.months;
      if (chartInstances.cashFlow.data.datasets[0]) chartInstances.cashFlow.data.datasets[0].data = d.collections;
      if (chartInstances.cashFlow.data.datasets[1]) chartInstances.cashFlow.data.datasets[1].data = d.disbursements;
      chartInstances.cashFlow.update();
    }
    if (chartInstances.expense) {
      chartInstances.expense.data.labels = d.expLabels;
      chartInstances.expense.data.datasets[0].data = d.expData;
      chartInstances.expense.update();
    }
  }
  setTimeout(apply, 250);
  setTimeout(apply, 600);
})();
</script>
</body>
</html>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/bootstrap.php';
if (file_exists(__DIR__ . '/../includes/logo_helpers.php')) {
    require_once __DIR__ . '/../includes/logo_helpers.php';
}

$inModuleDir = (basename(getcwd()) === 'modules') || (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/modules/') !== false);
$assetPrefix = $inModuleDir ? '../' : '';
$baseUrl     = defined('APP_BASE_URL') && APP_BASE_URL !== '/nextwave' ? rtrim((string)APP_BASE_URL, '/') : '/nextwave_fms';
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

$brandName = function_exists('fms_get_setting')
    ? fms_get_setting(db(), 'company_name', 'NEXTWAVE')
    : 'NEXTWAVE';
$logoWidth = function_exists('fms_get_setting')
    ? max(24, min(180, (int)fms_get_setting(db(), 'company_logo_width', '48')))
    : 48;
$logoRel   = function_exists('fms_get_setting')
    ? trim(fms_get_setting(db(), 'company_logo', ''), '/')
    : '';
$logoSrc   = ($logoRel !== '' && file_exists(__DIR__ . '/../' . $logoRel))
    ? $assetPrefix . $logoRel
    : '';
?>
<aside class="sidebar">
  <div class="brand">
    <div class="brand-title">
      <?php if ($logoSrc !== ''): ?>
        <img src="<?= htmlspecialchars($logoSrc, ENT_QUOTES, 'UTF-8') ?>"
             alt="<?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?>"
             class="logo-img"
             style="max-width:<?= $logoWidth ?>px;max-height:44px;width:auto;height:auto;object-fit:contain;display:block;">
      <?php else: ?>
        <div class="logo">NW</div>
      <?php endif; ?>
      <span><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <small>Financial Management System</small>
  </div>
  <nav class="nav">
    <div class="nav-label">Workspace</div>
    <a href="<?= $inModuleDir ? '../index.php' : 'index.php' ?>" data-page="dashboard"><span class="icon">▦</span>Dashboard</a>
    <a class="<?= $currentPage === 'dashboard_entry.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/dashboard_entry.php" data-page="dashboard"><span class="icon">▦</span>Data Entry</a>
    <a class="<?= $currentPage === 'role_dashboards.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/role_dashboards.php" data-page="dashboard"><span class="icon">▦</span>Workload</a>
    <a class="<?= $currentPage === 'export_center.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/export_center.php" data-page="dashboard"><span class="icon">▦</span>Lists</a>
    <div class="nav-label">Process &amp; Controls</div>
    <a class="<?= $currentPage === 'workflow.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/workflow.php" data-page="workflow"><span class="icon">⇢</span>Workflow Diagram</a>
    <div class="nav-label">Transactions</div>
    <a class="<?= $currentPage === 'vouchers.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/vouchers.php" data-page="vouchers"><span class="icon">▤</span>Voucher Management</a>
    <a class="<?= $currentPage === 'journal.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/journal.php" data-page="journal"><span class="icon">≡</span>Journal Entries</a>
    <div class="nav-label">Operations &amp; Treasury</div>
    <a class="<?= $currentPage === 'receivables.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/receivables.php" data-page="receivables"><span class="icon">₱</span>Receivables &amp; Payables</a>
    <a class="<?= $currentPage === 'banking.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/banking.php" data-page="banking"><span class="icon">⇄</span>Bank &amp; Cash Management</a>
    <a class="<?= $currentPage === 'treasury.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/treasury.php" data-page="treasury"><span class="icon">₱</span>Treasury &amp; Cash Control</a>
    <a class="<?= $currentPage === 'checks.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/checks.php" data-page="checks"><span class="icon">▣</span>Check Register &amp; Custody</a>
    <a class="<?= $currentPage === 'subscriber.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/subscriber.php" data-page="subscriber"><span class="icon">⌁</span>Subscriber Revenue</a>
    <a class="<?= $currentPage === 'budget.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/budget.php" data-page="budget"><span class="icon">▤</span>Budget &amp; Forecast</a>
    <a class="<?= $currentPage === 'payroll.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/payroll.php" data-page="payroll"><span class="icon">♙</span>Payroll &amp; Benefits</a>
    <a class="<?= $currentPage === 'assets.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/assets.php" data-page="assets"><span class="icon">▣</span>Fixed Assets &amp; CAPEX</a>
    <a class="<?= $currentPage === 'procurement.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/procurement.php" data-page="procurement"><span class="icon">🛒</span>Procurement &amp; Purchasing</a>
    <a class="<?= $currentPage === 'inventory.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/inventory.php" data-page="inventory"><span class="icon">▦</span>Inventory &amp; Warehouse</a>
    <a class="<?= $currentPage === 'branches.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/branches.php" data-page="branches"><span class="icon">⌖</span>Branches &amp; Area Operators</a>
    <a class="<?= $currentPage === 'projects.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/projects.php" data-page="projects"><span class="icon">⌁</span>Project Costing</a>
    <a class="<?= $currentPage === 'financing.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/financing.php" data-page="financing"><span class="icon">🏦</span>Loans &amp; Financing</a>
    <a class="<?= $currentPage === 'documents.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/documents.php" data-page="documents"><span class="icon">▤</span>Document Center</a>
    <div class="nav-label">Accounting</div>
    <a class="<?= $currentPage === 'accounts.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/accounts.php" data-page="accounts"><span class="icon">◎</span>Chart of Accounts</a>
    <a class="<?= $currentPage === 'ledger.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/ledger.php" data-page="ledger"><span class="icon">▥</span>General Ledger</a>
    <a class="<?= $currentPage === 'books.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/books.php" data-page="books"><span class="icon">▤</span>Books of Accounts</a>
    <a class="<?= $currentPage === 'trial.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/trial.php" data-page="trial"><span class="icon">Σ</span>Trial Balance</a>
    <a class="<?= $currentPage === 'financial.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/financial.php" data-page="financial"><span class="icon">▥</span>Financial Statements</a>
    <a class="<?= $currentPage === 'ratios.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/ratios.php" data-page="ratios"><span class="icon">%</span>Ratios &amp; Reports</a>
    <div class="nav-label">Tax &amp; Compliance</div>
    <a class="<?= $currentPage === 'tax.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/tax.php" data-page="tax"><span class="icon">₱</span>Tax Center</a>
    <a class="<?= $currentPage === 'sales.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/sales.php" data-page="sales"><span class="icon">↗</span>Sales &amp; Purchases</a>
    <a class="<?= $currentPage === 'alphalist.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/alphalist.php" data-page="alphalist"><span class="icon">▧</span>Alphalist / SAWT / QAP</a>
    <div class="nav-label">Administration</div>
    <a class="<?= $currentPage === 'settings.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/settings.php" data-page="settings"><span class="icon">⬡</span>Company &amp; Settings</a>
    <a class="<?= $currentPage === 'logo_maintenance.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/logo_maintenance.php" data-page="settings"><span class="icon">🖼</span>Logo Maintenance</a>
    <a class="<?= $currentPage === 'users.php' ? 'active' : '' ?>" href="<?= $baseUrl ?>/modules/users.php" data-page="users"><span class="icon">⚙</span>Users &amp; Audit Trail</a>
  </nav>
  <div class="sidebar-footer">v1.7 · Enterprise feature prototype · Sample data only</div>
</aside>

<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$money = static fn($v): string => '₱' . number_format((float)$v, 2);

// Safe query helper (gracefully handles missing optional tables/columns)
function rdash_scalar(PDO $pdo, string $sql, array $params = [], $default = 0) {
    try {
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $val = $q->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function rdash_rows(PDO $pdo, string $sql, array $params = []): array {
    try {
        $q = $pdo->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

// Role definitions (single source of truth for tabs, KPIs, shortcuts, and table views)
$roleConfigs = [
    'owner' => [
        'label'    => 'Business Owner',
        'subtitle' => 'Executive overview, cash position, profitability, and approval alerts.',
        'icon'     => '👔',
        'color'    => '#0f766e',
        'allowed'  => ['Administrator', 'Business Owner', 'Executive', 'Finance Manager'],
        'register' => 'vouchers.php',
        'quick'    => [
            ['Financial Statements', 'financial.php', '📊'],
            ['Ratios & Reports',     'ratios.php',    '%'],
            ['Budget & Forecast',    'budget.php',    '▤'],
            ['Approvals Queue',      'vouchers.php?status=Submitted', '✓'],
        ],
    ],
    'accountant' => [
        'label'    => 'Accountant',
        'subtitle' => 'Journal entries, general ledger, trial balance, BIR tax, and period close.',
        'icon'     => '📒',
        'color'    => '#1d4ed8',
        'allowed'  => ['Administrator', 'Finance Manager', 'Accountant'],
        'register' => 'journal.php',
        'quick'    => [
            ['New Journal Entry',    'journal.php',   '≡'],
            ['Chart of Accounts',    'accounts.php',  '◎'],
            ['General Ledger',       'ledger.php',    '▥'],
            ['Trial Balance',        'trial.php',     'Σ'],
            ['BIR Tax Center',       'tax.php',       '₱'],
            ['Alphalist / SAWT/QAP', 'alphalist.php', '▧'],
        ],
    ],
    'bookkeeper' => [
        'label'    => 'Bookkeeper',
        'subtitle' => 'Daily transaction encoding, books of accounts, sub-ledgers, and draft reconciliation.',
        'icon'     => '📘',
        'color'    => '#2563eb',
        'allowed'  => ['Administrator', 'Finance Manager', 'Accountant', 'Bookkeeper'],
        'register' => 'books.php',
        'quick'    => [
            ['Books of Accounts',    'books.php',                  '▤'],
            ['Draft Journals',       'journal.php?status=Draft',   '≡'],
            ['Voucher Encoding',     'vouchers.php#voucher-entry', '🧾'],
            ['Chart of Accounts',    'accounts.php',               '◎'],
            ['Sales & Purchases',    'sales.php',                  '↗'],
        ],
    ],
    'auditor' => [
        'label'    => 'Auditor',
        'subtitle' => 'Audit trails, reversed/voided entries, posting controls, and compliance verification.',
        'icon'     => '🕵️',
        'color'    => '#4338ca',
        'allowed'  => ['Administrator', 'Finance Manager', 'Auditor', 'Internal Auditor', 'External Auditor'],
        'register' => 'users.php',
        'quick'    => [
            ['Users & Audit Trail',  'users.php',     '⚙'],
            ['Trial Balance',        'trial.php',     'Σ'],
            ['General Ledger',       'ledger.php',    '▥'],
            ['Alphalist / SAWT/QAP', 'alphalist.php', '▧'],
            ['Document Center',      'documents.php', '▤'],
        ],
    ],
    'cashier' => [
        'label'    => 'Cashier',
        'subtitle' => 'Cash & check collections, petty cash, OR/CRV encoding, and daily deposit prep.',
        'icon'     => '💵',
        'color'    => '#15803d',
        'allowed'  => ['Administrator', 'Finance Manager', 'Accountant', 'Cashier'],
        'register' => 'vouchers.php',
        'quick'    => [
            ['Cash Collection (CRV)',  'vouchers.php#voucher-entry', '▤'],
            ['Check Register',         'checks.php',                 '▣'],
            ['Bank Deposit',           'banking.php',                '⇄'],
            ['Subscriber Collections', 'subscriber.php',             '⌁'],
        ],
    ],
    'project_manager' => [
        'label'    => 'Project Manager',
        'subtitle' => 'Project costing, budget vs. actual tracking, procurement requests, and milestones.',
        'icon'     => '🏗️',
        'color'    => '#7c3aed',
        'allowed'  => ['Administrator', 'Finance Manager', 'Project Manager'],
        'register' => 'projects.php',
        'quick'    => [
            ['Project Costing',      'projects.php',    '⌁'],
            ['Budget & Forecast',    'budget.php',      '▤'],
            ['Purchase Requests',    'procurement.php', '🛒'],
            ['Inventory & Warehouse','inventory.php',   '▦'],
        ],
    ],
    'ap_clerk' => [
        'label'    => 'AP Clerk',
        'subtitle' => 'Supplier bills, disbursements (CDV/CKDV), purchase orders, and withholding tax prep.',
        'icon'     => '📤',
        'color'    => '#b45309',
        'allowed'  => ['Administrator', 'Finance Manager', 'Accountant', 'AP Clerk', 'Accounts Payable Clerk'],
        'register' => 'vouchers.php',
        'quick'    => [
            ['New Disbursement (CDV)','vouchers.php#voucher-entry', '🧾'],
            ['Procurement & POs',     'procurement.php',            '🛒'],
            ['Check Register',        'checks.php',                 '▣'],
            ['Payables Register',     'receivables.php',            '₱'],
        ],
    ],
    'ar_clerk' => [
        'label'    => 'AR Clerk',
        'subtitle' => 'Customer invoicing, receivables tracking, collections, and subscriber billing.',
        'icon'     => '📥',
        'color'    => '#0284c7',
        'allowed'  => ['Administrator', 'Finance Manager', 'Accountant', 'AR Clerk', 'Accounts Receivable Clerk'],
        'register' => 'receivables.php',
        'quick'    => [
            ['Sales & Invoices',     'sales.php',                  '↗'],
            ['Receivables Ledger',   'receivables.php',            '₱'],
            ['Subscriber Revenue',   'subscriber.php',             '⌁'],
            ['Collection Voucher',   'vouchers.php#voucher-entry', '▤'],
        ],
    ],
    'treasurer' => [
        'label'    => 'Treasurer',
        'subtitle' => 'Cash & bank balances, treasury controls, loans/financing, and check custody.',
        'icon'     => '🏦',
        'color'    => '#0e7490',
        'allowed'  => ['Administrator', 'Finance Manager', 'Treasurer'],
        'register' => 'treasury.php',
        'quick'    => [
            ['Treasury Control',     'treasury.php',  '₱'],
            ['Bank & Cash Mgmt',     'banking.php',   '⇄'],
            ['Check Custody',        'checks.php',    '▣'],
            ['Loans & Financing',    'financing.php', '🏦'],
        ],
    ],
    'payroll_hr' => [
        'label'    => 'Payroll & HR',
        'subtitle' => 'Employee payroll runs, benefits, statutory contributions, and workforce records.',
        'icon'     => '🧾',
        'color'    => '#9333ea',
        'allowed'  => ['Administrator', 'Finance Manager', 'HR', 'Payroll Officer'],
        'register' => 'payroll.php',
        'quick'    => [
            ['Payroll & Benefits',   'payroll.php',   '♙'],
            ['Users & Roles',        'users.php',     '⚙'],
            ['Document Center',      'documents.php', '▤'],
        ],
    ],
    'inventory_officer' => [
        'label'    => 'Inventory & Assets',
        'subtitle' => 'Warehouse stock, purchase receipts, fixed assets/CAPEX, and branch custody.',
        'icon'     => '📦',
        'color'    => '#c2410c',
        'allowed'  => ['Administrator', 'Finance Manager', 'Inventory Officer', 'Warehouse', 'Asset Custodian'],
        'register' => 'inventory.php',
        'quick'    => [
            ['Inventory & Warehouse','inventory.php',   '▦'],
            ['Fixed Assets & CAPEX', 'assets.php',      '▣'],
            ['Procurement & POs',    'procurement.php', '🛒'],
            ['Branches & Operators', 'branches.php',    '⌖'],
        ],
    ],
    'tax_officer' => [
        'label'    => 'Tax & Compliance',
        'subtitle' => 'BIR filings, VAT/WHT summaries, sales & purchases schedules, and alphalists.',
        'icon'     => '🏛️',
        'color'    => '#be123c',
        'allowed'  => ['Administrator', 'Finance Manager', 'Accountant', 'Tax Officer', 'Compliance'],
        'register' => 'tax.php',
        'quick'    => [
            ['BIR Tax Center',       'tax.php',       '₱'],
            ['Sales & Purchases',    'sales.php',     '↗'],
            ['Alphalist / SAWT/QAP', 'alphalist.php', '▧'],
            ['Document Center',      'documents.php', '▤'],
        ],
    ],
    'procurement_officer' => [
        'label'    => 'Procurement Officer',
        'subtitle' => 'Purchase orders, supplier requests, canvassing, and pending disbursement handoffs.',
        'icon'     => '🛒',
        'color'    => '#d97706',
        'allowed'  => ['Administrator', 'Finance Manager', 'Procurement Officer', 'Purchasing Officer'],
        'register' => 'procurement.php',
        'quick'    => [
            ['Procurement & POs',     'procurement.php',            '🛒'],
            ['Inventory & Warehouse', 'inventory.php',              '▦'],
            ['New Disbursement (CDV)','vouchers.php#voucher-entry', '🧾'],
            ['Budget & Forecast',     'budget.php',                 '▤'],
        ],
    ],
    'branch_manager' => [
        'label'    => 'Branch Manager',
        'subtitle' => 'Branch-level operations, area operators, subscriber activity, and local collections.',
        'icon'     => '🏢',
        'color'    => '#0d9488',
        'allowed'  => ['Administrator', 'Finance Manager', 'Branch Manager', 'Area Operator'],
        'register' => 'branches.php',
        'quick'    => [
            ['Branches & Operators',  'branches.php',               '⌖'],
            ['Subscriber Revenue',    'subscriber.php',             '⌁'],
            ['Collection Voucher',    'vouchers.php#voucher-entry', '▤'],
            ['Budget & Forecast',     'budget.php',                 '▤'],
        ],
    ],
    'billing_clerk' => [
        'label'    => 'Billing Clerk',
        'subtitle' => 'Subscriber revenue, recurring billing schedules, sales invoices, and collection follow-ups.',
        'icon'     => '🧾',
        'color'    => '#0369a1',
        'allowed'  => ['Administrator', 'Finance Manager', 'Accountant', 'Billing Clerk', 'Subscriber Billing'],
        'register' => 'subscriber.php',
        'quick'    => [
            ['Subscriber Revenue',    'subscriber.php',             '⌁'],
            ['Sales & Invoices',      'sales.php',                  '↗'],
            ['Receivables Ledger',    'receivables.php',            '₱'],
            ['Collection Voucher',    'vouchers.php#voucher-entry', '▤'],
        ],
    ],
    'loans_officer' => [
        'label'    => 'Loans & Financing',
        'subtitle' => 'Loan schedules, financing records, amortizations, and treasury repayments.',
        'icon'     => '💳',
        'color'    => '#4f46e5',
        'allowed'  => ['Administrator', 'Finance Manager', 'Treasurer', 'Loans Officer', 'Financing Officer'],
        'register' => 'financing.php',
        'quick'    => [
            ['Loans & Financing',     'financing.php', '🏦'],
            ['Treasury Control',      'treasury.php',  '₱'],
            ['Bank & Cash Mgmt',      'banking.php',   '⇄'],
            ['Financial Statements',  'financial.php', '📊'],
        ],
    ],
    'doc_controller' => [
        'label'    => 'Document Controller',
        'subtitle' => 'Voucher attachments, supporting documents, archival tracking, and records custody.',
        'icon'     => '🗂️',
        'color'    => '#64748b',
        'allowed'  => ['Administrator', 'Finance Manager', 'Document Controller', 'Records Clerk'],
        'register' => 'documents.php',
        'quick'    => [
            ['Document Center',       'documents.php', '▤'],
            ['Voucher Register',      'vouchers.php',  '🧾'],
            ['Books of Accounts',     'books.php',     '📘'],
            ['Workflow Diagram',      'workflow.php',  '⇢'],
        ],
    ],
    'sys_admin' => [
        'label'    => 'System Admin / IT',
        'subtitle' => 'User accounts, role permissions, system configuration, and security audit logs.',
        'icon'     => '🛠️',
        'color'    => '#1e293b',
        'allowed'  => ['Administrator', 'System Administrator', 'IT Admin'],
        'register' => 'users.php',
        'quick'    => [
            ['Users & Audit Trail',   'users.php',    '⚙'],
            ['Company Settings',      'settings.php', '⬡'],
            ['Branches & Operators',  'branches.php', '⌖'],
            ['Workflow Diagram',      'workflow.php', '⇢'],
        ],
    ],
    'other' => [
        'label'    => 'Other Personnel',
        'subtitle' => 'Branch operations, document center, workflow guides, and general system access.',
        'icon'     => '👥',
        'color'    => '#475569',
        'allowed'  => ['Administrator', 'Finance Manager', 'HR', 'Auditor', 'Staff', 'Viewer'],
        'register' => 'documents.php',
        'quick'    => [
            ['Workflow Diagram',     'workflow.php',  '⇢'],
            ['Branches & Operators', 'branches.php',  '⌖'],
            ['Document Center',      'documents.php', '▤'],
            ['Company Settings',     'settings.php',  '⬡'],
        ],
    ],
];

// Map session role to default dashboard tab
$sessionRole = (string)($_SESSION['role'] ?? 'Viewer');
$defaultTabMap = [
    'Administrator'             => 'owner',
    'Business Owner'            => 'owner',
    'Executive'                 => 'owner',
    'Finance Manager'           => 'owner',
    'Accountant'                => 'accountant',
    'Bookkeeper'                => 'bookkeeper',
    'Auditor'                   => 'auditor',
    'Internal Auditor'          => 'auditor',
    'External Auditor'          => 'auditor',
    'Cashier'                   => 'cashier',
    'Project Manager'           => 'project_manager',
    'AP Clerk'                  => 'ap_clerk',
    'Accounts Payable Clerk'    => 'ap_clerk',
    'AR Clerk'                  => 'ar_clerk',
    'Accounts Receivable Clerk' => 'ar_clerk',
    'Treasurer'                 => 'treasurer',
    'HR'                        => 'payroll_hr',
    'Payroll Officer'           => 'payroll_hr',
    'Inventory Officer'         => 'inventory_officer',
    'Warehouse'                 => 'inventory_officer',
    'Asset Custodian'           => 'inventory_officer',
    'Tax Officer'               => 'tax_officer',
    'Compliance'                => 'tax_officer',
    'Procurement Officer'       => 'procurement_officer',
    'Purchasing Officer'        => 'procurement_officer',
    'Branch Manager'            => 'branch_manager',
    'Area Operator'             => 'branch_manager',
    'Billing Clerk'             => 'billing_clerk',
    'Subscriber Billing'        => 'billing_clerk',
    'Loans Officer'             => 'loans_officer',
    'Financing Officer'         => 'loans_officer',
    'Document Controller'       => 'doc_controller',
    'Records Clerk'             => 'doc_controller',
    'System Administrator'      => 'sys_admin',
    'IT Admin'                  => 'sys_admin',
];
$isAdmin = in_array($sessionRole, ['Administrator', 'Finance Manager', 'Business Owner', 'Executive', 'System Administrator', 'IT Admin'], true);
$defaultTab = $defaultTabMap[$sessionRole] ?? 'other';

$requestedTab = (string)($_GET['role'] ?? $defaultTab);
if (!isset($roleConfigs[$requestedTab])) {
    $requestedTab = $defaultTab;
}
if (!$isAdmin && !in_array($sessionRole, $roleConfigs[$requestedTab]['allowed'], true)) {
    $requestedTab = $defaultTab;
}
$active = $roleConfigs[$requestedTab];

// Shared live metrics
$mtdInflow  = (float)rdash_scalar($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted' AND voucher_type IN ('Cash Collection','Check Collection') AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
$mtdOutflow = (float)rdash_scalar($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted' AND voucher_type NOT IN ('Cash Collection','Check Collection') AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
$mtdNet     = $mtdInflow - $mtdOutflow;

$draftVouchers     = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Draft'", [], 0);
$submittedVouchers = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Submitted'", [], 0);
$approvedVouchers  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Approved'", [], 0);
$postedVouchers    = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Posted'", [], 0);
$voidedVouchers    = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status IN ('Voided','Rejected')", [], 0);
$totalPostedAmt    = (float)rdash_scalar($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted'", [], 0.0);

$draftJournals    = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Draft'", [], 0);
$postedJournals   = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Posted'", [], 0);
$reversedJournals = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Reversed'", [], 0);

// Current fiscal period status
$activePeriod = null;
$periodRows = rdash_rows($pdo, 'SELECT period_code, status FROM fiscal_periods WHERE CURDATE() BETWEEN start_date AND end_date ORDER BY id DESC LIMIT 1');
if ($periodRows) {
    $activePeriod = $periodRows[0];
}

// Role-specific KPI cards and table query
$kpis = [];
$tableTitle = 'Recent Vouchers';
$tableRows = [];

switch ($requestedTab) {
    case 'owner':
        $kpis = [
            ['MTD Collections',    $money($mtdInflow),  'Posted CRV / CCV',      'good'],
            ['MTD Disbursements',  $money($mtdOutflow), 'Posted outflows',       'neutral'],
            ['MTD Net Cash Flow',  $money($mtdNet),     $mtdNet >= 0 ? 'Net positive' : 'Net outflow', $mtdNet >= 0 ? 'good' : 'bad'],
            ['Awaiting Approval',  (string)$submittedVouchers, $approvedVouchers . ' ready to post', 'warn'],
        ];
        $tableTitle = 'Vouchers Awaiting Action & Recent Postings';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers ORDER BY FIELD(status,'Submitted','Approved','Draft','Posted','Rejected','Voided'), id DESC LIMIT 10");
        break;

    case 'accountant':
        $kpis = [
            ['Draft Journals',     (string)$draftJournals,   'Need review / posting', 'warn'],
            ['Posted Journals',    (string)$postedJournals,  'In General Ledger',     'good'],
            ['Ready to Post (VCH)',(string)$approvedVouchers,'Approved vouchers',     'info'],
            ['Active Period',      $activePeriod ? (string)$activePeriod['period_code'] : date('Y-m'), $activePeriod ? (string)$activePeriod['status'] : 'Unconfigured', ($activePeriod && strtoupper((string)$activePeriod['status']) === 'OPEN') ? 'good' : 'warn'],
        ];
        $tableTitle = 'Recent General Journal Entries';
        $tableRows = rdash_rows($pdo, "SELECT id, journal_no AS voucher_no, journal_date AS transaction_date, COALESCE(source_type,'Manual') AS voucher_type, description AS payee, (SELECT COALESCE(SUM(debit),0) FROM journal_lines WHERE journal_id=journal_entries.id) AS gross_amount, status FROM journal_entries ORDER BY FIELD(status,'Draft','Posted','Reversed'), id DESC LIMIT 10");
        break;

    case 'bookkeeper':
        $coaCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM chart_of_accounts WHERE is_active=1", [], 0);
        $kpis = [
            ['Draft Vouchers',     (string)$draftVouchers, 'Need encoding / submit', 'warn'],
            ['Draft Journals',     (string)$draftJournals, 'Awaiting accountant',    'info'],
            ['Active Accounts',    (string)$coaCount,      'Chart of Accounts',      'good'],
            ['Posted Entries',     (string)($postedVouchers + $postedJournals), 'Vouchers + journals', 'neutral'],
        ];
        $tableTitle = 'Draft Vouchers & Journals for Encoding';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers WHERE status IN ('Draft','Rejected','Submitted') ORDER BY id DESC LIMIT 10");
        break;

    case 'auditor':
        $auditLogs = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM audit_logs", [], 0);
        $kpis = [
            ['Audit Log Events',   (string)$auditLogs,        'Recorded actions',       'info'],
            ['Reversed Journals',  (string)$reversedJournals, 'Reversal trail',         'warn'],
            ['Voided / Rejected',  (string)$voidedVouchers,   'Exception vouchers',     'bad'],
            ['Posted Journals',    (string)$postedJournals,   'GL population',          'good'],
        ];
        $tableTitle = 'Exception & Reversal Review (Vouchers)';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers WHERE status IN ('Voided','Rejected','Submitted','Posted') ORDER BY FIELD(status,'Voided','Rejected','Submitted','Posted'), id DESC LIMIT 10");
        break;

    case 'cashier':
        $todayIn  = (float)rdash_scalar($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE voucher_type IN ('Cash Collection','Check Collection') AND transaction_date = CURDATE()", [], 0.0);
        $crvCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE voucher_type IN ('Cash Collection','Check Collection') AND status IN ('Draft','Submitted')", [], 0);
        $kpis = [
            ['Today Collections',  $money($todayIn),        'Cash & check today',    'good'],
            ['MTD Collections',    $money($mtdInflow),      'Posted this month',     'good'],
            ['Open Collections',   (string)$crvCount,       'Draft / Submitted',     'warn'],
            ['Posted Vouchers',    (string)$postedVouchers, 'All posted records',    'neutral'],
        ];
        $tableTitle = 'Recent Cash & Check Collections';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers WHERE voucher_type IN ('Cash Collection','Check Collection','Petty Cash') ORDER BY id DESC LIMIT 10");
        break;

    case 'project_manager':
        $projCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='projects'", [], 0);
        $poCount   = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='procurement'", [], 0);
        $budCount  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='budget'", [], 0);
        $kpis = [
            ['Active Projects',    (string)$projCount, 'Tracked project records', 'info'],
            ['Procurement Items',  (string)$poCount,   'PO / request records',    'warn'],
            ['Budget Records',     (string)$budCount,  'Budget & forecast items', 'neutral'],
            ['MTD Disbursements',  $money($mtdOutflow),'Posted cash outflows',    'neutral'],
        ];
        $tableTitle = 'Recent Project & Procurement Records';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('REC-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module IN ('projects','procurement','budget','inventory') ORDER BY id DESC LIMIT 10");
        break;

    case 'ap_clerk':
        $apDraft = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE voucher_type IN ('Cash Disbursement','Check Disbursement','Petty Cash','Revolving Fund') AND status IN ('Draft','Submitted')", [], 0);
        $apWht   = (float)rdash_scalar($pdo, "SELECT COALESCE(SUM(withholding_tax),0) FROM vouchers WHERE status='Posted' AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
        $kpis = [
            ['MTD Disbursements',  $money($mtdOutflow), 'Posted CDV / CKDV',     'neutral'],
            ['Pending Payables',   (string)$apDraft,    'Draft / Submitted',     'warn'],
            ['MTD Withholding Tax',$money($apWht),      'From posted vouchers',  'info'],
            ['Approved to Post',   (string)$approvedVouchers, 'Awaiting GL posting', 'good'],
        ];
        $tableTitle = 'Recent Disbursement Vouchers (AP)';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers WHERE voucher_type IN ('Cash Disbursement','Check Disbursement','Petty Cash','Revolving Fund') ORDER BY FIELD(status,'Draft','Submitted','Approved','Posted','Rejected','Voided'), id DESC LIMIT 10");
        break;

    case 'ar_clerk':
        $arRecCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module IN ('receivables','sales','subscriber')", [], 0);
        $arDraft    = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE voucher_type IN ('Cash Collection','Check Collection') AND status='Draft'", [], 0);
        $kpis = [
            ['MTD Collections',    $money($mtdInflow),  'Posted CRV / CCV',      'good'],
            ['Draft Collections',  (string)$arDraft,    'Ready to submit',       'warn'],
            ['AR / Sales Records', (string)$arRecCount, 'In module records',     'info'],
            ['Total Posted',       $money($totalPostedAmt), 'Gross posted volume','neutral'],
        ];
        $tableTitle = 'Recent Collection Vouchers (AR)';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers WHERE voucher_type IN ('Cash Collection','Check Collection') ORDER BY id DESC LIMIT 10");
        break;

    case 'treasurer':
        $chkCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='checks'", [], 0);
        $bnkCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module IN ('banking','treasury')", [], 0);
        $kpis = [
            ['MTD Net Cash Flow',  $money($mtdNet),     $mtdNet >= 0 ? 'Positive position' : 'Net outflow', $mtdNet >= 0 ? 'good' : 'bad'],
            ['MTD Collections',    $money($mtdInflow),  'Cash & check inflows',  'good'],
            ['Bank / Treasury Logs',(string)$bnkCount,  'Tracked entries',       'info'],
            ['Check Custody Logs', (string)$chkCount,   'Register records',      'warn'],
        ];
        $tableTitle = 'Recent Cash, Check & Treasury Activity';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers WHERE voucher_type IN ('Cash Collection','Check Collection','Cash Disbursement','Check Disbursement') ORDER BY id DESC LIMIT 10");
        break;

    case 'payroll_hr':
        $payCount  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='payroll'", [], 0);
        $userCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM users WHERE is_active=1", [], 0);
        $kpis = [
            ['Payroll Records',    (string)$payCount,  'Tracked runs',          'info'],
            ['Active Users',       (string)$userCount, 'Enabled accounts',      'good'],
            ['Pending Vouchers',   (string)($draftVouchers + $submittedVouchers), 'Draft / Submitted', 'warn'],
            ['Posted Journals',    (string)$postedJournals, 'General Ledger',    'neutral'],
        ];
        $tableTitle = 'Recent Payroll & HR Records';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('PAY-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module='payroll' ORDER BY id DESC LIMIT 10");
        break;

    case 'inventory_officer':
        $invCount   = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='inventory'", [], 0);
        $assetCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='assets'", [], 0);
        $poCount    = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='procurement'", [], 0);
        $kpis = [
            ['Inventory Items',    (string)$invCount,   'Warehouse records',     'info'],
            ['Fixed Assets',       (string)$assetCount, 'CAPEX / assets',        'good'],
            ['Procurement Logs',   (string)$poCount,    'PO / receipts',         'warn'],
            ['MTD Disbursements',  $money($mtdOutflow), 'Posted outflows',       'neutral'],
        ];
        $tableTitle = 'Recent Inventory, Asset & Procurement Records';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('INV-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module IN ('inventory','assets','procurement') ORDER BY id DESC LIMIT 10");
        break;

    case 'tax_officer':
        $mtdVat = (float)rdash_scalar($pdo, "SELECT COALESCE(SUM(vat_amount),0) FROM vouchers WHERE status='Posted' AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
        $mtdWht = (float)rdash_scalar($pdo, "SELECT COALESCE(SUM(withholding_tax),0) FROM vouchers WHERE status='Posted' AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
        $kpis = [
            ['MTD VAT',            $money($mtdVat),     'Posted vouchers',       'info'],
            ['MTD Withholding Tax',$money($mtdWht),     'Posted vouchers',       'warn'],
            ['Posted Vouchers',    (string)$postedVouchers, 'Tax base count',    'good'],
            ['Active Period',      $activePeriod ? (string)$activePeriod['period_code'] : date('Y-m'), $activePeriod ? (string)$activePeriod['status'] : 'Unconfigured', 'neutral'],
        ];
        $tableTitle = 'Recent Tax-Relevant Vouchers';
        $tableRows = rdash_rows($pdo, "SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status FROM vouchers WHERE vat_amount > 0 OR withholding_tax > 0 ORDER BY id DESC LIMIT 10");
        break;

    case 'procurement_officer':
        $poCount   = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='procurement'", [], 0);
        $invCount  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='inventory'", [], 0);
        $apPending = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE voucher_type IN ('Cash Disbursement','Check Disbursement') AND status IN ('Draft','Submitted')", [], 0);
        $kpis = [
            ['PO / Requests',      (string)$poCount,    'Procurement logs',      'info'],
            ['Inventory Items',    (string)$invCount,   'Warehouse stock',       'good'],
            ['Pending AP Vouchers',(string)$apPending,  'Draft / Submitted',     'warn'],
            ['MTD Disbursements',  $money($mtdOutflow), 'Posted outflows',       'neutral'],
        ];
        $tableTitle = 'Recent Procurement & Purchase Orders';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('PO-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module IN ('procurement','inventory') ORDER BY id DESC LIMIT 10");
        break;

    case 'branch_manager':
        $brCount  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='branches'", [], 0);
        $subCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='subscriber'", [], 0);
        $kpis = [
            ['Branch Records',     (string)$brCount,    'Area operators',        'info'],
            ['Subscriber Logs',    (string)$subCount,   'Billing / accounts',    'good'],
            ['MTD Collections',    $money($mtdInflow),  'Posted CRV / CCV',      'good'],
            ['Pending Vouchers',   (string)($draftVouchers + $submittedVouchers), 'Draft / Submitted', 'warn'],
        ];
        $tableTitle = 'Recent Branch & Subscriber Activity';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('BR-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module IN ('branches','subscriber','budget') ORDER BY id DESC LIMIT 10");
        break;

    case 'billing_clerk':
        $subCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='subscriber'", [], 0);
        $slsCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='sales'", [], 0);
        $arDraft  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE voucher_type IN ('Cash Collection','Check Collection') AND status='Draft'", [], 0);
        $kpis = [
            ['Subscriber Records', (string)$subCount,   'Recurring billing',     'info'],
            ['Sales / Invoices',   (string)$slsCount,   'Tracked invoices',      'good'],
            ['Draft Collections',  (string)$arDraft,    'Ready to submit',       'warn'],
            ['MTD Collections',    $money($mtdInflow),  'Posted CRV / CCV',      'good'],
        ];
        $tableTitle = 'Recent Subscriber & Sales Billing Records';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('BIL-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module IN ('subscriber','sales','receivables') ORDER BY id DESC LIMIT 10");
        break;

    case 'loans_officer':
        $finCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='financing'", [], 0);
        $trsCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module IN ('treasury','banking')", [], 0);
        $kpis = [
            ['Financing Records',  (string)$finCount,   'Loans & schedules',     'info'],
            ['Treasury Logs',      (string)$trsCount,   'Bank / cash records',   'neutral'],
            ['MTD Net Cash Flow',  $money($mtdNet),     $mtdNet >= 0 ? 'Net positive' : 'Net outflow', $mtdNet >= 0 ? 'good' : 'bad'],
            ['Active Period',      $activePeriod ? (string)$activePeriod['period_code'] : date('Y-m'), $activePeriod ? (string)$activePeriod['status'] : 'Unconfigured', 'neutral'],
        ];
        $tableTitle = 'Recent Loans & Financing Records';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('LN-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module IN ('financing','treasury','banking') ORDER BY id DESC LIMIT 10");
        break;

    case 'doc_controller':
        $docCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='documents'", [], 0);
        $kpis = [
            ['Documents Archived', (string)$docCount,       'Document Center',   'info'],
            ['Posted Vouchers',    (string)$postedVouchers, 'Filing complete',   'good'],
            ['Pending Vouchers',   (string)($draftVouchers + $submittedVouchers), 'Awaiting docs', 'warn'],
            ['Voided / Rejected',  (string)$voidedVouchers, 'Archive review',    'bad'],
        ];
        $tableTitle = 'Recent Document Center Records';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('DOC-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records WHERE module='documents' ORDER BY id DESC LIMIT 10");
        break;

    case 'sys_admin':
        $userCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM users WHERE is_active=1", [], 0);
        $allUsers  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM users", [], 0);
        $auditLogs = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM audit_logs", [], 0);
        $kpis = [
            ['Active Users',       (string)$userCount,  $allUsers . ' total accounts', 'good'],
            ['Audit Log Events',   (string)$auditLogs,  'Tracked actions',       'info'],
            ['Active Period',      $activePeriod ? (string)$activePeriod['period_code'] : date('Y-m'), $activePeriod ? (string)$activePeriod['status'] : 'Unconfigured', 'neutral'],
            ['Posted Journals',    (string)$postedJournals, 'System GL entries', 'neutral'],
        ];
        $tableTitle = 'System Users & Recent Status';
        $tableRows = rdash_rows($pdo, "SELECT id, CONCAT('USR-',id) AS voucher_no, COALESCE(DATE(last_login), 'Never') AS transaction_date, role AS voucher_type, CONCAT(name, ' (', email, ')') AS payee, 0 AS gross_amount, IF(is_active=1,'Posted','Voided') AS status FROM users ORDER BY id DESC LIMIT 10");
        break;

    default: // other
        $userCount = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM users WHERE is_active=1", [], 0);
        $docCount  = (int)rdash_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='documents'", [], 0);
        $kpis = [
            ['Active Users',       (string)$userCount,  'Enabled accounts',      'info'],
            ['Documents Logged',   (string)$docCount,   'Document Center',       'neutral'],
            ['Pending Vouchers',   (string)($draftVouchers + $submittedVouchers), 'Draft / Submitted', 'warn'],
            ['Posted Journals',    (string)$postedJournals, 'General Ledger',    'good'],
        ];
        $tableTitle = 'Recent System Records';
        $tableRows = rdash_rows($pdo, "SELECT id, COALESCE(reference_no, CONCAT('REC-',id)) AS voucher_no, COALESCE(record_date, CURDATE()) AS transaction_date, module AS voucher_type, title AS payee, amount AS gross_amount, status FROM module_records ORDER BY id DESC LIMIT 10");
        break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($active['label']); ?> Dashboard | NEXTWAVE FMS</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        :root {
            --accent: <?php echo e($active['color']); ?>;
            --card-bg: var(--panel, #ffffff);
            --card-border: var(--border, #e2e8f0);
        }
        .role-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }
        .role-tab {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 999px;
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            color: inherit;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
            transition: all .15s ease;
        }
        .role-tab:hover { border-color: var(--accent); transform: translateY(-1px); }
        .role-tab.active {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
            box-shadow: 0 4px 12px rgba(15, 23, 42, .12);
        }
        .role-hero {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 20px;
            border-radius: 14px;
            border: 1px solid var(--card-border);
            border-left: 5px solid var(--accent);
            background: var(--card-bg);
            margin-bottom: 18px;
        }
        .role-hero h1 { margin: 0; font-size: 22px; }
        .role-hero p { margin: 4px 0 0; color: var(--muted, #64748b); font-size: 14px; }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(170px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .kpi-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 16px;
        }
        .kpi-card small { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted, #64748b); }
        .kpi-card strong { display: block; font-size: 22px; margin-top: 6px; }
        .kpi-note { font-size: 12px; margin-top: 4px; color: var(--muted, #64748b); }
        .kpi-note.good { color: #15803d; }
        .kpi-note.warn { color: #b45309; }
        .kpi-note.bad  { color: #b91c1c; }
        .kpi-note.info { color: #0369a1; }

        .panel-box {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px;
        }
        .panel-box h2 { margin: 0 0 12px; font-size: 16px; }
        .quick-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 10px;
        }
        .quick-tile {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px;
            border: 1px solid var(--card-border);
            border-radius: 10px;
            text-decoration: none;
            color: inherit;
            font-size: 13px;
            font-weight: 500;
            transition: border-color .15s, transform .15s;
        }
        .quick-tile:hover { border-color: var(--accent); transform: translateY(-2px); }
        .quick-tile .ico {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            background: rgba(15, 23, 42, .06);
            font-size: 15px;
            flex-shrink: 0;
        }
        .status-pill { font-size: 11px; padding: 3px 8px; border-radius: 999px; background: #f1f5f9; }
        .status-Posted { background: #dcfce7; color: #166534; }
        .status-Draft { background: #e2e8f0; color: #475569; }
        .status-Submitted { background: #dbeafe; color: #1e40af; }
        .status-Approved { background: #ccfbf1; color: #115e59; }
        .status-Reversed, .status-Rejected, .status-Voided { background: #fee2e2; color: #991b1b; }
        .right { text-align: right; }
        @media (max-width: 960px) { .kpi-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 560px) { .kpi-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body data-module-base="../modules/">
<div class="app">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <strong><?php echo e($active['label']); ?> Dashboard</strong>
                <span class="breadcrumb">Role Workspaces / <?php echo e($active['label']); ?></span>
            </div>
            <div class="user-area">
                <button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button>
                <span><?php echo e($_SESSION['user_name'] ?? 'User'); ?> · <?php echo e($sessionRole); ?></span>
                <a href="../logout.php">Sign out</a>
            </div>
        </header>

        <div class="content">
            <?php if ($isAdmin): ?>
                <nav class="role-tabs" aria-label="Role dashboards">
                    <?php foreach ($roleConfigs as $slug => $cfg): ?>
                        <a class="role-tab <?php echo $slug === $requestedTab ? 'active' : ''; ?>" href="?role=<?php echo rawurlencode($slug); ?>">
                            <span><?php echo e($cfg['icon']); ?></span>
                            <span><?php echo e($cfg['label']); ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <section class="role-hero">
                <div>
                    <h1><?php echo e($active['icon'] . ' ' . $active['label']); ?> Workspace</h1>
                    <p><?php echo e($active['subtitle']); ?></p>
                </div>
                <a class="btn" href="dashboard_entry.php">Open Data Entry Hub</a>
            </section>

            <section class="kpi-grid">
                <?php foreach ($kpis as [$label, $value, $note, $tone]): ?>
                    <div class="kpi-card">
                        <small><?php echo e($label); ?></small>
                        <strong><?php echo e($value); ?></strong>
                        <div class="kpi-note <?php echo e($tone); ?>"><?php echo e($note); ?></div>
                    </div>
                <?php endforeach; ?>
            </section>

            <section class="panel-box">
                <h2>Quick Actions for <?php echo e($active['label']); ?></h2>
                <div class="quick-grid">
                    <?php foreach ($active['quick'] as [$title, $href, $icon]): ?>
                        <a class="quick-tile" href="<?php echo e($href); ?>">
                            <span class="ico"><?php echo e($icon); ?></span>
                            <span><?php echo e($title); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel-box">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;gap:10px;flex-wrap:wrap;">
                    <h2 style="margin:0"><?php echo e($tableTitle); ?></h2>
                    <a class="btn secondary" href="<?php echo e($active['register']); ?>">View Full Register</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Ref / No.</th>
                                <th>Date</th>
                                <th>Type / Module</th>
                                <th>Payee / Description</th>
                                <th class="right">Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$tableRows): ?>
                                <tr><td colspan="6" style="color:var(--muted)">No records found for this workspace yet.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($tableRows as $r): ?>
                                <tr>
                                    <td><strong><?php echo e((string)($r['voucher_no'] ?? '—')); ?></strong></td>
                                    <td><?php echo e((string)($r['transaction_date'] ?? '—')); ?></td>
                                    <td><?php echo e((string)($r['voucher_type'] ?? '—')); ?></td>
                                    <td><?php echo e((string)($r['payee'] ?? '—')); ?></td>
                                    <td class="right"><?php echo $money($r['gross_amount'] ?? 0); ?></td>
                                    <td><span class="status-pill status-<?php echo e((string)($r['status'] ?? 'Open')); ?>"><?php echo e((string)($r['status'] ?? 'Open')); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </main>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>

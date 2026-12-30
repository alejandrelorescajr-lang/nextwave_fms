<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$money = static fn($v): string => '₱' . number_format((float)$v, 2);

// Safe query helpers so missing optional tables/columns never break the page
function exp_scalar(PDO $pdo, string $sql, array $params = [], $default = 0) {
    try {
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $val = $q->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function exp_rows(PDO $pdo, string $sql, array $params = []): array {
    try {
        $q = $pdo->prepare($sql);
        $q->execute($params);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

$sessionRole = (string)($_SESSION['role'] ?? 'Viewer');
$sessionUser = (string)($_SESSION['user_name'] ?? 'User');

// Catalog of all exportable lists, registers, AND reports in the NEXTWAVE FMS
$datasets = [
    // --- FINANCIAL & MANAGEMENT REPORTS ---
    'trial_balance' => [
        'label'     => 'Trial Balance Report',
        'group'     => 'Financial & Management Reports',
        'icon'      => 'Σ',
        'headers'   => ['Account Code', 'Account Name', 'Type', 'Total Debit', 'Total Credit', 'Balance'],
        'query'     => "SELECT a.account_code, a.account_name, a.account_type,
                            COALESCE(SUM(CASE WHEN j.status='Posted' THEN l.debit ELSE 0 END), 0) AS total_debit,
                            COALESCE(SUM(CASE WHEN j.status='Posted' THEN l.credit ELSE 0 END), 0) AS total_credit,
                            COALESCE(SUM(CASE WHEN j.status='Posted' THEN (l.debit - l.credit) ELSE 0 END), 0) AS balance
                        FROM chart_of_accounts a
                        LEFT JOIN journal_lines l ON l.account_id = a.id
                        LEFT JOIN journal_entries j ON j.id = l.journal_id
                        GROUP BY a.id, a.account_code, a.account_name, a.account_type",
        'dateCol'   => null,
        'statCol'   => null,
        'order'     => 'a.account_code ASC',
        'moneyCols' => [3, 4, 5],
    ],
    'income_statement' => [
        'label'     => 'Income Statement / Profit & Loss',
        'group'     => 'Financial & Management Reports',
        'icon'      => '📊',
        'headers'   => ['Account Code', 'Account Name', 'Type', 'Debit', 'Credit', 'Net Amount'],
        'query'     => "SELECT a.account_code, a.account_name, a.account_type,
                            COALESCE(SUM(l.debit), 0) AS total_debit,
                            COALESCE(SUM(l.credit), 0) AS total_credit,
                            COALESCE(SUM(CASE WHEN a.account_type IN ('Revenue','Income') THEN (l.credit - l.debit) ELSE (l.debit - l.credit) END), 0) AS net_amount
                        FROM chart_of_accounts a
                        LEFT JOIN journal_lines l ON l.account_id = a.id
                        LEFT JOIN journal_entries j ON j.id = l.journal_id AND j.status='Posted'
                        WHERE a.account_type IN ('Revenue','Income','Expense','Cost of Sales')
                        GROUP BY a.id, a.account_code, a.account_name, a.account_type",
        'dateCol'   => null,
        'statCol'   => null,
        'order'     => 'a.account_type ASC, a.account_code ASC',
        'moneyCols' => [3, 4, 5],
    ],
    'balance_sheet' => [
        'label'     => 'Balance Sheet / Financial Position',
        'group'     => 'Financial & Management Reports',
        'icon'      => '🏛️',
        'headers'   => ['Account Code', 'Account Name', 'Type', 'Debit', 'Credit', 'Net Balance'],
        'query'     => "SELECT a.account_code, a.account_name, a.account_type,
                            COALESCE(SUM(l.debit), 0) AS total_debit,
                            COALESCE(SUM(l.credit), 0) AS total_credit,
                            COALESCE(SUM(CASE WHEN a.account_type='Asset' THEN (l.debit - l.credit) ELSE (l.credit - l.debit) END), 0) AS net_balance
                        FROM chart_of_accounts a
                        LEFT JOIN journal_lines l ON l.account_id = a.id
                        LEFT JOIN journal_entries j ON j.id = l.journal_id AND j.status='Posted'
                        WHERE a.account_type IN ('Asset','Liability','Equity')
                        GROUP BY a.id, a.account_code, a.account_name, a.account_type",
        'dateCol'   => null,
        'statCol'   => null,
        'order'     => 'a.account_type ASC, a.account_code ASC',
        'moneyCols' => [3, 4, 5],
    ],
    'cash_flow' => [
        'label'     => 'Cash Flow Summary (by Voucher Type)',
        'group'     => 'Financial & Management Reports',
        'icon'      => '💧',
        'headers'   => ['Voucher Type', 'Count', 'Total Gross', 'Total VAT', 'Total WHT', 'Net Amount'],
        'query'     => "SELECT voucher_type, COUNT(*) AS cnt,
                            COALESCE(SUM(gross_amount), 0) AS gross_total,
                            COALESCE(SUM(vat_amount), 0) AS vat_total,
                            COALESCE(SUM(withholding_tax), 0) AS wht_total,
                            COALESCE(SUM(gross_amount - withholding_tax), 0) AS net_total
                        FROM vouchers
                        WHERE status='Posted'
                        GROUP BY voucher_type",
        'dateCol'   => 'transaction_date',
        'statCol'   => null,
        'order'     => 'voucher_type ASC',
        'moneyCols' => [2, 3, 4, 5],
    ],
    'general_ledger' => [
        'label'     => 'General Ledger Report',
        'group'     => 'Financial & Management Reports',
        'icon'      => '▥',
        'headers'   => ['Date', 'Journal No.', 'Account Code', 'Account Name', 'Description', 'Debit', 'Credit'],
        'query'     => "SELECT j.journal_date, j.journal_no, a.account_code, a.account_name, j.description, l.debit, l.credit
                        FROM journal_lines l
                        INNER JOIN journal_entries j ON j.id = l.journal_id
                        INNER JOIN chart_of_accounts a ON a.id = l.account_id
                        WHERE j.status='Posted'",
        'dateCol'   => 'j.journal_date',
        'statCol'   => null,
        'order'     => 'j.journal_date DESC, j.id DESC, l.id ASC',
        'moneyCols' => [5, 6],
    ],
    'bir_tax_summary' => [
        'label'     => 'BIR Tax Summary (VAT / EWT / WHT)',
        'group'     => 'Financial & Management Reports',
        'icon'      => '🇵🇭',
        'headers'   => ['Date', 'Voucher No.', 'Type', 'Payee', 'Gross Amount', 'VAT Amount', 'Withholding Tax', 'Status'],
        'query'     => "SELECT transaction_date, voucher_no, voucher_type, payee, gross_amount, vat_amount, withholding_tax, status
                        FROM vouchers
                        WHERE (vat_amount > 0 OR withholding_tax > 0)",
        'dateCol'   => 'transaction_date',
        'statCol'   => 'status',
        'order'     => 'transaction_date DESC, id DESC',
        'moneyCols' => [4, 5, 6],
    ],
    'alphalist' => [
        'label'     => 'Alphalist / SAWT / QAP Schedule',
        'group'     => 'Financial & Management Reports',
        'icon'      => '▧',
        'headers'   => ['Date', 'Voucher No.', 'Payee', 'Voucher Type', 'Gross Income', 'Tax Withheld', 'Status'],
        'query'     => "SELECT transaction_date, voucher_no, payee, voucher_type, gross_amount, withholding_tax, status
                        FROM vouchers
                        WHERE withholding_tax > 0",
        'dateCol'   => 'transaction_date',
        'statCol'   => 'status',
        'order'     => 'payee ASC, transaction_date DESC',
        'moneyCols' => [4, 5],
    ],
    'ar_aging' => [
        'label'     => 'AR / AP Aging Report',
        'group'     => 'Financial & Management Reports',
        'icon'      => '⏳',
        'headers'   => ['Ref No.', 'Date', 'Module', 'Counterparty / Title', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('AG-',id)) AS ref_no, record_date, module, title, amount, status
                        FROM module_records
                        WHERE module IN ('receivables','sales','subscriber','procurement')",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date ASC, id DESC',
        'moneyCols' => [4],
    ],
    'budget_vs_actual' => [
        'label'     => 'Budget & Variance Report',
        'group'     => 'Financial & Management Reports',
        'icon'      => '📈',
        'headers'   => ['Ref No.', 'Date', 'Module', 'Budget / Project Item', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('BVA-',id)) AS ref_no, record_date, module, title, amount, status
                        FROM module_records
                        WHERE module IN ('budget','projects')",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [4],
    ],

    // --- CORE ACCOUNTING LISTS ---
    'vouchers' => [
        'label'     => 'All Vouchers (CRV / CDV / CKDV / Petty Cash)',
        'group'     => 'Core Accounting',
        'icon'      => '🧾',
        'headers'   => ['Voucher No.', 'Date', 'Type', 'Payee', 'Gross Amount', 'VAT', 'Withholding Tax', 'Status'],
        'query'     => "SELECT voucher_no, transaction_date, voucher_type, payee, gross_amount, vat_amount, withholding_tax, status FROM vouchers",
        'dateCol'   => 'transaction_date',
        'statCol'   => 'status',
        'order'     => 'transaction_date DESC, id DESC',
        'moneyCols' => [4, 5, 6],
    ],
    'journals' => [
        'label'     => 'General Journal Entries',
        'group'     => 'Core Accounting',
        'icon'      => '📒',
        'headers'   => ['Journal No.', 'Date', 'Source', 'Description', 'Status'],
        'query'     => "SELECT journal_no, journal_date, COALESCE(source_type,'Manual') AS source_type, description, status FROM journal_entries",
        'dateCol'   => 'journal_date',
        'statCol'   => 'status',
        'order'     => 'journal_date DESC, id DESC',
        'moneyCols' => [],
    ],
    'coa' => [
        'label'     => 'Chart of Accounts',
        'group'     => 'Core Accounting',
        'icon'      => '◎',
        'headers'   => ['Account Code', 'Account Name', 'Type', 'Normal Balance', 'Active'],
        'query'     => "SELECT account_code, account_name, account_type, COALESCE(normal_balance,'') AS normal_balance, IF(is_active=1,'Active','Inactive') AS is_active FROM chart_of_accounts",
        'dateCol'   => null,
        'statCol'   => null,
        'order'     => 'account_code ASC',
        'moneyCols' => [],
    ],
    'fiscal_periods' => [
        'label'     => 'Fiscal Periods',
        'group'     => 'Core Accounting',
        'icon'      => '📅',
        'headers'   => ['Period Code', 'Start Date', 'End Date', 'Status'],
        'query'     => "SELECT period_code, start_date, end_date, status FROM fiscal_periods",
        'dateCol'   => 'start_date',
        'statCol'   => 'status',
        'order'     => 'start_date DESC',
        'moneyCols' => [],
    ],

    // --- OPERATIONS & ERP ---
    'procurement' => [
        'label'     => 'Procurement & Purchase Orders',
        'group'     => 'Operations & ERP',
        'icon'      => '🛒',
        'headers'   => ['Reference No.', 'Date', 'Title / Description', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('PO-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='procurement'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'inventory' => [
        'label'     => 'Inventory & Warehouse Items',
        'group'     => 'Operations & ERP',
        'icon'      => '📦',
        'headers'   => ['Reference No.', 'Date', 'Item / Description', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('INV-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='inventory'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'assets' => [
        'label'     => 'Fixed Assets & CAPEX',
        'group'     => 'Operations & ERP',
        'icon'      => '▣',
        'headers'   => ['Reference No.', 'Date', 'Asset / Description', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('AST-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='assets'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'projects' => [
        'label'     => 'Projects & Costing',
        'group'     => 'Operations & ERP',
        'icon'      => '🏗️',
        'headers'   => ['Reference No.', 'Date', 'Project Title', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('PRJ-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='projects'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],

    // --- REVENUE & BILLING ---
    'sales' => [
        'label'     => 'Sales & Invoices',
        'group'     => 'Revenue & Billing',
        'icon'      => '↗',
        'headers'   => ['Reference No.', 'Date', 'Description', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('SLS-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='sales'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'receivables' => [
        'label'     => 'Receivables & Payables Ledger',
        'group'     => 'Revenue & Billing',
        'icon'      => '₱',
        'headers'   => ['Reference No.', 'Date', 'Description', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('AR-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='receivables'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'subscriber' => [
        'label'     => 'Subscriber Billing & Revenue',
        'group'     => 'Revenue & Billing',
        'icon'      => '⌁',
        'headers'   => ['Reference No.', 'Date', 'Subscriber / Plan', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('SUB-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='subscriber'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],

    // --- TREASURY & FINANCE ---
    'treasury' => [
        'label'     => 'Treasury, Banking & Checks',
        'group'     => 'Treasury & Finance',
        'icon'      => '🏦',
        'headers'   => ['Reference No.', 'Date', 'Module', 'Description', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('TRS-',id)) AS ref_no, record_date, module, title, amount, status FROM module_records WHERE module IN ('treasury','banking','checks','financing')",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [4],
    ],
    'budget' => [
        'label'     => 'Budget & Forecast',
        'group'     => 'Treasury & Finance',
        'icon'      => '▤',
        'headers'   => ['Reference No.', 'Date', 'Budget Item', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('BUD-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='budget'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],

    // --- HR, AUDIT & ADMIN ---
    'payroll' => [
        'label'     => 'Payroll & Benefits',
        'group'     => 'HR, Audit & Admin',
        'icon'      => '♙',
        'headers'   => ['Reference No.', 'Date', 'Payroll Run / Title', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('PAY-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='payroll'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'branches' => [
        'label'     => 'Branches & Area Operators',
        'group'     => 'HR, Audit & Admin',
        'icon'      => '⌖',
        'headers'   => ['Reference No.', 'Date', 'Branch / Operator', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('BR-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='branches'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'documents' => [
        'label'     => 'Document Center Archive',
        'group'     => 'HR, Audit & Admin',
        'icon'      => '🗂️',
        'headers'   => ['Reference No.', 'Date', 'Document Title', 'Amount', 'Status'],
        'query'     => "SELECT COALESCE(reference_no, CONCAT('DOC-',id)) AS ref_no, record_date, title, amount, status FROM module_records WHERE module='documents'",
        'dateCol'   => 'record_date',
        'statCol'   => 'status',
        'order'     => 'record_date DESC, id DESC',
        'moneyCols' => [3],
    ],
    'users' => [
        'label'     => 'System Users Directory',
        'group'     => 'HR, Audit & Admin',
        'icon'      => '👥',
        'headers'   => ['ID', 'Name', 'Email', 'Role', 'Status', 'Last Login'],
        'query'     => "SELECT id, name, email, role, IF(is_active=1,'Active','Inactive') AS status, COALESCE(DATE(last_login),'Never') AS last_login FROM users",
        'dateCol'   => null,
        'statCol'   => null,
        'order'     => 'id ASC',
        'moneyCols' => [],
    ],
    'audit_logs' => [
        'label'     => 'Audit Trail Logs',
        'group'     => 'HR, Audit & Admin',
        'icon'      => '🕵️',
        'headers'   => ['ID', 'Date/Time', 'User', 'Action', 'Entity', 'Details'],
        'query'     => "SELECT id, created_at, COALESCE(user_name, CONCAT('User#',COALESCE(user_id,0))) AS actor, action, COALESCE(entity_type,'') AS entity_type, COALESCE(details,'') AS details FROM audit_logs",
        'dateCol'   => 'created_at',
        'statCol'   => null,
        'order'     => 'id DESC',
        'moneyCols' => [],
    ],
];

// Read selected dataset and filters
$selectedKey = (string)($_GET['list'] ?? 'vouchers');
if (!isset($datasets[$selectedKey])) {
    $selectedKey = 'vouchers';
}
$ds = $datasets[$selectedKey];

$dateFrom = trim((string)($_GET['from'] ?? ''));
$dateTo   = trim((string)($_GET['to'] ?? ''));
$statusF  = trim((string)($_GET['status'] ?? ''));
$export   = strtolower(trim((string)($_GET['export'] ?? '')));

// Build filtered SQL safely (inject WHERE before GROUP BY when present)
$sql = $ds['query'];
$clauses = [];
$params  = [];

if ($ds['dateCol'] !== null && $dateFrom !== '') {
    $clauses[] = $ds['dateCol'] . ' >= ?';
    $params[]  = $dateFrom;
}
if ($ds['dateCol'] !== null && $dateTo !== '') {
    $clauses[] = $ds['dateCol'] . ' <= ?';
    $params[]  = $dateTo . (str_contains($ds['dateCol'], 'created_at') ? ' 23:59:59' : '');
}
if ($ds['statCol'] !== null && $statusF !== '') {
    $clauses[] = $ds['statCol'] . ' = ?';
    $params[]  = $statusF;
}

if ($clauses) {
    $condSql = implode(' AND ', $clauses);
    if (preg_match('/\bGROUP\s+BY\b/i', $sql, $m, PREG_OFFSET_CAPTURE)) {
        $pos = $m[0][1];
        $before = substr($sql, 0, $pos);
        $after  = substr($sql, $pos);
        $hasWhere = stripos($before, ' WHERE ') !== false;
        $sql = rtrim($before) . ($hasWhere ? ' AND ' : ' WHERE ') . $condSql . ' ' . $after;
    } else {
        $hasWhere = stripos($sql, ' WHERE ') !== false;
        $sql .= ($hasWhere ? ' AND ' : ' WHERE ') . $condSql;
    }
}
$sql .= ' ORDER BY ' . $ds['order'] . ' LIMIT 2000';

$rows = exp_rows($pdo, $sql, $params);

// Handle Excel (.xls HTML-table format — opens natively in Microsoft Excel & LibreOffice)
if ($export === 'excel') {
    $filename = 'nextwave_' . $selectedKey . '_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    echo "<html><head><meta charset='UTF-8'></head><body>";
    echo "<h3>" . htmlspecialchars($ds['label'], ENT_QUOTES, 'UTF-8') . "</h3>";
    echo "<p>Exported: " . date('Y-m-d H:i:s') . " | By: " . htmlspecialchars($sessionUser, ENT_QUOTES, 'UTF-8') . "</p>";
    echo "<table border='1' cellspacing='0' cellpadding='5'><thead><tr style='background:#0f766e;color:#ffffff;font-weight:bold;'>";
    foreach ($ds['headers'] as $h) {
        echo "<th>" . htmlspecialchars($h, ENT_QUOTES, 'UTF-8') . "</th>";
    }
    echo "</tr></thead><tbody>";
    foreach ($rows as $r) {
        echo "<tr>";
        $vals = array_values($r);
        foreach ($vals as $idx => $v) {
            $cell = $v === null ? '' : (string)$v;
            $style = in_array($idx, $ds['moneyCols'], true) ? " style='text-align:right;mso-number-format:\"#,##0.00\";'" : '';
            echo "<td{$style}>" . htmlspecialchars($cell, ENT_QUOTES, 'UTF-8') . "</td>";
        }
        echo "</tr>";
    }
    echo "</tbody></table></body></html>";
    exit;
}

// Handle CSV export (universal spreadsheet import)
if ($export === 'csv') {
    $filename = 'nextwave_' . $selectedKey . '_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $ds['headers']);
    foreach ($rows as $r) {
        fputcsv($out, array_map(static fn($v) => $v === null ? '' : (string)$v, array_values($r)));
    }
    fclose($out);
    exit;
}

// Compute column totals for monetary columns
$totals = [];
foreach ($ds['moneyCols'] as $mc) {
    $totals[$mc] = 0.0;
}
foreach ($rows as $r) {
    $vals = array_values($r);
    foreach ($ds['moneyCols'] as $mc) {
        $totals[$mc] += (float)($vals[$mc] ?? 0);
    }
}

$qsBase = http_build_query([
    'list'   => $selectedKey,
    'from'   => $dateFrom,
    'to'     => $dateTo,
    'status' => $statusF,
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print &amp; Export Center — <?php echo e($ds['label']); ?> | NEXTWAVE FMS</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        :root {
            --card-bg: var(--panel, #ffffff);
            --card-border: var(--border, #e2e8f0);
            --muted-txt: var(--muted, #64748b);
        }
        .exp-hero {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 18px 20px;
            border-radius: 14px;
            border: 1px solid var(--card-border);
            border-left: 5px solid #0f766e;
            background: var(--card-bg);
            margin-bottom: 16px;
        }
        .exp-hero h1 { margin: 0; font-size: 22px; }
        .exp-hero p { margin: 4px 0 0; color: var(--muted-txt); font-size: 13.5px; }
        .exp-actions { display: flex; gap: 8px; flex-wrap: wrap; }

        .btn-excel { background: #15803d; color: #fff; border: none; }
        .btn-pdf   { background: #be123c; color: #fff; border: none; }
        .btn-print { background: #0f766e; color: #fff; border: none; }

        .filter-bar {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr auto;
            gap: 10px;
            align-items: end;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }
        .filter-bar label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted-txt); margin-bottom: 4px; }
        .filter-bar select, .filter-bar input {
            width: 100%;
            padding: 8px 10px;
            border-radius: 8px;
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            color: inherit;
            font-size: 13px;
        }

        .panel-box {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 14px;
            padding: 18px;
        }
        .report-meta {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 12px;
            border-bottom: 1px solid var(--card-border);
            padding-bottom: 10px;
        }
        .report-meta h2 { margin: 0; font-size: 17px; }
        .report-meta span { font-size: 12px; color: var(--muted-txt); }
        .right { text-align: right; }
        .totals-row td { font-weight: 700; border-top: 2px solid var(--card-border); background: rgba(15, 23, 42, .03); }

        @media (max-width: 960px) {
            .filter-bar { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 560px) {
            .filter-bar { grid-template-columns: 1fr; }
        }

        /* Clean Print & Save-as-PDF layout */
        @media print {
            body { background: #fff !important; color: #000 !important; }
            .sidebar, .topbar, .exp-hero .exp-actions, .filter-bar, .no-print { display: none !important; }
            .app, .main, .content { display: block !important; margin: 0 !important; padding: 0 !important; width: 100% !important; }
            .exp-hero, .panel-box { border: none !important; box-shadow: none !important; padding: 0 !important; }
            .exp-hero { border-left: none !important; margin-bottom: 10px !important; }
            table { width: 100%; border-collapse: collapse; font-size: 11px; }
            th, td { border: 1px solid #cbd5e1; padding: 5px 6px; }
            th { background: #f1f5f9 !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body data-module-base="../modules/">
<div class="app">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main">
        <header class="topbar no-print">
            <div class="topbar-left">
                <strong>Print &amp; Export Center</strong>
                <span class="breadcrumb">Reports / Export All Lists &amp; Reports</span>
            </div>
            <div class="user-area">
                <button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button>
                <span><?php echo e($sessionUser); ?> · <?php echo e($sessionRole); ?></span>
                <a href="../logout.php">Sign out</a>
            </div>
        </header>

        <div class="content">
            <section class="exp-hero">
                <div>
                    <h1><?php echo e($ds['icon'] . ' ' . $ds['label']); ?></h1>
                    <p>Preview any system list or financial report below, then print directly, save as PDF, or export to Excel / CSV.</p>
                </div>
                <div class="exp-actions no-print">
                    <button type="button" class="btn btn-print" onclick="window.print()">🖨 Print</button>
                    <button type="button" class="btn btn-pdf" onclick="window.print()">📄 Export PDF</button>
                    <a class="btn btn-excel" href="?<?php echo e($qsBase); ?>&amp;export=excel">📊 Export Excel (.xls)</a>
                    <a class="btn secondary" href="?<?php echo e($qsBase); ?>&amp;export=csv">⬇ Export CSV</a>
                </div>
            </section>

            <form method="get" class="filter-bar no-print">
                <div>
                    <label for="listSelect">Select List or Report</label>
                    <select id="listSelect" name="list" onchange="this.form.submit()">
                        <?php
                        $grouped = [];
                        foreach ($datasets as $k => $cfg) {
                            $grouped[$cfg['group']][$k] = $cfg;
                        }
                        foreach ($grouped as $groupName => $items): ?>
                            <optgroup label="<?php echo e($groupName); ?>">
                                <?php foreach ($items as $k => $cfg): ?>
                                    <option value="<?php echo e($k); ?>" <?php echo $k === $selectedKey ? 'selected' : ''; ?>>
                                        <?php echo e($cfg['label']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="fromInput">Date From</label>
                    <input id="fromInput" type="date" name="from" value="<?php echo e($dateFrom); ?>" <?php echo $ds['dateCol'] === null ? 'disabled' : ''; ?>>
                </div>
                <div>
                    <label for="toInput">Date To</label>
                    <input id="toInput" type="date" name="to" value="<?php echo e($dateTo); ?>" <?php echo $ds['dateCol'] === null ? 'disabled' : ''; ?>>
                </div>
                <div>
                    <label for="statusSelect">Status</label>
                    <select id="statusSelect" name="status" <?php echo $ds['statCol'] === null ? 'disabled' : ''; ?>>
                        <option value="">All Statuses</option>
                        <?php foreach (['Draft','Submitted','Approved','Posted','Rejected','Voided','Reversed','Open','Closed'] as $st): ?>
                            <option value="<?php echo e($st); ?>" <?php echo $statusF === $st ? 'selected' : ''; ?>><?php echo e($st); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn">Apply</button>
                </div>
            </form>

            <section class="panel-box">
                <div class="report-meta">
                    <h2><?php echo e($ds['label']); ?></h2>
                    <span>
                        <?php echo e((string)count($rows)); ?> row(s)
                        <?php if ($dateFrom || $dateTo): ?> · Range: <?php echo e($dateFrom ?: 'Start'); ?> to <?php echo e($dateTo ?: 'Today'); ?><?php endif; ?>
                        <?php if ($statusF): ?> · Status: <?php echo e($statusF); ?><?php endif; ?>
                        · Generated <?php echo date('Y-m-d H:i'); ?>
                    </span>
                </div>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach ($ds['headers'] as $idx => $h): ?>
                                    <th class="<?php echo in_array($idx, $ds['moneyCols'], true) ? 'right' : ''; ?>"><?php echo e($h); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$rows): ?>
                                <tr>
                                    <td colspan="<?php echo count($ds['headers']); ?>" style="color:var(--muted-txt)">No records found for this list/report and filter.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($rows as $r):
                                $vals = array_values($r); ?>
                                <tr>
                                    <?php foreach ($vals as $idx => $v): ?>
                                        <?php if (in_array($idx, $ds['moneyCols'], true)): ?>
                                            <td class="right"><?php echo $money($v ?? 0); ?></td>
                                        <?php else: ?>
                                            <td><?php echo e($v === null ? '—' : (string)$v); ?></td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($rows && $ds['moneyCols']): ?>
                                <tr class="totals-row">
                                    <?php foreach ($ds['headers'] as $idx => $_h): ?>
                                        <?php if ($idx === 0): ?>
                                            <td>TOTAL</td>
                                        <?php elseif (isset($totals[$idx])): ?>
                                            <td class="right"><?php echo $money($totals[$idx]); ?></td>
                                        <?php else: ?>
                                            <td></td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endif; ?>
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

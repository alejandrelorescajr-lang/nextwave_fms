<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$today = date('Y-m-d');
$from = isset($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : date('Y-01-01');
$to = isset($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']) ? $_GET['to'] : $today;
$report = $_GET['report'] ?? 'position';
$allowed = ['position','income','equity','cashflow','cash','schedules'];
if (!in_array($report, $allowed, true)) $report = 'position';
if ($from > $to) { $tmp = $from; $from = $to; $to = $tmp; }

function money_php($n) { return number_format((float)$n, 2); }
function normal_balance_amount($debit, $credit, $normal) {
    return strtolower((string)$normal) === 'debit' ? (float)$debit - (float)$credit : (float)$credit - (float)$debit;
}
function get_account_balances(PDO $pdo, $cutoff, $fromDate = null) {
    $sql = "SELECT coa.id, coa.account_code, coa.account_name, coa.account_type, coa.normal_balance,
                   COALESCE(SUM(jl.debit),0) AS debit_total, COALESCE(SUM(jl.credit),0) AS credit_total
            FROM chart_of_accounts coa
            LEFT JOIN journal_entries je ON je.status = 'Posted' AND je.journal_date <= ?";
    $params = [$cutoff];
    if ($fromDate !== null) { $sql .= " AND je.journal_date >= ?"; $params[] = $fromDate; }
    $sql .= " LEFT JOIN journal_lines jl ON jl.journal_id = je.id AND jl.account_id = coa.id
              WHERE coa.is_active = 1 GROUP BY coa.id, coa.account_code, coa.account_name, coa.account_type, coa.normal_balance
              ORDER BY coa.account_code";
    $stmt = $pdo->prepare($sql); $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as &$r) $r['balance'] = normal_balance_amount($r['debit_total'], $r['credit_total'], $r['normal_balance']);
    unset($r);
    return $rows;
}
function report_rows($rows, $type) { return array_values(array_filter($rows, fn($r) => strtolower($r['account_type']) === strtolower($type))); }
function total_balance($rows) { return array_sum(array_map(fn($r) => (float)$r['balance'], $rows)); }
function render_account_table($rows, $showTotals = true) {
    if (!$rows) { echo '<tr><td colspan="3" class="muted">No accounts or posted activity found.</td></tr>'; return; }
    foreach ($rows as $r) echo '<tr><td>'.e($r['account_code']).'</td><td>'.e($r['account_name']).'</td><td class="num">₱'.money_php($r['balance']).'</td></tr>';
    if ($showTotals) echo '<tr class="total-row"><th colspan="2">Total</th><th class="num">₱'.money_php(total_balance($rows)).'</th></tr>';
}
function column_exists(PDO $pdo, $table, $column) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $s->execute([$table, $column]); return (int)$s->fetchColumn() > 0;
}

$asOfRows = get_account_balances($pdo, $to);
$periodRows = get_account_balances($pdo, $to, $from);
$assets = report_rows($asOfRows, 'Asset');
$liabilities = report_rows($asOfRows, 'Liability');
$equity = report_rows($asOfRows, 'Equity');
$revenue = report_rows($periodRows, 'Revenue');
$expenses = report_rows($periodRows, 'Expense');
$netIncome = total_balance($revenue) - total_balance($expenses);
$totalAssets = total_balance($assets);
$totalLiabilities = total_balance($liabilities);
$totalEquity = total_balance($equity);
$equityWithCurrentIncome = $totalEquity + $netIncome;
$cashAccounts = array_values(array_filter($assets, fn($r) => preg_match('/cash|bank|petty cash|cash in bank|fund/i', $r['account_name'])));

// Direct-method cash flow classification uses an explicit category on each non-cash COA account.
$hasCashFlowCategory = column_exists($pdo, 'chart_of_accounts', 'cash_flow_category');
$cashFlow = ['opening'=>0.0,'inflows'=>['Operating'=>0.0,'Investing'=>0.0,'Financing'=>0.0,'Unclassified'=>0.0], 'outflows'=>['Operating'=>0.0,'Investing'=>0.0,'Financing'=>0.0,'Unclassified'=>0.0], 'net'=>['Operating'=>0.0,'Investing'=>0.0,'Financing'=>0.0,'Unclassified'=>0.0], 'closing'=>0.0,'transactions'=>0,'unclassified_count'=>0];
$cashFlowError = '';
if ($hasCashFlowCategory) {
    try {
        $cashIdsStmt = $pdo->query("SELECT id FROM chart_of_accounts WHERE is_active=1 AND cash_flow_category='Cash'");
        $cashIds = array_map('intval', $cashIdsStmt->fetchAll(PDO::FETCH_COLUMN));
        if ($cashIds) {
            $marks = implode(',', array_fill(0, count($cashIds), '?'));
            $openingSql = "SELECT COALESCE(SUM(jl.debit-jl.credit),0) FROM journal_lines jl JOIN journal_entries je ON je.id=jl.journal_id WHERE je.status='Posted' AND je.journal_date < ? AND jl.account_id IN ($marks)";
            $st = $pdo->prepare($openingSql); $st->execute(array_merge([$from], $cashIds)); $cashFlow['opening'] = (float)$st->fetchColumn();
            $sql = "SELECT je.id, je.journal_no, je.journal_date, je.description,
                           SUM(CASE WHEN jl.account_id IN ($marks) THEN jl.debit-jl.credit ELSE 0 END) AS cash_change,
                           GROUP_CONCAT(DISTINCT CASE WHEN jl.account_id NOT IN ($marks) THEN COALESCE(coa.cash_flow_category,'Unclassified') END) AS categories
                    FROM journal_entries je JOIN journal_lines jl ON jl.journal_id=je.id JOIN chart_of_accounts coa ON coa.id=jl.account_id
                    WHERE je.status='Posted' AND je.journal_date BETWEEN ? AND ?
                    GROUP BY je.id, je.journal_no, je.journal_date, je.description
                    HAVING ABS(cash_change) > 0.005 ORDER BY je.journal_date, je.id";
            $params = array_merge($cashIds, $cashIds, [$from, $to]);
            $st = $pdo->prepare($sql); $st->execute($params); $txs = $st->fetchAll(PDO::FETCH_ASSOC);
            foreach ($txs as $tx) {
                $change = (float)$tx['cash_change'];
                $cats = array_values(array_unique(array_filter(array_map('trim', explode(',', (string)$tx['categories'])), fn($x) => $x !== '')));
                // Cash-to-cash transfers have no non-cash counterpart and do not affect total cash.
                if (!$cats) continue;
                $category = count($cats) === 1 && in_array($cats[0], ['Operating','Investing','Financing'], true) ? $cats[0] : 'Unclassified';
                $cashFlow['transactions']++;
                if ($category === 'Unclassified') $cashFlow['unclassified_count']++;
                if ($change > 0) $cashFlow['inflows'][$category] += $change;
                else $cashFlow['outflows'][$category] += abs($change);
                $cashFlow['net'][$category] += $change;
            }
            $cashFlow['closing'] = $cashFlow['opening'] + array_sum($cashFlow['net']);
        } else {
            $cashFlowError = 'No Chart of Accounts are marked as Cash. Mark every cash and bank account as Cash in the cash-flow classification column.';
        }
    } catch (Throwable $ex) { $cashFlowError = 'Unable to calculate cash flows: '.$ex->getMessage(); }
} else {
    $cashFlowError = 'The database needs the cash-flow classification field. Run the included database/migrations/add_cash_flow_category.sql migration, then classify your Chart of Accounts.';
}

$reportTitles = [
 'position'=>'Statement of Financial Position', 'income'=>'Statement of Comprehensive Income',
 'equity'=>'Statement of Changes in Equity (Summary)', 'cashflow'=>'Statement of Cash Flows',
 'cash'=>'Cash and Bank Balance Schedule', 'schedules'=>'Supporting Account Schedules'
];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>NEXTWAVE FMS — Financial Statements</title><link rel="stylesheet" href="../assets/css/styles.css">
<style>
.report-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0}.report-tabs a{padding:9px 12px;border:1px solid var(--border);border-radius:8px;text-decoration:none;color:inherit}.report-tabs a.active{background:var(--primary);color:#fff;border-color:var(--primary)}
.statement{max-width:1050px;margin:16px auto;background:var(--panel,#fff);border:1px solid var(--border);border-radius:10px;padding:22px}.statement h2,.statement h3{text-align:center;margin:5px 0}.statement .subtitle{text-align:center;color:var(--muted);margin-bottom:20px}.statement table{width:100%;border-collapse:collapse}.statement th,.statement td{padding:9px;border-bottom:1px solid var(--border);text-align:left}.statement .num{text-align:right;font-variant-numeric:tabular-nums}.statement .total-row th{border-top:2px solid var(--border)}.statement .section-row th{padding-top:18px}.statement-actions{display:flex;justify-content:flex-end;gap:8px;margin:12px auto;max-width:1050px}.notice{padding:12px;border:1px solid var(--border);border-radius:8px;color:var(--muted);margin:14px 0}.warning{border-color:#c58a24;color:inherit}
@media print{.sidebar,.topbar,.filters,.report-tabs,.statement-actions,.footer{display:none!important}.main{margin:0!important}.content{padding:0!important}.statement{border:0;max-width:none;margin:0;padding:0}.statement table{font-size:11pt}}
</style></head><body data-module-base="../modules/"><div class="app"><?php require_once __DIR__ . '/sidebar.php'; ?><main class="main"><header class="topbar"><div class="topbar-left"><strong>Financial Statements</strong><span class="breadcrumb">Accounting</span></div><div class="user-area"><button aria-label="Toggle dark mode" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name'] ?? 'User'); ?></span><a href="../logout.php" style="margin-left:10px">Sign out</a></div></header><div class="content">
<div class="page-head"><div><h1>Financial Statements</h1><p>Reports generated from posted journal entries and active Chart of Accounts.</p></div><button class="btn secondary" type="button" onclick="window.print()">Print Report</button></div>
<form class="filters form-grid" method="get" style="margin:16px 0"><div class="field"><label>From</label><input type="date" name="from" value="<?php echo e($from); ?>"></div><div class="field"><label>To / As of</label><input type="date" name="to" value="<?php echo e($to); ?>"></div><input type="hidden" name="report" value="<?php echo e($report); ?>"><div class="actions"><button class="btn" type="submit">Generate</button></div></form>
<nav class="report-tabs"><?php foreach ($reportTitles as $key=>$label): ?><a class="<?php echo $report===$key?'active':''; ?>" href="?report=<?php echo e($key); ?>&from=<?php echo e($from); ?>&to=<?php echo e($to); ?>"><?php echo e($label); ?></a><?php endforeach; ?></nav>
<div class="statement"><h2>NEXTWAVE TECH-CONN CORPORATION</h2><h3><?php echo e($reportTitles[$report]); ?></h3><div class="subtitle"><?php echo $report==='position' || $report==='cash' ? 'As of '.date('F j, Y', strtotime($to)) : date('F j, Y', strtotime($from)).' to '.date('F j, Y', strtotime($to)); ?><br>Amounts in Philippine Peso (₱)</div>
<?php if ($report==='position'): ?>
<table><thead><tr><th>Account Code</th><th>Account</th><th class="num">Amount (₱)</th></tr></thead><tbody><tr class="section-row"><th colspan="3">ASSETS</th></tr><?php render_account_table($assets); ?><tr class="section-row"><th colspan="3">LIABILITIES</th></tr><?php render_account_table($liabilities); ?><tr class="section-row"><th colspan="3">EQUITY</th></tr><?php render_account_table($equity, false); ?><tr><td colspan="2">Current-period net income (not yet closed to equity)</td><td class="num">₱<?php echo money_php($netIncome); ?></td></tr><tr class="total-row"><th colspan="2">Total Liabilities and Equity</th><th class="num">₱<?php echo money_php($totalLiabilities+$equityWithCurrentIncome); ?></th></tr></tbody></table>
<div class="notice">Balance check: Total assets ₱<?php echo money_php($totalAssets); ?>; total liabilities and equity ₱<?php echo money_php($totalLiabilities+$equityWithCurrentIncome); ?>; difference ₱<?php echo money_php($totalAssets-($totalLiabilities+$equityWithCurrentIncome)); ?>. This presentation assumes current-period income has not already been closed into equity.</div>
<?php elseif ($report==='income'): ?>
<table><thead><tr><th>Account Code</th><th>Account</th><th class="num">Amount (₱)</th></tr></thead><tbody><tr class="section-row"><th colspan="3">REVENUE</th></tr><?php render_account_table($revenue); ?><tr class="section-row"><th colspan="3">EXPENSES</th></tr><?php render_account_table($expenses); ?><tr class="total-row"><th colspan="2">NET INCOME / (LOSS)</th><th class="num">₱<?php echo money_php($netIncome); ?></th></tr></tbody></table>
<?php elseif ($report==='equity'): ?>
<table><thead><tr><th>Movement</th><th>Basis</th><th class="num">Amount (₱)</th></tr></thead><tbody><tr><td>Opening equity balance (not separately determined)</td><td>Requires opening balances / prior-period closing entries</td><td class="num">—</td></tr><tr><td>Net income / (loss) for selected period</td><td>Posted revenue less posted expenses</td><td class="num">₱<?php echo money_php($netIncome); ?></td></tr><tr><td>Net movement in equity accounts</td><td>Selected-period posted journal entries</td><td class="num">₱<?php echo money_php(total_balance(report_rows($periodRows,'Equity'))); ?></td></tr><tr class="total-row"><th colspan="2">Net identified movement</th><th class="num">₱<?php echo money_php($netIncome+total_balance(report_rows($periodRows,'Equity'))); ?></th></tr></tbody></table><div class="notice">This is a summary, not a complete Statement of Changes in Equity. A complete statement requires verified opening balances and classified share issuances, dividends, prior-period adjustments, and closing entries.</div>
<?php elseif ($report==='cashflow'): ?>
<?php if ($cashFlowError): ?><div class="notice warning"><strong>Setup required:</strong> <?php echo e($cashFlowError); ?></div><?php else: ?>
<table><thead><tr><th>Cash Flows</th><th class="num">Amount (₱)</th></tr></thead><tbody>
<tr class="section-row"><th colspan="2">CASH FLOWS FROM OPERATING ACTIVITIES</th></tr><tr><td>Cash received from / (paid for) operating transactions — net</td><td class="num">₱<?php echo money_php($cashFlow['net']['Operating']); ?></td></tr><tr class="section-row"><th colspan="2">CASH FLOWS FROM INVESTING ACTIVITIES</th></tr><tr><td>Cash received from / (paid for) investing transactions — net</td><td class="num">₱<?php echo money_php($cashFlow['net']['Investing']); ?></td></tr><tr class="section-row"><th colspan="2">CASH FLOWS FROM FINANCING ACTIVITIES</th></tr><tr><td>Cash received from / (paid for) financing transactions — net</td><td class="num">₱<?php echo money_php($cashFlow['net']['Financing']); ?></td></tr><tr class="section-row"><th colspan="2">UNCLASSIFIED CASH FLOWS — REVIEW REQUIRED</th></tr><tr><td>Net unclassified cash transactions (<?php echo (int)$cashFlow['unclassified_count']; ?> journal entries)</td><td class="num">₱<?php echo money_php($cashFlow['net']['Unclassified']); ?></td></tr><tr class="total-row"><th>Net increase / (decrease) in cash and cash equivalents</th><th class="num">₱<?php echo money_php(array_sum($cashFlow['net'])); ?></th></tr><tr><td>Cash and cash equivalents at beginning of period</td><td class="num">₱<?php echo money_php($cashFlow['opening']); ?></td></tr><tr class="total-row"><th>Cash and cash equivalents at end of period</th><th class="num">₱<?php echo money_php($cashFlow['closing']); ?></th></tr>
</tbody></table><div class="notice">Prepared using a direct cash-movement approach from posted journal entries. Only entries affecting accounts marked Cash are included. Transactions are assigned by the cash-flow category of their non-cash counterpart accounts. Review unclassified entries; mixed-category journal entries are intentionally flagged instead of guessed. Cash-to-cash transfers are excluded from activity totals. This report requires complete and accurate opening balances and account classifications.</div>
<?php endif; ?>
<?php elseif ($report==='cash'): ?>
<table><thead><tr><th>Cash / Bank Account</th><th>Account Code</th><th class="num">Balance as of <?php echo e($to); ?></th></tr></thead><tbody><?php render_account_table($cashAccounts); ?><tr class="total-row"><th colspan="2">Total identified cash and bank balances</th><th class="num">₱<?php echo money_php(total_balance($cashAccounts)); ?></th></tr></tbody></table><div class="notice">Cash and bank balances are identified by account name. For the Statement of Cash Flows, explicitly mark all cash and bank accounts as Cash in the Chart of Accounts classification.</div>
<?php else: ?>
<?php foreach (['Asset','Liability','Equity','Revenue','Expense'] as $type): $group=($type==='Revenue'||$type==='Expense') ? report_rows($periodRows,$type) : report_rows($asOfRows,$type); ?><h3 style="text-align:left;margin-top:22px"><?php echo e(strtoupper($type)); ?> ACCOUNTS</h3><table><thead><tr><th>Code</th><th>Account</th><th class="num">Balance (₱)</th></tr></thead><tbody><?php render_account_table($group); ?></tbody></table><?php endforeach; ?><div class="notice">Asset, liability, and equity balances are as of the selected end date. Revenue and expense balances cover the selected date range.</div>
<?php endif; ?></div><div class="statement-actions"><a class="btn secondary" href="../modules/trial.php?as_of=<?php echo e($to); ?>">Open Trial Balance</a><a class="btn secondary" href="../modules/books.php?from=<?php echo e($from); ?>&to=<?php echo e($to); ?>">Open Books</a></div><div class="footer">NEXTWAVE Financial Management System · Financial reports · Generated from posted journal entries</div>
</div></main></div><div class="toast" id="toast" role="status" aria-live="polite"></div><script src="../assets/js/app.js"></script></body></html>

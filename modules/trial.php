<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$asOf = trim((string)($_GET['as_of'] ?? date('Y-m-d')));
$showZero = (($_GET['show_zero'] ?? '1') === '1');
$errors = [];
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $asOf)) {
    $errors[] = 'Enter a valid As of date.';
} else {
    $dt = DateTime::createFromFormat('!Y-m-d', $asOf);
    if (!$dt || $dt->format('Y-m-d') !== $asOf) $errors[] = 'Enter a valid calendar date.';
}
$rows = [];
$totalDebit = 0.0;
$totalCredit = 0.0;
$postedCount = 0;
$journalCount = 0;
if (!$errors) {
    // Aggregate only posted entries. A journal marked Reversed is excluded;
    // its separately posted reversing journal remains included.
    $sql = "
      SELECT a.id, a.account_code, a.account_name, a.account_type, a.normal_balance,
             COALESCE(SUM(jl.debit),0) AS total_debit,
             COALESCE(SUM(jl.credit),0) AS total_credit
      FROM chart_of_accounts a
      LEFT JOIN journal_lines jl ON jl.account_id = a.id
      LEFT JOIN journal_entries j
        ON j.id = jl.journal_id
       AND j.status = 'Posted'
       AND j.journal_date <= ?
      WHERE a.is_active = 1
      GROUP BY a.id, a.account_code, a.account_name, a.account_type, a.normal_balance
      ORDER BY a.account_code, a.account_name";
    $q = $pdo->prepare($sql);
    $q->execute([$asOf]);
    foreach ($q->fetchAll() as $r) {
        $debit = round((float)$r['total_debit'], 2);
        $credit = round((float)$r['total_credit'], 2);
        // Present each account's net balance on its natural debit/credit side.
        $net = round($debit - $credit, 2);
        $balanceDebit = $net > 0 ? $net : 0.0;
        $balanceCredit = $net < 0 ? abs($net) : 0.0;
        $r['balance_debit'] = $balanceDebit;
        $r['balance_credit'] = $balanceCredit;
        $r['net_balance'] = $net;
        if ($showZero || abs($net) >= 0.005) $rows[] = $r;
        $totalDebit += $balanceDebit;
        $totalCredit += $balanceCredit;
    }
    $countQ = $pdo->prepare("SELECT COUNT(*) FROM journal_entries WHERE status='Posted' AND journal_date <= ?");
    $countQ->execute([$asOf]);
    $journalCount = (int)$countQ->fetchColumn();
    $lineQ = $pdo->prepare("SELECT COUNT(*) FROM journal_lines jl JOIN journal_entries j ON j.id=jl.journal_id WHERE j.status='Posted' AND j.journal_date <= ?");
    $lineQ->execute([$asOf]);
    $postedCount = (int)$lineQ->fetchColumn();
}
$difference = round($totalDebit - $totalCredit, 2);
$isBalanced = abs($difference) < 0.005;

if (!$errors && ($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="NWTC_Trial_Balance_'.$asOf.'.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['NEXTWAVE TECH-CONN CORPORATION']);
    fputcsv($out, ['TRIAL BALANCE', 'As of '.$asOf]);
    fputcsv($out, ['Account Code','Account Name','Account Type','Debit Balance','Credit Balance']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['account_code'],$r['account_name'],$r['account_type'],
            number_format((float)$r['balance_debit'],2,'.',''),
            number_format((float)$r['balance_credit'],2,'.','')]);
    }
    fputcsv($out, ['','','TOTAL',number_format($totalDebit,2,'.',''),number_format($totalCredit,2,'.','')]);
    fputcsv($out, ['','','Difference',number_format(abs($difference),2,'.',''),$isBalanced?'BALANCED':($difference>0?'Debit exceeds credit':'Credit exceeds debit')]);
    fclose($out);
    exit;
}
function tb_money(float $n): string { return '₱'.number_format($n,2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Trial Balance | NEXTWAVE FMS</title>
<link rel="stylesheet" href="../assets/css/styles.css">
<style>
.tb-panel{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:18px;margin:16px 0}
.tb-filter{display:flex;gap:12px;align-items:end;flex-wrap:wrap}.tb-filter label{display:block;font-size:13px;margin-bottom:5px}.tb-filter input{padding:10px;border:1px solid var(--border);border-radius:8px;background:var(--panel);color:var(--text)}
.tb-kpis{display:grid;grid-template-columns:repeat(3,minmax(150px,1fr));gap:12px;margin:16px 0}.tb-kpi{border:1px solid var(--border);border-radius:10px;padding:14px}.tb-kpi small{display:block;color:var(--muted)}.tb-kpi strong{font-size:20px}
.tb-num{text-align:right;white-space:nowrap}.tb-status{padding:12px;border-radius:8px;margin:12px 0}.tb-ok{background:#ecfdf5;color:#047857}.tb-bad{background:#fef2f2;color:#b91c1c}.tb-muted{color:var(--muted)}.tb-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
@media(max-width:700px){.tb-kpis{grid-template-columns:1fr}.table-wrap{overflow-x:auto}}
@media print{.sidebar,.topbar,.no-print,.footer{display:none!important}.main{margin:0!important}.content{padding:0!important}.tb-panel{border:0}}
</style>
</head>
<body data-module-base="../modules/">
<div class="app">
<?php require __DIR__.'/sidebar.php'; ?>
<main class="main">
<header class="topbar"><div class="topbar-left"><strong>Trial Balance</strong><span class="breadcrumb">Accounting</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php">Sign out</a></div></header>
<div class="content">
<div class="page-head"><div><h1>Trial Balance</h1><p>Account balances calculated from posted double-entry journal lines as of the selected date.</p></div><div class="tb-actions no-print"><button class="btn secondary" onclick="window.print()">Print</button></div></div>
<?php foreach($errors as $error): ?><div class="tb-status tb-bad"><?php echo e($error); ?></div><?php endforeach; ?>
<?php if(!$errors): ?>
<section class="tb-panel no-print">
<form method="get" class="tb-filter">
<div><label for="as_of">As of date</label><input id="as_of" type="date" name="as_of" value="<?php echo e($asOf); ?>" required></div>
<label><input type="checkbox" name="show_zero" value="1" <?php echo $showZero?'checked':''; ?>> Show zero-balance accounts</label>
<div class="tb-actions"><button class="btn" type="submit">Generate Trial Balance</button><a class="btn secondary" href="trial.php">Reset</a><a class="btn secondary" href="<?php echo e('trial.php?'.http_build_query(['as_of'=>$asOf,'show_zero'=>$showZero?'1':'0','export'=>'csv'])); ?>">Export CSV</a></div>
</form>
</section>
<div class="tb-kpis">
<div class="tb-kpi"><small>Total debit balances</small><strong><?php echo tb_money($totalDebit); ?></strong></div>
<div class="tb-kpi"><small>Total credit balances</small><strong><?php echo tb_money($totalCredit); ?></strong></div>
<div class="tb-kpi"><small>Difference</small><strong><?php echo tb_money(abs($difference)); ?></strong></div>
</div>
<div class="tb-status <?php echo $isBalanced?'tb-ok':'tb-bad'; ?>">
<strong><?php echo $isBalanced?'Balanced':'Out of balance'; ?></strong>
— <?php echo $isBalanced?'Total debit balances equal total credit balances.':'The trial balance does not balance. Review posted journals and account mappings.'; ?>
<span class="tb-muted">As of <?php echo e($asOf); ?> · <?php echo number_format($journalCount); ?> posted journal entries · <?php echo number_format($postedCount); ?> journal lines</span>
</div>
<section class="tb-panel">
<div class="page-head"><div><h2>Trial Balance — <?php echo e(date('F j, Y',strtotime($asOf))); ?></h2><p class="tb-muted">NEXTWAVE TECH-CONN CORPORATION · Philippine Peso (PHP)</p></div></div>
<div class="table-wrap"><table>
<thead><tr><th>Account Code</th><th>Account Name</th><th>Account Type</th><th class="tb-num">Debit (₱)</th><th class="tb-num">Credit (₱)</th></tr></thead>
<tbody>
<?php if(!$rows): ?><tr><td colspan="5" class="tb-muted">No active chart-of-account balances found as of this date. Post journal entries to populate the trial balance.</td></tr><?php endif; ?>
<?php foreach($rows as $r): ?>
<tr><td><?php echo e($r['account_code']); ?></td><td><a href="<?php echo e('ledger.php?'.http_build_query(['account_id'=>$r['id'],'from'=>'1900-01-01','to'=>$asOf])); ?>"><?php echo e($r['account_name']); ?></a></td><td><?php echo e($r['account_type']); ?></td><td class="tb-num"><?php echo (float)$r['balance_debit']>0?number_format((float)$r['balance_debit'],2):'—'; ?></td><td class="tb-num"><?php echo (float)$r['balance_credit']>0?number_format((float)$r['balance_credit'],2):'—'; ?></td></tr>
<?php endforeach; ?>
</tbody>
<tfoot><tr><th colspan="3" class="tb-num">TOTAL</th><th class="tb-num"><?php echo number_format($totalDebit,2); ?></th><th class="tb-num"><?php echo number_format($totalCredit,2); ?></th></tr></tfoot>
</table></div>
<p class="tb-muted">Source: Posted journal entries only. Draft entries are excluded. Reversed original entries are excluded; their posted reversing entries are included. Click an account name to open its General Ledger.</p>
</section>
<div class="tb-panel"><strong>Accounting basis and limitations</strong><p class="tb-muted">This report currently produces the live posted-balance trial balance. Separate Unadjusted, Adjusted, and Post-Closing views require explicit journal-entry classifications and a closing-entry workflow; the current database schema does not yet identify those entry types, so this module does not label or simulate those views.</p></div>
<?php endif; ?>
<div class="footer">NEXTWAVE FMS · Trial Balance · MySQL-backed posted journal balances</div>
</div></main></div>
<script src="../assets/js/app.js"></script>
</body></html>

<?php
require_once __DIR__ . '/../includes/bootstrap.php';

function ratio_money(float $v): string { return '₱' . number_format($v, 2); }
function ratio_pct(?float $v): string { return $v === null ? 'N/A' : number_format($v * 100, 2) . '%'; }
function ratio_num(?float $v, int $d=2): string { return $v === null ? 'N/A' : number_format($v, $d) . '×'; }
function ratio_assess(?float $v, string $kind): string {
    if ($v === null) return 'Not calculable';
    if ($kind === 'liquidity') return $v >= 1.5 ? 'Above reference' : ($v >= 1 ? 'Adequate; monitor' : 'Below 1.0');
    if ($kind === 'profit') return $v > 0 ? 'Positive' : ($v < 0 ? 'Negative' : 'Break-even');
    if ($kind === 'leverage') return $v <= 1 ? 'Lower leverage' : 'Higher leverage';
    return 'Calculated';
}

$today = date('Y-m-d');
$from = $_GET['from'] ?? date('Y-01-01');
$to = $_GET['to'] ?? $today;
$asOf = $_GET['as_of'] ?? $to;
foreach (['from'=>$from,'to'=>$to,'as_of'=>$asOf] as $key=>$value) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$value);
    if (!$d || $d->format('Y-m-d') !== $value) { if ($key==='from') $from=date('Y-01-01'); elseif($key==='to') $to=$today; else $asOf=$to; }
}
if ($from > $to) { [$from,$to]=[$to,$from]; }

// All calculations use posted journal entries only. Reversed entries are excluded.
$sql = "SELECT coa.id, coa.account_code, coa.account_name, coa.account_type, coa.normal_balance,
               COALESCE(SUM(CASE WHEN je.journal_date <= ? THEN jl.debit ELSE 0 END),0) AS debit_asof,
               COALESCE(SUM(CASE WHEN je.journal_date <= ? THEN jl.credit ELSE 0 END),0) AS credit_asof,
               COALESCE(SUM(CASE WHEN je.journal_date BETWEEN ? AND ? THEN jl.debit ELSE 0 END),0) AS period_debit,
               COALESCE(SUM(CASE WHEN je.journal_date BETWEEN ? AND ? THEN jl.credit ELSE 0 END),0) AS period_credit
        FROM chart_of_accounts coa
        LEFT JOIN journal_lines jl ON jl.account_id=coa.id
        LEFT JOIN journal_entries je ON je.id=jl.journal_id AND je.status='Posted'
        WHERE coa.is_active=1
        GROUP BY coa.id, coa.account_code, coa.account_name, coa.account_type, coa.normal_balance
        ORDER BY coa.account_code";
$stmt=db()->prepare($sql);
$stmt->execute([$asOf,$asOf,$from,$to,$from,$to]);
$accounts=$stmt->fetchAll(PDO::FETCH_ASSOC);

$totals=['Asset'=>0.0,'Liability'=>0.0,'Equity'=>0.0,'Revenue'=>0.0,'Expense'=>0.0];
$period=['Revenue'=>0.0,'Expense'=>0.0];
$detail=[];
$currentAssets=$cash=0.0; $receivables=$inventory=0.0; $currentLiabilities=0.0; $interestExpense=0.0; $costOfSales=0.0; $identifiedCA=0; $identifiedCL=0;
foreach($accounts as $a) {
    $type=$a['account_type'];
    $debit=(float)$a['debit_asof']; $credit=(float)$a['credit_asof'];
    $balance=in_array($type,['Asset','Expense'],true) ? $debit-$credit : $credit-$debit;
    $pdebit=(float)$a['period_debit']; $pcredit=(float)$a['period_credit'];
    $pbal=in_array($type,['Asset','Expense'],true) ? $pdebit-$pcredit : $pcredit-$pdebit;
    if(isset($totals[$type])) $totals[$type]+=$balance;
    if(isset($period[$type])) $period[$type]+=$pbal;
    $name=strtolower($a['account_name']); $code=strtolower($a['account_code']);
    if($type==='Asset') {
        $isCash=(bool)preg_match('/cash|bank|petty|fund on hand|cash equivalent/',$name);
        $isAR=(bool)preg_match('/accounts? receivable|trade receivable|customer receivable|subscriber receivable/',$name);
        $isInventory=(bool)preg_match('/inventory|supplies on hand/',$name);
        $isCurrent=$isCash||$isAR||$isInventory||(bool)preg_match('/prepaid|short.term investment|current asset/',$name);
        if($isCurrent){$currentAssets+=$balance;$identifiedCA++;}
        if($isCash)$cash+=$balance;
        if($isAR)$receivables+=$balance;
        if($isInventory)$inventory+=$balance;
    }
    if($type==='Liability' && preg_match('/accounts? payable|trade payable|accrued|withholding|tax payable|short.term|current portion|customer deposit|unearned|deferred revenue/',$name)) {
        $currentLiabilities+=$balance;$identifiedCL++;
    }
    if($type==='Expense' && preg_match('/interest expense|finance cost|bank interest/',$name)) $interestExpense+=$pbal;
    if($type==='Expense' && preg_match('/cost of sales|cost of service|cost of goods sold|direct cost/',$name)) $costOfSales+=$pbal;
    $detail[]=['code'=>$a['account_code'],'name'=>$a['account_name'],'type'=>$type,'balance'=>$balance,'period'=>$pbal];
}
$netIncome=$period['Revenue']-$period['Expense'];
$totalAssets=$totals['Asset']; $totalLiabilities=$totals['Liability']; $equity=$totals['Equity'];
$quickAssets=$currentAssets-$inventory;
$ratios=[
 ['Liquidity','Current ratio','Current assets ÷ current liabilities',$identifiedCA&&$identifiedCL&&$currentLiabilities!=0?$currentAssets/$currentLiabilities:null,'liquidity'],
 ['Liquidity','Quick ratio','(Current assets − identified inventory) ÷ current liabilities',$identifiedCA&&$identifiedCL&&$currentLiabilities!=0?$quickAssets/$currentLiabilities:null,'liquidity'],
 ['Liquidity','Cash ratio','Cash and bank ÷ current liabilities',$identifiedCL&&$currentLiabilities!=0?$cash/$currentLiabilities:null,'liquidity'],
 ['Liquidity','Working capital','Current assets − current liabilities',null,'money'],
 ['Profitability','Net profit margin','Net income ÷ revenue',$period['Revenue']!=0?$netIncome/$period['Revenue']:null,'profit'],
 ['Profitability','Return on assets (ending balance)','Period net income ÷ total assets',$totalAssets!=0?$netIncome/$totalAssets:null,'profit'],
 ['Profitability','Return on equity (ending balance)','Period net income ÷ total equity',$equity!=0?$netIncome/$equity:null,'profit'],
 ['Profitability','Gross profit margin','(Revenue − identified cost of sales) ÷ revenue',$period['Revenue']!=0&&$costOfSales!=0?($period['Revenue']-$costOfSales)/$period['Revenue']:null,'profit'],
 ['Leverage','Debt-to-equity','Total liabilities ÷ total equity',$equity!=0?$totalLiabilities/$equity:null,'leverage'],
 ['Leverage','Debt ratio','Total liabilities ÷ total assets',$totalAssets!=0?$totalLiabilities/$totalAssets:null,'leverage'],
 ['Leverage','Interest coverage','(Net income + interest expense) ÷ interest expense (tax adjustments not separately classified)',$interestExpense>0?($netIncome+$interestExpense)/$interestExpense:null,'leverage'],
];
$workingCapital=$currentAssets-$currentLiabilities;
if(($_GET['export']??'')==='csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="nextwave_financial_ratios_'.$asOf.'.csv"');
    $out=fopen('php://output','w'); fputcsv($out,['NEXTWAVE TECH-CONN CORPORATION','Financial Ratios']); fputcsv($out,['Period',$from.' to '.$to,'Balance sheet as of',$asOf]);
    fputcsv($out,['Category','Ratio','Formula','Value','Assessment']);
    foreach($ratios as $r){$val=$r[4]==='money'?$workingCapital:$r[3];fputcsv($out,[$r[0],$r[1],$r[2],$val===null?'N/A':$val, $r[4]==='money'?'Calculated':ratio_assess($val,$r[4])]);}
    fputcsv($out,['Balance sheet','Total assets',$totalAssets]);fputcsv($out,['Balance sheet','Total liabilities',$totalLiabilities]);fputcsv($out,['Balance sheet','Total equity',$equity]);fputcsv($out,['Income','Revenue',$period['Revenue']]);fputcsv($out,['Income','Expenses',$period['Expense']]);fputcsv($out,['Income','Net income (loss)',$netIncome]);fclose($out);exit;
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>NEXTWAVE FMS — Financial Ratios</title><link rel="stylesheet" href="../assets/css/styles.css"><style>
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin:16px 0}.kpi{background:var(--card-bg);border:1px solid var(--border);border-radius:12px;padding:16px}.kpi small{display:block;color:var(--muted);margin-bottom:7px}.kpi strong{font-size:22px}.filters{display:flex;gap:12px;flex-wrap:wrap;align-items:end}.filters .field{min-width:155px}.section-title{margin:22px 0 10px}.tag{font-size:11px;padding:4px 8px;border-radius:20px;background:var(--th-bg)}.note{padding:12px;border:1px solid var(--border);border-radius:8px;color:var(--muted);margin:12px 0}.ratio-table td,.ratio-table th{vertical-align:top}.positive{color:var(--green)}.negative{color:var(--red)}@media print{.sidebar,.topbar,.filters,.no-print{display:none!important}.content{padding:0}}
</style></head><body data-module-base="../modules/"><div class="app"><?php require_once __DIR__.'/sidebar.php'; ?><main class="main"><header class="topbar"><div class="topbar-left"><strong>Financial Ratios &amp; Analysis</strong><span class="breadcrumb">Accounting / Management Reports</span></div><div class="user-area"><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php">Sign out</a></div></header><div class="content"><section class="page"><div class="page-head"><div><h1>Financial Ratios &amp; Analysis</h1><p>Calculated from posted journal entries and active Chart of Accounts.</p></div><div class="no-print"><button class="btn secondary" onclick="window.print()" type="button">Print</button> <a class="btn" href="?from=<?php echo e($from); ?>&amp;to=<?php echo e($to); ?>&amp;as_of=<?php echo e($asOf); ?>&amp;export=csv">Export CSV</a></div></div>
<form method="get" class="panel filters no-print"><div class="field"><label>Income period — From</label><input type="date" name="from" value="<?php echo e($from); ?>"></div><div class="field"><label>Income period — To</label><input type="date" name="to" value="<?php echo e($to); ?>"></div><div class="field"><label>Balance sheet as of</label><input type="date" name="as_of" value="<?php echo e($asOf); ?>"></div><button class="btn" type="submit">Generate</button></form>
<div class="note"><b>Basis:</b> Posted entries only. Draft and reversed journals are excluded. Balance sheet amounts are cumulative through <?php echo e($asOf); ?>; income and expense amounts cover <?php echo e($from); ?> to <?php echo e($to); ?>. Ratios depend on correct account classification and account names.</div>
<div class="kpi-grid"><div class="kpi"><small>Total Assets</small><strong><?php echo ratio_money($totalAssets); ?></strong></div><div class="kpi"><small>Total Liabilities</small><strong><?php echo ratio_money($totalLiabilities); ?></strong></div><div class="kpi"><small>Total Equity</small><strong><?php echo ratio_money($equity); ?></strong></div><div class="kpi"><small>Net Income / (Loss)</small><strong class="<?php echo $netIncome>=0?'positive':'negative'; ?>"><?php echo ratio_money($netIncome); ?></strong></div></div>
<h2 class="section-title">Liquidity Ratios</h2><div class="panel table-wrap"><table class="ratio-table"><thead><tr><th>Ratio</th><th>Formula</th><th class="num">Calculated result</th><th>Assessment</th></tr></thead><tbody><?php foreach($ratios as $r) if($r[0]==='Liquidity'){?><tr><td><b><?php echo e($r[1]); ?></b></td><td><?php echo e($r[2]); ?></td><td class="num"><?php echo $r[1]==='Working capital'?ratio_money($workingCapital):ratio_num($r[3]); ?></td><td><?php echo e($r[1]==='Working capital'?($workingCapital>=0?'Positive':'Negative'):ratio_assess($r[3],$r[4])); ?></td></tr><?php } ?></tbody></table></div>
<h2 class="section-title">Profitability Ratios</h2><div class="panel table-wrap"><table class="ratio-table"><thead><tr><th>Ratio</th><th>Formula</th><th class="num">Calculated result</th><th>Assessment</th></tr></thead><tbody><?php foreach($ratios as $r) if($r[0]==='Profitability'){?><tr><td><b><?php echo e($r[1]); ?></b></td><td><?php echo e($r[2]); ?></td><td class="num"><?php echo ratio_pct($r[3]); ?></td><td><?php echo e(ratio_assess($r[3],$r[4])); ?></td></tr><?php } ?></tbody></table></div>
<h2 class="section-title">Leverage Ratios</h2><div class="panel table-wrap"><table class="ratio-table"><thead><tr><th>Ratio</th><th>Formula</th><th class="num">Calculated result</th><th>Assessment</th></tr></thead><tbody><?php foreach($ratios as $r) if($r[0]==='Leverage'){?><tr><td><b><?php echo e($r[1]); ?></b></td><td><?php echo e($r[2]); ?></td><td class="num"><?php echo ratio_num($r[3]); ?></td><td><?php echo e(ratio_assess($r[3],$r[4])); ?></td></tr><?php } ?></tbody></table></div>
<h2 class="section-title">Income Summary</h2><div class="panel table-wrap"><table><tbody><tr><th>Revenue</th><td class="num"><?php echo ratio_money($period['Revenue']); ?></td></tr><tr><th>Expenses</th><td class="num"><?php echo ratio_money($period['Expense']); ?></td></tr><tr><th>Net Income / (Loss)</th><td class="num"><b><?php echo ratio_money($netIncome); ?></b></td></tr><tr><th>Identified Cost of Sales</th><td class="num"><?php echo ratio_money($costOfSales); ?></td></tr><tr><th>Identified Interest Expense</th><td class="num"><?php echo ratio_money($interestExpense); ?></td></tr></tbody></table></div>
<h2 class="section-title">Account Balances Used</h2><div class="panel table-wrap"><table><thead><tr><th>Account Code</th><th>Account Name</th><th>Type</th><th class="num">Balance as of <?php echo e($asOf); ?></th><th class="num">Period movement</th></tr></thead><tbody><?php foreach($detail as $d){?><tr><td><?php echo e($d['code']); ?></td><td><?php echo e($d['name']); ?></td><td><?php echo e($d['type']); ?></td><td class="num"><?php echo ratio_money($d['balance']); ?></td><td class="num"><?php echo ratio_money($d['period']); ?></td></tr><?php } if(!$detail){?><tr><td colspan="5">No active accounts found.</td></tr><?php } ?></tbody></table></div>
<div class="note"><b>Important limitations:</b> The current schema stores only broad account types, not current/non-current classifications or account-level industry groupings. Current assets, current liabilities, cash, receivables, inventory, cost of sales and interest expense are identified using account names; verify these mappings against your Chart of Accounts. ROA and ROE use ending balances, not average balances. Gross margin and interest coverage are unavailable unless the related accounts are identifiable. AR/AP aging, turnover days, departmental expenses, historical trend charts and budget-versus-actual require additional supporting modules/data and are not fabricated here.</div>
</section><div class="footer">NEXTWAVE Financial Management System · Ratios generated from posted accounting data</div></div></main></div><script src="../assets/js/app.js"></script></body></html>

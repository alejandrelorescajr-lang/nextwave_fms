<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pdo=db();
$accounts=$pdo->query("SELECT id,account_code,account_name,account_type,normal_balance FROM chart_of_accounts WHERE is_active=1 ORDER BY account_code")->fetchAll();
$accountId=(int)($_GET['account_id']??0);
$from=trim((string)($_GET['from']??date('Y-m-01')));
$to=trim((string)($_GET['to']??date('Y-m-d')));
$errors=[];
foreach(['from'=>$from,'to'=>$to] as $key=>$value){if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value)||strtotime($value)===false)$errors[]='Enter valid date filters.';}
if(!$errors && $from>$to)$errors[]='The From date must not be later than the To date.';
$selected=null;
foreach($accounts as $a)if((int)$a['id']===$accountId){$selected=$a;break;}
if($accountId && !$selected)$errors[]='Selected account was not found or is inactive.';
$summary=[];
if(!$errors && !$accountId){
    $sql="SELECT a.id,a.account_code,a.account_name,a.account_type,a.normal_balance,
      COALESCE(SUM(CASE WHEN j.id IS NOT NULL THEN jl.debit ELSE 0 END),0) debit,COALESCE(SUM(CASE WHEN j.id IS NOT NULL THEN jl.credit ELSE 0 END),0) credit
      FROM chart_of_accounts a LEFT JOIN journal_lines jl ON jl.account_id=a.id
      LEFT JOIN journal_entries j ON j.id=jl.journal_id AND j.status='Posted' AND j.journal_date<=?
      WHERE a.is_active=1 GROUP BY a.id,a.account_code,a.account_name,a.account_type,a.normal_balance ORDER BY a.account_code";
    $q=$pdo->prepare($sql);$q->execute([$to]);$summary=$q->fetchAll();
}
$opening=0.0;$rows=[];$periodDebit=0.0;$periodCredit=0.0;$closing=0.0;
if(!$errors && $selected){
    $normal=$selected['normal_balance'];
    $q=$pdo->prepare("SELECT COALESCE(SUM(jl.debit),0),COALESCE(SUM(jl.credit),0) FROM journal_lines jl JOIN journal_entries j ON j.id=jl.journal_id WHERE jl.account_id=? AND j.status='Posted' AND j.journal_date<?");
    $q->execute([$accountId,$from]);[$od,$oc]=$q->fetch(PDO::FETCH_NUM);
    $opening=$normal==='Credit'?(float)$oc-(float)$od:(float)$od-(float)$oc;
    $q=$pdo->prepare("SELECT j.id,j.journal_no,j.journal_date,j.description,j.source_type,j.source_id,jl.line_description,jl.debit,jl.credit
      FROM journal_lines jl JOIN journal_entries j ON j.id=jl.journal_id
      WHERE jl.account_id=? AND j.status='Posted' AND j.journal_date BETWEEN ? AND ?
      ORDER BY j.journal_date,j.id,jl.id");
    $q->execute([$accountId,$from,$to]);$rows=$q->fetchAll();
    $balance=$opening;
    foreach($rows as &$r){$d=(float)$r['debit'];$c=(float)$r['credit'];$balance += $normal==='Credit' ? ($c-$d) : ($d-$c);$r['running_balance']=$balance;$periodDebit+=$d;$periodCredit+=$c;}unset($r);
    $closing=$balance;
}
if(!$errors && $selected && ($_GET['export']??'')==='csv'){
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="NWTC_General_Ledger_'.$selected['account_code'].'_'.$from.'_'.$to.'.csv"');
    $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['NEXTWAVE TECH-CONN CORPORATION','GENERAL LEDGER']);
    fputcsv($out,['Account',$selected['account_code'].' - '.$selected['account_name']]);
    fputcsv($out,['Period',$from.' to '.$to]);
    fputcsv($out,['Date','Journal No.','Description','Debit','Credit','Running Balance','Balance Side']);
    fputcsv($out,['','', 'Opening Balance', '', '', number_format(abs($opening),2,'.',''),$opening<0?($selected['normal_balance']==='Debit'?'Cr':'Dr'):$selected['normal_balance']]);
    foreach($rows as $r){$side=$r['running_balance']<0?($selected['normal_balance']==='Debit'?'Cr':'Dr'):$selected['normal_balance'];fputcsv($out,[$r['journal_date'],$r['journal_no'],$r['line_description']?:$r['description'],number_format((float)$r['debit'],2,'.',''),number_format((float)$r['credit'],2,'.',''),number_format(abs((float)$r['running_balance']),2,'.',''),$side]);}
    fputcsv($out,['','','Period totals',number_format($periodDebit,2,'.',''),number_format($periodCredit,2,'.',''),'','']);
    fclose($out);exit;
}
function ledger_money(float $n): string {return '₱'.number_format(abs($n),2);}
function ledger_side(float $balance,string $normal): string {return $balance<0?($normal==='Debit'?'Cr':'Dr'):$normal;}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>General Ledger | NEXTWAVE FMS</title><link rel="stylesheet" href="../assets/css/styles.css">
<style>
.l-panel{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:18px;margin:16px 0}.l-filter{display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:12px;align-items:end}.l-filter label{display:block;font-size:13px;margin-bottom:5px}.l-filter input,.l-filter select{width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;background:var(--panel);color:var(--text)}.l-kpis{display:grid;grid-template-columns:repeat(4,minmax(130px,1fr));gap:12px;margin:14px 0}.l-kpi{border:1px solid var(--border);border-radius:10px;padding:14px}.l-kpi small{display:block;color:var(--muted)}.l-kpi strong{font-size:20px}.l-num{text-align:right;white-space:nowrap}.l-message{padding:12px;background:#fef2f2;color:#b91c1c;border-radius:8px;margin:12px 0}.l-actions{display:flex;gap:8px;flex-wrap:wrap}.l-muted{color:var(--muted)}@media(max-width:850px){.l-filter{grid-template-columns:1fr 1fr}.l-filter .wide{grid-column:1/-1}.l-kpis{grid-template-columns:repeat(2,1fr)}.table-wrap{overflow-x:auto}}@media print{.sidebar,.topbar,.no-print,.footer{display:none!important}.main{margin:0!important}.content{padding:0!important}.l-panel{border:0}}
</style></head><body data-module-base="../modules/"><div class="app">
<?php require __DIR__.'/sidebar.php';?><main class="main"><header class="topbar"><div class="topbar-left"><strong>General Ledger</strong><span class="breadcrumb">Accounting</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'User');?></span><a href="../logout.php">Sign out</a></div></header>
<div class="content"><div class="page-head"><div><h1>General Ledger</h1><p>Account-by-account history, opening balance, posted activity, and running balance.</p></div><button class="btn secondary no-print" onclick="window.print()">Print</button></div>
<?php foreach($errors as $error):?><div class="l-message"><?php echo e($error);?></div><?php endforeach;?>
<section class="l-panel no-print"><form method="get" class="l-filter"><div class="wide"><label>Account</label><select name="account_id"><option value="0">All accounts — Account summary</option><?php foreach($accounts as $a):?><option value="<?php echo (int)$a['id'];?>" <?php echo $accountId===(int)$a['id']?'selected':'';?>><?php echo e($a['account_code'].' — '.$a['account_name'].' ('.$a['account_type'].')');?></option><?php endforeach;?></select></div><div><label>From</label><input type="date" name="from" value="<?php echo e($from);?>"></div><div><label>To</label><input type="date" name="to" value="<?php echo e($to);?>"></div><div class="l-actions"><button class="btn">Apply</button><a class="btn secondary" href="ledger.php">Reset</a></div></form></section>
<?php if(!$errors && $selected):?>
<div class="l-panel"><div class="page-head"><div><h2><?php echo e($selected['account_code'].' — '.$selected['account_name']);?></h2><p class="l-muted"><?php echo e($selected['account_type'].' · Normal balance: '.$selected['normal_balance'].' · '.$from.' to '.$to);?></p></div><a class="btn secondary no-print" href="<?php echo e('ledger.php?'.http_build_query(['account_id'=>$accountId,'from'=>$from,'to'=>$to,'export'=>'csv']));?>">Export CSV</a></div>
<div class="l-kpis"><div class="l-kpi"><small>Opening balance</small><strong><?php echo ledger_money($opening).' '.ledger_side($opening,$selected['normal_balance']);?></strong></div><div class="l-kpi"><small>Period debits</small><strong><?php echo ledger_money($periodDebit);?></strong></div><div class="l-kpi"><small>Period credits</small><strong><?php echo ledger_money($periodCredit);?></strong></div><div class="l-kpi"><small>Closing balance</small><strong><?php echo ledger_money($closing).' '.ledger_side($closing,$selected['normal_balance']);?></strong></div></div>
<div class="table-wrap"><table><thead><tr><th>Date</th><th>Journal No.</th><th>Description / Particulars</th><th class="l-num">Debit</th><th class="l-num">Credit</th><th class="l-num">Running balance</th></tr></thead><tbody><tr><td colspan="5"><strong>Opening Balance</strong></td><td class="l-num"><strong><?php echo ledger_money($opening).' '.ledger_side($opening,$selected['normal_balance']);?></strong></td></tr><?php if(!$rows):?><tr><td colspan="6" class="l-muted">No posted activity for this account in the selected period.</td></tr><?php endif;?><?php foreach($rows as $r):?><tr><td><?php echo e($r['journal_date']);?></td><td><a href="journal.php?view=<?php echo (int)$r['id'];?>"><?php echo e($r['journal_no']);?></a></td><td><?php echo e($r['line_description']?:$r['description']);?><?php if($r['source_type']):?><br><small class="l-muted"><?php echo e($r['source_type']);?> #<?php echo (int)$r['source_id'];?></small><?php endif;?></td><td class="l-num"><?php echo (float)$r['debit']?number_format((float)$r['debit'],2):'—';?></td><td class="l-num"><?php echo (float)$r['credit']?number_format((float)$r['credit'],2):'—';?></td><td class="l-num"><?php echo ledger_money((float)$r['running_balance']).' '.ledger_side((float)$r['running_balance'],$selected['normal_balance']);?></td></tr><?php endforeach;?></tbody><tfoot><tr><th colspan="3" class="l-num">Period totals</th><th class="l-num"><?php echo number_format($periodDebit,2);?></th><th class="l-num"><?php echo number_format($periodCredit,2);?></th><th class="l-num"><?php echo ledger_money($closing).' '.ledger_side($closing,$selected['normal_balance']);?></th></tr></tfoot></table></div><p class="l-muted">Only entries with Posted status are included. Reversed original entries are excluded; their posted reversing entries remain in the ledger.</p></div>
<?php elseif(!$errors):?><section class="l-panel"><h2>Account Balances as of <?php echo e($to);?></h2><p class="l-muted">Balances include posted journal activity up to the selected To date. Draft entries are excluded.</p><div class="table-wrap"><table><thead><tr><th>Account code</th><th>Account name</th><th>Type</th><th class="l-num">Debits</th><th class="l-num">Credits</th><th class="l-num">Balance</th></tr></thead><tbody><?php if(!$summary):?><tr><td colspan="6">No active accounts found.</td></tr><?php endif;?><?php foreach($summary as $a):$net=$a['normal_balance']==='Credit'?(float)$a['credit']-(float)$a['debit']:(float)$a['debit']-(float)$a['credit'];?><tr><td><?php echo e($a['account_code']);?></td><td><a href="<?php echo e('ledger.php?'.http_build_query(['account_id'=>$a['id'],'from'=>$from,'to'=>$to]));?>"><?php echo e($a['account_name']);?></a></td><td><?php echo e($a['account_type']);?></td><td class="l-num"><?php echo number_format((float)$a['debit'],2);?></td><td class="l-num"><?php echo number_format((float)$a['credit'],2);?></td><td class="l-num"><?php echo ledger_money($net).' '.ledger_side($net,$a['normal_balance']);?></td></tr><?php endforeach;?></tbody></table></div></section><?php endif;?>
<div class="footer">NEXTWAVE FMS · General Ledger · Source: Posted journal entries only</div></div></main></div><script src="../assets/js/app.js"></script></body></html>

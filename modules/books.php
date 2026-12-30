<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$errors = [];
$from = trim((string)($_GET['from'] ?? date('Y-m-01')));
$to = trim((string)($_GET['to'] ?? date('Y-m-d')));
$book = trim((string)($_GET['book'] ?? 'journal'));
$q = trim((string)($_GET['q'] ?? ''));
$allowedBooks = ['journal','receipts','disbursements','petty_cash','ledger'];
if (!in_array($book, $allowedBooks, true)) $book = 'journal';
foreach (['from'=>$from,'to'=>$to] as $label=>$date) {
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) $errors[] = 'Enter valid From and To dates.';
}
if (!$errors && $from > $to) $errors[] = 'The From date cannot be later than the To date.';

$rows=[]; $totals=['debit'=>0.0,'credit'=>0.0]; $entryCount=0;
$bookTitles = [
 'journal'=>'General Journal',
 'receipts'=>'Cash Receipts Book',
 'disbursements'=>'Cash Disbursements Book',
 'petty_cash'=>'Petty Cash Book',
 'ledger'=>'General Ledger Summary'
];
$voucherTypes = [
 'receipts'=>['Cash Collection','Check Collection'],
 'disbursements'=>['Cash Disbursement','Check Disbursement'],
 'petty_cash'=>['Petty Cash','Revolving Fund']
];

if (!$errors && $book !== 'ledger') {
    $where = ["j.status='Posted'",'j.journal_date BETWEEN ? AND ?'];
    $params=[$from,$to];
    if (isset($voucherTypes[$book])) {
        $marks=implode(',',array_fill(0,count($voucherTypes[$book]),'?'));
        $where[]="v.voucher_type IN ($marks)";
        array_push($params,...$voucherTypes[$book]);
        $where[]="j.source_type='Voucher'";
    }
    if ($q!=='') {
        $where[] = "(j.journal_no LIKE ? OR j.description LIKE ? OR IFNULL(v.voucher_no, '') LIKE ? OR IFNULL(v.payee, '') LIKE ? OR IFNULL(v.reference_no, '') LIKE ? OR coa.account_code LIKE ? OR coa.account_name LIKE ? OR IFNULL(jl.line_description, '') LIKE ?)";
        $like='%'.$q.'%'; array_push($params,$like,$like,$like,$like,$like,$like,$like,$like);
    }
    $sql="SELECT j.id journal_id,j.journal_no,j.journal_date,j.description journal_description,j.source_type,j.source_id,
                 v.voucher_no,v.voucher_type,v.payee,v.reference_no voucher_reference,v.payment_method,
                 jl.id line_id,jl.line_description,jl.debit,jl.credit,coa.account_code,coa.account_name,coa.account_type
          FROM journal_entries j
          JOIN journal_lines jl ON jl.journal_id=j.id
          JOIN chart_of_accounts coa ON coa.id=jl.account_id
          LEFT JOIN vouchers v ON j.source_type='Voucher' AND v.id=j.source_id
          WHERE ".implode(' AND ',$where)."
          ORDER BY j.journal_date,j.journal_no,jl.id";
    $stmt=$pdo->prepare($sql); $stmt->execute($params); $rows=$stmt->fetchAll();
    $entryIds=[];
    foreach($rows as $r){$totals['debit']+=(float)$r['debit'];$totals['credit']+=(float)$r['credit'];$entryIds[(int)$r['journal_id']]=true;}
    $entryCount=count($entryIds);
} elseif (!$errors) {
    $sql="SELECT coa.id,coa.account_code,coa.account_name,coa.account_type,coa.normal_balance,
                 COALESCE(SUM(jl.debit),0) debit,COALESCE(SUM(jl.credit),0) credit
          FROM chart_of_accounts coa
          LEFT JOIN journal_lines jl ON jl.account_id=coa.id
          LEFT JOIN journal_entries j ON j.id=jl.journal_id AND j.status='Posted' AND j.journal_date BETWEEN ? AND ?
          WHERE coa.is_active=1
          GROUP BY coa.id,coa.account_code,coa.account_name,coa.account_type,coa.normal_balance
          ORDER BY coa.account_code";
    $stmt=$pdo->prepare($sql); $stmt->execute([$from,$to]); $rows=$stmt->fetchAll();
    foreach($rows as $r){$totals['debit']+=(float)$r['debit'];$totals['credit']+=(float)$r['credit'];}
    if($q!=='') $rows=array_values(array_filter($rows,fn($r)=>stripos($r['account_code'],$q)!==false||stripos($r['account_name'],$q)!==false));
}

if (!$errors && ($_GET['export']??'')==='csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="NWTC_'.$book.'_book_'.$from.'_to_'.$to.'.csv"');
    $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['NEXTWAVE TECH-CONN CORPORATION',$bookTitles[$book]]);
    fputcsv($out,['Period',$from.' to '.$to]);
    if($book==='ledger'){
        fputcsv($out,['Account Code','Account Name','Account Type','Debit','Credit','Net Balance','Normal Balance']);
        foreach($rows as $r){$net=(float)$r['debit']-(float)$r['credit'];fputcsv($out,[$r['account_code'],$r['account_name'],$r['account_type'],number_format((float)$r['debit'],2,'.',''),number_format((float)$r['credit'],2,'.',''),number_format($net,2,'.',''),$r['normal_balance']]);}
    } else {
        fputcsv($out,['Date','Journal No.','Voucher No.','Payee / Description','Reference','Account Code','Account Name','Debit','Credit','Source']);
        foreach($rows as $r){fputcsv($out,[$r['journal_date'],$r['journal_no'],$r['voucher_no'],$r['payee']?:($r['line_description']?:$r['journal_description']),$r['voucher_reference'],$r['account_code'],$r['account_name'],number_format((float)$r['debit'],2,'.',''),number_format((float)$r['credit'],2,'.',''),$r['source_type']]);}
    }
    fputcsv($out,['TOTAL','','','','','', '',number_format($totals['debit'],2,'.',''),number_format($totals['credit'],2,'.','')]);
    fclose($out); exit;
}
function books_money(float $n): string {return '₱'.number_format($n,2);}
$balanced=abs($totals['debit']-$totals['credit'])<0.005;
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Books of Accounts | NEXTWAVE FMS</title><link rel="stylesheet" href="../assets/css/styles.css">
<style>
.bk-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0}.bk-tabs a{padding:9px 13px;border:1px solid var(--border);border-radius:9px;text-decoration:none;color:var(--text)}.bk-tabs a.active{background:var(--primary);color:white;border-color:var(--primary)}
.bk-panel{border:1px solid var(--border);border-radius:12px;background:var(--panel);padding:16px;margin:14px 0}.bk-filter{display:flex;gap:12px;align-items:end;flex-wrap:wrap}.bk-filter label{display:block;font-size:13px;margin-bottom:5px}.bk-filter input{padding:9px;border:1px solid var(--border);border-radius:8px;background:var(--panel);color:var(--text)}
.bk-kpis{display:grid;grid-template-columns:repeat(3,minmax(130px,1fr));gap:12px;margin:14px 0}.bk-kpi{border:1px solid var(--border);border-radius:10px;padding:13px}.bk-kpi small{display:block;color:var(--muted)}.bk-kpi strong{font-size:20px}.bk-num{text-align:right;white-space:nowrap}.bk-note{color:var(--muted);font-size:13px}.bk-status{padding:11px;border-radius:8px;margin:12px 0;background:rgba(34,197,94,.10)}
@media(max-width:720px){.bk-kpis{grid-template-columns:1fr}.table-wrap{overflow-x:auto}}@media print{.sidebar,.topbar,.no-print,.footer{display:none!important}.main{margin:0!important}.content{padding:0!important}.bk-panel{border:0}}
</style></head><body data-module-base="../modules/"><div class="app">
<?php require __DIR__.'/sidebar.php'; ?>
<main class="main"><header class="topbar"><div class="topbar-left"><strong>Books of Accounts</strong><span class="breadcrumb">Accounting</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'User');?></span><a href="../logout.php">Sign out</a></div></header>
<div class="content"><div class="page-head"><div><h1>Books of Accounts</h1><p>Official accounting books generated from posted journal transactions. Draft and unposted vouchers are excluded.</p></div><div class="no-print"><button class="btn secondary" onclick="window.print()">Print</button></div></div>
<?php foreach($errors as $error):?><div class="bk-status" style="background:rgba(239,68,68,.12)"><?php echo e($error);?></div><?php endforeach;?>
<?php if(!$errors):?>
<nav class="bk-tabs no-print"><?php foreach($bookTitles as $key=>$title):?><a class="<?php echo $book===$key?'active':'';?>" href="<?php echo e('books.php?'.http_build_query(['book'=>$key,'from'=>$from,'to'=>$to]));?>"><?php echo e($title);?></a><?php endforeach;?></nav>
<form class="bk-panel bk-filter no-print" method="get"><input type="hidden" name="book" value="<?php echo e($book);?>"><div><label for="from">From</label><input id="from" type="date" name="from" value="<?php echo e($from);?>" required></div><div><label for="to">To</label><input id="to" type="date" name="to" value="<?php echo e($to);?>" required></div><div><label for="q">Search</label><input id="q" name="q" value="<?php echo e($q);?>" placeholder="Journal, payee, account..."></div><div><button class="btn" type="submit">Apply Filters</button></div><div><a class="btn secondary" href="<?php echo e('books.php?'.http_build_query(['book'=>$book,'from'=>date('Y-m-01'),'to'=>date('Y-m-d')]));?>">Reset</a></div><div><a class="btn secondary" href="<?php echo e('books.php?'.http_build_query(['book'=>$book,'from'=>$from,'to'=>$to,'q'=>$q,'export'=>'csv']));?>">Export CSV</a></div></form>
<div class="page-head"><div><h2><?php echo e($bookTitles[$book]);?></h2><p class="bk-note">Period: <?php echo e($from);?> to <?php echo e($to);?> · Philippine Peso (PHP)</p></div></div>
<?php if($book!=='ledger'):?>
<div class="bk-kpis"><div class="bk-kpi"><small>Posted journal entries</small><strong><?php echo number_format($entryCount);?></strong></div><div class="bk-kpi"><small>Total debits</small><strong><?php echo books_money($totals['debit']);?></strong></div><div class="bk-kpi"><small>Total credits</small><strong><?php echo books_money($totals['credit']);?></strong></div></div>
<div class="bk-status"><?php echo $balanced?'The displayed book is balanced.':'Warning: displayed debit and credit totals differ. Check source journals.';?> <span class="bk-note">Each journal is shown by its individual account line.</span></div>
<div class="bk-panel"><div class="table-wrap"><table><thead><tr><th>Date</th><th>Journal No.</th><th>Voucher / Payee</th><th>Reference</th><th>Account</th><th>Particulars</th><th class="bk-num">Debit</th><th class="bk-num">Credit</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="8" class="bk-note">No posted transactions found for this book and date range.</td></tr><?php endif;?>
<?php foreach($rows as $r):?><tr><td><?php echo e($r['journal_date']);?></td><td><a href="journal.php?view=<?php echo (int)$r['journal_id'];?>"><?php echo e($r['journal_no']);?></a></td><td><?php echo e(($r['voucher_no']?$r['voucher_no'].' · ':'').($r['payee']?:$r['journal_description']));?></td><td><?php echo e($r['voucher_reference']??'');?></td><td><?php echo e($r['account_code'].' · '.$r['account_name']);?></td><td><?php echo e($r['line_description']?:$r['journal_description']);?></td><td class="bk-num"><?php echo (float)$r['debit']?number_format((float)$r['debit'],2):'—';?></td><td class="bk-num"><?php echo (float)$r['credit']?number_format((float)$r['credit'],2):'—';?></td></tr><?php endforeach;?>
</tbody><tfoot><tr><th colspan="6" class="bk-num">TOTAL</th><th class="bk-num"><?php echo number_format($totals['debit'],2);?></th><th class="bk-num"><?php echo number_format($totals['credit'],2);?></th></tr></tfoot></table></div></div>
<?php else:?>
<div class="bk-kpis"><div class="bk-kpi"><small>Period debits</small><strong><?php echo books_money($totals['debit']);?></strong></div><div class="bk-kpi"><small>Period credits</small><strong><?php echo books_money($totals['credit']);?></strong></div><div class="bk-kpi"><small>Net movement (debit less credit)</small><strong><?php echo books_money($totals['debit']-$totals['credit']);?></strong></div></div>
<div class="bk-panel"><div class="table-wrap"><table><thead><tr><th>Account Code</th><th>Account Name</th><th>Type</th><th>Normal Balance</th><th class="bk-num">Debits</th><th class="bk-num">Credits</th><th class="bk-num">Net Movement</th></tr></thead><tbody>
<?php if(!$rows):?><tr><td colspan="7">No active accounts found.</td></tr><?php endif;?>
<?php foreach($rows as $r):$net=(float)$r['debit']-(float)$r['credit'];?><tr><td><?php echo e($r['account_code']);?></td><td><a href="<?php echo e('ledger.php?'.http_build_query(['account_id'=>$r['id'],'from'=>$from,'to'=>$to]));?>"><?php echo e($r['account_name']);?></a></td><td><?php echo e($r['account_type']);?></td><td><?php echo e($r['normal_balance']);?></td><td class="bk-num"><?php echo number_format((float)$r['debit'],2);?></td><td class="bk-num"><?php echo number_format((float)$r['credit'],2);?></td><td class="bk-num"><?php echo books_money(abs($net)).($net>=0?' Dr':' Cr');?></td></tr><?php endforeach;?>
</tbody></table></div></div>
<?php endif;?>
<div class="bk-panel"><strong>Subsidiary Ledgers — not yet available</strong><p class="bk-note">The current database schema does not connect individual journal lines to a customer, supplier, employee, or area-operator subledger. This module therefore does not fabricate subsidiary balances. To implement reliable Accounts Receivable and Accounts Payable subsidiary ledgers, the transaction schema must include counterparty IDs, document references, due dates, and settlement/application links.</p></div>
<?php endif;?>
<div class="footer">NEXTWAVE FMS · Books of Accounts · Generated from posted journal entries</div></div></main></div><script src="../assets/js/app.js"></script></body></html>

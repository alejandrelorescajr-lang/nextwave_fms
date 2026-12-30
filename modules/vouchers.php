<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$canApprove = in_array($_SESSION['role'] ?? '', ['Administrator','Finance Manager','Accountant'], true);
$errors = [];
$success = '';
$money = static fn($v) => number_format((float)$v, 2);
$voucherTypes = ['Cash Collection'=>'CRV','Check Collection'=>'CCV','Cash Disbursement'=>'CDV','Check Disbursement'=>'CKDV','Petty Cash'=>'PCDV','Revolving Fund'=>'RFDV','General Journal'=>'GJV'];

function nw_voucher_number(PDO $pdo, string $type, string $date, array $prefixes): string {
    $prefix = $prefixes[$type] ?? 'VCH';
    $year = date('Y', strtotime($date));
    // Random suffix avoids duplicate numbers when two encoders save concurrently.
    for ($i=0; $i<8; $i++) {
        $number = sprintf('%s-%s-%s', $prefix, $year, strtoupper(bin2hex(random_bytes(3))));
        $q = $pdo->prepare('SELECT 1 FROM vouchers WHERE voucher_no=?');
        $q->execute([$number]);
        if (!$q->fetchColumn()) return $number;
    }
    throw new RuntimeException('Unable to generate a unique voucher number. Please try again.');
}

function nw_voucher_lines_from_post(PDO $pdo, array $post, bool $requireBalanced): array {
    $ids = $post['account_id'] ?? [];
    $descs = $post['line_description'] ?? [];
    $debits = $post['debit'] ?? [];
    $credits = $post['credit'] ?? [];
    if (!is_array($ids) || !is_array($descs) || !is_array($debits) || !is_array($credits)) {
        throw new RuntimeException('Invalid accounting line data.');
    }
    $lines=[]; $totalDebit=0.0; $totalCredit=0.0;
    $accountQ=$pdo->prepare('SELECT id,account_code,account_name FROM chart_of_accounts WHERE id=? AND is_active=1 AND is_header=0');
    $count=max(count($ids),count($descs),count($debits),count($credits));
    for ($i=0; $i<$count; $i++) {
        $accountId=(int)($ids[$i]??0); $debit=round((float)($debits[$i]??0),2); $credit=round((float)($credits[$i]??0),2);
        $desc=trim((string)($descs[$i]??''));
        if ($accountId===0 && $debit==0.0 && $credit==0.0 && $desc==='') continue;
        if ($accountId<=0) throw new RuntimeException('Select an account for every accounting line.');
        if ($debit<0 || $credit<0 || ($debit>0 && $credit>0) || ($debit==0.0 && $credit==0.0)) throw new RuntimeException('Each line must contain either a positive debit or a positive credit, not both.');
        $accountQ->execute([$accountId]); $account=$accountQ->fetch();
        if (!$account) throw new RuntimeException('An account is inactive, a header account, or does not exist.');
        $lines[]=['account_id'=>$accountId,'description'=>$desc,'debit'=>$debit,'credit'=>$credit,'account'=>$account];
        $totalDebit += $debit; $totalCredit += $credit;
    }
    if ($requireBalanced) {
        if (count($lines)<2) throw new RuntimeException('At least two accounting lines are required before submission.');
        if (abs($totalDebit-$totalCredit)>0.005) throw new RuntimeException('Voucher is not balanced. Total debit and total credit must be equal.');
    }
    return ['lines'=>$lines,'debit'=>round($totalDebit,2),'credit'=>round($totalCredit,2)];
}

try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        verify_csrf();
        $action=(string)($_POST['action']??'');
        $id=(int)($_POST['voucher_id']??0);

        if (in_array($action,['save_draft','submit_voucher','update_draft'],true)) {
            $type=trim((string)($_POST['voucher_type']??''));
            $date=trim((string)($_POST['transaction_date']??''));
            $payee=trim((string)($_POST['payee']??''));
            if (!isset($voucherTypes[$type])) throw new RuntimeException('Select a valid voucher type.');
            $dt=DateTime::createFromFormat('Y-m-d',$date);
            if (!$dt || $dt->format('Y-m-d')!==$date) throw new RuntimeException('Enter a valid transaction date.');
            if ($payee==='') throw new RuntimeException('Payee / customer / supplier is required.');
            $lineData=nw_voucher_lines_from_post($pdo,$_POST,$action==='submit_voucher');
            $gross=$lineData['debit'];
            if ($gross<=0 && $action==='submit_voucher') throw new RuntimeException('Enter accounting lines with a positive amount.');
            $vat=round((float)($_POST['vat_amount']??0),2); $wt=round((float)($_POST['withholding_tax']??0),2);
            if ($vat<0 || $wt<0) throw new RuntimeException('VAT and withholding tax cannot be negative.');
            $pdo->beginTransaction();
            if ($id>0) {
                $lock=$pdo->prepare('SELECT * FROM vouchers WHERE id=? FOR UPDATE'); $lock->execute([$id]); $existing=$lock->fetch();
                if (!$existing || !in_array($existing['status'],['Draft','Rejected'],true)) throw new RuntimeException('Only Draft or Rejected vouchers may be edited.');
                $status=$action==='submit_voucher'?'Submitted':'Draft';
                $q=$pdo->prepare('UPDATE vouchers SET voucher_type=?,transaction_date=?,payee=?,tin=?,reference_no=?,payment_method=?,vat_classification=?,gross_amount=?,vat_amount=?,withholding_tax=?,atc_code=?,description=?,status=? WHERE id=?');
                $q->execute([$type,$date,$payee,trim((string)($_POST['tin']??''))?:null,trim((string)($_POST['reference_no']??''))?:null,trim((string)($_POST['payment_method']??''))?:null,trim((string)($_POST['vat_classification']??''))?:null,$gross,$vat,$wt,trim((string)($_POST['atc_code']??''))?:null,trim((string)($_POST['description']??''))?:null,$status,$id]);
                $pdo->prepare('DELETE FROM voucher_lines WHERE voucher_id=?')->execute([$id]);
                $voucherId=$id; $number=$existing['voucher_no'];
                audit('UPDATE','vouchers',$id,['voucher_no'=>$number,'status'=>$status]);
            } else {
                $status=$action==='submit_voucher'?'Submitted':'Draft';
                $number=nw_voucher_number($pdo,$type,$date,$voucherTypes);
                $q=$pdo->prepare('INSERT INTO vouchers(voucher_no,voucher_type,transaction_date,payee,tin,reference_no,payment_method,vat_classification,gross_amount,vat_amount,withholding_tax,atc_code,description,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $q->execute([$number,$type,$date,$payee,trim((string)($_POST['tin']??''))?:null,trim((string)($_POST['reference_no']??''))?:null,trim((string)($_POST['payment_method']??''))?:null,trim((string)($_POST['vat_classification']??''))?:null,$gross,$vat,$wt,trim((string)($_POST['atc_code']??''))?:null,trim((string)($_POST['description']??''))?:null,$status,(int)$_SESSION['user_id']]);
                $voucherId=(int)$pdo->lastInsertId();
                audit('CREATE','vouchers',$voucherId,['voucher_no'=>$number,'status'=>$status]);
            }
            if ($action==='submit_voucher' && count($lineData['lines'])<2) throw new RuntimeException('At least two accounting lines are required before submission.');
            $ins=$pdo->prepare('INSERT INTO voucher_lines(voucher_id,account_id,description,debit,credit) VALUES(?,?,?,?,?)');
            foreach($lineData['lines'] as $line) $ins->execute([$voucherId,$line['account_id'],$line['description']?:null,$line['debit'],$line['credit']]);
            $pdo->commit();
            header('Location: vouchers.php?view='.$voucherId.'&saved=1'); exit;
        }

        if ($action==='approve' || $action==='reject') {
            if (!$canApprove) throw new RuntimeException('Only an Administrator, Finance Manager, or Accountant may approve or reject vouchers.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM vouchers WHERE id=? FOR UPDATE'); $q->execute([$id]); $v=$q->fetch();
            if (!$v || $v['status']!=='Submitted') throw new RuntimeException('Only submitted vouchers can be approved or rejected.');
            $newStatus=$action==='approve'?'Approved':'Rejected';
            $pdo->prepare('UPDATE vouchers SET status=?,approved_by=? WHERE id=?')->execute([$newStatus,(int)$_SESSION['user_id'],$id]);
            audit(strtoupper($action),'vouchers',$id,['voucher_no'=>$v['voucher_no']]);
            $pdo->commit(); header('Location: vouchers.php?view='.$id.'&updated=1'); exit;
        }

        if ($action==='post') {
            if (!$canApprove) throw new RuntimeException('You do not have permission to post vouchers.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM vouchers WHERE id=? FOR UPDATE'); $q->execute([$id]); $v=$q->fetch();
            if (!$v || $v['status']!=='Approved') throw new RuntimeException('Only approved vouchers can be posted.');
            $lq=$pdo->prepare('SELECT vl.*,coa.account_code,coa.account_name FROM voucher_lines vl JOIN chart_of_accounts coa ON coa.id=vl.account_id WHERE vl.voucher_id=?');
            $lq->execute([$id]); $lines=$lq->fetchAll(); $debit=0.0; $credit=0.0;
            foreach($lines as $line){$debit+=(float)$line['debit'];$credit+=(float)$line['credit'];}
            if (count($lines)<2 || abs($debit-$credit)>0.005 || $debit<=0) throw new RuntimeException('Posting blocked: voucher lines are missing or not balanced.');
            $journalNo='JV-'.$v['transaction_date'].'-'.strtoupper(bin2hex(random_bytes(3)));
            $jq=$pdo->prepare("INSERT INTO journal_entries(journal_no,journal_date,description,source_type,source_id,status,created_by,posted_by) VALUES(?,?,?,'Voucher',?,'Posted',?,?)");
            $jq->execute([$journalNo,$v['transaction_date'],'Voucher '.$v['voucher_no'].' — '.$v['payee'],$id,(int)$_SESSION['user_id'],(int)$_SESSION['user_id']]);
            $journalId=(int)$pdo->lastInsertId();
            $ji=$pdo->prepare('INSERT INTO journal_lines(journal_id,account_id,line_description,debit,credit) VALUES(?,?,?,?,?)');
            foreach($lines as $line) $ji->execute([$journalId,$line['account_id'],$line['description']?:$v['description'],$line['debit'],$line['credit']]);
            $pdo->prepare("UPDATE vouchers SET status='Posted',posted_at=NOW() WHERE id=?")->execute([$id]);
            audit('POST','vouchers',$id,['voucher_no'=>$v['voucher_no'],'journal_no'=>$journalNo,'journal_id'=>$journalId]);
            $pdo->commit(); header('Location: vouchers.php?view='.$id.'&posted=1'); exit;
        }

        if ($action==='void') {
            if (!$canApprove) throw new RuntimeException('Only authorized finance users may void vouchers.');
            $pdo->beginTransaction(); $q=$pdo->prepare('SELECT * FROM vouchers WHERE id=? FOR UPDATE'); $q->execute([$id]); $v=$q->fetch();
            if (!$v || !in_array($v['status'],['Draft','Submitted','Rejected','Approved'],true)) throw new RuntimeException('This voucher cannot be voided. Posted vouchers require a formal reversing journal.');
            $pdo->prepare("UPDATE vouchers SET status='Voided' WHERE id=?")->execute([$id]); audit('VOID','vouchers',$id,['voucher_no'=>$v['voucher_no']]);
            $pdo->commit(); header('Location: vouchers.php?view='.$id.'&updated=1'); exit;
        }
        throw new RuntimeException('Unknown voucher action.');
    }
} catch(Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $errors[]=$ex->getMessage();
}

$accounts=$pdo->query("SELECT id,account_code,account_name,account_type FROM chart_of_accounts WHERE is_active=1 AND is_header=0 ORDER BY account_code")->fetchAll();
$filters=[]; $params=[];
$search=trim((string)($_GET['q']??'')); $statusFilter=trim((string)($_GET['status']??'')); $typeFilter=trim((string)($_GET['type']??''));
$sql='SELECT v.*,u.name AS creator_name,au.name AS approver_name FROM vouchers v LEFT JOIN users u ON u.id=v.created_by LEFT JOIN users au ON au.id=v.approved_by WHERE 1=1';
if($search!==''){$sql.=' AND (v.voucher_no LIKE ? OR v.payee LIKE ? OR v.reference_no LIKE ? OR v.description LIKE ?)';$like='%'.$search.'%';array_push($params,$like,$like,$like,$like);}
if($statusFilter!==''){$sql.=' AND v.status=?';$params[]=$statusFilter;}
if($typeFilter!==''){$sql.=' AND v.voucher_type=?';$params[]=$typeFilter;}
$sql.=' ORDER BY v.transaction_date DESC,v.id DESC LIMIT 300';$listQ=$pdo->prepare($sql);$listQ->execute($params);$vouchers=$listQ->fetchAll();
$selectedId=(int)($_GET['view']??$_GET['edit']??0);$selected=null;$selectedLines=[];
if($selectedId){$q=$pdo->prepare('SELECT v.*,u.name AS creator_name,au.name AS approver_name FROM vouchers v LEFT JOIN users u ON u.id=v.created_by LEFT JOIN users au ON au.id=v.approved_by WHERE v.id=?');$q->execute([$selectedId]);$selected=$q->fetch();if($selected){$l=$pdo->prepare('SELECT vl.*,coa.account_code,coa.account_name FROM voucher_lines vl JOIN chart_of_accounts coa ON coa.id=vl.account_id WHERE vl.voucher_id=? ORDER BY vl.id');$l->execute([$selectedId]);$selectedLines=$l->fetchAll();}}
$editMode=isset($_GET['edit']) && $selected && in_array($selected['status'],['Draft','Rejected'],true);
$editVoucher=$editMode?$selected:null;$editLines=$editMode?$selectedLines:[];
$counts=$pdo->query("SELECT COUNT(*) total, SUM(status='Draft') drafts, SUM(status='Submitted') submitted, SUM(status='Approved') approved, SUM(status='Posted') posted, SUM(status='Voided') voided FROM vouchers")->fetch() ?: [];
$sumPosted=(float)$pdo->query("SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted'")->fetchColumn();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Voucher Management | NEXTWAVE FMS</title><link rel="stylesheet" href="../assets/css/styles.css"><style>
.vstats{display:grid;grid-template-columns:repeat(5,minmax(130px,1fr));gap:12px;margin:18px 0}.vstat{padding:15px;border:1px solid var(--border);border-radius:12px;background:var(--panel)}.vstat small{display:block;color:var(--muted)}.vstat strong{font-size:23px}.vform-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.vform-grid .wide{grid-column:1/-1}.line-table input,.line-table select{min-width:90px;width:100%;padding:8px}.line-table .account-select{min-width:250px}.line-table td{padding:6px}.line-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.pill{display:inline-block;border-radius:20px;padding:4px 9px;font-size:12px;background:rgba(100,116,139,.15)}.status-Draft{color:#64748b}.status-Submitted{color:#2563eb}.status-Approved{color:#0d9488}.status-Posted{color:#16a34a}.status-Rejected,.status-Voided{color:#dc2626}.vtoolbar{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.vtoolbar form{display:flex;gap:8px;flex-wrap:wrap}.vtoolbar input,.vtoolbar select{min-width:150px}.detail-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.detail-grid small{display:block;color:var(--muted)}.right{text-align:right}.muted-note{color:var(--muted);font-size:12px}@media(max-width:850px){.vstats{grid-template-columns:repeat(2,1fr)}.vform-grid,.detail-grid{grid-template-columns:1fr}.vform-grid .wide{grid-column:auto}.table-wrap{overflow-x:auto}}@media print{.sidebar,.topbar,.no-print,.footer{display:none!important}.main{margin:0!important}.content{padding:0!important}.panel{box-shadow:none!important;border:0!important}.app{display:block!important}}
</style></head><body><div class="app">
<aside class="sidebar"><div class="brand"><div class="brand-title"><div class="logo">NW</div>NEXTWAVE</div><small>Financial Management System</small></div><nav class="nav">
<div class="nav-label">Workspace</div><a href="../index.php"><span class="icon">▦</span><span>Dashboard</span></a>
<a class="active" href="dashboard_entry.php" data-page="dashboard"><span class="icon">▦</span>Data Entry</a>
<a class="active" href="role_dashboards.php" data-page="dashboard"><span class="icon">▦</span>Workload</a>
<a class="active" href="export_center.php" data-page="dashboard"><span class="icon">▦</span>Lists</a>
<div class="nav-label">Process &amp; Controls</div><a class="active" href="workflow.php"><span class="icon">⇢</span><span>Workflow Diagram</span></a>
<div class="nav-label">Transactions</div><a class="active" href="vouchers.php"><span class="icon">▤</span><span>Voucher Management</span></a><a href="journal.php"><span class="icon">≡</span><span>Journal Entries</span></a>
<div class="nav-label">Operations &amp; Treasury</div><a href="receivables.php"><span class="icon">₱</span><span>Receivables &amp; Payables</span></a><a href="banking.php"><span class="icon">⇄</span><span>Bank &amp; Cash Management</span></a><a href="treasury.php"><span class="icon">₱</span><span>Treasury &amp; Cash Control</span></a><a href="checks.php"><span class="icon">▣</span><span>Check Register &amp; Custody</span></a><a href="subscriber.php"><span class="icon">⌁</span><span>Subscriber Revenue</span></a><a href="budget.php"><span class="icon">▤</span><span>Budget &amp; Forecast</span></a><a href="payroll.php"><span class="icon">♙</span><span>Payroll &amp; Benefits</span></a><a href="assets.php"><span class="icon">▣</span><span>Fixed Assets &amp; CAPEX</span></a><a href="procurement.php"><span class="icon">🛒</span><span>Procurement &amp; Purchasing</span></a><a href="inventory.php"><span class="icon">▦</span><span>Inventory &amp; Warehouse</span></a><a href="branches.php"><span class="icon">⌖</span><span>Branches &amp; Area Operators</span></a><a href="projects.php"><span class="icon">⌁</span><span>Project Costing</span></a><a href="financing.php"><span class="icon">🏦</span><span>Loans &amp; Financing</span></a><a href="documents.php"><span class="icon">▤</span><span>Document Center</span></a>
<div class="nav-label">Accounting</div><a href="accounts.php"><span class="icon">◎</span><span>Chart of Accounts</span></a><a href="ledger.php"><span class="icon">▥</span><span>General Ledger</span></a><a href="books.php"><span class="icon">▤</span><span>Books of Accounts</span></a><a href="trial.php"><span class="icon">Σ</span><span>Trial Balance</span></a><a href="financial.php"><span class="icon">▥</span><span>Financial Statements</span></a><a href="ratios.php"><span class="icon">%</span><span>Ratios &amp; Reports</span></a>
<div class="nav-label">Tax &amp; Compliance</div><a href="tax.php"><span class="icon">₱</span><span>Tax Center</span></a><a href="sales.php"><span class="icon">↗</span><span>Sales &amp; Purchases</span></a><a href="alphalist.php"><span class="icon">▧</span><span>Alphalist / SAWT / QAP</span></a><div class="nav-label">Administration</div><a href="settings.php"><span class="icon">⬡</span><span>Company &amp; Settings</span></a><a href="users.php"><span class="icon">⚙</span><span>Users &amp; Audit Trail</span></a></nav><div class="sidebar-footer">NEXTWAVE FMS · PHP + MySQL</div></aside>
<main class="main"><header class="topbar"><div class="topbar-left"><strong>Voucher Management</strong><span class="breadcrumb">Transactions / Voucher Register</span></div><div class="user-area"><span><?php echo e($_SESSION['user_name']??'User'); ?> · <?php echo e($_SESSION['role']??''); ?></span><a href="../logout.php">Sign out</a></div></header><div class="content">
<?php if($errors):?><div class="panel" style="border-left:4px solid #dc2626;margin:12px 0"><strong>Please correct the following:</strong><ul><?php foreach($errors as $err):?><li><?php echo e($err);?></li><?php endforeach;?></ul></div><?php endif;?>
<?php if(isset($_GET['saved'])):?><div class="panel" style="border-left:4px solid #16a34a;margin:12px 0">Voucher saved successfully.</div><?php endif;?><?php if(isset($_GET['posted'])):?><div class="panel" style="border-left:4px solid #16a34a;margin:12px 0">Voucher posted successfully. A General Journal entry was generated.</div><?php endif;?><?php if(isset($_GET['updated'])):?><div class="panel" style="border-left:4px solid #16a34a;margin:12px 0">Voucher status updated.</div><?php endif;?>
<div class="page-head"><div><h1>Voucher Management</h1><p>Create, review, approve and post cash, check and journal vouchers. Posted vouchers generate General Journal entries.</p></div><div class="no-print"><a class="btn" href="vouchers.php#voucher-entry">＋ New Voucher</a></div></div>

<div class="cards">
<div class="card">
<div class="metric-label">
              Total Vouchers
              <span class="metric-icon" style="background:var(--orange-bg);color:var(--orange)">⏳</span>
</div>
<div class="metric"><?php echo (int)($counts['total']??0);?></div>
<div class="metric-note">Total</div>
<div class="metric-trend trend-down">↓ 3 from yesterday</div>
</div>
<div class="card">
<div class="metric-label">
              Draft Vouchers
              <span class="metric-icon" style="background:var(--orange-bg);color:var(--orange)">⏳</span>
</div>
<div class="metric"><?php echo (int)($counts['drafts']??0);?></div>
<div class="metric-note">Draft</div>
<div class="metric-trend trend-down">↓ 3 from yesterday</div>
</div>

<div class="card">
<div class="metric-label">
              Submitted Vouchers
              <span class="metric-icon" style="background:var(--green-bg);color:var(--green)">✓</span>
</div>
<div class="metric"><?php echo (int)($counts['submitted']??0);?></div>
<div class="metric-note">Submitted</div>
<div class="metric-trend trend-up">↑ 8 this week</div>
</div>

<div class="card">
<div class="metric-label">
              Approved Vouchers
              <span class="metric-icon" style="background:var(--secondary-btn);color:var(--muted)">○</span>
</div>
<div class="metric"><?php echo (int)($counts['approved']??0);?></div>
<div class="metric-note">Approved</div>
<div class="metric-trend">Needs attention</div>
</div>

<div class="card">
<div class="metric-label">
              Voided Vouchers
              <span class="metric-icon" style="background:var(--secondary-btn);color:var(--muted)">○</span>
</div>
<div class="metric"><?php echo (int)($counts['voided']??0);?></div>
<div class="metric-note">Voided</div>
<div class="metric-trend">For Validation</div>
</div>

<div class="card">
<div class="metric-label">
              Rejected Vouchers
              <span class="metric-icon" style="background:var(--secondary-btn);color:var(--muted)">○</span>
</div>
<div class="metric"><?php echo (int)($counts['rejected']??0);?></div>
<div class="metric-note">Rejected</div>
<div class="metric-trend">For Validation</div>
</div>

<div class="card">
<div class="metric-label">
              Posted Vouchers
              <span class="metric-icon" style="background:var(--green-bg);color:var(--green)">✓</span>
</div>
<div class="metric"><strong>₱<?php echo $money($sumPosted);?></strong></div>
<div class="metric-note">Posted</div>
<div class="metric-trend trend-up"><?php echo (int)($counts['posted']??0);?></div>
</div>
</div>
<?php if($selected && !isset($_GET['edit'])):?>

<section class="panel" id="voucher-detail"><div class="vtoolbar"><div><h2>Voucher Details — <?php echo e($selected['voucher_no']);?></h2><span class="pill status-<?php echo e($selected['status']);?>"><?php echo e($selected['status']);?></span></div><div class="no-print line-actions"><button class="btn secondary" onclick="window.print()" type="button">Print Voucher</button><a class="btn secondary" href="vouchers.php">Back to Register</a><?php if(in_array($selected['status'],['Draft','Rejected'],true)):?><a class="btn" href="vouchers.php?edit=<?php echo (int)$selected['id'];?>#voucher-entry">Edit</a><?php endif;?></div></div>
<div class="detail-grid" style="margin:18px 0"><div><small>Voucher Date</small><strong><?php echo e($selected['transaction_date']);?></strong></div><div><small>Voucher Type</small><strong><?php echo e($selected['voucher_type']);?></strong></div><div><small>Payee / Customer / Supplier</small><strong><?php echo e($selected['payee']);?></strong></div><div><small>TIN</small><strong><?php echo e($selected['tin']?:'—');?></strong></div><div><small>Reference</small><strong><?php echo e($selected['reference_no']?:'—');?></strong></div><div><small>Payment Method</small><strong><?php echo e($selected['payment_method']?:'—');?></strong></div><div><small>VAT Classification</small><strong><?php echo e($selected['vat_classification']?:'—');?></strong></div><div><small>VAT / Withholding Tax</small><strong>₱<?php echo $money($selected['vat_amount']);?> / ₱<?php echo $money($selected['withholding_tax']);?></strong></div><div><small>Prepared By</small><strong><?php echo e($selected['creator_name']?:'—');?></strong></div></div><p><?php echo nl2br(e($selected['description']?:''));?></p>
<h3>Accounting Distribution</h3><div class="table-wrap"><table><thead><tr><th>Account Code</th><th>Account Name</th><th>Description</th><th class="right">Debit</th><th class="right">Credit</th></tr></thead><tbody><?php $td=0;$tc=0;foreach($selectedLines as $ln):$td+=(float)$ln['debit'];$tc+=(float)$ln['credit'];?><tr><td><?php echo e($ln['account_code']);?></td><td><?php echo e($ln['account_name']);?></td><td><?php echo e($ln['description']);?></td><td class="right">₱<?php echo $money($ln['debit']);?></td><td class="right">₱<?php echo $money($ln['credit']);?></td></tr><?php endforeach;?></tbody><tfoot><tr><th colspan="3">TOTAL</th><th class="right">₱<?php echo $money($td);?></th><th class="right">₱<?php echo $money($tc);?></th></tr></tfoot></table></div>
<?php if($selected['status']==='Submitted' && $canApprove):?><form method="post" class="no-print line-actions"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="voucher_id" value="<?php echo (int)$selected['id'];?>"><button class="btn" name="action" value="approve">Approve Voucher</button><button class="btn danger" name="action" value="reject" onclick="return confirm('Reject this voucher?')">Reject</button></form><?php endif;?>
<?php if($selected['status']==='Approved' && $canApprove):?><form method="post" class="no-print line-actions" onsubmit="return confirm('Post this voucher to the General Ledger? This action creates a journal entry and cannot be undone by editing.')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="voucher_id" value="<?php echo (int)$selected['id'];?>"><button class="btn" name="action" value="post">Post to General Ledger</button></form><?php endif;?>
<?php if(in_array($selected['status'],['Draft','Submitted','Rejected','Approved'],true) && $canApprove):?><form method="post" class="no-print line-actions" onsubmit="return confirm('Void this unposted voucher?')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="voucher_id" value="<?php echo (int)$selected['id'];?>"><button class="btn danger" name="action" value="void">Void Voucher</button></form><?php endif;?></section>
<?php else:?>
<section class="panel" id="voucher-entry"><div class="vtoolbar"><div><h2><?php echo $editVoucher?'Edit Voucher — '.e($editVoucher['voucher_no']):'Create New Voucher';?></h2><p class="muted-note">Enter the transaction details and its accounting distribution. Submission requires balanced debit and credit entries.</p></div><?php if($editVoucher):?><a class="btn secondary" href="vouchers.php">Cancel Edit</a><?php endif;?></div>
<form method="post" id="voucherForm"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="voucher_id" value="<?php echo (int)($editVoucher['id']??0);?>"><div class="vform-grid" style="margin-top:15px">
<div class="field"><label>Voucher Type *</label><select name="voucher_type" required><?php foreach($voucherTypes as $type=>$prefix):?><option value="<?php echo e($type);?>" <?php echo (($editVoucher['voucher_type']??'Cash Collection')===$type?'selected':'');?>><?php echo e($type);?></option><?php endforeach;?></select></div>
<div class="field"><label>Transaction Date *</label><input type="date" name="transaction_date" required value="<?php echo e($editVoucher['transaction_date']??date('Y-m-d'));?>"></div>
<div class="field"><label>Payee / Customer / Supplier *</label><input name="payee" required maxlength="190" value="<?php echo e($editVoucher['payee']??'');?>" placeholder="Registered person or business name"></div>
<div class="field"><label>TIN</label><input name="tin" maxlength="30" value="<?php echo e($editVoucher['tin']??'');?>" placeholder="000-000-000-000"></div>
<div class="field"><label>Invoice / OR / Reference No.</label><input name="reference_no" maxlength="100" value="<?php echo e($editVoucher['reference_no']??'');?>"></div>
<div class="field"><label>Payment Method</label><select name="payment_method"><?php foreach(['Cash','Check','Bank Transfer','Petty Cash','Other'] as $m):?><option <?php echo (($editVoucher['payment_method']??'Cash')===$m?'selected':'');?>><?php echo e($m);?></option><?php endforeach;?></select></div>
<div class="field"><label>VAT Classification</label><select name="vat_classification"><?php foreach(['Not applicable','VATable 12%','Zero-rated','VAT-exempt','Non-VAT'] as $vat):?><option <?php echo (($editVoucher['vat_classification']??'Not applicable')===$vat?'selected':'');?>><?php echo e($vat);?></option><?php endforeach;?></select></div>
<div class="field"><label>VAT Amount (₱)</label><input type="number" min="0" step="0.01" name="vat_amount" value="<?php echo e($editVoucher['vat_amount']??'0.00');?>"></div>
<div class="field"><label>Withholding Tax (₱)</label><input type="number" min="0" step="0.01" name="withholding_tax" value="<?php echo e($editVoucher['withholding_tax']??'0.00');?>"></div>
<div class="field wide"><label>ATC / Tax Code</label><input name="atc_code" maxlength="40" value="<?php echo e($editVoucher['atc_code']??'');?>" placeholder="e.g. WI010 / WC010"></div>
<div class="field wide"><label>Description / Business Purpose</label><textarea name="description" rows="3" placeholder="Explain the business purpose and supporting details"><?php echo e($editVoucher['description']??'');?></textarea></div></div>
<h3 style="margin-top:22px">Accounting Distribution <span class="muted-note">(Chart of Accounts)</span></h3><div class="table-wrap"><table class="line-table"><thead><tr><th style="min-width:260px">Account *</th><th>Description</th><th class="right">Debit (₱)</th><th class="right">Credit (₱)</th><th class="no-print">Action</th></tr></thead><tbody id="voucherLines">
<?php $rows=$editLines?:[['account_id'=>'','description'=>'','debit'=>'','credit'=>''],['account_id'=>'','description'=>'','debit'=>'','credit'=>'']];foreach($rows as $ln):?><tr><td><select class="account-select" name="account_id[]"><option value="">Select account…</option><?php foreach($accounts as $a):?><option value="<?php echo (int)$a['id'];?>" <?php echo ((string)($ln['account_id']??'')===(string)$a['id']?'selected':'');?>><?php echo e($a['account_code'].' — '.$a['account_name'].' ('.$a['account_type'].')');?></option><?php endforeach;?></select></td><td><input name="line_description[]" value="<?php echo e($ln['description']??'');?>" placeholder="Line details"></td><td><input class="debit-input" name="debit[]" type="number" min="0" step="0.01" value="<?php echo e($ln['debit']??'');?>" placeholder="0.00"></td><td><input class="credit-input" name="credit[]" type="number" min="0" step="0.01" value="<?php echo e($ln['credit']??'');?>" placeholder="0.00"></td><td class="no-print"><button class="btn secondary remove-line" type="button">Remove</button></td></tr><?php endforeach;?></tbody><tfoot><tr><th colspan="2">TOTALS</th><th class="right" id="debitTotal">₱0.00</th><th class="right" id="creditTotal">₱0.00</th><th class="no-print"><span id="balanceStatus" class="pill">Not balanced</span></th></tr></tfoot></table></div>
<div class="line-actions no-print"><button type="button" class="btn secondary" id="addLine">＋ Add Accounting Line</button><button type="button" class="btn secondary" id="balanceCheck">Check Balance</button></div><div class="line-actions no-print"><button class="btn secondary" name="action" value="save_draft" type="submit">Save as Draft</button><button class="btn" name="action" value="submit_voucher" type="submit" onclick="return confirm('Submit this voucher for approval?')">Submit for Approval</button></div><p class="muted-note">The voucher amount is calculated from the debit total. Posting is restricted to authorized finance roles and creates a journal entry. Posted vouchers cannot be edited or voided here.</p></form></section>
<?php endif;?>
<section class="panel" style="margin-top:18px"><div class="vtoolbar"><div><h2>Voucher Register</h2><p class="muted-note">Latest 300 vouchers. Select a voucher number to inspect its details and workflow actions.</p></div><form method="get" class="no-print"><input type="search" name="q" placeholder="Search voucher, payee, reference…" value="<?php echo e($search);?>"><select name="type"><option value="">All voucher types</option><?php foreach($voucherTypes as $type=>$prefix):?><option value="<?php echo e($type);?>" <?php echo $typeFilter===$type?'selected':'';?>><?php echo e($type);?></option><?php endforeach;?></select><select name="status"><option value="">All statuses</option><?php foreach(['Draft','Submitted','Approved','Posted','Rejected','Voided'] as $s):?><option <?php echo $statusFilter===$s?'selected':'';?>><?php echo e($s);?></option><?php endforeach;?></select><button class="btn secondary">Filter</button></form></div><div class="table-wrap"><table><thead><tr><th>Voucher No.</th><th>Date</th><th>Type</th><th>Payee / Source</th><th class="right">Amount</th><th>Status</th><th>Prepared By</th><th class="no-print">Action</th></tr></thead><tbody>
<?php if(!$vouchers):?><tr><td colspan="8" class="muted">No vouchers found. Create your first voucher above.</td></tr><?php endif;?><?php foreach($vouchers as $v):?><tr><td><a href="vouchers.php?view=<?php echo (int)$v['id'];?>"><strong><?php echo e($v['voucher_no']);?></strong></a></td><td><?php echo e($v['transaction_date']);?></td><td><?php echo e($v['voucher_type']);?></td><td><?php echo e($v['payee']);?></td><td class="right">₱<?php echo $money($v['gross_amount']);?></td><td><span class="pill status-<?php echo e($v['status']);?>"><?php echo e($v['status']);?></span></td><td><?php echo e($v['creator_name']?:'—');?></td><td class="no-print"><a href="vouchers.php?view=<?php echo (int)$v['id'];?>">View</a><?php if(in_array($v['status'],['Draft','Rejected'],true)):?> · <a href="vouchers.php?edit=<?php echo (int)$v['id'];?>#voucher-entry">Edit</a><?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section>
<div class="footer">NEXTWAVE Financial Management System · Voucher Management · PHP + MySQL</div></div></main></div>

<script>
(function(){const body=document.getElementById('voucherLines');if(!body)return;const accountOptions=<?php echo json_encode(array_map(fn($a)=>['id'=>(int)$a['id'],'label'=>$a['account_code'].' — '.$a['account_name'].' ('.$a['account_type'].')'],$accounts),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);?>;
function row(){const tr=document.createElement('tr');const td1=document.createElement('td'),sel=document.createElement('select');sel.name='account_id[]';sel.className='account-select';let opt=document.createElement('option');opt.value='';opt.textContent='Select account…';sel.append(opt);accountOptions.forEach(a=>{let o=document.createElement('option');o.value=a.id;o.textContent=a.label;sel.append(o)});td1.append(sel);const td2=document.createElement('td'),desc=document.createElement('input');desc.name='line_description[]';desc.placeholder='Line details';td2.append(desc);const td3=document.createElement('td'),d=document.createElement('input');d.name='debit[]';d.type='number';d.min='0';d.step='0.01';d.className='debit-input';d.placeholder='0.00';td3.append(d);const td4=document.createElement('td'),c=document.createElement('input');c.name='credit[]';c.type='number';c.min='0';c.step='0.01';c.className='credit-input';c.placeholder='0.00';td4.append(c);const td5=document.createElement('td');td5.className='no-print';const b=document.createElement('button');b.type='button';b.className='btn secondary remove-line';b.textContent='Remove';td5.append(b);tr.append(td1,td2,td3,td4,td5);return tr}
function totals(){let d=0,c=0;body.querySelectorAll('.debit-input').forEach(x=>d+=Number(x.value||0));body.querySelectorAll('.credit-input').forEach(x=>c+=Number(x.value||0));document.getElementById('debitTotal').textContent='₱'+d.toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});document.getElementById('creditTotal').textContent='₱'+c.toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});const ok=Math.abs(d-c)<0.005&&d>0;const s=document.getElementById('balanceStatus');s.textContent=ok?'Balanced':'Not balanced';s.style.color=ok?'#16a34a':'#dc2626'}
body.addEventListener('input',totals);body.addEventListener('change',totals);body.addEventListener('click',e=>{if(e.target.classList.contains('remove-line')){if(body.children.length>2)e.target.closest('tr').remove();else alert('At least two accounting lines must remain.');totals()}});document.getElementById('addLine').addEventListener('click',()=>{body.append(row());totals()});document.getElementById('balanceCheck').addEventListener('click',()=>{totals();alert(document.getElementById('balanceStatus').textContent==='Balanced'?'Debit and credit totals are balanced.':'Debit and credit totals do not balance.')});document.getElementById('voucherForm').addEventListener('submit',e=>{const submitter=e.submitter;if(submitter&&submitter.value==='submit_voucher'){let d=0,c=0;body.querySelectorAll('.debit-input').forEach(x=>d+=Number(x.value||0));body.querySelectorAll('.credit-input').forEach(x=>c+=Number(x.value||0));if(body.querySelectorAll('tr').length<2||d<=0||Math.abs(d-c)>=0.005){e.preventDefault();alert('Cannot submit: enter at least two accounting lines and ensure total debits equal total credits.')}}});totals();})();
</script>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
</body></html>

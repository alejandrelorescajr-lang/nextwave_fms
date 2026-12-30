<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$errors = [];
$success = '';
$today = date('Y-m-d');
$money = static fn($v): string => number_format((float)$v, 2);
$canManage = in_array($_SESSION['role'] ?? '', ['Administrator','Finance Manager','Accountant'], true);

function ar_redirect(array $params=[]): never {
    $url = 'receivables.php';
    if ($params) $url .= '?' . http_build_query($params);
    header('Location: ' . $url); exit;
}
function ar_status(float $amount, float $paid, string $due, string $kind): string {
    if ($paid >= $amount - 0.005) return 'Paid';
    if ($paid > 0) return 'Partially Paid';
    if ($kind === 'void') return 'Voided';
    return ($due !== '' && $due < date('Y-m-d')) ? 'Overdue' : 'Open';
}
function ar_flash(string $type, string $message): void { $_SESSION['ar_flash']=['type'=>$type,'message'=>$message]; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (!$canManage) { http_response_code(403); exit('You do not have permission to modify receivables.'); }
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $type = (string)($_POST['entry_type'] ?? 'AR');
            $party = trim((string)($_POST['party_name'] ?? ''));
            $ref = trim((string)($_POST['reference_no'] ?? ''));
            $date = (string)($_POST['transaction_date'] ?? '');
            $due = (string)($_POST['due_date'] ?? '');
            $amount = round((float)($_POST['amount'] ?? 0), 2);
            $description = trim((string)($_POST['description'] ?? ''));
            $terms = trim((string)($_POST['payment_terms'] ?? ''));
            if (!in_array($type,['AR','AP'],true) || $party==='' || $ref==='' || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$due) || $amount<=0) throw new RuntimeException('Complete all required fields and enter a valid amount and dates.');
            if ($due < $date) throw new RuntimeException('Due date cannot be earlier than transaction date.');
            if ($id) {
                $q=$pdo->prepare("SELECT * FROM arap_entries WHERE id=? FOR UPDATE"); $pdo->beginTransaction(); $q->execute([$id]); $old=$q->fetch();
                if (!$old) throw new RuntimeException('Record not found.');
                if ((float)$old['amount_paid'] > $amount) throw new RuntimeException('New amount cannot be lower than payments already recorded.');
                $q=$pdo->prepare("UPDATE arap_entries SET entry_type=?,party_name=?,reference_no=?,transaction_date=?,due_date=?,amount=?,description=?,payment_terms=?,status=? WHERE id=?");
                $q->execute([$type,$party,$ref,$date,$due,$amount,$description,$terms,ar_status($amount,(float)$old['amount_paid'],$due,''),$id]);
                audit('UPDATE','receivables',$id,['reference'=>$ref]); $pdo->commit(); ar_flash('success','Receivable / payable updated.');
            } else {
                $q=$pdo->prepare('INSERT INTO arap_entries(entry_type,party_name,reference_no,transaction_date,due_date,amount,amount_paid,description,payment_terms,status,created_by) VALUES(?,?,?,?,?,?,0,?,?,?,?)');
                $q->execute([$type,$party,$ref,$date,$due,$amount,$description,$terms,ar_status($amount,0,$due,''),(int)$_SESSION['user_id']]);
                $newId=(int)$pdo->lastInsertId(); audit('CREATE','receivables',$newId,['reference'=>$ref,'type'=>$type]); ar_flash('success','New receivable / payable saved.');
            }
        } elseif ($action === 'payment') {
            $id=(int)($_POST['entry_id']??0); $paid=round((float)($_POST['payment_amount']??0),2);
            $paymentDate=(string)($_POST['payment_date']??''); $method=trim((string)($_POST['payment_method']??'')); $paymentRef=trim((string)($_POST['payment_reference']??'')); $notes=trim((string)($_POST['payment_notes']??''));
            if ($id<=0 || $paid<=0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$paymentDate) || $method==='') throw new RuntimeException('Enter a valid payment amount, date, and payment method.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM arap_entries WHERE id=? FOR UPDATE'); $q->execute([$id]); $entry=$q->fetch();
            if (!$entry || $entry['status']==='Voided') throw new RuntimeException('Active receivable / payable not found.');
            $balance=round((float)$entry['amount']-(float)$entry['amount_paid'],2);
            if ($paid > $balance + 0.005) throw new RuntimeException('Payment exceeds the remaining balance of ₱'.$money($balance).'.');
            $q=$pdo->prepare('INSERT INTO arap_payments(entry_id,payment_date,amount,payment_method,payment_reference,notes,recorded_by) VALUES(?,?,?,?,?,?,?)');
            $q->execute([$id,$paymentDate,$paid,$method,$paymentRef,$notes,(int)$_SESSION['user_id']]);
            $newPaid=round((float)$entry['amount_paid']+$paid,2); $status=ar_status((float)$entry['amount'],$newPaid,$entry['due_date'],'');
            $q=$pdo->prepare('UPDATE arap_entries SET amount_paid=?,status=? WHERE id=?'); $q->execute([$newPaid,$status,$id]);
            audit('PAYMENT','receivables',$id,['amount'=>$paid,'method'=>$method]); $pdo->commit(); ar_flash('success','Payment recorded. Remaining balance: ₱'.$money((float)$entry['amount']-$newPaid).'.');
        } elseif ($action === 'void') {
            $id=(int)($_POST['id']??0); $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM arap_entries WHERE id=? FOR UPDATE'); $q->execute([$id]); $entry=$q->fetch();
            if (!$entry) throw new RuntimeException('Record not found.');
            if ((float)$entry['amount_paid']>0) throw new RuntimeException('A record with payments cannot be voided. Reverse/refund its payments first.');
            $pdo->prepare("UPDATE arap_entries SET status='Voided' WHERE id=?")->execute([$id]); audit('VOID','receivables',$id); $pdo->commit(); ar_flash('success','Record voided.');
        } else throw new RuntimeException('Unknown action.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        ar_flash('error',$ex instanceof PDOException ? 'Unable to save. Check for a duplicate reference or database constraint.' : $ex->getMessage());
    }
    ar_redirect();
}
$flash=$_SESSION['ar_flash']??null; unset($_SESSION['ar_flash']);
$pdo->exec("UPDATE arap_entries SET status=CASE WHEN amount_paid>=amount THEN 'Paid' WHEN amount_paid>0 THEN 'Partially Paid' WHEN due_date<CURDATE() THEN 'Overdue' ELSE 'Open' END WHERE status<>'Voided'");
$typeFilter=(string)($_GET['type']??'ALL'); if(!in_array($typeFilter,['ALL','AR','AP'],true)) $typeFilter='ALL';
$search=trim((string)($_GET['q']??'')); $statusFilter=(string)($_GET['status']??'ALL');
$where=["status <> 'Voided'"]; $args=[];
if($typeFilter!=='ALL'){ $where[]='entry_type=?'; $args[]=$typeFilter; }
if($search!==''){ $where[]='(party_name LIKE ? OR reference_no LIKE ?)'; $args[]='%'.$search.'%'; $args[]='%'.$search.'%'; }
if($statusFilter!=='ALL' && in_array($statusFilter,['Open','Partially Paid','Paid','Overdue'],true)){ $where[]='status=?'; $args[]=$statusFilter; }
$sqlWhere=implode(' AND ',$where);
$q=$pdo->prepare("SELECT * FROM arap_entries WHERE $sqlWhere ORDER BY due_date ASC,id DESC LIMIT 500"); $q->execute($args); $entries=$q->fetchAll();
$summary=$pdo->query("SELECT
 COALESCE(SUM(CASE WHEN entry_type='AR' AND status<>'Voided' THEN amount-amount_paid ELSE 0 END),0) ar_balance,
 COALESCE(SUM(CASE WHEN entry_type='AP' AND status<>'Voided' THEN amount-amount_paid ELSE 0 END),0) ap_balance,
 COALESCE(SUM(CASE WHEN entry_type='AR' AND status<>'Voided' AND due_date<CURDATE() AND amount>amount_paid THEN amount-amount_paid ELSE 0 END),0) ar_overdue,
 COALESCE(SUM(CASE WHEN entry_type='AP' AND status<>'Voided' AND due_date<CURDATE() AND amount>amount_paid THEN amount-amount_paid ELSE 0 END),0) ap_overdue
 FROM arap_entries")->fetch();
$month=$pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM arap_payments p JOIN arap_entries e ON e.id=p.entry_id WHERE e.entry_type='AR' AND p.payment_date BETWEEN ? AND ?");
$month->execute([date('Y-m-01'),date('Y-m-t')]); $collections=(float)$month->fetchColumn();
$payMonth=$pdo->prepare("SELECT COALESCE(SUM(p.amount),0) FROM arap_payments p JOIN arap_entries e ON e.id=p.entry_id WHERE e.entry_type='AP' AND p.payment_date BETWEEN ? AND ?");
$payMonth->execute([date('Y-m-01'),date('Y-m-t')]); $supplierPayments=(float)$payMonth->fetchColumn();
$aging=$pdo->query("SELECT
 COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(),due_date)<=0 THEN amount-amount_paid ELSE 0 END),0) current_amt,
 COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(),due_date) BETWEEN 1 AND 30 THEN amount-amount_paid ELSE 0 END),0) d30,
 COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(),due_date) BETWEEN 31 AND 60 THEN amount-amount_paid ELSE 0 END),0) d60,
 COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(),due_date) BETWEEN 61 AND 90 THEN amount-amount_paid ELSE 0 END),0) d90,
 COALESCE(SUM(CASE WHEN DATEDIFF(CURDATE(),due_date)>90 THEN amount-amount_paid ELSE 0 END),0) over90
 FROM arap_entries WHERE entry_type='AR' AND status<>'Voided' AND amount>amount_paid")->fetch();
$editId=(int)($_GET['edit']??0); $edit=null; if($editId){$q=$pdo->prepare("SELECT * FROM arap_entries WHERE id=?");$q->execute([$editId]);$edit=$q->fetch()?:null;}
$paymentId=(int)($_GET['pay']??0); $paymentEntry=null; if($paymentId){$q=$pdo->prepare("SELECT * FROM arap_entries WHERE id=? AND status<>'Voided'");$q->execute([$paymentId]);$paymentEntry=$q->fetch()?:null;}
$recentPayments=$pdo->query("SELECT p.*,e.entry_type,e.reference_no,e.party_name FROM arap_payments p JOIN arap_entries e ON e.id=p.entry_id ORDER BY p.payment_date DESC,p.id DESC LIMIT 100")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NEXTWAVE — Receivables & Payables</title><link rel="stylesheet" href="../assets/css/styles.css">
<style>
.ar-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:18px 0}.ar-kpi{background:var(--panel,white);border:1px solid var(--border);border-radius:12px;padding:16px}.ar-kpi small{display:block;color:var(--muted);margin-bottom:8px}.ar-kpi strong{font-size:22px}.ar-layout{display:grid;grid-template-columns:1.2fr 1fr;gap:16px}.ar-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.ar-form label{display:flex;flex-direction:column;gap:5px;font-size:13px}.ar-form input,.ar-form select,.ar-filter input,.ar-filter select{width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;background:var(--surface,#fff);color:inherit}.ar-form .wide{grid-column:1/-1}.ar-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.ar-actions form{display:inline}.ar-btn{border:0;border-radius:8px;padding:9px 13px;cursor:pointer;background:var(--primary,#1769aa);color:white}.ar-btn.secondary{background:#64748b}.ar-btn.danger{background:#b42318}.ar-filter{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.ar-filter>*{max-width:210px}.ar-pill{display:inline-block;padding:4px 8px;border-radius:20px;background:#e2e8f0;color:#334155;font-size:12px}.ar-pill.overdue{background:#fee2e2;color:#991b1b}.ar-pill.paid{background:#dcfce7;color:#166534}.ar-pill.partial{background:#fef3c7;color:#92400e}.ar-table td,.ar-table th{white-space:nowrap}.ar-muted{color:var(--muted)}@media(max-width:900px){.ar-grid{grid-template-columns:repeat(2,1fr)}.ar-layout{grid-template-columns:1fr}}@media(max-width:560px){.ar-grid{grid-template-columns:1fr}.ar-form{grid-template-columns:1fr}.ar-form .wide{grid-column:auto}.ar-filter>*{max-width:none;flex:1 1 100%}}
</style></head><body data-module-base="../modules/"><div class="app"><?php require_once __DIR__.'/sidebar.php'; ?><main class="main">
<header class="topbar"><div class="topbar-left"><strong>Receivables & Payables</strong><span class="breadcrumb">Operations & Treasury</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span class="period-badge">Period: <?php echo e(date('F Y')); ?></span><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php">Sign out</a><div class="avatar">NW</div></div></header>
<div class="content"><div class="page-head"><div><h1>Receivables &amp; Payables</h1><p>Manage customer invoices, supplier bills, outstanding balances, due dates, and partial or full settlements.</p></div><a class="ar-btn" href="receivables.php#entry">＋ New Entry</a></div>
<?php if($flash): ?><div class="panel" style="margin:12px 0;border-left:4px solid <?php echo $flash['type']==='success'?'#16a34a':'#dc2626'; ?>"><?php echo e($flash['message']); ?></div><?php endif; ?>
<div class="ar-grid">
<div class="ar-kpi"><small>Accounts Receivable Balance</small><strong>₱<?php echo $money($summary['ar_balance']); ?></strong><div class="ar-muted">Overdue: ₱<?php echo $money($summary['ar_overdue']); ?></div></div>
<div class="ar-kpi"><small>Accounts Payable Balance</small><strong>₱<?php echo $money($summary['ap_balance']); ?></strong><div class="ar-muted">Overdue: ₱<?php echo $money($summary['ap_overdue']); ?></div></div>
<div class="ar-kpi"><small>Collections This Month</small><strong>₱<?php echo $money($collections); ?></strong><div class="ar-muted">Actual recorded AR payments</div></div>
<div class="ar-kpi"><small>Supplier Payments This Month</small><strong>₱<?php echo $money($supplierPayments); ?></strong><div class="ar-muted">Actual recorded AP payments</div></div>
</div>
<div class="ar-layout">
<section class="panel" id="entry"><h2><?php echo $edit?'Edit Entry':'Create Receivable / Payable'; ?></h2>
<form method="post" class="ar-form"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int)($edit['id']??0); ?>">
<label>Entry Type<select name="entry_type"><option value="AR" <?php echo (($edit['entry_type']??'AR')==='AR')?'selected':''; ?>>Customer Receivable (AR)</option><option value="AP" <?php echo (($edit['entry_type']??'')==='AP')?'selected':''; ?>>Supplier Payable (AP)</option></select></label>
<label>Customer / Supplier<input name="party_name" maxlength="190" required value="<?php echo e($edit['party_name']??''); ?>" placeholder="Party / company name"></label>
<label>Invoice / Reference No.<input name="reference_no" maxlength="100" required value="<?php echo e($edit['reference_no']??''); ?>" placeholder="INV-2026-0001"></label>
<label>Transaction Date<input type="date" name="transaction_date" required value="<?php echo e($edit['transaction_date']??$today); ?>"></label>
<label>Due Date<input type="date" name="due_date" required value="<?php echo e($edit['due_date']??$today); ?>"></label>
<label>Amount (₱)<input type="number" name="amount" min="0.01" step="0.01" required value="<?php echo e(isset($edit['amount'])?(string)$edit['amount']:''); ?>"></label>
<label>Payment Terms<input name="payment_terms" maxlength="100" value="<?php echo e($edit['payment_terms']??''); ?>" placeholder="e.g. 15 days / COD"></label>
<label>Description<input name="description" maxlength="255" value="<?php echo e($edit['description']??''); ?>" placeholder="Invoice / bill details"></label>
<div class="wide ar-actions"><button class="ar-btn" type="submit">Save Entry</button><?php if($edit): ?><a class="ar-btn secondary" href="receivables.php#entry">Cancel Edit</a><?php endif; ?></div></form>
<?php if(!$canManage): ?><p class="ar-muted">Your role is read-only for this module.</p><?php endif; ?></section>
<section class="panel"><h2>Receivable Aging</h2><p class="ar-muted">Outstanding AR balance grouped by days past due.</p><div class="table-wrap"><table><thead><tr><th>Aging Bucket</th><th class="num">Balance</th></tr></thead><tbody>
<?php foreach([['Current / Not Due','current_amt'],['1–30 Days','d30'],['31–60 Days','d60'],['61–90 Days','d90'],['Over 90 Days','over90']] as [$label,$key]): ?><tr><td><?php echo $label; ?></td><td class="num">₱<?php echo $money($aging[$key]); ?></td></tr><?php endforeach; ?>
</tbody></table></div><p class="ar-muted">Aging is calculated using due date and remaining balance.</p></section>
</div>
<section class="panel" style="margin-top:16px"><div class="panel-head"><div><h2>AR / AP Register</h2><p class="ar-muted">Up to 500 matching records. Payments reduce outstanding balances.</p></div><form class="ar-filter" method="get"><select name="type"><option value="ALL">All Types</option><option value="AR" <?php echo $typeFilter==='AR'?'selected':''; ?>>Receivables</option><option value="AP" <?php echo $typeFilter==='AP'?'selected':''; ?>>Payables</option></select><select name="status"><option value="ALL">All Statuses</option><?php foreach(['Open','Partially Paid','Overdue','Paid'] as $s): ?><option <?php echo $statusFilter===$s?'selected':''; ?>><?php echo e($s); ?></option><?php endforeach; ?></select><input name="q" value="<?php echo e($search); ?>" placeholder="Search party / reference"><button class="ar-btn" type="submit">Filter</button><a href="receivables.php" class="ar-btn secondary">Reset</a></form></div>
<div class="table-wrap"><table class="ar-table"><thead><tr><th>Type</th><th>Party</th><th>Reference</th><th>Date</th><th>Due Date</th><th class="num">Amount</th><th class="num">Paid</th><th class="num">Balance</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php if(!$entries): ?><tr><td colspan="10" class="ar-muted">No receivable or payable records match this filter.</td></tr><?php endif; ?>
<?php foreach($entries as $r): $balance=max(0,(float)$r['amount']-(float)$r['amount_paid']); $pill=$r['status']==='Paid'?'paid':($r['status']==='Overdue'?'overdue':($r['status']==='Partially Paid'?'partial':'')); ?>
<tr><td><?php echo $r['entry_type']==='AR'?'Receivable':'Payable'; ?></td><td><?php echo e($r['party_name']); ?></td><td><?php echo e($r['reference_no']); ?></td><td><?php echo e($r['transaction_date']); ?></td><td><?php echo e($r['due_date']); ?></td><td class="num">₱<?php echo $money($r['amount']); ?></td><td class="num">₱<?php echo $money($r['amount_paid']); ?></td><td class="num"><strong>₱<?php echo $money($balance); ?></strong></td><td><span class="ar-pill <?php echo $pill; ?>"><?php echo e($r['status']); ?></span></td><td><div class="ar-actions"><?php if($canManage && $balance>0): ?><a class="ar-btn" href="?pay=<?php echo (int)$r['id']; ?>#payment">Record Payment</a><?php endif; ?><?php if($canManage && (float)$r['amount_paid']===0.0): ?><a class="ar-btn secondary" href="?edit=<?php echo (int)$r['id']; ?>#entry">Edit</a><form method="post" onsubmit="return confirm('Void this entry?')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="void"><input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>"><button class="ar-btn danger" type="submit">Void</button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div></section>
<?php if($paymentEntry): ?><section class="panel" id="payment" style="margin-top:16px"><h2>Record Payment — <?php echo e($paymentEntry['reference_no']); ?></h2><p><?php echo e($paymentEntry['party_name']); ?> · Remaining balance: <strong>₱<?php echo $money((float)$paymentEntry['amount']-(float)$paymentEntry['amount_paid']); ?></strong></p><form method="post" class="ar-form"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="payment"><input type="hidden" name="entry_id" value="<?php echo (int)$paymentEntry['id']; ?>"><label>Payment Date<input type="date" name="payment_date" required value="<?php echo $today; ?>"></label><label>Amount Received / Paid (₱)<input type="number" name="payment_amount" min="0.01" max="<?php echo e((string)((float)$paymentEntry['amount']-(float)$paymentEntry['amount_paid'])); ?>" step="0.01" required></label><label>Payment Method<select name="payment_method" required><option value="">Select method</option><?php foreach(['Cash','GCash','Bank Transfer','Check','Online Payment','Other'] as $m): ?><option><?php echo e($m); ?></option><?php endforeach; ?></select></label><label>Payment Reference<input name="payment_reference" maxlength="100" placeholder="OR / bank / check reference"></label><label class="wide">Notes<input name="payment_notes" maxlength="255"></label><div class="wide ar-actions"><button class="ar-btn" type="submit">Save Payment</button><a class="ar-btn secondary" href="receivables.php">Cancel</a></div></form></section><?php endif; ?>
<section class="panel" style="margin-top:16px"><h2>Recent Payment History</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Type</th><th>Party</th><th>Invoice / Ref</th><th>Method</th><th>Payment Ref</th><th class="num">Amount</th></tr></thead><tbody><?php if(!$recentPayments): ?><tr><td colspan="7" class="ar-muted">No payments recorded.</td></tr><?php endif; ?><?php foreach($recentPayments as $p): ?><tr><td><?php echo e($p['payment_date']); ?></td><td><?php echo $p['entry_type']==='AR'?'Collection':'Supplier Payment'; ?></td><td><?php echo e($p['party_name']); ?></td><td><?php echo e($p['reference_no']); ?></td><td><?php echo e($p['payment_method']); ?></td><td><?php echo e($p['payment_reference']); ?></td><td class="num">₱<?php echo $money($p['amount']); ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<div class="footer">NEXTWAVE Financial Management System · Receivables & Payables</div></div></main></div><div class="toast" id="toast" role="status" aria-live="polite"></div><script src="../assets/js/app.js"></script></body></html>

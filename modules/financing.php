<?php
require_once __DIR__ . '/../includes/bootstrap.php';

/*
 * NEXTWAVE FMS — Loans & Financing
 * Dedicated loan master and repayment register. Existing generic module_records
 * are retained and displayed separately; they are not silently converted into loans.
 */
$db = db();
$db->exec("CREATE TABLE IF NOT EXISTS financing_loans (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 loan_no VARCHAR(50) NOT NULL UNIQUE,
 lender VARCHAR(190) NOT NULL,
 facility_name VARCHAR(190) NOT NULL,
 loan_type VARCHAR(60) NOT NULL DEFAULT 'Term Loan',
 agreement_ref VARCHAR(100) DEFAULT NULL,
 principal DECIMAL(15,2) NOT NULL,
 annual_rate DECIMAL(8,4) NOT NULL DEFAULT 0,
 term_months INT UNSIGNED NOT NULL,
 start_date DATE NOT NULL,
 first_due_date DATE NOT NULL,
 maturity_date DATE DEFAULT NULL,
 installment_amount DECIMAL(15,2) DEFAULT NULL,
 status ENUM('Draft','Active','Fully Paid','On Hold','Cancelled') NOT NULL DEFAULT 'Active',
 notes TEXT DEFAULT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_financing_status(status), INDEX idx_financing_lender(lender)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
$db->exec("CREATE TABLE IF NOT EXISTS financing_payments (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 loan_id BIGINT UNSIGNED NOT NULL,
 payment_date DATE NOT NULL,
 reference_no VARCHAR(100) DEFAULT NULL,
 payment_method VARCHAR(50) NOT NULL DEFAULT 'Bank Transfer',
 principal_paid DECIMAL(15,2) NOT NULL DEFAULT 0,
 interest_paid DECIMAL(15,2) NOT NULL DEFAULT 0,
 charges_paid DECIMAL(15,2) NOT NULL DEFAULT 0,
 notes TEXT DEFAULT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_financing_payment_loan FOREIGN KEY (loan_id) REFERENCES financing_loans(id) ON DELETE RESTRICT,
 INDEX idx_financing_payment_date(payment_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Accounting integration columns; safe to run repeatedly.
foreach ([['financing_loans','cash_account_id'],['financing_payments','cash_account_id']] as [$tbl,$col]) {
 $check=$db->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
 $check->execute([$tbl,$col]);
 if (!(int)$check->fetchColumn()) $db->exec("ALTER TABLE `$tbl` ADD COLUMN `$col` BIGINT UNSIGNED NULL");
}

$errors=[]; $success='';
function fin_redirect(): never { header('Location: financing.php'); exit; }
function fin_money(float $n): string { return '₱'.number_format($n,2); }
function fin_pmt(float $principal,float $annualRate,int $months): float {
 if($months<1) return 0;
 $r=$annualRate/1200;
 return $r<=0 ? $principal/$months : $principal*$r/(1-pow(1+$r,-$months));
}
function fin_date_add_months(string $date,int $months): string {
 $d=new DateTimeImmutable($date); $day=(int)$d->format('d');
 $target=$d->modify('first day of this month')->modify(($months>=0?'+':'').$months.' months');
 $last=(int)$target->format('t');
 return $target->setDate((int)$target->format('Y'),(int)$target->format('m'),min($day,$last))->format('Y-m-d');
}


function fin_account(PDO $db, string $code, string $name, string $type, string $normal, string $cashFlow='Unclassified'): int {
 $q=$db->prepare('SELECT id,account_type,is_active FROM chart_of_accounts WHERE account_code=? LIMIT 1'); $q->execute([$code]); $existing=$q->fetch();
 if($existing) {
  if($existing['account_type']!==$type || !(int)$existing['is_active']) throw new RuntimeException('Chart of Accounts code '.$code.' exists but is inactive or has an incompatible account type. Review the account mapping before posting.');
  return (int)$existing['id'];
 }
 $q=$db->prepare("INSERT INTO chart_of_accounts(account_code,account_name,account_type,normal_balance,cash_flow_category,statement_mapping,is_active) VALUES(?,?,?,?,?,'Financial Position',1)");
 $q->execute([$code,$name,$type,$normal,$cashFlow]); return (int)$db->lastInsertId();
}
function fin_cash_account(PDO $db, int $id): int {
 $q=$db->prepare("SELECT id FROM chart_of_accounts WHERE id=? AND is_active=1 AND account_type='Asset' AND (cash_flow_category='Cash' OR account_name LIKE '%cash%' OR account_name LIKE '%bank%')");
 $q->execute([$id]); $found=(int)$q->fetchColumn();
 if(!$found) throw new RuntimeException('Choose an active Cash or Bank asset account for this transaction.');
 $db->prepare("UPDATE chart_of_accounts SET cash_flow_category='Cash' WHERE id=? AND cash_flow_category='Unclassified'")->execute([$found]);
 return $found;
}
function fin_journal_no(PDO $db, string $date): string {
 return 'JE-FIN-'.date('Ymd',strtotime($date)).'-'.strtoupper(bin2hex(random_bytes(3)));
}
function fin_post_journal(PDO $db, string $date, string $description, string $sourceType, int $sourceId, array $lines, int $userId): int {
 $exists=$db->prepare('SELECT id FROM journal_entries WHERE source_type=? AND source_id=? LIMIT 1');
 $exists->execute([$sourceType,$sourceId]); if($exists->fetchColumn()) throw new RuntimeException('This financing transaction already has a journal entry.');
 $debit=0.0; $credit=0.0;
 foreach($lines as $line){$debit+=(float)$line[2];$credit+=(float)$line[3];}
 if(count($lines)<2 || abs($debit-$credit)>0.005 || $debit<=0) throw new RuntimeException('Financing journal is not balanced.');
 $q=$db->prepare("INSERT INTO journal_entries(journal_no,journal_date,description,source_type,source_id,status,created_by,posted_by) VALUES(?,?,?,?,?,'Posted',?,?)");
 $q->execute([fin_journal_no($db,$date),$date,$description,$sourceType,$sourceId,$userId,$userId]);
 $jid=(int)$db->lastInsertId();
 $ins=$db->prepare('INSERT INTO journal_lines(journal_id,account_id,line_description,debit,credit) VALUES(?,?,?,?,?)');
 foreach($lines as $line) $ins->execute([$jid,(int)$line[0],$line[1],round((float)$line[2],2),round((float)$line[3],2)]);
 audit('POST','journal_entries',$jid,['source_type'=>$sourceType,'source_id'=>$sourceId,'description'=>$description]);
 return $jid;
}

if($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $action=$_POST['action']??'';
 try {
  if($action==='add_loan') {
   $lender=trim($_POST['lender']??''); $facility=trim($_POST['facility_name']??'');
   $principal=filter_var($_POST['principal']??null,FILTER_VALIDATE_FLOAT); $rate=filter_var($_POST['annual_rate']??0,FILTER_VALIDATE_FLOAT);
   $months=filter_var($_POST['term_months']??null,FILTER_VALIDATE_INT);
   $start=$_POST['start_date']??''; $first=$_POST['first_due_date']??'';
   $types=['Term Loan','Working Capital','Equipment Financing','Vehicle Financing','Credit Line','Other'];
   if($lender===''||$facility==='') throw new RuntimeException('Lender and facility name are required.');
   if(($_POST['proceeds_received']??'')!=='1') throw new RuntimeException('Confirm that the full loan principal has actually been received before recording the disbursement.');
   if($principal===false||$principal<=0||$rate===false||$rate<0||$rate>100||$months===false||$months<1||$months>600) throw new RuntimeException('Enter a valid principal, annual interest rate (0–100%), and term (1–600 months).');
   foreach([$start,$first] as $dt) { $d=DateTime::createFromFormat('Y-m-d',$dt); if(!$d||$d->format('Y-m-d')!==$dt) throw new RuntimeException('Enter valid loan and first due dates.'); }
   if($first<$start) throw new RuntimeException('First due date cannot be earlier than the loan start date.');
   $type=in_array($_POST['loan_type']??'', $types,true)?$_POST['loan_type']:'Other';
   $loanNo=trim($_POST['loan_no']??''); if($loanNo==='') $loanNo='LN-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
   $maturity=fin_date_add_months($first,$months-1); $pmt=fin_pmt((float)$principal,(float)$rate,(int)$months);
   $cashId=fin_cash_account($db,(int)($_POST['cash_account_id']??0));
   $loanPayable=fin_account($db,'2200','Loans Payable','Liability','Credit','Financing');
   $db->beginTransaction();
   $q=$db->prepare('INSERT INTO financing_loans(loan_no,lender,facility_name,loan_type,agreement_ref,principal,annual_rate,term_months,start_date,first_due_date,maturity_date,installment_amount,status,notes,created_by,cash_account_id) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
   $q->execute([$loanNo,$lender,$facility,$type,trim($_POST['agreement_ref']??'')?:null,$principal,$rate,$months,$start,$first,$maturity,$pmt,'Active',trim($_POST['notes']??''),$_SESSION['user_id'],$cashId]);
   $id=(int)$db->lastInsertId();
   fin_post_journal($db,$start,'Loan proceeds — '.$loanNo.' — '.$lender,'Financing Loan',$id,[
    [$cashId,'Loan proceeds received',(float)$principal,0],
    [$loanPayable,'Recognize loan principal',0,(float)$principal]
   ],(int)$_SESSION['user_id']);
   audit('CREATE','financing',$id,['loan_no'=>$loanNo,'lender'=>$lender,'principal'=>(float)$principal,'journal_posted'=>true]);
   $db->commit();
   $_SESSION['financing_flash']='Loan facility saved successfully.'; fin_redirect();
  }
  if($action==='add_payment') {
   $db->beginTransaction();
   $loanId=(int)($_POST['loan_id']??0); $loanQ=$db->prepare("SELECT l.*, COALESCE((SELECT SUM(p.principal_paid) FROM financing_payments p WHERE p.loan_id=l.id),0) principal_repaid FROM financing_loans l WHERE l.id=? AND l.status='Active' FOR UPDATE");
   $loanQ->execute([$loanId]); $loan=$loanQ->fetch(); if(!$loan) throw new RuntimeException('Select an active loan facility.');
   $date=$_POST['payment_date']??''; $d=DateTime::createFromFormat('Y-m-d',$date); if(!$d||$d->format('Y-m-d')!==$date) throw new RuntimeException('Enter a valid payment date.');
   $pp=filter_var($_POST['principal_paid']??0,FILTER_VALIDATE_FLOAT); $ip=filter_var($_POST['interest_paid']??0,FILTER_VALIDATE_FLOAT); $cp=filter_var($_POST['charges_paid']??0,FILTER_VALIDATE_FLOAT);
   if($pp===false||$ip===false||$cp===false||$pp<0||$ip<0||$cp<0||($pp+$ip+$cp)<=0) throw new RuntimeException('Payment amounts must be zero or greater, and total payment must be greater than zero.');
   $balance=max(0,(float)$loan['principal']-(float)$loan['principal_repaid']); if($pp>$balance+0.005) throw new RuntimeException('Principal payment exceeds the remaining principal balance of '.fin_money($balance).'.');
   $methods=['Bank Transfer','Check','Cash','Auto Debit','Other']; $method=in_array($_POST['payment_method']??'', $methods,true)?$_POST['payment_method']:'Other';
   $cashId=fin_cash_account($db,(int)($_POST['cash_account_id']??0));
   $loanPayable=fin_account($db,'2200','Loans Payable','Liability','Credit','Financing');
   $interestAccount=fin_account($db,'7000','Interest Expense','Expense','Debit','Operating');
   $chargesAccount=fin_account($db,'7100','Financing Charges Expense','Expense','Debit','Operating');
   $q=$db->prepare('INSERT INTO financing_payments(loan_id,payment_date,reference_no,payment_method,principal_paid,interest_paid,charges_paid,notes,created_by,cash_account_id) VALUES(?,?,?,?,?,?,?,?,?,?)');
   $q->execute([$loanId,$date,trim($_POST['reference_no']??'')?:null,$method,$pp,$ip,$cp,trim($_POST['payment_notes']??''),$_SESSION['user_id'],$cashId]);
   $paymentId=(int)$db->lastInsertId();
   $lines=[];
   if($pp>0)$lines[]=[$loanPayable,'Principal repayment',(float)$pp,0];
   if($ip>0)$lines[]=[$interestAccount,'Interest expense',(float)$ip,0];
   if($cp>0)$lines[]=[$chargesAccount,'Financing charges',(float)$cp,0];
   $lines[]=[$cashId,'Loan repayment disbursement',0,(float)$pp+(float)$ip+(float)$cp];
   $journalId=fin_post_journal($db,$date,'Loan repayment — '.$loan['loan_no'].' — '.$loan['lender'],'Financing Payment',$paymentId,$lines,(int)$_SESSION['user_id']);
   audit('PAYMENT','financing',$paymentId,['loan_id'=>$loanId,'principal'=>(float)$pp,'interest'=>(float)$ip,'charges'=>(float)$cp,'journal_id'=>$journalId]);
   $newBalance=$balance-(float)$pp; if($newBalance<=0.005) { $db->prepare("UPDATE financing_loans SET status='Fully Paid' WHERE id=?")->execute([$loanId]); audit('CLOSE','financing',$loanId,['reason'=>'Principal fully repaid']); }
   $db->commit();
   $_SESSION['financing_flash']='Loan payment recorded and journal posted to the General Ledger.'; fin_redirect();
  }

  if($action==='post_existing_loan') {
   $id=(int)($_POST['loan_id']??0);
   $q=$db->prepare('SELECT * FROM financing_loans WHERE id=? FOR UPDATE'); $q->execute([$id]); $loan=$q->fetch();
   if(!$loan) throw new RuntimeException('Loan record not found.');
   $cashId=fin_cash_account($db,(int)($_POST['cash_account_id']??0));
   $loanPayable=fin_account($db,'2200','Loans Payable','Liability','Credit','Financing');
   $db->beginTransaction();
   fin_post_journal($db,$loan['start_date'],'Opening recognition of existing loan — '.$loan['loan_no'].' — '.$loan['lender'],'Financing Loan',$id,[
    [$cashId,'Loan proceeds received (historical posting)',(float)$loan['principal'],0],
    [$loanPayable,'Recognize loan principal',0,(float)$loan['principal']]
   ],(int)$_SESSION['user_id']);
   $db->prepare('UPDATE financing_loans SET cash_account_id=? WHERE id=?')->execute([$cashId,$id]);
   $db->commit(); $_SESSION['financing_flash']='Existing loan posted to accounting.'; fin_redirect();
  }
  if($action==='post_existing_payment') {
   $id=(int)($_POST['payment_id']??0);
   $q=$db->prepare('SELECT p.*,l.loan_no,l.lender FROM financing_payments p JOIN financing_loans l ON l.id=p.loan_id WHERE p.id=?'); $q->execute([$id]); $p=$q->fetch();
   if(!$p) throw new RuntimeException('Repayment record not found.');
   $cashId=fin_cash_account($db,(int)($_POST['cash_account_id']??0));
   $loanPayable=fin_account($db,'2200','Loans Payable','Liability','Credit','Financing');
   $interestAccount=fin_account($db,'7000','Interest Expense','Expense','Debit','Operating');
   $chargesAccount=fin_account($db,'7100','Financing Charges Expense','Expense','Debit','Operating');
   $db->beginTransaction(); $lines=[];
   if((float)$p['principal_paid']>0)$lines[]=[$loanPayable,'Principal repayment',(float)$p['principal_paid'],0];
   if((float)$p['interest_paid']>0)$lines[]=[$interestAccount,'Interest expense',(float)$p['interest_paid'],0];
   if((float)$p['charges_paid']>0)$lines[]=[$chargesAccount,'Financing charges',(float)$p['charges_paid'],0];
   $lines[]=[$cashId,'Loan repayment disbursement',0,(float)$p['principal_paid']+(float)$p['interest_paid']+(float)$p['charges_paid']];
   fin_post_journal($db,$p['payment_date'],'Historical loan repayment — '.$p['loan_no'].' — '.$p['lender'],'Financing Payment',$id,$lines,(int)$_SESSION['user_id']);
   $db->prepare('UPDATE financing_payments SET cash_account_id=? WHERE id=?')->execute([$cashId,$id]);
   $db->commit(); $_SESSION['financing_flash']='Existing repayment posted to accounting.'; fin_redirect();
  }
  if($action==='update_status') {
   $id=(int)($_POST['loan_id']??0); $status=$_POST['status']??''; $allowed=['Active','On Hold','Cancelled'];
   if(!in_array($status,$allowed,true)) throw new RuntimeException('Invalid loan status.');
   $q=$db->prepare("UPDATE financing_loans SET status=? WHERE id=? AND status<>'Fully Paid'"); $q->execute([$status,$id]); if(!$q->rowCount()) throw new RuntimeException('Loan was not updated. It may be fully paid or no longer available.');
   audit('STATUS_CHANGE','financing',$id,['status'=>$status]); $_SESSION['financing_flash']='Loan status updated.'; fin_redirect();
  }
  throw new RuntimeException('Unknown request.');
 } catch(Throwable $ex) { if($db->inTransaction()) $db->rollBack(); $errors[]=$ex->getMessage(); }
}
if(!empty($_SESSION['financing_flash'])) { $success=$_SESSION['financing_flash']; unset($_SESSION['financing_flash']); }

$loans=$db->query("SELECT l.*, (SELECT id FROM journal_entries je WHERE je.source_type='Financing Loan' AND je.source_id=l.id LIMIT 1) journal_id, COALESCE(p.principal_repaid,0) principal_repaid, COALESCE(p.interest_paid,0) interest_paid, COALESCE(p.charges_paid,0) charges_paid, p.last_payment FROM financing_loans l LEFT JOIN (SELECT loan_id,SUM(principal_paid) principal_repaid,SUM(interest_paid) interest_paid,SUM(charges_paid) charges_paid,MAX(payment_date) last_payment FROM financing_payments GROUP BY loan_id) p ON p.loan_id=l.id ORDER BY FIELD(l.status,'Active','On Hold','Draft','Fully Paid','Cancelled'),l.first_due_date")->fetchAll();
$payments=$db->query("SELECT p.*,l.loan_no,l.lender,l.facility_name,(SELECT id FROM journal_entries je WHERE je.source_type='Financing Payment' AND je.source_id=p.id LIMIT 1) journal_id FROM financing_payments p JOIN financing_loans l ON l.id=p.loan_id ORDER BY p.payment_date DESC,p.id DESC LIMIT 100")->fetchAll();
$activePrincipal=0.0; $totalInterest=0.0; $monthlyAmort=0.0; $nextDue=null; $today=date('Y-m-d');
foreach($loans as $loan) { $out=max(0,(float)$loan['principal']-(float)$loan['principal_repaid']); if($loan['status']==='Active') { $activePrincipal+=$out; $monthlyAmort+=(float)$loan['installment_amount']; $due=$loan['first_due_date']; $n=0; while($due<$today && $n<(int)$loan['term_months']) { $due=fin_date_add_months($loan['first_due_date'],++$n); } if($n<(int)$loan['term_months'] && (!$nextDue||$due<$nextDue)) $nextDue=$due; } $totalInterest+=(float)$loan['interest_paid']; }
$legacyQ=$db->prepare("SELECT id,record_date,reference_no,title,amount,status,notes,created_at FROM module_records WHERE module='financing' ORDER BY id DESC LIMIT 100"); $legacyQ->execute(); $legacy=$legacyQ->fetchAll();
$cashAccounts=$db->query("SELECT id,account_code,account_name FROM chart_of_accounts WHERE is_active=1 AND account_type='Asset' AND (cash_flow_category='Cash' OR account_name LIKE '%cash%' OR account_name LIKE '%bank%') ORDER BY account_code")->fetchAll();
$defaultCashId=0; foreach($cashAccounts as $ca){if(stripos($ca['account_name'],'bank')!==false){$defaultCashId=(int)$ca['id'];break;}} if(!$defaultCashId && $cashAccounts)$defaultCashId=(int)$cashAccounts[0]['id'];
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>NEXTWAVE FMS — Loans & Financing</title><link rel="stylesheet" href="../assets/css/styles.css"><style>
.fin-wrap{display:grid;gap:18px}.fin-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}.fin-kpi{background:var(--panel, #fff);border:1px solid var(--border);border-radius:12px;padding:16px}.fin-kpi small{display:block;color:var(--muted);margin-bottom:8px}.fin-kpi strong{font-size:clamp(18px,2vw,25px);display:block}.fin-kpi span{font-size:12px;color:var(--muted)}.fin-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.fin-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.fin-form .field{min-width:0}.fin-form input,.fin-form select,.fin-form textarea{width:100%;box-sizing:border-box}.fin-wide{grid-column:1/-1}.fin-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.fin-alert{padding:12px 14px;border-radius:9px;margin:12px 0}.fin-error{background:#fef2f2;color:#991b1b}.fin-success{background:#ecfdf5;color:#065f46}.fin-muted{font-size:12px;color:var(--muted)}.fin-table td{vertical-align:top}.fin-status{display:inline-block;border-radius:20px;padding:3px 9px;font-size:11px;background:#eef2ff;color:#3730a3}.fin-status.paid{background:#dcfce7;color:#166534}.fin-status.hold,.fin-status.cancelled{background:#fee2e2;color:#991b1b}.fin-inline{display:flex;gap:6px;align-items:center;flex-wrap:wrap}.fin-inline select{max-width:130px}.fin-inline button{white-space:nowrap}
@media(max-width:900px){.fin-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.fin-grid{grid-template-columns:1fr}}@media(max-width:560px){.fin-kpis{grid-template-columns:1fr 1fr}.fin-form{grid-template-columns:1fr}.fin-wide{grid-column:auto}}
</style></head><body data-module-base="../modules/"><div class="app"><?php require_once __DIR__.'/sidebar.php'; ?><main class="main"><header class="topbar"><div class="topbar-left"><strong>Loans &amp; Financing</strong><span class="breadcrumb">Treasury &amp; Financing</span></div><div class="user-area"><button aria-label="Toggle dark mode" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span class="period-badge">Period: <?php echo e(date('F Y')); ?></span><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php" style="margin-left:10px">Sign out</a><div class="avatar">NW</div></div></header><div class="content"><section class="page fin-wrap">
<div class="page-head"><div><h1>Loans &amp; Financing Management</h1><p>Maintain lender facilities, repayment activity, principal balances and upcoming maturities.</p></div><a class="btn" href="#new-loan">＋ Add Financing</a></div>
<?php foreach($errors as $err): ?><div class="fin-alert fin-error"><?php echo e($err); ?></div><?php endforeach; ?><?php if($success): ?><div class="fin-alert fin-success"><?php echo e($success); ?></div><?php endif; ?>
<div class="fin-kpis"><div class="fin-kpi"><small>Outstanding principal</small><strong><?php echo fin_money($activePrincipal); ?></strong><span>Active facilities only</span></div><div class="fin-kpi"><small>Combined monthly amortization</small><strong><?php echo fin_money($monthlyAmort); ?></strong><span>Contractual estimate for active loans</span></div><div class="fin-kpi"><small>Next scheduled due date</small><strong><?php echo $nextDue?e(date('d M Y',strtotime($nextDue))):'—'; ?></strong><span><?php echo $nextDue?($nextDue<$today?'Past due — verify lender schedule':'Upcoming'):'No active due dates'; ?></span></div><div class="fin-kpi"><small>Interest paid to date</small><strong><?php echo fin_money($totalInterest); ?></strong><span>From recorded repayments</span></div></div>
<div class="fin-actions"><a class="btn secondary" href="journal.php">Journal Entries</a><a class="btn secondary" href="ledger.php">General Ledger</a><a class="btn secondary" href="trial.php">Trial Balance</a><a class="btn secondary" href="financial.php">Financial Statements</a></div>
<div class="fin-grid"><div class="panel" id="new-loan"><h2>Register Loan &amp; Record Disbursement</h2><p class="fin-muted">Use this form only after the proceeds have actually been received. The full principal will be posted as cash/bank received and Loans Payable. Installment is an estimate using a standard monthly reducing-balance formula.</p><form method="post" class="fin-form"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="add_loan"><div class="field"><label>Loan / Facility No. <span class="fin-muted">(optional)</span></label><input name="loan_no" maxlength="50" placeholder="Auto-generated if blank"></div><div class="field"><label>Lender *</label><input name="lender" maxlength="190" required placeholder="Bank / lending institution"></div><div class="field"><label>Facility Name *</label><input name="facility_name" maxlength="190" required placeholder="Business / equipment loan"></div><div class="field"><label>Loan Type</label><select name="loan_type"><option>Term Loan</option><option>Working Capital</option><option>Equipment Financing</option><option>Vehicle Financing</option><option>Credit Line</option><option>Other</option></select></div><div class="field"><label>Agreement Reference</label><input name="agreement_ref" maxlength="100"></div><div class="field"><label>Proceeds Deposited To *</label><select name="cash_account_id" required><?php foreach($cashAccounts as $ca): ?><option value="<?php echo (int)$ca['id']; ?>" <?php echo (int)$ca['id']===$defaultCashId?'selected':''; ?>><?php echo e($ca['account_code'].' — '.$ca['account_name']); ?></option><?php endforeach; ?></select></div><div class="field"><label>Original Principal (₱) *</label><input type="number" name="principal" min="0.01" step="0.01" required></div><div class="field"><label>Annual Interest Rate (%) *</label><input type="number" name="annual_rate" min="0" max="100" step="0.0001" value="0" required></div><div class="field"><label>Term (months) *</label><input type="number" name="term_months" min="1" max="600" required></div><div class="field"><label>Loan Start Date *</label><input type="date" name="start_date" value="<?php echo e(date('Y-m-d')); ?>" required></div><div class="field"><label>First Due Date *</label><input type="date" name="first_due_date" required></div><div class="field fin-wide"><label>Notes</label><textarea name="notes" rows="2" placeholder="Purpose, collateral, covenant or other terms"></textarea></div><div class="field fin-wide"><label><input type="checkbox" name="proceeds_received" value="1" required> I confirm the full principal amount has been received and deposited to the selected cash/bank account.</label></div><div class="fin-actions fin-wide"><button class="btn" type="submit">Save Loan Facility</button></div></form></div>
<div class="panel"><h2>Record Loan Repayment</h2><p class="fin-muted">Record the actual principal, interest and charges from the lender's statement or official receipt. Each saved loan and repayment automatically creates a balanced, posted journal entry. Verify the cash/bank account before saving.</p><form method="post" class="fin-form"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="add_payment"><div class="field fin-wide"><label>Active Loan Facility *</label><select name="loan_id" required><option value="">Select loan</option><?php foreach($loans as $l): if($l['status']==='Active'): ?><option value="<?php echo (int)$l['id']; ?>"><?php echo e($l['loan_no'].' — '.$l['lender'].' / '.$l['facility_name']); ?></option><?php endif; endforeach; ?></select></div><div class="field"><label>Payment Date *</label><input type="date" name="payment_date" value="<?php echo e(date('Y-m-d')); ?>" required></div><div class="field"><label>Payment Method</label><select name="payment_method"><option>Bank Transfer</option><option>Check</option><option>Cash</option><option>Auto Debit</option><option>Other</option></select></div><div class="field"><label>Paid From *</label><select name="cash_account_id" required><?php foreach($cashAccounts as $ca): ?><option value="<?php echo (int)$ca['id']; ?>" <?php echo (int)$ca['id']===$defaultCashId?'selected':''; ?>><?php echo e($ca['account_code'].' — '.$ca['account_name']); ?></option><?php endforeach; ?></select></div><div class="field"><label>Principal Paid (₱)</label><input type="number" name="principal_paid" min="0" step="0.01" value="0"></div><div class="field"><label>Interest Paid (₱)</label><input type="number" name="interest_paid" min="0" step="0.01" value="0"></div><div class="field"><label>Charges / Fees (₱)</label><input type="number" name="charges_paid" min="0" step="0.01" value="0"></div><div class="field"><label>Receipt / Reference No.</label><input name="reference_no" maxlength="100"></div><div class="field fin-wide"><label>Notes</label><textarea name="payment_notes" rows="2"></textarea></div><div class="fin-actions fin-wide"><button class="btn" type="submit" <?php echo !array_filter($loans,fn($x)=>$x['status']==='Active')?'disabled':''; ?>>Record Repayment</button></div></form></div></div>
<div class="panel"><h2>Loan Register</h2><div class="table-wrap"><table class="fin-table"><thead><tr><th>Loan / Lender</th><th>Principal</th><th>Principal Repaid</th><th>Outstanding</th><th>Rate / Term</th><th>Installment</th><th>Maturity</th><th>Status / Action</th></tr></thead><tbody><?php if(!$loans): ?><tr><td colspan="8" class="muted">No loan facilities registered yet. Use Register Loan Facility to begin.</td></tr><?php endif; ?><?php foreach($loans as $l): $out=max(0,(float)$l['principal']-(float)$l['principal_repaid']); $st=strtolower(str_replace(' ','', $l['status'])); ?><tr><td><strong><?php echo e($l['loan_no']); ?></strong><br><?php echo e($l['lender']); ?><br><span class="fin-muted"><?php echo e($l['facility_name'].' · '.$l['loan_type']); ?></span><?php if($l['agreement_ref']): ?><br><span class="fin-muted">Ref: <?php echo e($l['agreement_ref']); ?></span><?php endif; ?></td><td><?php echo fin_money((float)$l['principal']); ?></td><td><?php echo fin_money((float)$l['principal_repaid']); ?></td><td><strong><?php echo fin_money($out); ?></strong></td><td><?php echo number_format((float)$l['annual_rate'],4); ?>% p.a.<br><?php echo (int)$l['term_months']; ?> months</td><td><?php echo fin_money((float)$l['installment_amount']); ?></td><td><?php echo e(date('d M Y',strtotime($l['maturity_date']))); ?></td><td><span class="fin-status <?php echo e($st); ?>"><?php echo e($l['status']); ?></span><?php if(!empty($l['journal_id'])): ?><div class="fin-muted"><a href="journal.php?view=<?php echo (int)$l['journal_id']; ?>">Journal posted</a></div><?php else: ?><form method="post" class="fin-inline" style="margin-top:8px"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="post_existing_loan"><input type="hidden" name="loan_id" value="<?php echo (int)$l['id']; ?>"><select name="cash_account_id" required><?php foreach($cashAccounts as $ca): ?><option value="<?php echo (int)$ca['id']; ?>" <?php echo (int)$ca['id']===$defaultCashId?'selected':''; ?>><?php echo e($ca['account_code'].' — '.$ca['account_name']); ?></option><?php endforeach; ?></select><button class="btn btn-small" type="submit">Post to Journal</button></form><?php endif; ?><?php if(in_array($l['status'],['Active','On Hold'],true)): ?><form method="post" class="fin-inline" style="margin-top:8px"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="update_status"><input type="hidden" name="loan_id" value="<?php echo (int)$l['id']; ?>"><select name="status"><option value="Active" <?php echo $l['status']==='Active'?'selected':''; ?>>Active</option><option value="On Hold" <?php echo $l['status']==='On Hold'?'selected':''; ?>>On Hold</option><option value="Cancelled">Cancelled</option></select><button class="btn btn-small" type="submit">Update</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<div class="panel"><h2>Repayment History</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Loan / Lender</th><th>Reference</th><th>Method</th><th class="num">Principal</th><th class="num">Interest</th><th class="num">Charges</th><th class="num">Total</th></tr></thead><tbody><?php if(!$payments): ?><tr><td colspan="8" class="muted">No repayments recorded yet.</td></tr><?php endif; ?><?php foreach($payments as $p): $total=(float)$p['principal_paid']+(float)$p['interest_paid']+(float)$p['charges_paid']; ?><tr><td><?php echo e(date('d M Y',strtotime($p['payment_date']))); ?></td><td><?php echo e($p['loan_no'].' · '.$p['lender']); ?><br><span class="fin-muted"><?php echo e($p['facility_name']); ?></span></td><td><?php echo e($p['reference_no']??'—'); ?><?php if(!empty($p['journal_id'])): ?><div class="fin-muted"><a href="journal.php?view=<?php echo (int)$p['journal_id']; ?>">Journal posted</a></div><?php else: ?><form method="post" class="fin-inline"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="post_existing_payment"><input type="hidden" name="payment_id" value="<?php echo (int)$p['id']; ?>"><select name="cash_account_id" required><?php foreach($cashAccounts as $ca): ?><option value="<?php echo (int)$ca['id']; ?>" <?php echo (int)$ca['id']===$defaultCashId?'selected':''; ?>><?php echo e($ca['account_code'].' — '.$ca['account_name']); ?></option><?php endforeach; ?></select><button class="btn btn-small" type="submit">Post</button></form><?php endif; ?></td><td><?php echo e($p['payment_method']); ?></td><td class="num"><?php echo fin_money((float)$p['principal_paid']); ?></td><td class="num"><?php echo fin_money((float)$p['interest_paid']); ?></td><td class="num"><?php echo fin_money((float)$p['charges_paid']); ?></td><td class="num"><strong><?php echo fin_money($total); ?></strong></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php if($legacy): ?><div class="panel"><h2>Legacy Financing Notes</h2><p class="fin-muted">These are older generic module records. They remain available for reference and are not included in loan balances until entered as a formal facility.</p><div class="table-wrap"><table><thead><tr><th>Date</th><th>Reference</th><th>Description</th><th>Amount</th><th>Status</th></tr></thead><tbody><?php foreach($legacy as $r): ?><tr><td><?php echo e($r['record_date']??'—'); ?></td><td><?php echo e($r['reference_no']??'—'); ?></td><td><?php echo e($r['title']); ?></td><td><?php echo fin_money((float)$r['amount']); ?></td><td><?php echo e($r['status']); ?></td></tr><?php endforeach; ?></tbody></table></div></div><?php endif; ?>
<div class="panel"><h2>Accounting &amp; Control Notes</h2><ul><li>Recognize loan proceeds by debiting the applicable cash/bank account and crediting the appropriate current or non-current loan liability.</li><li>Split each repayment between principal, interest expense and lender charges using the actual lender amortization statement.</li><li>Reclassify the portion due within the next 12 months as current liability at each reporting date, based on the contractual schedule.</li><li>Reconcile the loan register to bank statements, lender statements and the general ledger.</li><li>The monthly installment shown is an estimate only; fees, insurance, repricing, grace periods and lender-specific methods may change the actual amount.</li></ul><p class="fin-muted">This module maintains the operational loan subledger. Journal posting is intentionally not automated yet to avoid duplicate or unsupported accounting entries.</p></div>
</section><div class="footer">NEXTWAVE Financial Management System · Loans &amp; Financing · Database-backed subledger</div></div></main></div><div class="toast" id="toast" role="status" aria-live="polite"></div><script src="../assets/js/app.js"></script></body></html>

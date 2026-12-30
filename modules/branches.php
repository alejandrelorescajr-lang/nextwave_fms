<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

/*
 * Branch and Area Operator module.
 * The remittance table is installed idempotently so existing installations
 * can use this module without manually editing the database dump.
 */
db()->exec("CREATE TABLE IF NOT EXISTS branch_remittances (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    branch_id BIGINT UNSIGNED NOT NULL,
    operator_name VARCHAR(150) NOT NULL,
    collection_date DATE NOT NULL,
    subscribers_billed INT UNSIGNED NOT NULL DEFAULT 0,
    amount_collected DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    amount_remitted DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    payment_channel VARCHAR(30) NOT NULL,
    remittance_reference VARCHAR(100) DEFAULT NULL,
    status ENUM('Pending','Reconciled','Disputed','Voided') NOT NULL DEFAULT 'Pending',
    notes TEXT DEFAULT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    verified_by BIGINT UNSIGNED DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_branch_remit_date (collection_date),
    INDEX idx_branch_remit_branch (branch_id),
    CONSTRAINT fk_branch_remit_branch FOREIGN KEY (branch_id) REFERENCES branches(id)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

function branch_redirect(string $query = ''): never {
    header('Location: branches.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}
function branch_post_string(string $key, int $max = 255): string {
    return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max);
}
function branch_valid_date(string $date): bool {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'save_branch') {
            $id = (int)($_POST['branch_id'] ?? 0);
            $code = strtoupper(branch_post_string('branch_code', 30));
            $name = branch_post_string('branch_name', 150);
            $address = branch_post_string('address', 2000);
            $contact = branch_post_string('contact_person', 150);
            $status = (string)($_POST['status'] ?? 'Active');
            if ($code === '' || $name === '') throw new RuntimeException('Branch code and branch name are required.');
            if (!in_array($status, ['Active','Inactive'], true)) throw new RuntimeException('Invalid branch status.');
            if ($id > 0) {
                $q = db()->prepare('UPDATE branches SET branch_code=?, branch_name=?, address=?, contact_person=?, status=? WHERE id=?');
                $q->execute([$code,$name,$address ?: null,$contact ?: null,$status,$id]);
                if (!$q->rowCount() && !db()->query("SELECT 1 FROM branches WHERE id=".(int)$id)->fetchColumn()) throw new RuntimeException('Branch not found.');
                audit('UPDATE','branches',$id,['branch_code'=>$code,'branch_name'=>$name,'status'=>$status]);
            } else {
                $q = db()->prepare('INSERT INTO branches(branch_code,branch_name,address,contact_person,status) VALUES(?,?,?,?,?)');
                $q->execute([$code,$name,$address ?: null,$contact ?: null,$status]);
                $id = (int)db()->lastInsertId();
                audit('CREATE','branches',$id,['branch_code'=>$code,'branch_name'=>$name]);
            }
            branch_redirect('saved=branch');
        }

        if ($action === 'save_remittance') {
            $branchId = (int)($_POST['branch_id'] ?? 0);
            $operator = branch_post_string('operator_name',150);
            $date = branch_post_string('collection_date',10);
            $billed = filter_var($_POST['subscribers_billed'] ?? 0, FILTER_VALIDATE_INT);
            $collected = filter_var($_POST['amount_collected'] ?? null, FILTER_VALIDATE_FLOAT);
            $remitted = filter_var($_POST['amount_remitted'] ?? null, FILTER_VALIDATE_FLOAT);
            $channel = (string)($_POST['payment_channel'] ?? '');
            $reference = branch_post_string('remittance_reference',100);
            $notes = branch_post_string('notes',2000);
            $validBranch = db()->prepare("SELECT id FROM branches WHERE id=? AND status='Active'");
            $validBranch->execute([$branchId]);
            if (!$validBranch->fetchColumn()) throw new RuntimeException('Select an active branch / service area.');
            if ($operator === '' || !branch_valid_date($date)) throw new RuntimeException('Area Operator and a valid collection date are required.');
            if ($billed === false || $billed < 0 || $collected === false || $remitted === false || $collected < 0 || $remitted < 0) throw new RuntimeException('Enter valid non-negative subscriber and amount values.');
            if (!in_array($channel,['GCash','Bank','Cash','Mixed'],true)) throw new RuntimeException('Select a valid collection channel.');
            if ($remitted > $collected) throw new RuntimeException('Amount remitted cannot exceed amount collected.');
            $q=db()->prepare("INSERT INTO branch_remittances(branch_id,operator_name,collection_date,subscribers_billed,amount_collected,amount_remitted,payment_channel,remittance_reference,notes,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)");
            $q->execute([$branchId,$operator,$date,$billed,number_format((float)$collected,2,'.',''),number_format((float)$remitted,2,'.',''),$channel,$reference ?: null,$notes ?: null,(int)$_SESSION['user_id']]);
            $id=(int)db()->lastInsertId();
            audit('CREATE','branch_remittances',$id,['branch_id'=>$branchId,'collected'=>$collected,'remitted'=>$remitted]);
            branch_redirect('saved=remittance');
        }

        if ($action === 'verify_remittance') {
            require_role(['Administrator','Admin','Accountant','Treasury Officer']);
            $id=(int)($_POST['remittance_id'] ?? 0);
            $status=(string)($_POST['new_status'] ?? '');
            if (!in_array($status,['Reconciled','Disputed','Voided'],true)) throw new RuntimeException('Invalid reconciliation status.');
            $q=db()->prepare("UPDATE branch_remittances SET status=?, verified_by=?, verified_at=NOW() WHERE id=? AND status='Pending'");
            $q->execute([$status,(int)$_SESSION['user_id'],$id]);
            if (!$q->rowCount()) throw new RuntimeException('Remittance not found or it has already been processed.');
            audit(strtoupper($status),'branch_remittances',$id,['status'=>$status]);
            branch_redirect('saved=verified');
        }
        throw new RuntimeException('Unknown request.');
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $message = $ex->getCode() === '23000' ? 'Branch code already exists or the branch is referenced by another record.' : 'The record could not be saved due to a database error.';
    } catch (Throwable $ex) {
        $message = $ex->getMessage();
    }
}

$branches = db()->query('SELECT b.*, (SELECT COUNT(*) FROM branch_remittances r WHERE r.branch_id=b.id AND r.status <> "Voided") AS report_count FROM branches b ORDER BY b.branch_name')->fetchAll();
$editBranch = null;
if (isset($_GET['edit'])) {
    $q=db()->prepare('SELECT * FROM branches WHERE id=?');
    $q->execute([(int)$_GET['edit']]);
    $editBranch=$q->fetch() ?: null;
}
$monthStart=date('Y-m-01'); $nextMonth=date('Y-m-01',strtotime('+1 month'));
$summaryQ=db()->prepare("SELECT COUNT(DISTINCT branch_id) active_areas, COALESCE(SUM(amount_collected),0) collections, COALESCE(SUM(amount_collected-amount_remitted),0) outstanding, COALESCE(SUM(subscribers_billed),0) billed FROM branch_remittances r JOIN branches b ON b.id=r.branch_id WHERE r.collection_date>=? AND r.collection_date<? AND r.status <> 'Voided'");
$summaryQ->execute([$monthStart,$nextMonth]); $summary=$summaryQ->fetch();
$pendingCount=(int)db()->query("SELECT COUNT(*) FROM branch_remittances WHERE status='Pending'")->fetchColumn();
$remitQ=db()->prepare("SELECT r.*,b.branch_code,b.branch_name FROM branch_remittances r JOIN branches b ON b.id=r.branch_id WHERE r.collection_date>=? AND r.collection_date<? AND r.status <> 'Voided' ORDER BY r.collection_date DESC,r.id DESC");
$remitQ->execute([$monthStart,$nextMonth]); $remittances=$remitQ->fetchAll();
$history=db()->query("SELECT r.*,b.branch_code,b.branch_name FROM branch_remittances r JOIN branches b ON b.id=r.branch_id ORDER BY r.id DESC LIMIT 100")->fetchAll();
function peso($n): string { return '₱'.number_format((float)$n,2); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<title>NEXTWAVE Financial Management System — Branches & Area Operators</title>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="../assets/css/styles.css">
<style>
.branch-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:18px 0}.branch-kpi{background:var(--panel,#fff);border:1px solid var(--border);border-radius:12px;padding:17px}.branch-kpi small{display:block;color:var(--muted);margin-bottom:8px}.branch-kpi strong{font-size:23px;display:block}.branch-kpi span{font-size:12px;color:var(--muted)}.branch-form{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:13px}.branch-form label{display:flex;flex-direction:column;gap:6px;font-size:13px;color:var(--muted)}.branch-form input,.branch-form select,.branch-form textarea{width:100%;min-width:0}.branch-form .wide{grid-column:1/-1}.branch-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.branch-status{display:inline-block;border-radius:20px;padding:4px 9px;font-size:11px;background:var(--secondary-btn);color:var(--text)}.branch-status.pending{background:var(--orange-bg);color:var(--orange)}.branch-status.good{background:var(--green-bg);color:var(--green)}.branch-status.bad{background:var(--red-bg);color:var(--red)}.branch-section{margin-top:16px}.branch-section h2{margin-bottom:14px}.branch-alert{padding:12px 14px;border-radius:9px;margin:12px 0;background:var(--orange-bg);color:var(--text)}.branch-alert.success{background:var(--green-bg)}.branch-muted{font-size:12px;color:var(--muted)}@media(max-width:900px){.branch-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.branch-form{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.branch-kpis,.branch-form{grid-template-columns:1fr}.branch-form .wide{grid-column:auto}}
</style>
</head>
<body data-module-base="../modules/">
<div class="app">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<main class="main">
<header class="topbar"><div class="topbar-left"><strong>Branches & Area Operator Accounting</strong><span class="breadcrumb">Branch Operations</span></div>
<div class="user-area"><button aria-label="Toggle dark mode" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span class="period-badge">Period: <?php echo e(date('F Y')); ?></span><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php" style="margin-left:10px">Sign out</a><div class="avatar">NW</div></div></header>
<div class="content">
<div class="page-head"><div><h1>Branches & Area Operator Accounting</h1><p>Manage service areas, Area Operators, daily collections, remittances and reconciliation.</p></div><a class="btn" href="#branchSetup">＋ Add Branch / Area</a></div>
<?php if (!empty($message)): ?><div class="branch-alert"><?php echo e($message); ?></div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="branch-alert success"><?php echo e(['branch'=>'Branch saved successfully.','remittance'=>'Remittance report saved and awaiting verification.','verified'=>'Remittance status updated.'][$_GET['saved']] ?? 'Changes saved.'); ?></div><?php endif; ?>
<div class="branch-kpis">
<div class="branch-kpi"><small>Active service areas</small><strong><?php echo count(array_filter($branches,fn($b)=>$b['status']==='Active')); ?></strong><span>Registered branches / service areas</span></div>
<div class="branch-kpi"><small>Reported collections · this month</small><strong><?php echo peso($summary['collections']); ?></strong><span>Excludes voided reports</span></div>
<div class="branch-kpi"><small>Unremitted balance · this month</small><strong><?php echo peso($summary['outstanding']); ?></strong><span><?php echo $pendingCount; ?> reports awaiting review</span></div>
<div class="branch-kpi"><small>Subscribers billed · this month</small><strong><?php echo number_format((int)$summary['billed']); ?></strong><span>Sum of submitted billing counts</span></div>
</div>

<section class="panel branch-section" id="branchSetup">
<h2><?php echo $editBranch ? 'Edit Branch / Area' : 'Branch & Area Operator Setup'; ?></h2>
<form method="post" class="branch-form">
<input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="save_branch"><input type="hidden" name="branch_id" value="<?php echo (int)($editBranch['id']??0); ?>">
<label>Branch / Area Code<input name="branch_code" maxlength="30" required placeholder="e.g. AO-QC-001" value="<?php echo e($editBranch['branch_code']??''); ?>"></label>
<label>Branch / Service Area Name<input name="branch_name" maxlength="150" required placeholder="e.g. Barangay 171" value="<?php echo e($editBranch['branch_name']??''); ?>"></label>
<label>Area Operator / Contact Person<input name="contact_person" maxlength="150" placeholder="Full name" value="<?php echo e($editBranch['contact_person']??''); ?>"></label>
<label>Status<select name="status"><option value="Active" <?php echo (($editBranch['status']??'Active')==='Active')?'selected':''; ?>>Active</option><option value="Inactive" <?php echo (($editBranch['status']??'')==='Inactive')?'selected':''; ?>>Inactive</option></select></label>
<label class="wide">Complete Address<textarea name="address" rows="2" placeholder="Street, barangay, city, province"><?php echo e($editBranch['address']??''); ?></textarea></label>
<div class="wide branch-actions"><button class="btn" type="submit"><?php echo $editBranch?'Update Branch':'Save Branch'; ?></button><?php if($editBranch): ?><a class="btn secondary" href="branches.php">Cancel edit</a><?php endif; ?></div>
</form>
</section>

<section class="panel branch-section">
<h2>Registered Branches & Service Areas</h2><div class="table-wrap"><table><thead><tr><th>Code</th><th>Branch / Service Area</th><th>Area Operator / Contact</th><th>Address</th><th>Reports</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php if(!$branches): ?><tr><td colspan="7" class="branch-muted">No branches registered. Add your first branch above.</td></tr><?php endif; ?>
<?php foreach($branches as $b): ?><tr><td><?php echo e($b['branch_code']); ?></td><td><strong><?php echo e($b['branch_name']); ?></strong></td><td><?php echo e($b['contact_person']??'—'); ?></td><td><?php echo e($b['address']??'—'); ?></td><td><?php echo (int)$b['report_count']; ?></td><td><span class="branch-status <?php echo $b['status']==='Active'?'good':'bad'; ?>"><?php echo e($b['status']); ?></span></td><td><a class="btn secondary sm" href="branches.php?edit=<?php echo (int)$b['id']; ?>#branchSetup">Edit</a></td></tr><?php endforeach; ?>
</tbody></table></div>
</section>

<section class="panel branch-section" id="remittanceForm">
<h2>Area Operator Collection & Remittance Report</h2>
<p class="branch-muted">Record collections reported by an Area Operator. A report remains Pending until an authorized reviewer verifies supporting bank / e-wallet evidence.</p>
<form method="post" class="branch-form" style="margin-top:14px">
<input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="save_remittance">
<label>Branch / Service Area<select name="branch_id" required><option value="">Select active area</option><?php foreach($branches as $b): if($b['status']!=='Active')continue; ?><option value="<?php echo (int)$b['id']; ?>"><?php echo e($b['branch_code'].' — '.$b['branch_name']); ?></option><?php endforeach; ?></select></label>
<label>Area Operator Name<input name="operator_name" required maxlength="150" placeholder="Full name"></label>
<label>Collection Date<input type="date" name="collection_date" required value="<?php echo e(date('Y-m-d')); ?>"></label>
<label>Subscribers Billed<input type="number" name="subscribers_billed" min="0" step="1" value="0" required></label>
<label>Amount Collected (₱)<input type="number" name="amount_collected" min="0" step="0.01" required value="0.00"></label>
<label>Amount Remitted (₱)<input type="number" name="amount_remitted" min="0" step="0.01" required value="0.00"></label>
<label>Collection Channel<select name="payment_channel" required><option>GCash</option><option>Bank</option><option>Cash</option><option>Mixed</option></select></label>
<label>Deposit / Remittance Reference<input name="remittance_reference" maxlength="100" placeholder="Bank reference / receipt no."></label>
<label class="wide">Notes<textarea name="notes" rows="2" placeholder="Optional collection details or explanation for variance"></textarea></label>
<div class="wide branch-actions"><button class="btn" type="submit" <?php echo !$branches?'disabled':''; ?>>Submit Remittance Report</button></div>
</form>
<div class="branch-alert">Control reminder: collections reported are not automatically recognized as confirmed cash. Reconcile them against actual bank, e-wallet, or cash custody evidence before approval and posting.</div>
</section>

<section class="panel branch-section">
<h2>Current Month — Area Performance & Reconciliation</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Area</th><th>Operator</th><th>Subscribers billed</th><th>Collected</th><th>Remitted</th><th>Variance</th><th>Channel / Ref.</th><th>Status</th></tr></thead><tbody>
<?php if(!$remittances): ?><tr><td colspan="9" class="branch-muted">No remittance reports for this month.</td></tr><?php endif; ?>
<?php foreach($remittances as $r): $variance=(float)$r['amount_collected']-(float)$r['amount_remitted']; ?><tr><td><?php echo e($r['collection_date']); ?></td><td><?php echo e($r['branch_name']); ?></td><td><?php echo e($r['operator_name']); ?></td><td><?php echo number_format((int)$r['subscribers_billed']); ?></td><td class="num"><?php echo peso($r['amount_collected']); ?></td><td class="num"><?php echo peso($r['amount_remitted']); ?></td><td class="num"><?php echo peso($variance); ?></td><td><?php echo e($r['payment_channel']); ?><br><span class="branch-muted"><?php echo e($r['remittance_reference']??'—'); ?></span></td><td><span class="branch-status <?php echo $r['status']==='Reconciled'?'good':($r['status']==='Pending'?'pending':'bad'); ?>"><?php echo e($r['status']); ?></span>
<?php if($r['status']==='Pending'): ?><form method="post" class="branch-actions" style="margin-top:7px"><input type="hidden" name="csrf" value="<?php echo e(csrf_token()); ?>"><input type="hidden" name="action" value="verify_remittance"><input type="hidden" name="remittance_id" value="<?php echo (int)$r['id']; ?>"><button class="btn secondary sm" name="new_status" value="Reconciled" type="submit">Reconcile</button><button class="btn secondary sm" name="new_status" value="Disputed" type="submit">Dispute</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div>
</section>

<section class="panel branch-section">
<h2>Remittance History <span class="branch-muted">Latest 100 reports</span></h2><div class="table-wrap"><table><thead><tr><th>Report #</th><th>Date</th><th>Area</th><th>Operator</th><th>Collected</th><th>Remitted</th><th>Variance</th><th>Status</th><th>Submitted</th></tr></thead><tbody>
<?php if(!$history): ?><tr><td colspan="9" class="branch-muted">No history available.</td></tr><?php endif; ?>
<?php foreach($history as $r): ?><tr><td>AO-<?php echo str_pad((string)$r['id'],6,'0',STR_PAD_LEFT); ?></td><td><?php echo e($r['collection_date']); ?></td><td><?php echo e($r['branch_code'].' — '.$r['branch_name']); ?></td><td><?php echo e($r['operator_name']); ?></td><td class="num"><?php echo peso($r['amount_collected']); ?></td><td class="num"><?php echo peso($r['amount_remitted']); ?></td><td class="num"><?php echo peso((float)$r['amount_collected']-(float)$r['amount_remitted']); ?></td><td><?php echo e($r['status']); ?></td><td><?php echo e($r['created_at']); ?></td></tr><?php endforeach; ?>
</tbody></table></div>
</section>
<div class="footer">NEXTWAVE Financial Management System · Branch and Area Operator Accounting</div>
</div></main></div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="../assets/js/app.js"></script>
</body></html>

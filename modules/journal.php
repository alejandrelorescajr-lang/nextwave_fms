<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$financeRoles = ['Administrator','Finance Manager','Accountant'];
$canPost = in_array($_SESSION['role'] ?? '', $financeRoles, true);
$errors = [];
$notice = '';
$today = date('Y-m-d');

function journal_redirect(string $message, int $id = 0): never {
    $url = 'journal.php?msg=' . rawurlencode($message);
    if ($id) $url .= '&view=' . $id;
    header('Location: ' . $url); exit;
}
function journal_number(PDO $pdo, string $date): string {
    $prefix = 'JE-' . date('Y', strtotime($date)) . '-';
    $q = $pdo->prepare("SELECT journal_no FROM journal_entries WHERE journal_no LIKE ? ORDER BY id DESC LIMIT 1");
    $q->execute([$prefix . '%']);
    $last = (string)$q->fetchColumn();
    $seq = 1;
    if (preg_match('/-(\d+)$/', $last, $m)) $seq = (int)$m[1] + 1;
    return $prefix . str_pad((string)$seq, 5, '0', STR_PAD_LEFT);
}
function journal_lines_from_post(array $post, PDO $pdo): array {
    $ids = $post['account_id'] ?? [];
    $descs = $post['line_description'] ?? [];
    $debits = $post['debit'] ?? [];
    $credits = $post['credit'] ?? [];
    if (!is_array($ids) || !is_array($debits) || !is_array($credits)) throw new RuntimeException('Invalid journal line data.');
    $lines = []; $totalD = 0.0; $totalC = 0.0;
    foreach ($ids as $i => $rawId) {
        $accountId = (int)$rawId;
        $debit = round((float)($debits[$i] ?? 0), 2);
        $credit = round((float)($credits[$i] ?? 0), 2);
        $desc = trim((string)($descs[$i] ?? ''));
        if ($accountId === 0 && $debit == 0 && $credit == 0 && $desc === '') continue;
        if ($accountId <= 0) throw new RuntimeException('Select an account for every populated line.');
        if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0)) throw new RuntimeException('Each line must have a non-negative debit OR credit, not both.');
        if (($debit + $credit) <= 0) throw new RuntimeException('Each journal line must have a debit or credit amount greater than zero.');
        $check = $pdo->prepare('SELECT id FROM chart_of_accounts WHERE id=? AND is_active=1');
        $check->execute([$accountId]);
        if (!$check->fetchColumn()) throw new RuntimeException('An account is invalid or inactive.');
        $lines[] = ['account_id'=>$accountId,'description'=>$desc ?: null,'debit'=>$debit,'credit'=>$credit];
        $totalD += $debit; $totalC += $credit;
    }
    if (count($lines) < 2) throw new RuntimeException('A journal entry must contain at least two accounting lines.');
    if ($totalD <= 0 || abs($totalD - $totalC) > 0.005) throw new RuntimeException('Journal is not balanced. Total debit and credit must be equal.');
    return $lines;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($action === 'save') {
            $date = (string)($_POST['journal_date'] ?? '');
            $description = trim((string)($_POST['description'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) throw new RuntimeException('Enter a valid journal date.');
            if ($description === '') throw new RuntimeException('Journal description is required.');
            $lines = journal_lines_from_post($_POST, $pdo);
            $pdo->beginTransaction();
            if ($id > 0) {
                $q = $pdo->prepare('SELECT * FROM journal_entries WHERE id=? FOR UPDATE'); $q->execute([$id]); $existing = $q->fetch();
                if (!$existing || $existing['status'] !== 'Draft' || $existing['source_type'] !== null) throw new RuntimeException('Only manual draft journals can be edited.');
                $pdo->prepare('UPDATE journal_entries SET journal_date=?,description=? WHERE id=?')->execute([$date,$description,$id]);
                $pdo->prepare('DELETE FROM journal_lines WHERE journal_id=?')->execute([$id]);
                $journalId = $id;
                audit('UPDATE','journal_entries',$id,['journal_no'=>$existing['journal_no']]);
            } else {
                $number = journal_number($pdo, $date);
                $q = $pdo->prepare("INSERT INTO journal_entries(journal_no,journal_date,description,source_type,source_id,status,created_by) VALUES(?,?,?,NULL,NULL,'Draft',?)");
                $q->execute([$number,$date,$description,(int)$_SESSION['user_id']]);
                $journalId = (int)$pdo->lastInsertId();
                audit('CREATE','journal_entries',$journalId,['journal_no'=>$number]);
            }
            $ins = $pdo->prepare('INSERT INTO journal_lines(journal_id,account_id,line_description,debit,credit) VALUES(?,?,?,?,?)');
            foreach ($lines as $line) $ins->execute([$journalId,$line['account_id'],$line['description'],$line['debit'],$line['credit']]);
            $pdo->commit();
            journal_redirect('Draft journal saved successfully.', $journalId);
        }
        if ($action === 'post') {
            if (!$canPost) throw new RuntimeException('Only authorized finance users may post journal entries.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM journal_entries WHERE id=? FOR UPDATE'); $q->execute([$id]); $entry=$q->fetch();
            if (!$entry || $entry['status'] !== 'Draft' || $entry['source_type'] !== null) throw new RuntimeException('Only manual draft journals can be posted here.');
            $lq=$pdo->prepare('SELECT jl.*,coa.is_active FROM journal_lines jl JOIN chart_of_accounts coa ON coa.id=jl.account_id WHERE jl.journal_id=?');
            $lq->execute([$id]); $lines=$lq->fetchAll(); $d=0.0; $c=0.0;
            foreach($lines as $line){ if(!(int)$line['is_active']) throw new RuntimeException('Posting blocked: a journal account is inactive.'); $d+=(float)$line['debit']; $c+=(float)$line['credit'];}
            if(count($lines)<2 || $d<=0 || abs($d-$c)>0.005) throw new RuntimeException('Posting blocked: journal lines are missing or out of balance.');
            $pdo->prepare("UPDATE journal_entries SET status='Posted',posted_by=? WHERE id=?")->execute([(int)$_SESSION['user_id'],$id]);
            audit('POST','journal_entries',$id,['journal_no'=>$entry['journal_no']]);
            $pdo->commit(); journal_redirect('Journal posted to the General Ledger.', $id);
        }
        if ($action === 'delete') {
            if (!$canPost) throw new RuntimeException('You do not have permission to delete journal drafts.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM journal_entries WHERE id=? FOR UPDATE'); $q->execute([$id]); $entry=$q->fetch();
            if (!$entry || $entry['status'] !== 'Draft' || $entry['source_type'] !== null) throw new RuntimeException('Only manual draft journals can be deleted.');
            $pdo->prepare('DELETE FROM journal_entries WHERE id=?')->execute([$id]);
            audit('DELETE','journal_entries',$id,['journal_no'=>$entry['journal_no']]);
            $pdo->commit(); journal_redirect('Draft journal deleted.');
        }
        if ($action === 'reverse') {
            if (!$canPost) throw new RuntimeException('Only authorized finance users may reverse a posted journal.');
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT * FROM journal_entries WHERE id=? FOR UPDATE'); $q->execute([$id]); $entry=$q->fetch();
            if (!$entry || $entry['status'] !== 'Posted') throw new RuntimeException('Only a posted journal can be reversed.');
            $lq=$pdo->prepare('SELECT * FROM journal_lines WHERE journal_id=? ORDER BY id'); $lq->execute([$id]); $lines=$lq->fetchAll();
            if(count($lines)<2) throw new RuntimeException('Cannot reverse a journal with no complete lines.');
            $reverseNo = journal_number($pdo, date('Y-m-d'));
            $desc = 'Reversal of ' . $entry['journal_no'] . ' — ' . (string)$entry['description'];
            $ins=$pdo->prepare("INSERT INTO journal_entries(journal_no,journal_date,description,source_type,source_id,status,created_by,posted_by) VALUES(?,?,?,'Reversal',?,'Posted',?,?)");
            $ins->execute([$reverseNo,date('Y-m-d'),$desc,$id,(int)$_SESSION['user_id'],(int)$_SESSION['user_id']]);
            $reverseId=(int)$pdo->lastInsertId();
            $li=$pdo->prepare('INSERT INTO journal_lines(journal_id,account_id,line_description,debit,credit) VALUES(?,?,?,?,?)');
            foreach($lines as $line) $li->execute([$reverseId,$line['account_id'],'Reversal: '.(string)$line['line_description'],(float)$line['credit'],(float)$line['debit']]);
            $pdo->prepare("UPDATE journal_entries SET status='Reversed' WHERE id=?")->execute([$id]);
            audit('REVERSE','journal_entries',$id,['journal_no'=>$entry['journal_no'],'reversal_journal_no'=>$reverseNo,'reversal_id'=>$reverseId]);
            $pdo->commit(); journal_redirect('Journal reversed. The reversing entry has been posted.', $reverseId);
        }
        throw new RuntimeException('Unknown journal action.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors[] = $ex instanceof PDOException ? 'Database error while processing the journal. Please verify the database schema and try again.' : $ex->getMessage();
        error_log($ex->getMessage());
    }
}

$accounts=$pdo->query("SELECT id,account_code,account_name,account_type FROM chart_of_accounts WHERE is_active=1 ORDER BY account_code")->fetchAll();
$search=trim((string)($_GET['q']??'')); $status=trim((string)($_GET['status']??''));
$sql="SELECT j.*,u.name creator_name,(SELECT COALESCE(SUM(debit),0) FROM journal_lines WHERE journal_id=j.id) total_debit,(SELECT COALESCE(SUM(credit),0) FROM journal_lines WHERE journal_id=j.id) total_credit FROM journal_entries j LEFT JOIN users u ON u.id=j.created_by WHERE 1=1";
$params=[];
if($search!==''){$sql.=' AND (j.journal_no LIKE ? OR j.description LIKE ? OR j.source_type LIKE ?)';$like='%'.$search.'%';array_push($params,$like,$like,$like);}
if($status!==''){$sql.=' AND j.status=?';$params[]=$status;}
$sql.=' ORDER BY j.journal_date DESC,j.id DESC LIMIT 300';
$q=$pdo->prepare($sql);$q->execute($params);$entries=$q->fetchAll();
$selectedId=(int)($_GET['view']??$_GET['edit']??0);$selected=null;$selectedLines=[];
if($selectedId){$q=$pdo->prepare('SELECT j.*,u.name creator_name,p.name poster_name FROM journal_entries j LEFT JOIN users u ON u.id=j.created_by LEFT JOIN users p ON p.id=j.posted_by WHERE j.id=?');$q->execute([$selectedId]);$selected=$q->fetch();if($selected){$l=$pdo->prepare('SELECT jl.*,a.account_code,a.account_name FROM journal_lines jl JOIN chart_of_accounts a ON a.id=jl.account_id WHERE jl.journal_id=? ORDER BY jl.id');$l->execute([$selectedId]);$selectedLines=$l->fetchAll();}}
$editMode=isset($_GET['edit']) && $selected && $selected['status']==='Draft' && $selected['source_type']===null;
$msg=(string)($_GET['msg']??'');
$sum=$pdo->query("SELECT COUNT(*) total,SUM(status='Draft') drafts,SUM(status='Posted') posted,SUM(status='Reversed') reversed FROM journal_entries")->fetch();
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Journal Entries | NEXTWAVE FMS</title><link rel="stylesheet" href="../assets/css/styles.css">
<style>
.j-kpis{display:grid;grid-template-columns:repeat(4,minmax(130px,1fr));gap:12px;margin:16px 0}.j-kpi,.j-panel{background:var(--panel);border:1px solid var(--border);border-radius:12px;padding:16px}.j-kpi small{display:block;color:var(--muted)}.j-kpi strong{font-size:23px}.j-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}.j-field label{display:block;font-size:13px;margin-bottom:5px}.j-field input,.j-field select,.j-field textarea{width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;background:var(--panel);color:var(--text)}.j-lines{width:100%;border-collapse:collapse}.j-lines th,.j-lines td{padding:7px;border-bottom:1px solid var(--border);text-align:left}.j-lines input,.j-lines select{width:100%;min-width:90px;padding:8px;border:1px solid var(--border);border-radius:6px;background:var(--panel);color:var(--text)}.j-lines .acct{min-width:220px}.j-toolbar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:space-between}.j-toolbar form{display:flex;gap:8px;flex-wrap:wrap}.j-toolbar input,.j-toolbar select{padding:9px;border:1px solid var(--border);border-radius:7px;background:var(--panel);color:var(--text)}.j-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.j-status{font-size:12px;border-radius:20px;padding:4px 9px;background:rgba(100,116,139,.15)}.j-status.Posted{color:#15803d}.j-status.Draft{color:#64748b}.j-status.Reversed{color:#b45309}.j-message{padding:11px 14px;border-radius:8px;margin:12px 0;background:#eff6ff;color:#1d4ed8}.j-error{padding:11px 14px;border-radius:8px;margin:12px 0;background:#fef2f2;color:#b91c1c}.j-num{text-align:right;white-space:nowrap}.muted{color:var(--muted)}@media(max-width:850px){.j-kpis{grid-template-columns:repeat(2,1fr)}.j-grid{grid-template-columns:1fr}.table-wrap{overflow-x:auto}}@media print{.sidebar,.topbar,.no-print,.footer{display:none!important}.main{margin:0!important}.content{padding:0!important}}
</style></head><body data-module-base="../modules/"><div class="app">
<?php require __DIR__.'/sidebar.php'; ?><main class="main">
<header class="topbar"><div class="topbar-left"><strong>Journal Entries</strong><span class="breadcrumb">Accounting / Transactions</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php">Sign out</a></div></header>
<div class="content"><div class="page-head"><div><h1>General Journal</h1><p>Create, review, balance, post, and reverse accounting journal entries.</p></div><a class="btn secondary no-print" href="vouchers.php">Voucher Management</a></div>
<?php if($msg):?><div class="j-message"><?php echo e($msg);?></div><?php endif;?><?php foreach($errors as $error):?><div class="j-error"><?php echo e($error);?></div><?php endforeach;?>
<div class="j-kpis"><div class="j-kpi"><small>Total journal entries</small><strong><?php echo (int)$sum['total'];?></strong></div><div class="j-kpi"><small>Draft</small><strong><?php echo (int)$sum['drafts'];?></strong></div><div class="j-kpi"><small>Posted</small><strong><?php echo (int)$sum['posted'];?></strong></div><div class="j-kpi"><small>Reversed</small><strong><?php echo (int)$sum['reversed'];?></strong></div></div>
<?php if(!$accounts):?><div class="j-error">No active accounts found. Add accounts in Chart of Accounts before recording journals.</div><?php endif;?>
<?php if(!$editMode):?><section class="j-panel no-print"><h2>Create Journal Entry</h2><form method="post" id="journalForm"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="save">
<div class="j-grid"><div class="j-field"><label>Journal date</label><input type="date" name="journal_date" value="<?php echo e($today);?>" required></div><div class="j-field"><label>Description / Particulars</label><input name="description" maxlength="2000" placeholder="Purpose and details of this journal" required></div></div>
<div class="table-wrap" style="margin-top:14px"><table class="j-lines" id="lineTable"><thead><tr><th style="width:34%">Account</th><th>Description</th><th style="width:16%">Debit (₱)</th><th style="width:16%">Credit (₱)</th><th></th></tr></thead><tbody id="lineBody"><?php for($i=0;$i<3;$i++):?><tr><td><select class="acct" name="account_id[]"><option value="">Select account</option><?php foreach($accounts as $a):?><option value="<?php echo (int)$a['id'];?>"><?php echo e($a['account_code'].' — '.$a['account_name']);?></option><?php endforeach;?></select></td><td><input name="line_description[]" placeholder="Optional line details"></td><td><input class="money debit" type="number" name="debit[]" min="0" step="0.01" value="0.00"></td><td><input class="money credit" type="number" name="credit[]" min="0" step="0.01" value="0.00"></td><td><button type="button" class="btn secondary remove-line">×</button></td></tr><?php endfor;?></tbody><tfoot><tr><th colspan="2" class="j-num">Totals</th><th class="j-num" id="totalDebit">0.00</th><th class="j-num" id="totalCredit">0.00</th><th id="balanceState">—</th></tr></tfoot></table></div>
<div class="j-actions"><button type="button" class="btn secondary" id="addLine">＋ Add line</button><button class="btn" type="submit">Save as Draft</button></div><p class="muted">A draft does not affect the General Ledger. Only a balanced journal posted by an authorized finance user affects account balances.</p></form></section><?php endif;?>
<?php if($editMode):?><section class="j-panel no-print"><h2>Edit Draft <?php echo e($selected['journal_no']);?></h2><form method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int)$selected['id'];?>"><div class="j-grid"><div class="j-field"><label>Date</label><input type="date" name="journal_date" value="<?php echo e($selected['journal_date']);?>" required></div><div class="j-field"><label>Description</label><input name="description" value="<?php echo e($selected['description']);?>" required></div></div><div class="table-wrap"><table class="j-lines"><thead><tr><th>Account</th><th>Description</th><th>Debit</th><th>Credit</th></tr></thead><tbody><?php foreach($selectedLines as $line):?><tr><td><select name="account_id[]" required><option value="">Select account</option><?php foreach($accounts as $a):?><option value="<?php echo (int)$a['id'];?>" <?php echo (int)$a['id']===(int)$line['account_id']?'selected':'';?>><?php echo e($a['account_code'].' — '.$a['account_name']);?></option><?php endforeach;?></select></td><td><input name="line_description[]" value="<?php echo e($line['line_description']);?>"></td><td><input type="number" name="debit[]" min="0" step=".01" value="<?php echo e((string)$line['debit']);?>"></td><td><input type="number" name="credit[]" min="0" step=".01" value="<?php echo e((string)$line['credit']);?>"></td></tr><?php endforeach;?></tbody></table></div><div class="j-actions"><button class="btn">Update Draft</button><a class="btn secondary" href="journal.php?view=<?php echo (int)$selected['id'];?>">Cancel</a></div></form></section><?php endif;?>
<?php if($selected && !$editMode):?><section class="j-panel"><div class="j-toolbar"><div><h2><?php echo e($selected['journal_no']);?> <span class="j-status <?php echo e($selected['status']);?>"><?php echo e($selected['status']);?></span></h2><p class="muted"><?php echo e($selected['journal_date'].' · '.$selected['description']);?></p></div><div class="j-actions no-print"><button class="btn secondary" onclick="window.print()">Print</button><?php if($selected['status']==='Draft' && $selected['source_type']===null):?><a class="btn secondary" href="journal.php?edit=<?php echo (int)$selected['id'];?>">Edit</a><?php if($canPost):?><form method="post" onsubmit="return confirm('Post this journal to the General Ledger?')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="post"><input type="hidden" name="id" value="<?php echo (int)$selected['id'];?>"><button class="btn">Post Journal</button></form><form method="post" onsubmit="return confirm('Delete this draft journal?')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$selected['id'];?>"><button class="btn danger">Delete Draft</button></form><?php endif;?><?php elseif($selected['status']==='Posted' && $canPost):?><form method="post" onsubmit="return confirm('Create a reversing journal dated today? This cannot be undone.')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="reverse"><input type="hidden" name="id" value="<?php echo (int)$selected['id'];?>"><button class="btn danger">Reverse Entry</button></form><?php endif;?></div></div><div class="table-wrap"><table><thead><tr><th>Account</th><th>Line description</th><th class="j-num">Debit</th><th class="j-num">Credit</th></tr></thead><tbody><?php $td=0;$tc=0;foreach($selectedLines as $line):$td+=(float)$line['debit'];$tc+=(float)$line['credit'];?><tr><td><?php echo e($line['account_code'].' — '.$line['account_name']);?></td><td><?php echo e($line['line_description']);?></td><td class="j-num"><?php echo number_format((float)$line['debit'],2);?></td><td class="j-num"><?php echo number_format((float)$line['credit'],2);?></td></tr><?php endforeach;?></tbody><tfoot><tr><th colspan="2" class="j-num">Total</th><th class="j-num"><?php echo number_format($td,2);?></th><th class="j-num"><?php echo number_format($tc,2);?></th></tr></tfoot></table></div><p class="muted">Source: <?php echo e($selected['source_type']?:'Manual journal');?><?php if($selected['source_id']):?> · Source record #<?php echo (int)$selected['source_id'];?><?php endif;?> · Created by <?php echo e($selected['creator_name']??'—');?> · Posted by <?php echo e($selected['poster_name']??'—');?></p></section><?php elseif($selectedId):?><div class="j-error">Journal entry not found.</div><?php endif;?>
<section class="j-panel"><div class="j-toolbar"><div><h2>Journal Register</h2><p class="muted">Manual journals and journals automatically generated from posted vouchers.</p></div><form method="get"><input name="q" value="<?php echo e($search);?>" placeholder="Search journal no. / description"><select name="status"><option value="">All statuses</option><?php foreach(['Draft','Posted','Reversed'] as $st):?><option <?php echo $status===$st?'selected':'';?>><?php echo e($st);?></option><?php endforeach;?></select><button class="btn secondary">Filter</button></form></div><div class="table-wrap"><table><thead><tr><th>Journal No.</th><th>Date</th><th>Description / Source</th><th class="j-num">Debit</th><th class="j-num">Credit</th><th>Status</th><th></th></tr></thead><tbody><?php if(!$entries):?><tr><td colspan="7" class="muted">No journal entries found.</td></tr><?php endif;?><?php foreach($entries as $entry):?><tr><td><?php echo e($entry['journal_no']);?></td><td><?php echo e($entry['journal_date']);?></td><td><?php echo e($entry['description']);?><?php if($entry['source_type']):?><br><small class="muted"><?php echo e($entry['source_type']);?> #<?php echo (int)$entry['source_id'];?></small><?php endif;?></td><td class="j-num"><?php echo number_format((float)$entry['total_debit'],2);?></td><td class="j-num"><?php echo number_format((float)$entry['total_credit'],2);?></td><td><span class="j-status <?php echo e($entry['status']);?>"><?php echo e($entry['status']);?></span></td><td><a href="journal.php?view=<?php echo (int)$entry['id'];?>">View</a></td></tr><?php endforeach;?></tbody></table></div></section>
<div class="footer">NEXTWAVE FMS · General Journal · Database-backed double-entry accounting</div></div></main></div><script src="../assets/js/app.js"></script>
<script>
(function(){const body=document.getElementById('lineBody');if(!body)return;const options=<?php echo json_encode(array_map(fn($a)=>['id'=>(int)$a['id'],'label'=>$a['account_code'].' — '.$a['account_name']],$accounts),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT);?>;function update(){let d=0,c=0;body.querySelectorAll('tr').forEach(r=>{d+=Number(r.querySelector('.debit').value||0);c+=Number(r.querySelector('.credit').value||0)});document.getElementById('totalDebit').textContent=d.toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});document.getElementById('totalCredit').textContent=c.toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});document.getElementById('balanceState').textContent=Math.abs(d-c)<0.005&&d>0?'Balanced':'Out of balance';}function add(){const tr=document.createElement('tr');const td=document.createElement('td'),sel=document.createElement('select');sel.name='account_id[]';sel.className='acct';sel.innerHTML='<option value="">Select account</option>';options.forEach(o=>{const op=document.createElement('option');op.value=o.id;op.textContent=o.label;sel.appendChild(op)});td.appendChild(sel);tr.appendChild(td);[['line_description[]','text','Optional line details'],['debit[]','number','0.00'],['credit[]','number','0.00']].forEach((x,i)=>{const t=document.createElement('td'),inp=document.createElement('input');inp.name=x[0];inp.type=x[1];inp.placeholder=x[2];if(i>0){inp.min='0';inp.step='0.01';inp.value='0.00';inp.className=i===1?'money debit':'money credit'}t.appendChild(inp);tr.appendChild(t)});const t=document.createElement('td'),b=document.createElement('button');b.type='button';b.className='btn secondary remove-line';b.textContent='×';t.appendChild(b);tr.appendChild(t);body.appendChild(tr);update()}document.getElementById('addLine').addEventListener('click',add);body.addEventListener('click',e=>{if(e.target.classList.contains('remove-line')){if(body.children.length>2)e.target.closest('tr').remove();update()}});body.addEventListener('input',update);body.addEventListener('change',update);update()})();
</script></body></html>

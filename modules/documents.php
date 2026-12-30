<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$rolesManage = ['Administrator','Finance Manager','Accountant'];
$canManage = in_array($_SESSION['role'] ?? '', $rolesManage, true);
$errors=[]; $notice='';
$categories=['Corporate','Accounting','Tax','Legal','HR','Financing','Procurement','Operations','Subscriber','Banking','Permits & Licenses','Insurance','Other'];
$statuses=['Active','For Review','Pending','Verified','Expired','Archived'];
$obligationStatuses=['Scheduled','In Progress','Filed','Completed','Overdue','Cancelled'];
$uploadDir=dirname(__DIR__).'/storage/documents';

function doc_ref(): string { return 'DOC-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(3))); }
function doc_flash(string $s): void { $_SESSION['doc_flash']=$s; }
function doc_upload(array $f, string $dir): array {
    if (($f['error']??UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE) return [null,null,null];
    if (($f['error']??UPLOAD_ERR_OK)!==UPLOAD_ERR_OK) throw new RuntimeException('The file upload failed. Please try again.');
    if (($f['size']??0)>15*1024*1024) throw new RuntimeException('Maximum upload size is 15 MB.');
    $finfo=new finfo(FILEINFO_MIME_TYPE); $mime=$finfo->file($f['tmp_name']);
    $allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png','application/vnd.openxmlformats-officedocument.wordprocessingml.document'=>'docx','application/msword'=>'doc','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'=>'xlsx','application/vnd.ms-excel'=>'xls','text/csv'=>'csv','text/plain'=>'txt'];
    if (!isset($allowed[$mime])) throw new RuntimeException('Unsupported file type. Allowed: PDF, JPG, PNG, DOC/DOCX, XLS/XLSX, CSV and TXT.');
    $ext=$allowed[$mime]; $stored=bin2hex(random_bytes(20)).'.'.$ext;
    if (!move_uploaded_file($f['tmp_name'],$dir.'/'.$stored)) throw new RuntimeException('Unable to store the uploaded file. Check storage/documents permissions.');
    return [$stored,$mime,(int)$f['size']];
}
function doc_delete_file(?string $name, string $dir): void { if ($name && preg_match('/^[a-f0-9]{40}\.[a-z0-9]+$/',$name) && is_file($dir.'/'.$name)) @unlink($dir.'/'.$name); }

if (!empty($_SESSION['doc_flash'])) { $notice=(string)$_SESSION['doc_flash']; unset($_SESSION['doc_flash']); }
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $action=$_POST['action']??'';
    try {
        if (!$canManage) throw new RuntimeException('You do not have permission to modify Document Center records.');
        if ($action==='save_document') {
            $id=(int)($_POST['id']??0); $title=trim($_POST['title']??''); $category=$_POST['category']??'Other';
            if ($title==='') throw new RuntimeException('Document title is required.');
            if (!in_array($category,$categories,true)) throw new RuntimeException('Select a valid document category.');
            $status=$_POST['status']??'For Review'; if (!in_array($status,$statuses,true) || $status==='Archived') $status='For Review';
            $docDate=$_POST['document_date']?:null; $expiry=$_POST['expiry_date']?:null;
            $owner=trim($_POST['owner_department']??''); $ref=trim($_POST['reference_no']??''); $retention=trim($_POST['retention_period']??''); $notes=trim($_POST['notes']??'');
            $old=null;
            if ($id) { $q=db()->prepare('SELECT * FROM documents WHERE id=?'); $q->execute([$id]); $old=$q->fetch(); if(!$old) throw new RuntimeException('Document record not found.'); }
            [$stored,$mime,$size]=doc_upload($_FILES['attachment']??[], $uploadDir);
            if ($id) {
                $sql='UPDATE documents SET title=?,category=?,reference_no=?,document_date=?,expiry_date=?,owner_department=?,retention_period=?,status=?,notes=?';
                $args=[$title,$category,$ref?:null,$docDate,$expiry,$owner?:null,$retention?:null,$status,$notes?:null];
                if ($stored) { $sql.=',stored_name=?,original_name=?,mime_type=?,file_size=?'; array_push($args,$stored,basename($_FILES['attachment']['name']),$mime,$size); }
                $sql.=' WHERE id=?'; $args[]=$id; db()->prepare($sql)->execute($args);
                if ($stored) doc_delete_file($old['stored_name'],$uploadDir);
                audit('UPDATE','documents',$id,['title'=>$title]); doc_flash('Document updated successfully.');
            } else {
                $number=doc_ref();
                $q=db()->prepare('INSERT INTO documents(document_no,title,category,reference_no,document_date,expiry_date,owner_department,retention_period,status,notes,stored_name,original_name,mime_type,file_size,uploaded_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $q->execute([$number,$title,$category,$ref?:null,$docDate,$expiry,$owner?:null,$retention?:null,$status,$notes?:null,$stored, $stored?basename($_FILES['attachment']['name']):null,$mime,$size,$_SESSION['user_id']]);
                $id=(int)db()->lastInsertId(); audit('CREATE','documents',$id,['document_no'=>$number,'title'=>$title]); doc_flash('Document added to the register.');
            }
            header('Location: documents.php'); exit;
        }
        if ($action==='toggle_document') {
            $id=(int)($_POST['id']??0); $q=db()->prepare("UPDATE documents SET status=IF(status='Archived','For Review','Archived') WHERE id=?"); $q->execute([$id]);
            audit('ARCHIVE_TOGGLE','documents',$id); doc_flash('Document status updated.'); header('Location: documents.php'); exit;
        }
        if ($action==='save_obligation') {
            $id=(int)($_POST['id']??0); $title=trim($_POST['obligation_title']??''); $due=$_POST['due_date']??'';
            if ($title==='' || !$due) throw new RuntimeException('Obligation name and due date are required.');
            $status=$_POST['obligation_status']??'Scheduled'; if(!in_array($status,$obligationStatuses,true)) $status='Scheduled';
            $data=[trim($_POST['agency']??'')?:null,trim($_POST['responsible_person']??'')?:null,$due,$status,trim($_POST['obligation_notes']??'')?:null];
            if($id){$data[]=$id;db()->prepare('UPDATE compliance_obligations SET obligation_title=?,agency=?,responsible_person=?,due_date=?,status=?,notes=? WHERE id=?')->execute([$title,...$data]);audit('UPDATE','compliance_obligations',$id,['title'=>$title]);}
            else{$q=db()->prepare('INSERT INTO compliance_obligations(obligation_title,agency,responsible_person,due_date,status,notes,created_by) VALUES(?,?,?,?,?,?,?)');$q->execute([$title,...$data,$_SESSION['user_id']]);$id=(int)db()->lastInsertId();audit('CREATE','compliance_obligations',$id,['title'=>$title]);}
            doc_flash('Compliance obligation saved.');header('Location: documents.php#calendar');exit;
        }
        if ($action==='delete_obligation') { $id=(int)($_POST['id']??0); db()->prepare('DELETE FROM compliance_obligations WHERE id=?')->execute([$id]); audit('DELETE','compliance_obligations',$id); doc_flash('Obligation removed.');header('Location: documents.php#calendar');exit; }
        throw new RuntimeException('Unknown request.');
    } catch(Throwable $ex) { $errors[]=$ex instanceof PDOException ? 'Database operation failed. Check that the v1.3 migration has been imported.' : $ex->getMessage(); }
}

$editDoc=null; if(isset($_GET['edit'])){$q=db()->prepare('SELECT * FROM documents WHERE id=?');$q->execute([(int)$_GET['edit']]);$editDoc=$q->fetch()?:null;}
$editOb=null; if(isset($_GET['edit_obligation'])){$q=db()->prepare('SELECT * FROM compliance_obligations WHERE id=?');$q->execute([(int)$_GET['edit_obligation']]);$editOb=$q->fetch()?:null;}
$qText=trim($_GET['q']??'');$catFilter=$_GET['category']??'all';$statusFilter=$_GET['status']??'all';
$where=['1=1'];$params=[];
if($qText!==''){$where[]='(document_no LIKE ? OR title LIKE ? OR reference_no LIKE ? OR owner_department LIKE ?)';$like='%'.$qText.'%';array_push($params,$like,$like,$like,$like);}
if(in_array($catFilter,$categories,true)){$where[]='category=?';$params[]=$catFilter;}
if(in_array($statusFilter,$statuses,true)){$where[]='status=?';$params[]=$statusFilter;}
$sql='SELECT * FROM documents WHERE '.implode(' AND ',$where).' ORDER BY created_at DESC LIMIT 300';$q=db()->prepare($sql);$q->execute($params);$docs=$q->fetchAll();
$stats=db()->query("SELECT COUNT(*) total, SUM(status<>'Archived') active, SUM(status='For Review' OR status='Pending') review, SUM(expiry_date IS NOT NULL AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY) AND status<>'Archived') expiring FROM documents")->fetch();
$obligations=db()->query("SELECT * FROM compliance_obligations ORDER BY due_date ASC LIMIT 300")->fetchAll();
$obStats=db()->query("SELECT SUM(status IN ('Scheduled','In Progress')) upcoming, SUM(status='Overdue' OR (due_date<CURDATE() AND status NOT IN ('Filed','Completed','Cancelled'))) overdue, SUM(status IN ('Filed','Completed')) done FROM compliance_obligations")->fetch();
$activePage='documents';
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Document Center | NEXTWAVE FMS</title><link rel="stylesheet" href="../assets/css/styles.css"><style>
.dc-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:16px 0}.dc-kpi,.dc-card{background:var(--panel,rgba(255,255,255,.03));border:1px solid var(--border);border-radius:12px;padding:16px}.dc-kpi small,.dc-muted{color:var(--muted);font-size:12px}.dc-kpi strong{display:block;font-size:25px;margin:5px 0}.dc-layout{display:grid;grid-template-columns:minmax(300px,.85fr) minmax(0,1.6fr);gap:16px;align-items:start}.dc-form{display:grid;grid-template-columns:1fr 1fr;gap:11px}.dc-form .wide{grid-column:1/-1}.dc-form label{display:block;font-size:12px;color:var(--muted);margin-bottom:5px}.dc-form input,.dc-form select,.dc-form textarea,.dc-toolbar input,.dc-toolbar select{width:100%;padding:10px;border:1px solid var(--border);border-radius:8px;background:var(--input,transparent);color:inherit}.dc-toolbar{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}.dc-toolbar input{flex:1;min-width:180px}.dc-actions{display:flex;gap:6px;flex-wrap:wrap}.dc-pill{display:inline-block;padding:4px 8px;border-radius:20px;background:rgba(59,130,246,.12);font-size:11px}.dc-pill.warn{background:rgba(245,158,11,.14)}.dc-pill.bad{background:rgba(239,68,68,.14)}.dc-pill.good{background:rgba(34,197,94,.13)}.dc-section{margin:22px 0}.dc-alert{padding:11px 14px;border-radius:9px;margin:12px 0;background:rgba(239,68,68,.12)}.dc-alert.ok{background:rgba(34,197,94,.12)}.dc-hint{font-size:11px;color:var(--muted)}.dc-table td{vertical-align:top}.dc-tab-title{display:flex;align-items:center;justify-content:space-between;gap:12px}.dc-file{font-size:12px}.dc-ob-form{display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:10px}@media(max-width:1050px){.dc-layout{grid-template-columns:1fr}.dc-grid{grid-template-columns:repeat(2,1fr)}}@media(max-width:650px){.dc-grid{grid-template-columns:1fr 1fr}.dc-form,.dc-ob-form{grid-template-columns:1fr}.dc-form .wide{grid-column:auto}}
</style></head><body data-module-base="../modules/"><div class="app">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<main class="main"><header class="topbar"><div class="topbar-left"><strong>Document Center</strong><span class="breadcrumb">Administration &amp; Compliance</span></div><div class="user-area"><button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php" style="margin-left:10px">Sign out</a></div></header><div class="content">
<div class="page-head"><div><h1>Document Center &amp; Compliance Calendar</h1><p>Securely index company documents, track expiry dates, and monitor statutory and operational obligations.</p></div><a class="btn" href="#document-form">＋ Add Document</a></div>
<?php foreach($errors as $err): ?><div class="dc-alert"><?=e($err)?></div><?php endforeach; ?><?php if($notice): ?><div class="dc-alert ok"><?=e($notice)?></div><?php endif; ?>
<div class="dc-grid"><div class="dc-kpi"><small>Total indexed documents</small><strong><?=number_format((int)$stats['total'])?></strong><span class="dc-muted">All records</span></div><div class="dc-kpi"><small>Active documents</small><strong><?=number_format((int)$stats['active'])?></strong><span class="dc-muted">Not archived</span></div><div class="dc-kpi"><small>Pending review</small><strong><?=number_format((int)$stats['review'])?></strong><span class="dc-muted">Requires validation</span></div><div class="dc-kpi"><small>Expiring in 30 days</small><strong><?=number_format((int)$stats['expiring'])?></strong><span class="dc-muted">Renewal attention</span></div></div>
<div class="dc-layout dc-section"><section class="panel" id="document-form"><div class="dc-tab-title"><h2><?=$editDoc?'Edit Document':'Register New Document'?></h2><?php if($editDoc): ?><a class="btn btn-secondary" href="documents.php">Cancel</a><?php endif; ?></div><p class="dc-hint">Upload limit 15 MB. Accepted formats: PDF, JPG, PNG, DOC/DOCX, XLS/XLSX, CSV and TXT.</p>
<form method="post" enctype="multipart/form-data" class="dc-form"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save_document"><input type="hidden" name="id" value="<?=e((string)($editDoc['id']??0))?>">
<div class="wide"><label>Document Title *</label><input name="title" required maxlength="190" value="<?=e($editDoc['title']??'')?>" placeholder="e.g. SEC Certificate of Incorporation"></div>
<div><label>Category *</label><select name="category"><?php foreach($categories as $c): ?><option <?=($editDoc['category']??'Corporate')===$c?'selected':''?>><?=e($c)?></option><?php endforeach; ?></select></div>
<div><label>Status</label><select name="status"><?php foreach(['For Review','Pending','Verified','Active','Expired'] as $s): ?><option <?=($editDoc['status']??'For Review')===$s?'selected':''?>><?=e($s)?></option><?php endforeach; ?></select></div>
<div><label>Reference / Document No.</label><input name="reference_no" maxlength="120" value="<?=e($editDoc['reference_no']??'')?>" placeholder="Certificate / contract number"></div>
<div><label>Owner / Department</label><input name="owner_department" maxlength="120" value="<?=e($editDoc['owner_department']??'')?>" placeholder="Accounting / Admin / HR"></div>
<div><label>Document Date</label><input type="date" name="document_date" value="<?=e($editDoc['document_date']??'')?>"></div>
<div><label>Expiry / Renewal Date</label><input type="date" name="expiry_date" value="<?=e($editDoc['expiry_date']??'')?>"></div>
<div><label>Retention Period</label><input name="retention_period" maxlength="100" value="<?=e($editDoc['retention_period']??'')?>" placeholder="e.g. Permanent / 10 years"></div>
<div><label>Attachment <?=$editDoc?'(optional replacement)':'(optional)'?></label><input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.csv,.txt"></div>
<div class="wide"><label>Notes</label><textarea name="notes" rows="3" placeholder="Document details, custodian, location, renewal instructions..."><?=e($editDoc['notes']??'')?></textarea></div>
<div class="wide dc-actions"><button class="btn" type="submit"><?=$editDoc?'Save Changes':'＋ Save Document'?></button><?php if($editDoc && !empty($editDoc['stored_name'])): ?><a class="btn btn-secondary" href="../actions/download_document.php?id=<?=$editDoc['id']?>">Download current file</a><?php endif; ?></div></form></section>
<section class="panel"><div class="dc-tab-title"><h2>Document Register</h2><span class="dc-muted">Latest 300 records</span></div><form method="get" class="dc-toolbar"><input type="search" name="q" placeholder="Search title, ID, reference, owner..." value="<?=e($qText)?>"><select name="category"><option value="all">All categories</option><?php foreach($categories as $c): ?><option value="<?=e($c)?>" <?=$catFilter===$c?'selected':''?>><?=e($c)?></option><?php endforeach; ?></select><select name="status"><option value="all">All statuses</option><?php foreach($statuses as $s): ?><option value="<?=e($s)?>" <?=$statusFilter===$s?'selected':''?>><?=e($s)?></option><?php endforeach; ?></select><button class="btn" type="submit">Filter</button><a class="btn btn-secondary" href="documents.php">Reset</a></form><div class="table-wrap"><table class="dc-table"><thead><tr><th>Document</th><th>Category / Owner</th><th>Dates</th><th>Status</th><th>Attachment</th><th>Actions</th></tr></thead><tbody>
<?php if(!$docs): ?><tr><td colspan="6" class="muted">No documents found. Add the first document using the form.</td></tr><?php endif; ?>
<?php foreach($docs as $d): $exp=$d['expiry_date'] && $d['expiry_date']<date('Y-m-d'); $soon=$d['expiry_date'] && $d['expiry_date']>=date('Y-m-d') && $d['expiry_date']<=date('Y-m-d',strtotime('+30 days')); ?><tr><td><strong><?=e($d['document_no'])?></strong><br><?=e($d['title'])?><?php if($d['reference_no']): ?><div class="dc-muted">Ref: <?=e($d['reference_no'])?></div><?php endif; ?></td><td><?=e($d['category'])?><div class="dc-muted"><?=e($d['owner_department']??'—')?></div></td><td><div>Doc: <?=e($d['document_date']??'—')?></div><div class="dc-muted">Expiry: <?=e($d['expiry_date']??'—')?></div><?php if($exp): ?><span class="dc-pill bad">Expired date</span><?php elseif($soon): ?><span class="dc-pill warn">Expiring soon</span><?php endif; ?></td><td><span class="dc-pill <?=in_array($d['status'],['Verified','Active'])?'good':(in_array($d['status'],['Expired'])?'bad':'warn')?>"><?=e($d['status'])?></span></td><td><?php if($d['stored_name']): ?><a class="dc-file" href="../actions/download_document.php?id=<?=$d['id']?>">↧ <?=e($d['original_name']??'Download file')?></a><div class="dc-muted"><?=number_format(((int)$d['file_size'])/1024,1)?> KB</div><?php else: ?><span class="dc-muted">No attachment</span><?php endif; ?></td><td><div class="dc-actions"><a class="btn btn-secondary" href="documents.php?edit=<?=$d['id']?>#document-form">Edit</a><?php if($canManage): ?><form method="post" onsubmit="return confirm('<?=$d['status']==='Archived'?'Restore':'Archive'?> this document record?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="toggle_document"><input type="hidden" name="id" value="<?=$d['id']?>"><button class="btn btn-secondary" type="submit"><?=$d['status']==='Archived'?'Restore':'Archive'?></button></form><?php endif; ?></div></td></tr><?php endforeach; ?>
</tbody></table></div></section></div>
<section class="panel dc-section" id="calendar"><div class="dc-tab-title"><div><h2>Compliance &amp; Renewal Calendar</h2><p class="dc-muted">Track tax filings, SEC obligations, permits, insurance and contract renewals.</p></div></div><div class="dc-grid"><div class="dc-kpi"><small>Upcoming / in progress</small><strong><?=number_format((int)($obStats['upcoming']??0))?></strong></div><div class="dc-kpi"><small>Overdue</small><strong><?=number_format((int)($obStats['overdue']??0))?></strong></div><div class="dc-kpi"><small>Filed / completed</small><strong><?=number_format((int)($obStats['done']??0))?></strong></div><div class="dc-kpi"><small>Calendar records</small><strong><?=number_format(count($obligations))?></strong></div></div>
<?php if($canManage): ?><form method="post" class="dc-card"><h3><?=$editOb?'Edit Obligation':'Add Compliance Obligation'?></h3><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="save_obligation"><input type="hidden" name="id" value="<?=e((string)($editOb['id']??0))?>"><div class="dc-ob-form"><div><label>Obligation / Renewal *</label><input name="obligation_title" required maxlength="190" value="<?=e($editOb['obligation_title']??'')?>" placeholder="e.g. Monthly withholding tax filing"></div><div><label>Agency</label><input name="agency" value="<?=e($editOb['agency']??'')?>" placeholder="BIR / SEC / LGU"></div><div><label>Responsible person</label><input name="responsible_person" value="<?=e($editOb['responsible_person']??'')?>"></div><div><label>Due date *</label><input type="date" name="due_date" required value="<?=e($editOb['due_date']??'')?>"></div><div><label>Status</label><select name="obligation_status"><?php foreach($obligationStatuses as $s): ?><option <?=($editOb['status']??'Scheduled')===$s?'selected':''?>><?=e($s)?></option><?php endforeach; ?></select></div><div class="wide"><label>Notes</label><input name="obligation_notes" value="<?=e($editOb['notes']??'')?>" placeholder="Filing period, reference, reminders..."></div><div class="wide dc-actions"><button class="btn" type="submit">Save Obligation</button><?php if($editOb): ?><a class="btn btn-secondary" href="documents.php#calendar">Cancel</a><?php endif; ?></div></div></form><?php endif; ?>
<div class="table-wrap" style="margin-top:14px"><table><thead><tr><th>Obligation</th><th>Agency</th><th>Responsible</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php if(!$obligations): ?><tr><td colspan="6" class="muted">No compliance obligations recorded.</td></tr><?php endif; ?><?php foreach($obligations as $o): $late=$o['due_date']<date('Y-m-d')&&!in_array($o['status'],['Filed','Completed','Cancelled']); ?><tr><td><strong><?=e($o['obligation_title'])?></strong><?php if($o['notes']): ?><div class="dc-muted"><?=e($o['notes'])?></div><?php endif; ?></td><td><?=e($o['agency']??'—')?></td><td><?=e($o['responsible_person']??'—')?></td><td><?=e($o['due_date'])?><?=$late?' <span class="dc-pill bad">Past due</span>':''?></td><td><span class="dc-pill <?=$late?'bad':(in_array($o['status'],['Filed','Completed'])?'good':'warn')?>"><?=e($o['status'])?></span></td><td><?php if($canManage): ?><div class="dc-actions"><a class="btn btn-secondary" href="documents.php?edit_obligation=<?=$o['id']?>#calendar">Edit</a><form method="post" onsubmit="return confirm('Remove this obligation?')"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="delete_obligation"><input type="hidden" name="id" value="<?=$o['id']?>"><button class="btn btn-secondary" type="submit">Remove</button></form></div><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<div class="footer">NEXTWAVE FMS · Document Center · Secure file storage with authenticated downloads · Compliance records are audit logged.</div></div></main></div><div class="toast" id="toast" role="status" aria-live="polite"></div><script src="../assets/js/app.js"></script></body></html>

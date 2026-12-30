<?php
require_once __DIR__ . '/../includes/bootstrap.php';

$defaults = [
 'company_name'=>'NEXTWAVE TECH-CONN CORPORATION','trade_name'=>'NEXTWAVE',
 'tin'=>'','registration_no'=>'','rdo_code'=>'','industry'=>'Information Technology',
 'incorporation_date'=>'','registered_address'=>'','city'=>'','province'=>'','postal_code'=>'',
 'phone'=>'','email'=>'','website'=>'','president_ceo'=>'','treasurer'=>'','chief_accountant'=>'',
 'fiscal_year_end'=>'12','current_period'=>date('F Y'),'period_status'=>'Open','currency'=>'PHP',
 'framework'=>'PFRS for SMEs','books_mode'=>'Computerized','balanced_entries'=>'Yes — block unbalanced posts',
 'backdated_vouchers'=>'Within open period only','default_voucher_date'=>'System date',
 'auto_journal'=>'On accountant approval','vat_status'=>'VAT-registered (12%)','vat_frequency'=>'Quarterly (2550Q)',
 'withholding_agent'=>'Yes — EWT / CWT applicable','output_vat'=>'12%','ewt_atc'=>'','ewt_rate'=>'5',
 'alphalist_format'=>'BIR dat / CSV export','tax_certificates'=>'Generate from system',
 'date_format'=>'YYYY-MM-DD','number_format'=>'1,234,567.89 (US/PH)','landing_page'=>'Dashboard',
 'page_size'=>'25','session_timeout'=>'30','password_policy'=>'Strong (8+ chars, mixed)',
 'audit_retention'=>'7 years','approval_workflow'=>'Yes — encoder → approver → accountant',
 'autosave'=>'Enabled','export_format'=>'Excel (.xlsx)'
];
$seriesDefaults = [
 'cash_collection'=>['Cash Collection','CRV',9],
 'check_collection'=>['Check Collection','CCV',1],
 'cash_disbursement'=>['Cash Disbursement','CDV',2],
 'check_disbursement'=>['Check Disbursement','CKDV',4],
 'petty_cash'=>['Petty Cash','PCDV',13],
 'general_journal'=>['General Journal','GJV',6],
 'journal_entry'=>['Journal Entry','JE',4]
];
$allowed = array_keys($defaults);
$seriesKeys = array_keys($seriesDefaults);
$errors=[]; $success='';
if (isset($_GET['backup']) && $_GET['backup']==='1') {
    $rows=db()->query('SELECT setting_key,setting_value FROM company_settings ORDER BY setting_key')->fetchAll();
    $payload=['application'=>'NEXTWAVE FMS','backup_date'=>date(DATE_ATOM),'settings'=>[]];
    foreach($rows as $r){$payload['settings'][$r['setting_key']]=$r['setting_value'];}
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="nextwave-settings-backup-'.date('Ymd-His').'.json"');
    echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE); exit;
}
$q=db()->query('SELECT setting_key,setting_value FROM company_settings');
$settings=$defaults;
foreach($q->fetchAll() as $r){ if(array_key_exists($r['setting_key'],$settings)) $settings[$r['setting_key']]=$r['setting_value']; }
$series=[];
foreach($seriesDefaults as $key=>$def){$series[$key]=['label'=>$def[0],'prefix'=>$settings['series_'.$key.'_prefix']??$def[1],'next'=>(int)($settings['series_'.$key.'_next']??$def[2])];}
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $action=$_POST['action']??'save';
 if($action==='restore'){
   $raw=file_get_contents($_FILES['backup_file']['tmp_name']??'');
   $data=json_decode($raw?:'',true);
   if(!is_array($data)||!isset($data['settings'])||!is_array($data['settings'])) $errors[]='Invalid settings backup file.';
   else {
     try{
       db()->beginTransaction();
       $up=db()->prepare('INSERT INTO company_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
       foreach($data['settings'] as $k=>$v) if(in_array($k,$allowed,true)||preg_match('/^series_[a-z_]+_(prefix|next)$/',$k)) $up->execute([$k,is_scalar($v)?(string)$v:'']);
       db()->commit(); audit('RESTORE','settings',null,['source'=>'settings backup']);
       header('Location: settings.php?restored=1');exit;
     }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$errors[]='Restore failed: '.$e->getMessage();}
   }
 } elseif($action==='save'){
   $values=[];
   foreach($allowed as $key){
     $v=trim((string)($_POST[$key]??$settings[$key]));
     if(strlen($v)>2000){$errors[]="Value too long for $key.";continue;}
     $values[$key]=$v;
   }
   if(!filter_var($values['email'],FILTER_VALIDATE_EMAIL) && $values['email']!=='')$errors[]='Enter a valid company email address.';
   if($values['ewt_rate']===''||!is_numeric($values['ewt_rate'])||(float)$values['ewt_rate']<0||(float)$values['ewt_rate']>100)$errors[]='EWT rate must be between 0 and 100.';
   if(!ctype_digit($values['session_timeout'])||(int)$values['session_timeout']<5||(int)$values['session_timeout']>480)$errors[]='Session timeout must be between 5 and 480 minutes.';
   if(!in_array($values['page_size'],['10','25','50','100'],true))$errors[]='Invalid table page size.';
   foreach($seriesDefaults as $key=>$def){
     $prefix=trim((string)($_POST['series_'.$key.'_prefix']??$def[1]));
     $next=(string)($_POST['series_'.$key.'_next']??$def[2]);
     if($prefix===''||strlen($prefix)>12||!preg_match('/^[A-Za-z0-9_-]+$/',$prefix))$errors[]="Invalid prefix for {$def[0]}.";
     if(!ctype_digit($next)||(int)$next<1)$errors[]="Next number for {$def[0]} must be a positive integer.";
     $values['series_'.$key.'_prefix']=$prefix;
     $values['series_'.$key.'_next']=$next;
   }
   if(!$errors){
     try{
       db()->beginTransaction();
       $up=db()->prepare('INSERT INTO company_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
       foreach($values as $k=>$v)$up->execute([$k,$v]);
       db()->commit(); audit('UPDATE','settings',null,['keys'=>array_keys($values)]);
       header('Location: settings.php?saved=1');exit;
     }catch(Throwable $e){if(db()->inTransaction())db()->rollBack();$errors[]='Unable to save settings. '.$e->getMessage();}
   }
   $settings=array_merge($settings,$values);
   foreach($seriesDefaults as $key=>$def){$series[$key]['prefix']=$values['series_'.$key.'_prefix'];$series[$key]['next']=(int)$values['series_'.$key.'_next'];}
 }
}
if(isset($_GET['saved']))$success='Settings saved successfully.';
if(isset($_GET['restored']))$success='Settings restored successfully.';
function field_input($key,$label,$type='text',$wide=false){global $settings; $val=$settings[$key]??''; echo '<div class="field'.($wide?' wide':'').'"><label for="'.e($key).'">'.e($label).'</label>'; if($type==='textarea')echo '<textarea id="'.e($key).'" name="'.e($key).'" rows="3">'.e($val).'</textarea>'; else echo '<input id="'.e($key).'" name="'.e($key).'" type="'.e($type).'" value="'.e($val).'"'.($type==='number'?' step="0.01"':''). '>'; echo '</div>'; }
function field_select($key,$label,$options){global $settings;echo '<div class="field"><label for="'.e($key).'">'.e($label).'</label><select id="'.e($key).'" name="'.e($key).'">';foreach($options as $v)echo '<option value="'.e($v).'"'.(($settings[$key]??'')===$v?' selected':'').'>'.e($v).'</option>';echo '</select></div>';}
?>
<!DOCTYPE html><html lang="en"><head>
<title>NEXTWAVE FMS — Company &amp; Settings</title><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="../assets/css/styles.css"></head>
<body data-module-base="../modules/"><div class="app">
<?php require_once __DIR__.'/sidebar.php'; ?>
<main class="main"><header class="topbar"><div class="topbar-left"><strong id="topTitle">Company &amp; Settings</strong><span class="breadcrumb" id="breadcrumb">Administration</span></div><div class="user-area"><button aria-label="Toggle dark mode" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'User'); ?></span><a href="../logout.php" style="margin-left:10px">Sign out</a></div></header>
<div class="content"><section class="page" id="settings"><div class="page-head"><div><h1>Company Setup &amp; Settings</h1><p>Manage the company profile, accounting controls, tax defaults, document numbering and system preferences.</p></div><button class="btn" type="submit" form="settingsForm">Save All Changes</button></div>
<?php if($success):?><div class="notice"><span>✓</span><span><?php echo e($success);?></span></div><?php endif;?>
<?php foreach($errors as $err):?><div class="notice warn" style="margin:8px 0"><span>⚠</span><span><?php echo e($err);?></span></div><?php endforeach;?>
<form id="settingsForm" method="post"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="save">
<div class="tabs" id="settingsTabs"><button type="button" class="active" data-stab="company">Company Information</button><button type="button" data-stab="accounting">Accounting</button><button type="button" data-stab="tax">Tax &amp; BIR</button><button type="button" data-stab="numbering">Voucher Numbering</button><button type="button" data-stab="system">System Preferences</button></div>
<div class="stab-panel" id="stab-company"><div class="panel"><h2>Legal Entity Profile</h2><div class="form-grid">
<?php field_input('company_name','Registered Company Name','text',true);field_input('trade_name','Trade Name / Brand');field_input('tin','TIN');field_input('registration_no','SEC / DTI Registration No.');field_input('rdo_code','RDO Code');field_select('industry','Industry / Business Type',['Information Technology','Telecommunications','Professional Services','Trading / Wholesale','Retail','Manufacturing','Construction','Other']);field_input('incorporation_date','Date of Incorporation','date');field_input('registered_address','Registered Address','textarea',true);field_input('city','City / Municipality');field_input('province','Province / Region');field_input('postal_code','Postal Code');field_input('phone','Phone','text');field_input('email','Company Email','email');field_input('website','Website','url');
?></div></div><div class="panel" style="margin-top:18px"><h2>Authorized Signatories</h2><div class="form-grid"><?php field_input('president_ceo','President / CEO');field_input('treasurer','Treasurer');field_input('chief_accountant','Chief Accountant');?></div></div></div>
<div class="stab-panel hidden" id="stab-accounting"><div class="panel"><h2>Fiscal &amp; Reporting Period</h2><div class="form-grid">
<?php field_select('fiscal_year_end','Fiscal Year End',['12','3','6','9']);field_input('current_period','Current Accounting Period');field_select('period_status','Period Status',['Open','Soft-closed','Closed']);field_select('currency','Base Currency',['PHP','USD','EUR']);field_select('framework','Reporting Framework',['PFRS for SMEs','Full PFRS','Cash basis (internal only)']);field_select('books_mode','Books of Accounts Mode',['Computerized','Manual / hybrid']);?>
</div></div><div class="panel" style="margin-top:18px"><h2>Accounting Controls</h2><div class="form-grid">
<?php field_select('balanced_entries','Require balanced journal entries',['Yes — block unbalanced posts','Warn only']);field_select('backdated_vouchers','Allow backdated vouchers',['Within open period only','With manager approval','Not allowed']);field_select('default_voucher_date','Default voucher date',['System date','Last working day','Period end']);field_select('auto_journal','Auto-create journal from voucher',['On accountant approval','On voucher submit','Manual only']);?>
</div></div></div>
<div class="stab-panel hidden" id="stab-tax"><div class="panel"><h2>Tax Registration Profile</h2><div class="form-grid">
<?php field_select('vat_status','VAT Status',['VAT-registered (12%)','Non-VAT','VAT-exempt']);field_select('vat_frequency','VAT Filing Frequency',['Quarterly (2550Q)','Monthly (legacy)']);field_select('withholding_agent','Withholding Agent',['Yes — EWT / CWT applicable','No']);field_select('output_vat','Default Output VAT Rate',['12%','0% (zero-rated)','Exempt']);field_input('ewt_atc','Default EWT ATC (services)');field_input('ewt_rate','Default EWT Rate %','number');field_select('alphalist_format','Alphalist / SAWT format',['BIR dat / CSV export','Excel template']);field_select('tax_certificates','Tax certificates (2307 / 2316)',['Generate from system','Manual upload only']);?></div><div class="notice warn" style="margin-top:16px"><span>⚠</span><span>These are configurable defaults only. Confirm current BIR registration and regulations before using them for filings.</span></div></div></div>
<div class="stab-panel hidden" id="stab-numbering"><div class="panel"><h2>Document Number Series</h2><p class="muted">Prefixes and next sequence numbers. The format is PREFIX-YYYY-####.</p><div class="table-wrap"><table><thead><tr><th>Document Type</th><th>Prefix</th><th>Next Number</th><th>Format</th></tr></thead><tbody>
<?php foreach($series as $key=>$s):?><tr><td><?php echo e($s['label']);?></td><td><input name="series_<?php echo e($key);?>_prefix" maxlength="12" required value="<?php echo e($s['prefix']);?>" style="width:90px"></td><td><input type="number" min="1" name="series_<?php echo e($key);?>_next" required value="<?php echo (int)$s['next'];?>" style="width:110px"></td><td class="muted">PREFIX-YYYY-####</td></tr><?php endforeach;?></tbody></table></div></div></div>
<div class="stab-panel hidden" id="stab-system"><div class="panel"><h2>Display &amp; Locale</h2><div class="form-grid">
<?php field_select('date_format','Date format',['YYYY-MM-DD','MM/DD/YYYY','DD/MM/YYYY']);field_select('number_format','Number format',['1,234,567.89 (US/PH)','1.234.567,89 (EU)']);field_select('landing_page','Default landing page',['Dashboard','Voucher Management','Journal Entries']);field_select('page_size','Rows per table page',['10','25','50','100']);?></div></div>
<div class="panel" style="margin-top:18px"><h2>Security &amp; Audit</h2><div class="form-grid">
<?php field_input('session_timeout','Session timeout (minutes)','number');field_select('password_policy','Password policy',['Strong (8+ chars, mixed)','Standard (6+ chars)']);field_select('audit_retention','Audit trail retention',['5 years','7 years','10 years','Indefinite']);field_select('approval_workflow','Require approval workflow',['Yes — encoder → approver → accountant','Simplified — encoder → accountant','Off (not recommended)']);field_select('autosave','Auto-save drafts',['Enabled','Disabled']);field_select('export_format','Export default format',['Excel (.xlsx)','CSV','PDF']);?></div></div>
</form><div class="panel" style="margin-top:18px"><h2>Backup &amp; Restore Settings</h2><p class="muted">Download a JSON backup of these settings or restore settings from a previously downloaded backup. This does not back up transaction tables.</p><div class="actions"><a class="btn secondary" href="settings.php?backup=1">Download Settings Backup</a></div><form method="post" enctype="multipart/form-data" style="margin-top:14px"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="restore"><div class="field"><label for="backup_file">Restore settings backup (.json)</label><input id="backup_file" name="backup_file" type="file" accept="application/json,.json" required></div><button class="btn secondary" type="submit">Restore Settings</button></form></div></div>
<div class="actions" style="margin-top:18px"><button class="btn" type="submit" form="settingsForm">Save All Changes</button></div>
<div class="footer">NEXTWAVE Financial Management System · Company configuration</div></section></div></main></div><div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="../assets/js/app.js"></script><script>
(function(){const tabs=document.querySelectorAll('#settingsTabs [data-stab]');tabs.forEach(b=>b.addEventListener('click',()=>{tabs.forEach(x=>x.classList.toggle('active',x===b));document.querySelectorAll('.stab-panel').forEach(p=>p.classList.toggle('hidden',p.id!=='stab-'+b.dataset.stab));}));})();
</script></body></html>

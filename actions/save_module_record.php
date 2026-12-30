<?php
require_once __DIR__.'/../includes/bootstrap.php';
if($_SERVER['REQUEST_METHOD']!=='POST') { http_response_code(405); exit('Method not allowed'); }
verify_csrf();
$allowed=['workflow','receivables','banking','treasury','checks','subscriber','budget','payroll','assets','procurement','inventory','branches','projects','financing','documents','accounts','ledger','books','trial','financial','ratios','tax','sales','alphalist','settings','users','journal'];
$module=$_POST['module']??''; if(!in_array($module,$allowed,true)){http_response_code(400);exit('Invalid module.');}
$title=trim($_POST['title']??''); if($title===''){http_response_code(422);exit('Record title is required.');}
$amount=(float)($_POST['amount']??0); if($amount<0){http_response_code(422);exit('Amount cannot be negative.');}
$date=$_POST['record_date']??''; if($date==='')$date=null;
$q=db()->prepare('INSERT INTO module_records(module,record_date,reference_no,title,amount,status,notes,created_by) VALUES(?,?,?,?,?,?,?,?)');
$q->execute([$module,$date,trim($_POST['reference_no']??'')?:null,$title,$amount,trim($_POST['status']??'Open'),trim($_POST['notes']??''),$_SESSION['user_id']]);
$id=(int)db()->lastInsertId(); audit('CREATE',$module,$id,['title'=>$title,'amount'=>$amount]); header('Location: ../modules/'.$module.'.php?saved=1'); exit;

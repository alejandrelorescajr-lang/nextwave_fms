<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$pdo = db();
$errors = [];
$success = '';
$canManage = in_array($_SESSION['role'] ?? '', ['Administrator','Finance Manager','Accountant','Encoder','Purchasing Manager','Warehouse Manager','Inventory Manager','NOC Manager'], true);

function inv_date(string $value): string {
    $d = DateTime::createFromFormat('Y-m-d', $value);
    if (!$d || $d->format('Y-m-d') !== $value) throw new RuntimeException('Please enter a valid movement date.');
    return $value;
}
function inv_sku(PDO $pdo, string $sku, int $exclude = 0): bool {
    $q = $pdo->prepare('SELECT id FROM inventory_items WHERE sku=? AND id<>? LIMIT 1');
    $q->execute([$sku, $exclude]);
    return (bool)$q->fetchColumn();
}
function inv_balance(PDO $pdo, int $itemId, int $warehouseId): float {
    $q=$pdo->prepare('SELECT quantity FROM inventory_item_balances WHERE item_id=? AND warehouse_id=? FOR UPDATE');
    $q->execute([$itemId,$warehouseId]);
    $v=$q->fetchColumn();
    if ($v === false) {
        $pdo->prepare('INSERT INTO inventory_item_balances(item_id,warehouse_id,quantity) VALUES(?,?,0)')->execute([$itemId,$warehouseId]);
        return 0.0;
    }
    return (float)$v;
}
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        if (!$canManage) throw new RuntimeException('Your role does not have permission to change inventory records.');
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'save_item') {
            $id=(int)($_POST['item_id']??0); $sku=strtoupper(trim((string)($_POST['sku']??'')));
            $name=trim((string)($_POST['item_name']??'')); $category=trim((string)($_POST['category']??''));
            $unit=trim((string)($_POST['unit']??'pcs')); $reorder=(float)($_POST['reorder_level']??0);
            $cost=round((float)($_POST['unit_cost']??0),2); $warehouseId=(int)($_POST['warehouse_id']??0);
            if ($sku==='' || !preg_match('/^[A-Z0-9][A-Z0-9._-]{1,59}$/',$sku)) throw new RuntimeException('SKU must be 2–60 characters and use letters, numbers, dot, underscore, or hyphen.');
            if ($name==='' || mb_strlen($name)>190) throw new RuntimeException('Enter an item name (maximum 190 characters).');
            if ($unit==='' || mb_strlen($unit)>30 || $reorder<0 || $cost<0) throw new RuntimeException('Check the unit, reorder level, and unit cost. Values cannot be negative.');
            if (inv_sku($pdo,$sku,$id)) throw new RuntimeException('That SKU already exists. Use a unique SKU.');
            $w=$pdo->prepare('SELECT id,name FROM inventory_warehouses WHERE id=? AND is_active=1'); $w->execute([$warehouseId]); $warehouse=$w->fetch();
            if (!$warehouse) throw new RuntimeException('Select an active warehouse.');
            if ($id>0) {
                $q=$pdo->prepare('SELECT id FROM inventory_items WHERE id=?');$q->execute([$id]);if(!$q->fetchColumn())throw new RuntimeException('Item not found.');
                $pdo->prepare('UPDATE inventory_items SET sku=?,item_name=?,category=?,unit=?,reorder_level=?,unit_cost=?,warehouse=? WHERE id=?')->execute([$sku,$name,$category?:null,$unit,$reorder,$cost,$warehouse['name'],$id]);
                $pdo->prepare('INSERT IGNORE INTO inventory_item_balances(item_id,warehouse_id,quantity) VALUES(?,?,0)')->execute([$id,$warehouseId]);
                audit('UPDATE','inventory_items',$id,['sku'=>$sku,'item_name'=>$name]);
            } else {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO inventory_items(sku,item_name,category,unit,quantity,reorder_level,unit_cost,warehouse,is_active) VALUES(?,?,?,?,0,?,?,?,1)')->execute([$sku,$name,$category?:null,$unit,$reorder,$cost,$warehouse['name']]);
                $id=(int)$pdo->lastInsertId();
                $pdo->prepare('INSERT INTO inventory_item_balances(item_id,warehouse_id,quantity) VALUES(?,?,0)')->execute([$id,$warehouseId]);
                audit('CREATE','inventory_items',$id,['sku'=>$sku,'item_name'=>$name]);
                $pdo->commit();
            }
            header('Location: inventory.php?item_saved=1'); exit;
        }
        if ($action === 'toggle_item') {
            $id=(int)($_POST['item_id']??0);$q=$pdo->prepare('SELECT is_active,sku FROM inventory_items WHERE id=?');$q->execute([$id]);$item=$q->fetch();if(!$item)throw new RuntimeException('Item not found.');
            $new=(int)!((int)$item['is_active']);$pdo->prepare('UPDATE inventory_items SET is_active=? WHERE id=?')->execute([$new,$id]);audit($new?'ACTIVATE':'DEACTIVATE','inventory_items',$id,['sku'=>$item['sku']]);header('Location: inventory.php?item_status=1');exit;
        }
        if ($action === 'add_warehouse') {
            $name=trim((string)($_POST['warehouse_name']??''));$location=trim((string)($_POST['warehouse_location']??''));
            if($name===''||mb_strlen($name)>100)throw new RuntimeException('Enter a warehouse name (maximum 100 characters).');
            $q=$pdo->prepare('INSERT INTO inventory_warehouses(name,location,is_active) VALUES(?,?,1)');$q->execute([$name,$location?:null]);audit('CREATE','inventory_warehouses',(int)$pdo->lastInsertId(),['name'=>$name]);header('Location: inventory.php?warehouse_saved=1');exit;
        }
        if ($action === 'movement') {
            $itemId=(int)($_POST['item_id']??0);$type=(string)($_POST['movement_type']??'');$qty=(float)($_POST['quantity']??0);
            $date=inv_date((string)($_POST['movement_date']??''));$ref=trim((string)($_POST['reference_no']??''));$notes=trim((string)($_POST['notes']??''));
            $from=(int)($_POST['from_warehouse_id']??0);$to=(int)($_POST['to_warehouse_id']??0);
            if(!in_array($type,['IN','OUT','ADJUSTMENT','TRANSFER'],true))throw new RuntimeException('Select a valid movement type.');
            if($itemId<=0||($type==='ADJUSTMENT'?$qty<0:$qty<=0))throw new RuntimeException($type==='ADJUSTMENT'?'Select an item and enter a physical count of zero or more.':'Select an item and enter a quantity greater than zero.');
            $pdo->beginTransaction();
            $iq=$pdo->prepare('SELECT id,sku,item_name,unit,unit_cost,is_active FROM inventory_items WHERE id=? FOR UPDATE');$iq->execute([$itemId]);$item=$iq->fetch();
            if(!$item||!(int)$item['is_active'])throw new RuntimeException('The selected item is unavailable or inactive.');
            if($type==='TRANSFER'){
                if($from<=0||$to<=0||$from===$to)throw new RuntimeException('Choose different source and destination warehouses.');
                $bal=inv_balance($pdo,$itemId,$from);if($bal+0.000001<$qty)throw new RuntimeException('Insufficient stock in the source warehouse. Available: '.number_format($bal,3).' '. $item['unit']);
                inv_balance($pdo,$itemId,$to);
                $pdo->prepare('UPDATE inventory_item_balances SET quantity=quantity-? WHERE item_id=? AND warehouse_id=?')->execute([$qty,$itemId,$from]);
                $pdo->prepare('UPDATE inventory_item_balances SET quantity=quantity+? WHERE item_id=? AND warehouse_id=?')->execute([$qty,$itemId,$to]);
                $pdo->prepare('INSERT INTO inventory_movements(item_id,movement_type,quantity,reference_no,movement_date,notes,created_by,from_warehouse_id,to_warehouse_id) VALUES(?,?,?,?,?,?,?,?,?)')->execute([$itemId,'TRANSFER',$qty,$ref?:null,$date,$notes?:null,(int)$_SESSION['user_id'],$from,$to]);
            } else {
                $warehouseId=$to ?: $from;
                if($warehouseId<=0)throw new RuntimeException('Select a warehouse for this movement.');
                $w=$pdo->prepare('SELECT id FROM inventory_warehouses WHERE id=? AND is_active=1');$w->execute([$warehouseId]);if(!$w->fetchColumn())throw new RuntimeException('Select an active warehouse.');
                $bal=inv_balance($pdo,$itemId,$warehouseId);
                if($type==='OUT'&&$bal+0.000001<$qty)throw new RuntimeException('Insufficient stock. Available: '.number_format($bal,3).' '.$item['unit']);
                if($type==='IN')$delta=$qty;elseif($type==='OUT')$delta=-$qty;else{$delta=$qty-$bal;}
                $pdo->prepare('UPDATE inventory_item_balances SET quantity=? WHERE item_id=? AND warehouse_id=?')->execute([$type==='ADJUSTMENT'?$qty:$bal+$delta,$itemId,$warehouseId]);
                $storedQty=$type==='ADJUSTMENT'?$delta:$qty;
                $pdo->prepare('INSERT INTO inventory_movements(item_id,movement_type,quantity,reference_no,movement_date,notes,created_by,warehouse_id) VALUES(?,?,?,?,?,?,?,?)')->execute([$itemId,$type,$storedQty,$ref?:null,$date,$notes?:null,(int)$_SESSION['user_id'],$warehouseId]);
            }
            $sum=$pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM inventory_item_balances WHERE item_id=?');$sum->execute([$itemId]);$total=(float)$sum->fetchColumn();
            $pdo->prepare('UPDATE inventory_items SET quantity=? WHERE id=?')->execute([$total,$itemId]);
            audit('STOCK_'.$type,'inventory_items',$itemId,['sku'=>$item['sku'],'quantity'=>$qty,'from_warehouse_id'=>$from?:null,'to_warehouse_id'=>$to?:null,'reference_no'=>$ref]);
            $pdo->commit();header('Location: inventory.php?movement_saved=1');exit;
        }
        throw new RuntimeException('Unknown inventory action.');
    }
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $errors[]=$ex->getMessage();
}
if(isset($_GET['item_saved']))$success='Item master record saved.';
if(isset($_GET['item_status']))$success='Item status updated.';
if(isset($_GET['warehouse_saved']))$success='Warehouse added.';
if(isset($_GET['movement_saved']))$success='Stock movement recorded successfully.';

$warehouses=$pdo->query('SELECT * FROM inventory_warehouses WHERE is_active=1 ORDER BY name')->fetchAll();
$items=$pdo->query("SELECT i.*,COALESCE(b.total_qty,0) balance_qty,COALESCE(b.warehouse_count,0) warehouse_count FROM inventory_items i LEFT JOIN (SELECT item_id,SUM(quantity) total_qty,COUNT(*) warehouse_count FROM inventory_item_balances GROUP BY item_id) b ON b.item_id=i.id ORDER BY i.item_name")->fetchAll();
$movements=$pdo->query('SELECT m.*,i.sku,i.item_name,i.unit,wf.name from_warehouse,wt.name to_warehouse,ws.name warehouse_name,u.name created_by_name FROM inventory_movements m JOIN inventory_items i ON i.id=m.item_id LEFT JOIN inventory_warehouses wf ON wf.id=m.from_warehouse_id LEFT JOIN inventory_warehouses wt ON wt.id=m.to_warehouse_id LEFT JOIN inventory_warehouses ws ON ws.id=m.warehouse_id LEFT JOIN users u ON u.id=m.created_by ORDER BY m.id DESC LIMIT 100')->fetchAll();
$balances=$pdo->query('SELECT b.item_id,b.warehouse_id,b.quantity,i.sku,i.item_name,i.unit,w.name warehouse_name FROM inventory_item_balances b JOIN inventory_items i ON i.id=b.item_id JOIN inventory_warehouses w ON w.id=b.warehouse_id ORDER BY i.item_name,w.name')->fetchAll();
$stats=$pdo->query("SELECT COUNT(*) sku_count,COALESCE(SUM(i.quantity*i.unit_cost),0) stock_value,SUM(CASE WHEN i.is_active=1 AND i.quantity<=i.reorder_level THEN 1 ELSE 0 END) low_stock,SUM(CASE WHEN i.is_active=1 THEN 1 ELSE 0 END) active_items FROM inventory_items i")->fetch();
$editItem=null;if(isset($_GET['edit'])){$q=$pdo->prepare('SELECT * FROM inventory_items WHERE id=?');$q->execute([(int)$_GET['edit']]);$editItem=$q->fetch()?:null;}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NEXTWAVE FMS — Inventory & Warehouse</title><link rel="stylesheet" href="../assets/css/styles.css"><style>
.inv-wrap{padding:18px}.inv-head{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-bottom:18px}.inv-head h1{margin:0 0 5px}.inv-muted{color:var(--muted,#777);font-size:13px}.inv-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px}.inv-kpi,.inv-panel{background:var(--panel,#fff);border:1px solid var(--border,#ddd);border-radius:10px;padding:16px}.inv-kpi small{display:block;color:var(--muted,#777)}.inv-kpi strong{font-size:24px;display:block;margin:6px 0}.inv-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.inv-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.inv-form label{display:flex;flex-direction:column;gap:5px;font-size:13px}.inv-form input,.inv-form select,.inv-form textarea{width:100%;padding:9px;border:1px solid var(--border,#ccc);border-radius:6px;background:var(--input-bg,transparent);color:inherit}.inv-form .wide{grid-column:1/-1}.inv-actions{display:flex;gap:8px;flex-wrap:wrap}.inv-table{overflow:auto}.inv-table table{width:100%;border-collapse:collapse;min-width:760px}.inv-table th,.inv-table td{padding:9px 10px;border-bottom:1px solid var(--border,#ddd);text-align:left;font-size:13px}.inv-table th{white-space:nowrap}.inv-pill{padding:3px 8px;border-radius:20px;font-size:11px;background:#e7f5ec;color:#176b37}.inv-warn{background:#fff0d5;color:#8a5600}.inv-danger{background:#fde8e8;color:#a12626}.inv-alert{padding:10px 12px;border-radius:7px;margin:10px 0;background:#fde8e8;color:#922}.inv-success{background:#e7f5ec;color:#176b37}.inv-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0}.inv-tabs a{padding:8px 12px;border:1px solid var(--border,#ddd);border-radius:7px;text-decoration:none;color:inherit}.inv-right{text-align:right}.inv-section{margin-top:16px}.inv-section h2{margin-top:0}.inv-btn{padding:8px 11px;border:0;border-radius:6px;cursor:pointer;background:var(--accent,#222);color:#fff;text-decoration:none;display:inline-block}.inv-btn.secondary{background:#777}.inv-btn.danger{background:#a33}.inv-inline{display:inline}.inv-empty{text-align:center;color:var(--muted,#777);padding:18px}@media(max-width:900px){.inv-kpis{grid-template-columns:repeat(2,1fr)}.inv-grid{grid-template-columns:1fr}}@media(max-width:560px){.inv-kpis{grid-template-columns:1fr 1fr}.inv-form{grid-template-columns:1fr}.inv-form .wide{grid-column:auto}}
</style></head><body data-module-base="../modules/"><div class="app"><?php require_once __DIR__.'/sidebar.php';?><main class="main"><header class="topbar"><div class="topbar-left"><strong>Inventory &amp; Warehouse</strong><span class="breadcrumb">Inventory Management</span></div><div class="user-area"><button aria-label="Toggle dark mode" class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button><span><?php echo e($_SESSION['user_name']??'User');?></span><a href="../logout.php">Sign out</a></div></header><div class="content inv-wrap">
<div class="inv-head"><div><h1>Inventory &amp; Warehouse Management</h1><div class="inv-muted">Item master, multi-warehouse balances, receiving, issuance, transfers, adjustments, and stock ledger.</div></div><a class="inv-btn" href="#movement">＋ Record Stock Movement</a></div>
<?php foreach($errors as $error):?><div class="inv-alert"><?php echo e($error);?></div><?php endforeach;?><?php if($success):?><div class="inv-alert inv-success"><?php echo e($success);?></div><?php endif;?>
<div class="inv-kpis"><div class="inv-kpi"><small>Inventory valuation</small><strong>₱<?php echo number_format((float)$stats['stock_value'],2);?></strong><span class="inv-muted">Quantity × current unit cost</span></div><div class="inv-kpi"><small>Active SKUs</small><strong><?php echo number_format((int)$stats['active_items']);?></strong><span class="inv-muted">Of <?php echo number_format((int)$stats['sku_count']);?> item records</span></div><div class="inv-kpi"><small>Low-stock items</small><strong><?php echo number_format((int)$stats['low_stock']);?></strong><span class="inv-muted">At or below reorder level</span></div><div class="inv-kpi"><small>Warehouses</small><strong><?php echo number_format(count($warehouses));?></strong><span class="inv-muted">Active storage locations</span></div></div>
<div class="inv-tabs"><a href="#items">Item Master &amp; Stock</a><a href="#movement">Stock Movement</a><a href="#balances">Warehouse Balances</a><a href="#ledger">Movement Ledger</a><a href="#warehouses">Warehouses</a></div>
<div class="inv-grid"><section class="inv-panel" id="item-form"><h2><?php echo $editItem?'Edit Item':'Add Inventory Item';?></h2><?php if(!$canManage):?><p class="inv-muted">View-only access. Ask an authorized inventory or finance manager to make changes.</p><?php else:?><form method="post" class="inv-form"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="save_item"><input type="hidden" name="item_id" value="<?php echo (int)($editItem['id']??0);?>"><label>SKU / Item Code<input name="sku" maxlength="60" required value="<?php echo e($editItem['sku']??'');?>" placeholder="e.g. ONU-GPON"></label><label>Item Name<input name="item_name" maxlength="190" required value="<?php echo e($editItem['item_name']??'');?>" placeholder="GPON ONU"></label><label>Category<input name="category" maxlength="100" value="<?php echo e($editItem['category']??'');?>" placeholder="Network Equipment"></label><label>Unit of Measure<input name="unit" maxlength="30" required value="<?php echo e($editItem['unit']??'pcs');?>" placeholder="pcs, meters, rolls"></label><label>Reorder Level<input type="number" name="reorder_level" min="0" step="0.001" value="<?php echo e((string)($editItem['reorder_level']??'0'));?>"></label><label>Unit Cost (₱)<input type="number" name="unit_cost" min="0" step="0.01" value="<?php echo e((string)($editItem['unit_cost']??'0'));?>"></label><label class="wide">Default / Initial Warehouse<select name="warehouse_id" required><?php foreach($warehouses as $w):?><option value="<?php echo (int)$w['id'];?>" <?php echo (($editItem['warehouse']??'')===$w['name'])?'selected':'';?>><?php echo e($w['name']);?></option><?php endforeach;?></select></label><div class="wide inv-actions"><button class="inv-btn" type="submit"><?php echo $editItem?'Save Changes':'Add Item';?></button><?php if($editItem):?><a class="inv-btn secondary" href="inventory.php">Cancel Edit</a><?php endif;?></div></form><?php endif;?></section>
<section class="inv-panel" id="movement"><h2>Record Stock Movement</h2><?php if(!$canManage):?><p class="inv-muted">You have view-only access.</p><?php else:?><form method="post" class="inv-form" id="movementForm"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="movement"><label>Movement Type<select name="movement_type" id="movementType"><option value="IN">Stock In / Receiving</option><option value="OUT">Stock Out / Issuance</option><option value="TRANSFER">Warehouse Transfer</option><option value="ADJUSTMENT">Physical Count Adjustment</option></select></label><label>Item / SKU<select name="item_id" required><option value="">Select item</option><?php foreach($items as $i):if((int)$i['is_active']):?><option value="<?php echo (int)$i['id'];?>"><?php echo e($i['sku'].' — '.$i['item_name']);?></option><?php endif;endforeach;?></select></label><label>Quantity<input type="number" name="quantity" id="movementQuantity" min="0.001" step="0.001" required></label><label>Movement Date<input type="date" name="movement_date" value="<?php echo date('Y-m-d');?>" required></label><label id="fromWarehouseLabel">Warehouse / Source<select name="from_warehouse_id" id="fromWarehouse"><option value="">Select warehouse</option><?php foreach($warehouses as $w):?><option value="<?php echo (int)$w['id'];?>"><?php echo e($w['name']);?></option><?php endforeach;?></select></label><label id="toWarehouseLabel" style="display:none">Destination Warehouse<select name="to_warehouse_id" id="toWarehouse"><option value="">Select warehouse</option><?php foreach($warehouses as $w):?><option value="<?php echo (int)$w['id'];?>"><?php echo e($w['name']);?></option><?php endforeach;?></select></label><label>Reference No.<input name="reference_no" maxlength="100" placeholder="RR / RIS / TRF / count sheet"></label><label class="wide">Remarks / Project / Custodian<textarea name="notes" rows="2" placeholder="Project, barangay, technician, serial/batch details"></textarea></label><div class="wide"><button class="inv-btn" type="submit">Save Stock Movement</button></div></form><?php endif;?></section></div>
<section class="inv-panel inv-section" id="items"><h2>Item Master &amp; Stock Summary</h2><div class="inv-table"><table><thead><tr><th>SKU</th><th>Item Description</th><th>Category</th><th>On Hand</th><th>Unit</th><th>Reorder Level</th><th>Unit Cost</th><th>Stock Value</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php if(!$items):?><tr><td colspan="10" class="inv-empty">No inventory items registered.</td></tr><?php endif;?><?php foreach($items as $i):$low=(float)$i['balance_qty']<=(float)$i['reorder_level'];?><tr><td><strong><?php echo e($i['sku']);?></strong></td><td><?php echo e($i['item_name']);?></td><td><?php echo e($i['category']??'—');?></td><td><?php echo number_format((float)$i['balance_qty'],3);?></td><td><?php echo e($i['unit']);?></td><td><?php echo number_format((float)$i['reorder_level'],3);?></td><td>₱<?php echo number_format((float)$i['unit_cost'],2);?></td><td>₱<?php echo number_format((float)$i['balance_qty']*(float)$i['unit_cost'],2);?></td><td><span class="inv-pill <?php echo !(int)$i['is_active']?'inv-danger':($low?'inv-warn':'');?>"><?php echo !(int)$i['is_active']?'Inactive':($low?'Reorder':'Available');?></span></td><td><?php if($canManage):?><a class="inv-btn secondary" href="?edit=<?php echo (int)$i['id'];?>#item-form">Edit</a> <form method="post" class="inv-inline" onsubmit="return confirm('Change this item status?')"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="toggle_item"><input type="hidden" name="item_id" value="<?php echo (int)$i['id'];?>"><button class="inv-btn <?php echo (int)$i['is_active']?'danger':'secondary';?>" type="submit"><?php echo (int)$i['is_active']?'Disable':'Enable';?></button></form><?php else:?>—<?php endif;?></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="inv-panel inv-section" id="balances"><h2>Warehouse Stock Balances</h2><div class="inv-table"><table><thead><tr><th>SKU</th><th>Item</th><th>Warehouse</th><th>Quantity</th><th>Unit</th></tr></thead><tbody><?php if(!$balances):?><tr><td colspan="5" class="inv-empty">No warehouse balances yet. Record an opening stock-in movement.</td></tr><?php endif;?><?php foreach($balances as $b):?><tr><td><?php echo e($b['sku']);?></td><td><?php echo e($b['item_name']);?></td><td><?php echo e($b['warehouse_name']);?></td><td><?php echo number_format((float)$b['quantity'],3);?></td><td><?php echo e($b['unit']);?></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="inv-panel inv-section" id="ledger"><h2>Stock Movement Ledger <span class="inv-muted">Latest 100 transactions</span></h2><div class="inv-table"><table><thead><tr><th>Date</th><th>Reference</th><th>SKU / Item</th><th>Movement</th><th>Warehouse</th><th>Quantity / Delta</th><th>Remarks</th><th>Recorded By</th></tr></thead><tbody><?php if(!$movements):?><tr><td colspan="8" class="inv-empty">No stock movements recorded.</td></tr><?php endif;?><?php foreach($movements as $m):$where=$m['movement_type']==='TRANSFER'?($m['from_warehouse'].' → '.$m['to_warehouse']):$m['warehouse_name'];?><tr><td><?php echo e($m['movement_date']);?></td><td><?php echo e($m['reference_no']??'—');?></td><td><?php echo e($m['sku'].' — '.$m['item_name']);?></td><td><?php echo e($m['movement_type']);?></td><td><?php echo e($where??'—');?></td><td><?php echo number_format((float)$m['quantity'],3).' '.e($m['unit']);?></td><td><?php echo e($m['notes']??'');?></td><td><?php echo e($m['created_by_name']??'');?></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="inv-panel inv-section" id="warehouses"><h2>Warehouse Locations</h2><?php if($canManage):?><form method="post" class="inv-form" style="max-width:650px"><input type="hidden" name="csrf" value="<?php echo e(csrf_token());?>"><input type="hidden" name="action" value="add_warehouse"><label>Warehouse Name<input name="warehouse_name" maxlength="100" required placeholder="e.g. NOC Store"></label><label>Location / Address<input name="warehouse_location" maxlength="190" placeholder="Office / Barangay / Facility"></label><div class="wide"><button class="inv-btn" type="submit">Add Warehouse</button></div></form><?php endif;?><div class="inv-table" style="margin-top:12px"><table><thead><tr><th>Warehouse</th><th>Location</th><th>Status</th></tr></thead><tbody><?php foreach($warehouses as $w):?><tr><td><?php echo e($w['name']);?></td><td><?php echo e($w['location']??'—');?></td><td><span class="inv-pill">Active</span></td></tr><?php endforeach;?></tbody></table></div></section>
<div class="inv-muted" style="margin:16px 0">Inventory movements update on-hand balances within a database transaction and are recorded in the stock ledger and audit log. Financial journal posting and automatic procurement receiving integration are not enabled in this module version.</div><div class="footer">NEXTWAVE Financial Management System · Inventory &amp; Warehouse · PHP + MySQL</div></div></main></div><script src="../assets/js/app.js"></script><script>
(function(){const type=document.getElementById('movementType'),qty=document.getElementById('movementQuantity'),fromL=document.getElementById('fromWarehouseLabel'),toL=document.getElementById('toWarehouseLabel'),from=document.getElementById('fromWarehouse'),to=document.getElementById('toWarehouse');if(!type)return;function sync(){const transfer=type.value==='TRANSFER',adjust=type.value==='ADJUSTMENT';toL.style.display=transfer?'flex':'none';from.required=true;to.required=transfer;qty.min=adjust?'0':'0.001';if(!transfer)to.value='';}type.addEventListener('change',sync);sync();})();
</script></body></html>

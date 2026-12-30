<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$pdo = db();
$money = static fn($v): string => '₱' . number_format((float)$v, 2);

// Safe query helpers so missing optional tables/columns never break the page
function wf_scalar(PDO $pdo, string $sql, array $params = [], $default = 0) {
    try {
        $q = $pdo->prepare($sql);
        $q->execute($params);
        $val = $q->fetchColumn();
        return $val !== false ? $val : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function wf_rows(PDO $pdo, string $sql, array $params = []): array {
    try {
        $q = $pdo->prepare($sql);
        $q->execute($params);
        return $q->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

$sessionRole = (string)($_SESSION['role'] ?? 'Viewer');
$sessionUser = (string)($_SESSION['user_name'] ?? 'User');

// Live counts for each workflow stage
$vDraft     = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Draft'", [], 0);
$vSubmitted = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Submitted'", [], 0);
$vApproved  = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Approved'", [], 0);
$vPosted    = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status='Posted'", [], 0);
$vException = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM vouchers WHERE status IN ('Rejected','Voided')", [], 0);

$jDraft     = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Draft'", [], 0);
$jPosted    = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Posted'", [], 0);
$jReversed  = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM journal_entries WHERE status='Reversed'", [], 0);

$poCount    = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='procurement'", [], 0);
$docCount   = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM module_records WHERE module='documents'", [], 0);
$auditCount = (int)wf_scalar($pdo, "SELECT COUNT(*) FROM audit_logs", [], 0);

$mtdInflow  = (float)wf_scalar($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted' AND voucher_type IN ('Cash Collection','Check Collection') AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);
$mtdOutflow = (float)wf_scalar($pdo, "SELECT COALESCE(SUM(gross_amount),0) FROM vouchers WHERE status='Posted' AND voucher_type NOT IN ('Cash Collection','Check Collection') AND transaction_date >= DATE_FORMAT(CURDATE(),'%Y-%m-01')", [], 0.0);

// Optional status filter for live queue table
$filterStage = (string)($_GET['stage'] ?? 'all');
$allowedStages = ['all', 'Draft', 'Submitted', 'Approved', 'Posted', 'Rejected', 'Voided'];
if (!in_array($filterStage, $allowedStages, true)) {
    $filterStage = 'all';
}

if ($filterStage === 'all') {
    $queueRows = wf_rows($pdo, "
        SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status
        FROM vouchers
        ORDER BY FIELD(status,'Submitted','Approved','Draft','Rejected','Voided','Posted'), id DESC
        LIMIT 12
    ");
} else {
    $queueRows = wf_rows($pdo, "
        SELECT id, voucher_no, transaction_date, voucher_type, payee, gross_amount, status
        FROM vouchers
        WHERE status = ?
        ORDER BY id DESC
        LIMIT 12
    ", [$filterStage]);
}

// End-to-end financial workflow pipeline stages
$stages = [
    [
        'step'   => '01',
        'title'  => 'Source & Encoding',
        'role'   => 'Bookkeeper · Cashier · Clerks',
        'count'  => $vDraft + $poCount,
        'label'  => $vDraft . ' draft vouchers · ' . $poCount . ' POs',
        'tone'   => 'slate',
        'desc'   => 'Capture PR/POs, billing invoices, OR/CRVs, and draft CDV/CKDV vouchers with supporting attachments.',
        'href'   => 'vouchers.php#voucher-entry',
        'filter' => 'Draft',
        'cta'    => 'Open Voucher Entry',
    ],
    [
        'step'   => '02',
        'title'  => 'Submission & Review',
        'role'   => 'AP/AR Clerk · Project Mgr',
        'count'  => $vSubmitted,
        'label'  => $vSubmitted . ' awaiting review',
        'tone'   => 'blue',
        'desc'   => 'Validate tax codes (VAT/EWT), account coding, payees, and documents before routing for approval.',
        'href'   => 'vouchers.php?status=Submitted',
        'filter' => 'Submitted',
        'cta'    => 'Review Submitted',
    ],
    [
        'step'   => '03',
        'title'  => 'Approval & Custody',
        'role'   => 'Business Owner · Treasurer',
        'count'  => $vApproved,
        'label'  => $vApproved . ' approved & ready',
        'tone'   => 'teal',
        'desc'   => 'Approve disbursements, release checks via custody log, and authorize cash/bank transfers.',
        'href'   => 'vouchers.php?status=Approved',
        'filter' => 'Approved',
        'cta'    => 'Open Approved Queue',
    ],
    [
        'step'   => '04',
        'title'  => 'GL Posting & Journals',
        'role'   => 'Accountant · Bookkeeper',
        'count'  => $jDraft,
        'label'  => $jDraft . ' draft journals · ' . $jPosted . ' posted',
        'tone'   => 'indigo',
        'desc'   => 'Post approved vouchers and manual adjusting entries into the balanced General Ledger.',
        'href'   => 'journal.php',
        'filter' => 'Posted',
        'cta'    => 'Open General Journal',
    ],
    [
        'step'   => '05',
        'title'  => 'Tax, Reports & Close',
        'role'   => 'Accountant · Tax Officer',
        'count'  => $vPosted,
        'label'  => $vPosted . ' posted vouchers',
        'tone'   => 'green',
        'desc'   => 'Generate Trial Balance, Financial Statements, Ratios, and BIR Tax schedules (2550Q/1601-EQ/Alphalist).',
        'href'   => 'financial.php',
        'filter' => 'Posted',
        'cta'    => 'View Statements',
    ],
    [
        'step'   => '06',
        'title'  => 'Audit & Archival',
        'role'   => 'Auditor · Doc Controller',
        'count'  => $vException + $jReversed,
        'label'  => $vException . ' void/rej · ' . $jReversed . ' reversals',
        'tone'   => 'rose',
        'desc'   => 'Inspect exceptions, audit trails, reversals, and archived supporting documents for compliance.',
        'href'   => 'users.php',
        'filter' => 'Voided',
        'cta'    => 'Open Audit Trail',
    ],
];

// Role & Responsibility Matrix
$matrix = [
    ['Business Owner / Exec',   'Approvals, cash position, P&L, budget sign-off',           'role_dashboards.php?role=owner',           'Approve / View'],
    ['Accountant',              'GL posting, adjusting entries, period close, BIR returns', 'role_dashboards.php?role=accountant',      'Post / Close'],
    ['Bookkeeper',              'Daily encoding, books of accounts, draft reconciliation',  'role_dashboards.php?role=bookkeeper',      'Create / Edit'],
    ['Cashier',                 'OR/CRV collections, petty cash, check & deposit prep',     'role_dashboards.php?role=cashier',         'Create / Submit'],
    ['AP Clerk',                'Supplier bills, CDV/CKDV prep, withholding tax checks',    'role_dashboards.php?role=ap_clerk',        'Create / Submit'],
    ['AR Clerk / Billing',      'Sales invoices, subscriber billing, receivables tracking', 'role_dashboards.php?role=ar_clerk',        'Create / Submit'],
    ['Treasurer',               'Bank balances, check custody, loans & liquidity control',  'role_dashboards.php?role=treasurer',       'Approve / Release'],
    ['Project Manager',         'Project costing, budget vs. actual, purchase requests',    'role_dashboards.php?role=project_manager', 'Request / Track'],
    ['Auditor',                 'Audit trail review, exception testing, compliance checks', 'role_dashboards.php?role=auditor',         'Read-Only Audit'],
    ['Document Controller',     'Supporting docs, voucher attachments, record archival',    'role_dashboards.php?role=doc_controller',  'Archive / Verify'],
    ['System Admin / IT',       'User roles, permissions, system settings, security logs',  'role_dashboards.php?role=sys_admin',       'Configure'],
];

// Key Internal Controls
$controls = [
    ['Segregation of Duties',   'Preparers (Bookkeeper / Clerks) cannot self-approve or self-post the same voucher.'],
    ['Balanced Entry Check',    'General Journal entries require total debits to equal total credits before posting.'],
    ['Fiscal Period Locking',   'Closed fiscal periods block back-dated postings to protect reported balances.'],
    ['Audit Trail & Reversals', 'Voided/rejected vouchers and reversed journals stay logged instead of hard deletion.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Financial Process Workflow | NEXTWAVE FMS</title>
    <link rel="stylesheet" href="../assets/css/styles.css">
    <style>
        :root {
            --card-bg: var(--panel, #ffffff);
            --card-border: var(--border, #e2e8f0);
            --muted-txt: var(--muted, #64748b);
        }
        .wf-hero {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 20px;
            border-radius: 14px;
            border: 1px solid var(--card-border);
            border-left: 5px solid #0f766e;
            background: var(--card-bg);
            margin-bottom: 18px;
        }
        .wf-hero h1 { margin: 0; font-size: 22px; }
        .wf-hero p { margin: 4px 0 0; color: var(--muted-txt); font-size: 14px; }
        .wf-actions { display: flex; gap: 8px; flex-wrap: wrap; }

        .summary-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 18px;
        }
        .stat-box {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 14px 16px;
        }
        .stat-box small { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted-txt); }
        .stat-box strong { display: block; font-size: 20px; margin-top: 4px; }
        .stat-box span { font-size: 12px; color: var(--muted-txt); }

        .pipeline-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(240px, 1fr));
            gap: 14px;
            margin-bottom: 18px;
        }
        .stage-card {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-top: 4px solid #334155;
            border-radius: 14px;
            padding: 16px;
            transition: transform .15s ease, box-shadow .15s ease;
        }
        .stage-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(15, 23, 42, .08); }
        .stage-card.tone-slate  { border-top-color: #475569; }
        .stage-card.tone-blue   { border-top-color: #2563eb; }
        .stage-card.tone-teal   { border-top-color: #0f766e; }
        .stage-card.tone-indigo { border-top-color: #4338ca; }
        .stage-card.tone-green  { border-top-color: #15803d; }
        .stage-card.tone-rose   { border-top-color: #be123c; }

        .stage-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
        .step-badge { font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 999px; background: #f1f5f9; color: #334155; }
        .count-badge { font-size: 12px; font-weight: 700; padding: 3px 9px; border-radius: 999px; background: #e0f2fe; color: #0369a1; }
        .stage-card h3 { margin: 4px 0; font-size: 16px; }
        .stage-role { font-size: 12px; color: var(--muted-txt); margin-bottom: 8px; }
        .stage-desc { font-size: 13px; line-height: 1.45; margin: 0 0 12px; }
        .stage-meta { font-size: 12px; color: var(--muted-txt); margin-bottom: 10px; }
        .stage-links { display: flex; gap: 8px; flex-wrap: wrap; }
        .stage-links a { font-size: 12px; text-decoration: none; padding: 6px 10px; border-radius: 8px; border: 1px solid var(--card-border); color: inherit; }
        .stage-links a.primary { background: #0f766e; border-color: #0f766e; color: #fff; }

        .panel-box {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 14px;
            padding: 18px;
            margin-bottom: 18px;
        }
        .panel-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 12px; }
        .panel-head h2 { margin: 0; font-size: 16px; }
        .filter-pills { display: flex; gap: 6px; flex-wrap: wrap; }
        .pill { font-size: 12px; padding: 5px 11px; border-radius: 999px; border: 1px solid var(--card-border); text-decoration: none; color: inherit; }
        .pill.active { background: #0f766e; border-color: #0f766e; color: #fff; }

        .controls-grid { display: grid; grid-template-columns: repeat(2, minmax(220px, 1fr)); gap: 12px; }
        .control-item { border: 1px solid var(--card-border); border-radius: 10px; padding: 12px 14px; }
        .control-item strong { display: block; font-size: 13px; margin-bottom: 4px; }
        .control-item p { margin: 0; font-size: 12.5px; color: var(--muted-txt); line-height: 1.4; }

        .status-pill { font-size: 11px; padding: 3px 8px; border-radius: 999px; background: #f1f5f9; }
        .status-Posted { background: #dcfce7; color: #166534; }
        .status-Draft { background: #e2e8f0; color: #475569; }
        .status-Submitted { background: #dbeafe; color: #1e40af; }
        .status-Approved { background: #ccfbf1; color: #115e59; }
        .status-Rejected, .status-Voided { background: #fee2e2; color: #991b1b; }
        .right { text-align: right; }

        @media (max-width: 1024px) { .pipeline-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 720px) {
            .summary-strip, .pipeline-grid, .controls-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body data-module-base="../modules/">
<div class="app">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <strong>Financial Process Workflow</strong>
                <span class="breadcrumb">Operations / End-to-End Workflow</span>
            </div>
            <div class="user-area">
                <button class="theme-toggle" id="themeToggle" title="Toggle dark mode">🌙</button>
                <span><?php echo e($sessionUser); ?> · <?php echo e($sessionRole); ?></span>
                <a href="../logout.php">Sign out</a>
            </div>
        </header>

        <div class="content">
            <section class="wf-hero">
                <div>
                    <h1>⇢ End-to-End Financial Workflow</h1>
                    <p>Live transaction pipeline from source encoding through approval, GL posting, tax reporting, and audit archival.</p>
                </div>
                <div class="wf-actions">
                    <a class="btn" href="vouchers.php#voucher-entry">+ New Voucher</a>
                    <a class="btn secondary" href="role_dashboards.php">Role Dashboards</a>
                </div>
            </section>

            <section class="summary-strip">
                <div class="stat-box">
                    <small>MTD Posted Inflows</small>
                    <strong><?php echo $money($mtdInflow); ?></strong>
                    <span>Cash &amp; Check Collections</span>
                </div>
                <div class="stat-box">
                    <small>MTD Posted Outflows</small>
                    <strong><?php echo $money($mtdOutflow); ?></strong>
                    <span>Disbursements &amp; Funds</span>
                </div>
                <div class="stat-box">
                    <small>Archived Documents</small>
                    <strong><?php echo e((string)$docCount); ?></strong>
                    <span>Document Center records</span>
                </div>
                <div class="stat-box">
                    <small>Audit Log Events</small>
                    <strong><?php echo e((string)$auditCount); ?></strong>
                    <span>System-tracked actions</span>
                </div>
            </section>

            <section class="pipeline-grid" aria-label="Workflow stages">
                <?php foreach ($stages as $s): ?>
                    <article class="stage-card tone-<?php echo e($s['tone']); ?>">
                        <div>
                            <div class="stage-top">
                                <span class="step-badge">STAGE <?php echo e($s['step']); ?></span>
                                <span class="count-badge"><?php echo e((string)$s['count']); ?></span>
                            </div>
                            <h3><?php echo e($s['title']); ?></h3>
                            <div class="stage-role"><?php echo e($s['role']); ?></div>
                            <p class="stage-desc"><?php echo e($s['desc']); ?></p>
                        </div>
                        <div>
                            <div class="stage-meta"><?php echo e($s['label']); ?></div>
                            <div class="stage-links">
                                <a class="primary" href="<?php echo e($s['href']); ?>"><?php echo e($s['cta']); ?></a>
                                <a href="?stage=<?php echo rawurlencode($s['filter']); ?>#live-queue">Filter Queue</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <section class="panel-box" id="live-queue">
                <div class="panel-head">
                    <h2>Live Transaction Queue</h2>
                    <div class="filter-pills">
                        <?php foreach ($allowedStages as $st): ?>
                            <a class="pill <?php echo $filterStage === $st ? 'active' : ''; ?>" href="?stage=<?php echo rawurlencode($st); ?>#live-queue">
                                <?php echo e($st === 'all' ? 'All Stages' : $st); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Voucher No.</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Payee / Description</th>
                                <th class="right">Gross Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$queueRows): ?>
                                <tr><td colspan="6" style="color:var(--muted-txt)">No vouchers found for the selected stage.</td></tr>
                            <?php endif; ?>
                            <?php foreach ($queueRows as $r): ?>
                                <tr>
                                    <td><strong><?php echo e((string)($r['voucher_no'] ?? '—')); ?></strong></td>
                                    <td><?php echo e((string)($r['transaction_date'] ?? '—')); ?></td>
                                    <td><?php echo e((string)($r['voucher_type'] ?? '—')); ?></td>
                                    <td><?php echo e((string)($r['payee'] ?? '—')); ?></td>
                                    <td class="right"><?php echo $money($r['gross_amount'] ?? 0); ?></td>
                                    <td><span class="status-pill status-<?php echo e((string)($r['status'] ?? 'Draft')); ?>"><?php echo e((string)($r['status'] ?? 'Draft')); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel-box">
                <div class="panel-head">
                    <h2>Role &amp; Responsibility Matrix</h2>
                    <a class="btn secondary" href="role_dashboards.php">Open All Dashboards</a>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Role</th>
                                <th>Primary Workflow Responsibility</th>
                                <th>Control Authority</th>
                                <th>Workspace</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($matrix as [$roleName, $resp, $link, $auth]): ?>
                                <tr>
                                    <td><strong><?php echo e($roleName); ?></strong></td>
                                    <td><?php echo e($resp); ?></td>
                                    <td><?php echo e($auth); ?></td>
                                    <td><a class="pill" href="<?php echo e($link); ?>">Open</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel-box">
                <div class="panel-head">
                    <h2>Key System Controls</h2>
                </div>
                <div class="controls-grid">
                    <?php foreach ($controls as [$cTitle, $cDesc]): ?>
                        <div class="control-item">
                            <strong>✓ <?php echo e($cTitle); ?></strong>
                            <p><?php echo e($cDesc); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </main>
</div>
<script src="../assets/js/app.js"></script>
</body>
</html>

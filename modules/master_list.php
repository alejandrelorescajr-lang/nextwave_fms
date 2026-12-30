<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>NEXTWAVE TECH-CONN CORPORATION — Financial Management System v2.0</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8/hammer.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
  <style>
    :root {
      --navy: #0b1c2e;
      --navy-2: #122942;
      --blue: #1a73e8;
      --blue-hover: #1459b5;
      --blue-soft: rgba(26, 115, 232, 0.11);
      --silver: #cbd5e1;
      --bg: #f1f5f9;
      --surface: #ffffff;
      --surface-2: #f8fafc;
      --border: #dbe3ec;
      --text: #0f172a;
      --text-muted: #5a6b82;
      --success: #0d9488;
      --success-bg: #ccfbf1;
      --warning: #d97706;
      --warning-bg: #fef3c7;
      --danger: #dc2626;
      --danger-bg: #fee2e2;
      --info: #2563eb;
      --info-bg: #dbeafe;
      --shadow: 0 2px 10px rgba(11, 28, 46, 0.06);
      --radius: 12px;
      --sidebar-w: 276px;
      --topbar-h: 64px;
    }
    html[data-theme="dark"] {
      --bg: #07121f;
      --surface: #0d1d31;
      --surface-2: #132842;
      --border: #203b5c;
      --text: #e8f0fa;
      --text-muted: #93a9c4;
      --blue-soft: rgba(26, 115, 232, 0.22);
      --success-bg: rgba(13, 148, 136, 0.22);
      --warning-bg: rgba(217, 119, 6, 0.22);
      --danger-bg: rgba(220, 38, 38, 0.22);
      --info-bg: rgba(37, 99, 235, 0.22);
      --shadow: 0 4px 16px rgba(0, 0, 0, 0.35);
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { height: 100%; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; background: var(--bg); color: var(--text); font-size: 13px; line-height: 1.5; }
    button, input, select, textarea { font-family: inherit; font-size: inherit; color: inherit; }
    .app { display: flex; min-height: 100vh; width: 100%; overflow-x: hidden; }

    /* Sidebar */
    .sidebar {
      width: var(--sidebar-w); background: linear-gradient(180deg, var(--navy) 0%, #081422 100%);
      color: #dbeafe; position: fixed; top: 0; left: 0; bottom: 0; z-index: 60;
      display: flex; flex-direction: column; border-right: 1px solid rgba(203, 213, 225, 0.14);
      transition: transform 0.22s ease;
    }
    .brand { padding: 15px 16px; display: flex; align-items: center; gap: 11px; border-bottom: 1px solid rgba(255,255,255,0.09); }
    .brand-mark {
      width: 40px; height: 40px; border-radius: 10px; flex-shrink: 0;
      background: linear-gradient(135deg, #1a73e8, #60a5fa); color: #fff;
      display: grid; place-items: center; font-weight: 800; font-size: 14px;
      border: 1px solid rgba(255,255,255,0.28); box-shadow: 0 6px 16px rgba(26,115,232,0.35);
    }
    .brand h1 { font-size: 12.5px; font-weight: 800; color: #fff; letter-spacing: 0.3px; line-height: 1.2; }
    .brand p { font-size: 10.5px; color: #93c5fd; margin-top: 2px; }
    .sidebar-search { padding: 10px 12px; border-bottom: 1px solid rgba(255,255,255,0.08); }
    .sidebar-search input {
      width: 100%; padding: 7px 10px; border-radius: 8px;
      background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.14);
      color: #fff; font-size: 12px; outline: none;
    }
    .sidebar-search input::placeholder { color: #94a3b8; }
    .nav { flex: 1; overflow-y: auto; padding: 8px 10px 16px; }
    .nav::-webkit-scrollbar { width: 5px; }
    .nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.18); border-radius: 8px; }
    .nav-group { margin-top: 10px; }
    .nav-group-label { font-size: 10px; text-transform: uppercase; letter-spacing: 0.85px; color: #708ba8; padding: 4px 10px; font-weight: 700; }
    .nav-btn {
      width: 100%; display: flex; align-items: center; gap: 9px; padding: 7px 10px;
      border-radius: 8px; border: 1px solid transparent; background: transparent;
      color: #cbd5e1; font-size: 12px; font-weight: 500; cursor: pointer; text-align: left;
      transition: all 0.14s ease; margin-bottom: 2px;
    }
    .nav-btn:hover { background: rgba(255,255,255,0.08); color: #fff; }
    .nav-btn.active { background: var(--blue); color: #fff; font-weight: 600; box-shadow: 0 3px 10px rgba(26,115,232,0.4); }
    .nav-idx { font-size: 10px; opacity: 0.68; width: 18px; flex-shrink: 0; }
    .sidebar-foot { padding: 10px 14px; border-top: 1px solid rgba(255,255,255,0.09); font-size: 10.5px; color: #94a3b8; display: flex; justify-content: space-between; }
    .backdrop { display: none; position: fixed; inset: 0; background: rgba(4,12,22,0.58); z-index: 50; }

    /* Main */
    .main { flex: 1; margin-left: var(--sidebar-w); display: flex; flex-direction: column; min-width: 0; }
    .topbar {
      position: sticky; top: 0; min-height: var(--topbar-h); background: var(--surface);
      border-bottom: 1px solid var(--border); padding: 8px 18px; display: flex;
      align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; z-index: 40;
      backdrop-filter: blur(10px);
    }
    .topbar-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
    .menu-toggle { display: none; width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface-2); cursor: pointer; font-size: 17px; }
    .title-wrap h2 { font-size: 15.5px; font-weight: 800; line-height: 1.15; }
    .title-wrap .crumb { font-size: 11px; color: var(--text-muted); }
    .topbar-right { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; }
    .pill { padding: 5px 10px; border-radius: 999px; background: var(--blue-soft); color: var(--blue); font-size: 11px; font-weight: 700; white-space: nowrap; }
    .role-chip { display: flex; align-items: center; gap: 7px; padding: 3px 9px 3px 4px; border-radius: 999px; border: 1px solid var(--border); background: var(--surface-2); }
    .avatar { width: 26px; height: 26px; border-radius: 50%; background: var(--navy); color: #fff; display: grid; place-items: center; font-size: 10.5px; font-weight: 700; }

    /* Workspace */
    .content { padding: 18px 20px 44px; max-width: 1560px; width: 100%; margin: 0 auto; }
    .page { display: none; animation: fadeIn 0.18s ease; }
    .page.active { display: block; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(3px); } to { opacity: 1; transform: translateY(0); } }

    .kpi-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 13px; margin-bottom: 16px; }
    .kpi { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 14px 16px; box-shadow: var(--shadow); border-top: 3px solid var(--blue); }
    .kpi.ok { border-top-color: var(--success); }
    .kpi.warn { border-top-color: var(--warning); }
    .kpi.bad { border-top-color: var(--danger); }
    .kpi-lbl { font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.45px; color: var(--text-muted); }
    .kpi-val { font-size: 21px; font-weight: 800; margin: 4px 0 2px; letter-spacing: -0.3px; }
    .kpi-sub { font-size: 11px; color: var(--text-muted); }

    .grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 15px; margin-bottom: 16px; }
    .grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 15px; margin-bottom: 16px; }
    .card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); margin-bottom: 16px; overflow: hidden; }
    .card-hd { padding: 13px 16px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; }
    .card-title { font-size: 13.5px; font-weight: 700; }
    .card-sub { font-size: 11px; color: var(--text-muted); }
    .card-bd { padding: 15px 16px; }

    .btn { display: inline-flex; align-items: center; justify-content: center; gap: 5px; padding: 7px 12px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); color: var(--text); font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.14s ease; white-space: nowrap; }
    .btn:hover { background: var(--surface-2); border-color: #94a3b8; }
    .btn-primary { background: var(--blue); border-color: var(--blue); color: #fff; }
    .btn-primary:hover { background: var(--blue-hover); }
    .btn-ok { background: var(--success); border-color: var(--success); color: #fff; }
    .btn-warn { background: var(--warning); border-color: var(--warning); color: #fff; }
    .btn-bad { background: var(--danger); border-color: var(--danger); color: #fff; }
    .btn-sm { padding: 4px 9px; font-size: 11px; border-radius: 6px; }
    .btn-row { display: flex; gap: 7px; flex-wrap: wrap; align-items: center; }

    .form-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
    .form-grid-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .form-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .field { display: flex; flex-direction: column; gap: 4px; }
    .field label { font-size: 11px; font-weight: 600; color: var(--text-muted); }
    .field input, .field select, .field textarea { padding: 7px 10px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface-2); outline: none; width: 100%; }
    .field input:focus, .field select:focus, .field textarea:focus { border-color: var(--blue); background: var(--surface); }

    .toolbar { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin-bottom: 12px; }
    .toolbar input, .toolbar select { padding: 6px 10px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface-2); font-size: 12px; }

    .table-wrap { width: 100%; overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    th, td { padding: 8px 10px; border-bottom: 1px solid var(--border); text-align: left; white-space: nowrap; }
    th { background: var(--surface-2); font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.4px; color: var(--text-muted); font-weight: 700; }
    tr:hover td { background: var(--surface-2); }
    tfoot td { font-weight: 700; background: var(--surface-2); }
    .num { text-align: right; font-variant-numeric: tabular-nums; }

    .badge { display: inline-flex; align-items: center; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; }
    .b-ok { background: var(--success-bg); color: var(--success); }
    .b-warn { background: var(--warning-bg); color: var(--warning); }
    .b-bad { background: var(--danger-bg); color: var(--danger); }
    .b-info { background: var(--info-bg); color: var(--info); }
    .b-muted { background: #e2e8f0; color: #334155; }

    .notice { padding: 10px 13px; border-radius: 9px; border: 1px solid var(--border); background: var(--blue-soft); font-size: 12px; margin-bottom: 14px; }
    .notice.ok { background: var(--success-bg); border-color: rgba(13,148,136,0.35); }
    .notice.warn { background: var(--warning-bg); border-color: rgba(217,119,6,0.35); }
    .notice.bad { background: var(--danger-bg); border-color: rgba(220,38,38,0.35); }

    .chart-box { position: relative; height: 255px; width: 100%; }
    .tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; }
    .tab { padding: 6px 11px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface); font-size: 11.5px; font-weight: 600; cursor: pointer; }
    .tab.active { background: var(--blue); border-color: var(--blue); color: #fff; }

    /* Modal / Drawer */
    .modal-bg { display: none; position: fixed; inset: 0; background: rgba(4,12,22,0.62); z-index: 120; align-items: center; justify-content: center; padding: 14px; }
    .modal-bg.open { display: flex; }
    .modal { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; width: 100%; max-width: 720px; max-height: 90vh; overflow-y: auto; box-shadow: 0 24px 60px rgba(0,0,0,0.35); }
    .modal-hd { padding: 13px 16px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
    .modal-bd { padding: 16px; }
    .modal-ft { padding: 11px 16px; border-top: 1px solid var(--border); display: flex; justify-content: flex-end; gap: 8px; }

    .toasts { position: fixed; bottom: 18px; right: 18px; z-index: 200; display: flex; flex-direction: column; gap: 7px; }
    .toast { background: var(--navy); color: #fff; padding: 10px 14px; border-radius: 9px; font-size: 12px; border-left: 4px solid var(--blue); box-shadow: 0 8px 24px rgba(0,0,0,0.28); }

    @media (max-width: 1150px) { .kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 920px) {
      .sidebar { transform: translateX(-100%); }
      .sidebar.open { transform: translateX(0); }
      .backdrop.open { display: block; }
      .main { margin-left: 0; }
      .menu-toggle { display: inline-flex; align-items: center; justify-content: center; }
      .grid-2, .grid-3 { grid-template-columns: 1fr; }
    }
    @media (max-width: 580px) { .kpi-grid, .form-grid, .form-grid-2, .form-grid-3 { grid-template-columns: 1fr; } }
    @media print {
      .sidebar, .topbar, .btn, .toolbar, .tabs { display: none !important; }
      .main { margin-left: 0 !important; }
      .card { box-shadow: none !important; border: 1px solid #bbb; }
    }
  </style>
</head>
<body>
<div class="app">
  <div class="backdrop" id="backdrop" onclick="toggleDrawer(false)"></div>

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="brand-mark">NW</div>
      <div>
        <h1>NEXTWAVE TECH-CONN CORPORATION</h1>
        <p>FMS v2.0 · Caloocan City, PH</p>
      </div>
    </div>
    <div class="sidebar-search">
      <input type="text" id="quickJump" placeholder="Quick Jump (31 modules)..." oninput="filterNav()" />
    </div>
    <nav class="nav" id="navList"></nav>
    <div class="sidebar-foot">
      <span>nextwavetechconn.com</span>
      <span style="color:#60a5fa;font-weight:700;">PHP (₱)</span>
    </div>
  </aside>

  <!-- Main -->
  <div class="main">
    <header class="topbar">
      <div class="topbar-left">
        <button class="menu-toggle" onclick="toggleDrawer()" aria-label="Menu">☰</button>
        <div class="title-wrap">
          <h2 id="pageTitle">Executive Dashboard</h2>
          <div class="crumb" id="pageCrumb">NEXTWAVE TECH-CONN CORPORATION / Executive Dashboard</div>
        </div>
      </div>
      <div class="topbar-right">
        <span class="pill" id="periodPill">FY 2026-Q4 (Dec 2026)</span>
        <button class="btn btn-sm" onclick="exportAllJSON()">Export JSON</button>
        <button class="btn btn-sm" onclick="document.getElementById('importJsonInput').click()">Import JSON</button>
        <input type="file" id="importJsonInput" accept="application/json" style="display:none" onchange="importAllJSON(event)" />
        <button class="btn btn-sm" onclick="resetDemoData()">Reset Demo</button>
        <button class="btn btn-sm" onclick="printCurrentView()">Print View</button>
        <button class="btn btn-sm" id="themeBtn" onclick="toggleTheme()">🌙</button>
        <div class="role-chip">
          <div class="avatar">FA</div>
          <span style="font-size:11px;font-weight:700;">Finance Admin</span>
        </div>
      </div>
    </header>

    <main class="content">
      <!-- 1. DASHBOARD -->
      <section id="dashboard" class="page active">
        <div class="kpi-grid">
          <div class="kpi ok"><div class="kpi-lbl">Total Revenue (YTD)</div><div class="kpi-val" id="dRev">₱0.00</div><div class="kpi-sub">FTTH, Solar & E-Commerce</div></div>
          <div class="kpi warn"><div class="kpi-lbl">Total Expenses (YTD)</div><div class="kpi-val" id="dExp">₱0.00</div><div class="kpi-sub">COGS + OPEX + Payroll</div></div>
          <div class="kpi"><div class="kpi-lbl">Cash & Bank Balance</div><div class="kpi-val" id="dCash">₱0.00</div><div class="kpi-sub">BDO, BPI, GCash, Petty Cash</div></div>
          <div class="kpi bad"><div class="kpi-lbl">Net AR / AP Position</div><div class="kpi-val" id="dArAp">₱0.00</div><div class="kpi-sub" id="dArApSub">Receivables vs Payables</div></div>
        </div>
        <div class="grid-2">
          <div class="card">
            <div class="card-hd"><div><div class="card-title">Revenue vs Expenses (₱)</div><div class="card-sub">Scroll/pinch to zoom, drag to pan</div></div><button class="btn btn-sm" onclick="resetZoom('chRevExp')">Reset Zoom</button></div>
            <div class="card-bd"><div class="chart-box"><canvas id="chRevExp"></canvas></div></div>
          </div>
          <div class="card">
            <div class="card-hd"><div><div class="card-title">Monthly Cashflow Trend (₱)</div><div class="card-sub">Operating inflows vs outflows</div></div><button class="btn btn-sm" onclick="resetZoom('chCash')">Reset Zoom</button></div>
            <div class="card-bd"><div class="chart-box"><canvas id="chCash"></canvas></div></div>
          </div>
        </div>
        <div class="grid-2">
          <div class="card">
            <div class="card-hd"><div class="card-title">AR / AP Aging Summary</div><button class="btn btn-sm" onclick="go('ar-aging')">Open AR Aging</button></div>
            <div class="card-bd table-wrap"><table><thead><tr><th>Bucket</th><th class="num">AR (₱)</th><th class="num">AP (₱)</th></tr></thead><tbody id="dAgingBody"></tbody></table></div>
          </div>
          <div class="card">
            <div class="card-hd"><div class="card-title">Recent Journal Activity</div><button class="btn btn-sm btn-primary" onclick="go('journals')">New Entry</button></div>
            <div class="card-bd table-wrap"><table><thead><tr><th>JE No</th><th>Date</th><th>Memo</th><th>Status</th></tr></thead><tbody id="dJeBody"></tbody></table></div>
          </div>
        </div>
        <div class="card">
          <div class="card-hd"><div class="card-title">Quick Module Links</div></div>
          <div class="card-bd btn-row">
            <button class="btn btn-sm btn-primary" onclick="go('invoices')">+ Create Invoice</button>
            <button class="btn btn-sm" onclick="go('bills')">Record Bill</button>
            <button class="btn btn-sm" onclick="go('payroll')">Run Payroll</button>
            <button class="btn btn-sm" onclick="go('tax')">BIR Tax Center</button>
            <button class="btn btn-sm" onclick="go('trial-balance')">Trial Balance</button>
            <button class="btn btn-sm" onclick="go('banking')">Bank Recon</button>
          </div>
        </div>
      </section>

      <!-- 2. COA -->
      <section id="coa" class="page">
        <div class="card">
          <div class="card-hd"><div><div class="card-title">Chart of Accounts (COA)</div><div class="card-sub">Philippine PFRS / FTTH & Solar account structure</div></div>
            <div class="btn-row"><button class="btn btn-sm btn-primary" onclick="openCoaModal()">+ Add Account</button><button class="btn btn-sm" onclick="exportTableCSV('coa')">CSV</button></div>
          </div>
          <div class="card-bd">
            <div class="toolbar">
              <input id="coaSearch" placeholder="Search code or name..." oninput="renderCOA()" />
              <select id="coaTypeFilter" onchange="renderCOA()"><option value="">All Types</option><option>Asset</option><option>Liability</option><option>Equity</option><option>Revenue</option><option>COGS</option><option>Expense</option></select>
            </div>
            <div class="table-wrap"><table><thead><tr><th>Code</th><th>Account Name</th><th>Type</th><th>Normal</th><th class="num">Balance (₱)</th><th>Status</th><th>Actions</th></tr></thead><tbody id="coaBody"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- 3. JOURNALS -->
      <section id="journals" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Double-Entry Journal Voucher Creator</div><span class="pill" id="jeBalancePill">DR = CR Required</span></div>
          <div class="card-bd">
            <form onsubmit="createJournalEntry(event)" class="form-grid" style="margin-bottom:10px;">
              <div class="field"><label>Date</label><input type="date" id="jeDate" required /></div>
              <div class="field"><label>Reference</label><input id="jeRef" placeholder="JV-2026-1209" required /></div>
              <div class="field" style="grid-column:span 2"><label>Memo / Particulars</label><input id="jeMemo" placeholder="FTTH fiber collection / solar hardware settlement" required /></div>
            </form>
            <div class="table-wrap" style="margin-bottom:10px;">
              <table><thead><tr><th>Account</th><th>Line Memo</th><th class="num">Debit (₱)</th><th class="num">Credit (₱)</th><th>Remove</th></tr></thead><tbody id="jeDraftLines"></tbody></table>
            </div>
            <div class="btn-row">
              <button class="btn btn-sm" onclick="addJeDraftLine()">+ Add Line</button>
              <button class="btn btn-sm btn-primary" onclick="saveJournalDraft(false)">Save Draft</button>
              <button class="btn btn-sm btn-ok" onclick="saveJournalDraft(true)">Save & Post</button>
            </div>
          </div>
        </div>
        <div class="card">
          <div class="card-hd"><div class="card-title">Journal Register</div><button class="btn btn-sm" onclick="exportTableCSV('journals')">CSV</button></div>
          <div class="card-bd">
            <div class="toolbar"><input id="jeSearch" placeholder="Search JE no, ref, memo..." oninput="renderJournals()" /><select id="jeStatusFilter" onchange="renderJournals()"><option value="">All</option><option>Draft</option><option>Posted</option><option>Reversed</option></select></div>
            <div class="table-wrap"><table><thead><tr><th>JE No</th><th>Date</th><th>Ref</th><th>Memo</th><th class="num">Debit</th><th class="num">Credit</th><th>Status</th><th>Actions</th></tr></thead><tbody id="jeBody"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- 4. LEDGER -->
      <section id="ledger" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">General Ledger</div><button class="btn btn-sm" onclick="exportLedgerCSV()">Export CSV</button></div>
          <div class="card-bd">
            <div class="toolbar"><select id="ledgerAcct" onchange="renderLedger()"></select></div>
            <div class="table-wrap"><table><thead><tr><th>Date</th><th>JE No</th><th>Memo</th><th class="num">Debit</th><th class="num">Credit</th><th class="num">Running Balance</th></tr></thead><tbody id="ledgerBody"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- 5. TRIAL BALANCE -->
      <section id="trial-balance" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Trial Balance</div><div class="btn-row"><button class="btn btn-sm" onclick="exportTBCSV()">CSV</button><button class="btn btn-sm" onclick="window.print()">Print</button></div></div>
          <div class="card-bd">
            <div id="tbNotice" class="notice ok">Checking accounting balance...</div>
            <div class="table-wrap"><table><thead><tr><th>Code</th><th>Account</th><th class="num">Debit (₱)</th><th class="num">Credit (₱)</th></tr></thead><tbody id="tbBody"></tbody><tfoot><tr><td colspan="2">TOTAL</td><td class="num" id="tbDr">₱0.00</td><td class="num" id="tbCr">₱0.00</td></tr></tfoot></table></div>
          </div>
        </div>
      </section>

      <!-- 6. INCOME STATEMENT -->
      <section id="income-statement" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Statement of Comprehensive Income (P&L)</div><div class="btn-row"><select id="pnlPeriod" onchange="renderPnL()"><option value="1">YTD (All Posted)</option><option value="0.85">Prior Period Comparison</option></select><button class="btn btn-sm" onclick="window.print()">Print</button></div></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Line Item</th><th class="num">Current (₱)</th><th class="num">Comparative (₱)</th><th class="num">Variance %</th></tr></thead><tbody id="pnlBody"></tbody></table></div>
        </div>
      </section>

      <!-- 7. BALANCE SHEET -->
      <section id="balance-sheet" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Statement of Financial Position (Balance Sheet)</div><button class="btn btn-sm" onclick="window.print()">Print</button></div>
          <div class="card-bd">
            <div id="bsEqNotice" class="notice ok">Accounting equation check</div>
            <div class="table-wrap"><table><thead><tr><th>Account</th><th class="num">Amount (₱)</th></tr></thead><tbody id="bsBody"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- 8. CASH FLOW -->
      <section id="cash-flow" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Statement of Cash Flows</div><button class="btn btn-sm" onclick="window.print()">Print</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Activity</th><th class="num">Amount (₱)</th></tr></thead><tbody id="cfBody"></tbody></table></div>
        </div>
      </section>

      <!-- 9. RATIOS -->
      <section id="ratios" class="page">
        <div class="kpi-grid" id="ratioCards"></div>
        <div class="card"><div class="card-hd"><div class="card-title">Financial Ratios Benchmark</div><button class="btn btn-sm" onclick="resetZoom('chRatios')">Reset Zoom</button></div><div class="card-bd"><div class="chart-box"><canvas id="chRatios"></canvas></div></div></div>
      </section>

      <!-- 10. REPORT CARDS -->
      <section id="report-cards" class="page">
        <div class="card"><div class="card-hd"><div class="card-title">Department & KPI Management Report Cards</div></div><div class="card-bd table-wrap"><table><thead><tr><th>Department / KPI</th><th class="num">Target</th><th class="num">Actual</th><th>Attainment</th><th>Rating</th></tr></thead><tbody id="rcBody"></tbody></table></div></div>
      </section>

      <!-- 11. AR AGING -->
      <section id="ar-aging" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Accounts Receivable Aging</div><button class="btn btn-sm" onclick="exportTableCSV('invoices')">CSV</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Invoice</th><th>Customer</th><th>Due Date</th><th>Bucket</th><th class="num">Balance (₱)</th><th>Action</th></tr></thead><tbody id="arBody"></tbody></table></div>
        </div>
      </section>

      <!-- 12. AP AGING -->
      <section id="ap-aging" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Accounts Payable Aging</div><button class="btn btn-sm" onclick="exportTableCSV('bills')">CSV</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Bill</th><th>Vendor</th><th>Due Date</th><th>Bucket</th><th class="num">Balance (₱)</th><th>Action</th></tr></thead><tbody id="apBody"></tbody></table></div>
        </div>
      </section>

      <!-- 13. CUSTOMERS -->
      <section id="customers" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Customers & FTTH Subscribers</div><div class="btn-row"><button class="btn btn-sm btn-primary" onclick="openCustomerModal()">+ Add Customer</button><button class="btn btn-sm" onclick="exportTableCSV('customers')">CSV</button></div></div>
          <div class="card-bd">
            <div class="toolbar"><input id="custSearch" placeholder="Search name, plan, barangay..." oninput="renderCustomers()" /></div>
            <div class="table-wrap"><table><thead><tr><th>Code</th><th>Name</th><th>Segment / Plan</th><th>Location</th><th class="num">Balance (₱)</th><th>Status</th><th>Action</th></tr></thead><tbody id="custBody"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- 14. VENDORS -->
      <section id="vendors" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Vendors & Suppliers</div><div class="btn-row"><button class="btn btn-sm btn-primary" onclick="openVendorModal()">+ Add Vendor</button><button class="btn btn-sm" onclick="exportTableCSV('vendors')">CSV</button></div></div>
          <div class="card-bd">
            <div class="toolbar"><input id="vendSearch" placeholder="Search vendor, category, TIN..." oninput="renderVendors()" /></div>
            <div class="table-wrap"><table><thead><tr><th>Code</th><th>Vendor Name</th><th>Category</th><th>TIN</th><th>Terms</th><th>Action</th></tr></thead><tbody id="vendBody"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- 15. INVOICES -->
      <section id="invoices" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Create Subscriber / Corporate Invoice</div></div>
          <div class="card-bd">
            <form onsubmit="addInvoice(event)" class="form-grid">
              <div class="field"><label>Customer</label><select id="invCust"></select></div>
              <div class="field"><label>Description</label><input id="invDesc" placeholder="Fiber 200Mbps Plan - Dec 2026" required /></div>
              <div class="field"><label>Amount (VAT-Excl ₱)</label><input type="number" step="0.01" id="invAmt" required /></div>
              <div class="field"><label>Due Date</label><input type="date" id="invDue" required /></div>
              <div class="field" style="grid-column:1/-1;align-items:flex-end;"><button class="btn btn-sm btn-primary" type="submit">Issue Invoice (+12% VAT)</button></div>
            </form>
          </div>
        </div>
        <div class="card">
          <div class="card-hd"><div class="card-title">Invoices Register</div><button class="btn btn-sm" onclick="exportTableCSV('invoices')">CSV</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Inv No</th><th>Customer</th><th>Description</th><th>Due</th><th class="num">Total (₱)</th><th>Status</th><th>Actions</th></tr></thead><tbody id="invBody"></tbody></table></div>
        </div>
      </section>

      <!-- 16. BILLS -->
      <section id="bills" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Record Vendor Bill</div></div>
          <div class="card-bd">
            <form onsubmit="addBill(event)" class="form-grid">
              <div class="field"><label>Vendor</label><select id="billVend"></select></div>
              <div class="field"><label>Category</label><select id="billCat"><option>Bandwidth / Fiber</option><option>Solar Hardware</option><option>Courier / Logistics</option><option>Utilities</option></select></div>
              <div class="field"><label>Amount (₱)</label><input type="number" step="0.01" id="billAmt" required /></div>
              <div class="field"><label>Due Date</label><input type="date" id="billDue" required /></div>
              <div class="field" style="grid-column:1/-1;align-items:flex-end;"><button class="btn btn-sm btn-primary" type="submit">Record Bill</button></div>
            </form>
          </div>
        </div>
        <div class="card">
          <div class="card-hd"><div class="card-title">Bills & Expenses</div><button class="btn btn-sm" onclick="exportTableCSV('bills')">CSV</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Bill No</th><th>Vendor</th><th>Category</th><th>Due</th><th class="num">Amount (₱)</th><th>Status</th><th>Action</th></tr></thead><tbody id="billBody"></tbody></table></div>
        </div>
      </section>

      <!-- 17. PAYMENTS -->
      <section id="payments" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Log Receipt / Disbursement</div></div>
          <div class="card-bd">
            <form onsubmit="addPayment(event)" class="form-grid">
              <div class="field"><label>Type</label><select id="payType"><option>Receipt</option><option>Disbursement</option></select></div>
              <div class="field"><label>Channel</label><select id="payChan"><option>GCash</option><option>BPI InstaPay</option><option>BDO Check</option><option>Cash</option></select></div>
              <div class="field"><label>Party / Ref</label><input id="payParty" placeholder="Brgy 176 AO / OR-7712" required /></div>
              <div class="field"><label>Amount (₱)</label><input type="number" step="0.01" id="payAmt" required /></div>
              <div class="field" style="grid-column:1/-1;align-items:flex-end;"><button class="btn btn-sm btn-primary" type="submit">Save Transaction</button></div>
            </form>
          </div>
        </div>
        <div class="card"><div class="card-hd"><div class="card-title">Receipts & Disbursements Log</div></div><div class="card-bd table-wrap"><table><thead><tr><th>Ref</th><th>Date</th><th>Type</th><th>Channel</th><th>Party</th><th class="num">Amount (₱)</th></tr></thead><tbody id="payBody"></tbody></table></div></div>
      </section>

      <!-- 18. BANKING -->
      <section id="banking" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Bank & Cash Reconciliation</div><button class="btn btn-sm btn-ok" onclick="reconcileBank()">Mark Reconciled</button></div>
          <div class="card-bd">
            <div class="form-grid-3" style="margin-bottom:12px;">
              <div class="field"><label>Account</label><select id="bankSel" onchange="renderBanking()"><option value="BDO">BDO Corporate Checking</option><option value="BPI">BPI InstaPay / Operating</option><option value="GCASH">GCash Merchant Settlement</option></select></div>
              <div class="field"><label>Bank Statement Balance (₱)</label><input type="number" id="bankStmtAmt" value="1840000" oninput="renderBanking()" /></div>
              <div class="field"><label>Variance</label><input id="bankVar" readonly /></div>
            </div>
            <div class="table-wrap"><table><thead><tr><th>Ref</th><th>Date</th><th>Description</th><th class="num">Amount (₱)</th><th>Cleared</th></tr></thead><tbody id="bankBody"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- 19. BUDGETS -->
      <section id="budgets" class="page">
        <div class="card"><div class="card-hd"><div class="card-title">Department Budgets vs Actuals</div><button class="btn btn-sm" onclick="resetZoom('chBud')">Reset Zoom</button></div><div class="card-bd"><div class="chart-box"><canvas id="chBud"></canvas></div></div></div>
        <div class="card"><div class="card-bd table-wrap"><table><thead><tr><th>Department</th><th class="num">Budget (₱)</th><th class="num">Actual (₱)</th><th>Variance %</th></tr></thead><tbody id="budBody"></tbody></table></div></div>
      </section>

      <!-- 20. FIXED ASSETS -->
      <section id="fixed-assets" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Fixed Assets & Straight-Line Depreciation</div><button class="btn btn-sm btn-primary" onclick="openAssetModal()">+ Add Asset</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Tag</th><th>Asset</th><th>Category</th><th class="num">Cost (₱)</th><th>Life (Yrs)</th><th class="num">Accum. Dep.</th><th class="num">NBV (₱)</th></tr></thead><tbody id="faBody"></tbody></table></div>
        </div>
      </section>

      <!-- 21. INVENTORY -->
      <section id="inventory" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Inventory & Stock Adjustment</div><div class="btn-row"><button class="btn btn-sm btn-primary" onclick="openStockModal()">Adjust Stock</button><button class="btn btn-sm" onclick="exportTableCSV('inventory')">CSV</button></div></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>SKU</th><th>Item</th><th>Warehouse</th><th class="num">Qty</th><th>Reorder</th><th class="num">Unit Cost</th><th>Alert</th></tr></thead><tbody id="invBody"></tbody></table></div>
        </div>
      </section>

      <!-- 22. WAREHOUSES -->
      <section id="warehouses" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Warehouses & Field Locations</div><button class="btn btn-sm btn-primary" onclick="openTransferModal()">Transfer Stock</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Code</th><th>Location</th><th>Address</th><th>Custodian</th></tr></thead><tbody id="whBody"></tbody></table></div>
        </div>
      </section>

      <!-- 23. PROCUREMENT -->
      <section id="procurement" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Create Purchase Order (PO)</div></div>
          <div class="card-bd">
            <form onsubmit="addPO(event)" class="form-grid">
              <div class="field"><label>Vendor</label><select id="poVend"></select></div>
              <div class="field"><label>SKU</label><select id="poSku"></select></div>
              <div class="field"><label>Qty</label><input type="number" id="poQty" min="1" value="10" required /></div>
              <div class="field" style="justify-content:flex-end;"><button class="btn btn-sm btn-primary" type="submit">Issue PO</button></div>
            </form>
          </div>
        </div>
        <div class="card"><div class="card-hd"><div class="card-title">Purchase Orders</div></div><div class="card-bd table-wrap"><table><thead><tr><th>PO No</th><th>Vendor</th><th>SKU</th><th class="num">Qty</th><th class="num">Total (₱)</th><th>Status</th><th>Action</th></tr></thead><tbody id="poBody"></tbody></table></div></div>
      </section>

      <!-- 24. HR -->
      <section id="hr" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">HR & Employee Directory</div><div class="btn-row"><button class="btn btn-sm btn-primary" onclick="openEmpModal()">+ Add Employee</button><button class="btn btn-sm" onclick="exportTableCSV('employees')">CSV</button></div></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>ID</th><th>Name</th><th>Role</th><th>Department</th><th class="num">Basic (₱)</th><th>Status</th></tr></thead><tbody id="hrBody"></tbody></table></div>
        </div>
      </section>

      <!-- 25. PAYROLL -->
      <section id="payroll" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Payroll Runs (PH SSS, PhilHealth, Pag-IBIG, TRAIN WTax)</div><div class="btn-row"><button class="btn btn-sm btn-ok" onclick="postPayrollRun()">Post Payroll to JE</button><button class="btn btn-sm" onclick="exportPayrollCSV()">CSV</button></div></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Employee</th><th class="num">Basic</th><th class="num">SSS</th><th class="num">PhilHealth</th><th class="num">Pag-IBIG</th><th class="num">WTax</th><th class="num">Net Pay</th><th>Payslip</th></tr></thead><tbody id="payRunBody"></tbody></table></div>
        </div>
      </section>

      <!-- 26. TAX -->
      <section id="tax" class="page">
        <div class="notice warn">BIR prototype reporting module — verify figures against official eBIRForms / eFPS before filing.</div>
        <div class="tabs" id="taxTabs">
          <button class="tab active" onclick="renderTaxTab('2550Q',this)">VAT Summary / 2550Q</button>
          <button class="tab" onclick="renderTaxTab('EWT',this)">EWT / 0619-E / 1601-EQ</button>
          <button class="tab" onclick="renderTaxTab('1601C',this)">Compensation / 1601-C</button>
          <button class="tab" onclick="renderTaxTab('ANNUAL',this)">Annual 1604-E/C/F</button>
          <button class="tab" onclick="renderTaxTab('CERTS',this)">Certs 2307 / 2316</button>
          <button class="tab" onclick="renderTaxTab('RECON',this)">Tax Reconciliation</button>
        </div>
        <div class="card">
          <div class="card-hd"><div class="card-title" id="taxTitle">VAT Summary / BIR Form 2550Q</div><div class="btn-row"><button class="btn btn-sm" onclick="exportTaxCSV()">CSV</button><button class="btn btn-sm" onclick="window.print()">Print</button></div></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Schedule / Form</th><th>Description</th><th class="num">Base (₱)</th><th class="num">Tax Due (₱)</th></tr></thead><tbody id="taxBody"></tbody></table></div>
        </div>
      </section>

      <!-- 27. COMPLIANCE -->
      <section id="compliance" class="page">
        <div class="grid-2">
          <div class="card"><div class="card-hd"><div class="card-title">SEC eFAST / AFS, BMBE, DTI & DOLE Checklist</div></div><div class="card-bd" id="compChecklist"></div></div>
          <div class="card"><div class="card-hd"><div class="card-title">Audit Log Trail</div><button class="btn btn-sm" onclick="exportTableCSV('audit')">CSV</button></div><div class="card-bd table-wrap"><table><thead><tr><th>Time</th><th>Module</th><th>Action</th></tr></thead><tbody id="auditBody"></tbody></table></div></div>
        </div>
      </section>

      <!-- 28. WORKFLOWS -->
      <section id="workflows" class="page">
        <div class="card"><div class="card-hd"><div class="card-title">Financial Process Workflows, RACI & Approval Thresholds</div></div><div class="card-bd table-wrap"><table><thead><tr><th>Process</th><th>Responsible</th><th>Accountable</th><th>Consulted</th><th>Informed</th><th>Threshold</th></tr></thead><tbody id="wfBody"></tbody></table></div></div>
      </section>

      <!-- 29. PROJECTS -->
      <section id="projects" class="page">
        <div class="card"><div class="card-hd"><div class="card-title">FTTH & Solar Deployment Projects</div><button class="btn btn-sm btn-primary" onclick="openProjModal()">+ Add Project</button></div><div class="card-bd table-wrap"><table><thead><tr><th>Code</th><th>Project</th><th>Milestone</th><th class="num">Budget (₱)</th><th class="num">Actual (₱)</th><th>Status</th></tr></thead><tbody id="projBody"></tbody></table></div></div>
      </section>

      <!-- 30. DOCUMENTS -->
      <section id="documents" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">Document Vault</div><button class="btn btn-sm btn-primary" onclick="openDocModal()">+ Add Document</button></div>
          <div class="card-bd table-wrap"><table><thead><tr><th>Ref</th><th>Title</th><th>Category</th><th>Date</th><th>Actions</th></tr></thead><tbody id="docBody"></tbody></table></div>
        </div>
      </section>

      <!-- 31. SETTINGS -->
      <section id="settings" class="page">
        <div class="card">
          <div class="card-hd"><div class="card-title">System Settings & Backup</div></div>
          <div class="card-bd">
            <form onsubmit="saveSettingsForm(event)" class="form-grid-2">
              <div class="field"><label>Company Name</label><input id="cfgName" /></div>
              <div class="field"><label>Address</label><input id="cfgAddr" /></div>
              <div class="field"><label>Website</label><input id="cfgWeb" /></div>
              <div class="field"><label>Active Period</label><input id="cfgPeriod" /></div>
              <div class="field"><label>VAT Rate (%)</label><input type="number" step="0.1" id="cfgVat" /></div>
              <div class="field"><label>Currency</label><input value="PHP (₱)" readonly /></div>
              <div class="field" style="grid-column:1/-1;flex-direction:row;gap:8px;justify-content:flex-end;">
                <button class="btn btn-sm btn-primary" type="submit">Save Settings</button>
                <button class="btn btn-sm btn-bad" type="button" onclick="resetDemoData()">Reset Demo Data</button>
              </div>
            </form>
          </div>
        </div>
      </section>
    </main>
  </div>
</div>

<!-- Universal Modal -->
<div class="modal-bg" id="modalBg">
  <div class="modal">
    <div class="modal-hd"><h3 id="modalTitle" style="font-size:14.5px;font-weight:800;">Modal</h3><button class="btn btn-sm" onclick="closeModal()">✕</button></div>
    <div class="modal-bd" id="modalBody"></div>
    <div class="modal-ft" id="modalFoot"></div>
  </div>
</div>

<div class="toasts" id="toasts"></div>

<script>
const DB_KEY = 'nextwave_techconn_fms_v2_db';

const MODULES = [
  ['Executive', [['dashboard','Executive Dashboard'],['workflows','Financial Process Workflows']]],
  ['Accounting', [['coa','Chart of Accounts'],['journals','General Journal'],['ledger','General Ledger'],['trial-balance','Trial Balance'],['income-statement','Income Statement / P&L'],['balance-sheet','Balance Sheet'],['cash-flow','Cash Flow Statement'],['ratios','Financial Ratios'],['report-cards','Management Report Cards']]],
  ['Receivables & Payables', [['ar-aging','AR Aging'],['ap-aging','AP Aging'],['customers','Customers / Subscribers'],['vendors','Vendors / Suppliers'],['invoices','Invoices & Billing'],['bills','Bills & Expenses'],['payments','Receipts & Disbursements'],['banking','Bank & Cash Recon']]],
  ['Operations & Assets', [['budgets','Budgets & Variance'],['fixed-assets','Fixed Assets & Dep.'],['inventory','Inventory & Stock'],['warehouses','Warehouses & Locations'],['procurement','Procurement & POs'],['projects','FTTH & Solar Projects']]],
  ['HR, Tax & Governance', [['hr','HR & Directory'],['payroll','Payroll Runs'],['tax','Tax Reports & Returns'],['compliance','Compliance & Audit'],['documents','Document Vault'],['settings','System Settings']]]
];

function seedDB() {
  return {
    theme: 'light',
    settings: {
      name: 'NEXTWAVE TECH-CONN CORPORATION',
      address: 'Phase 8B Package 4 Block 9 Lot 9, Barangay 176, Caloocan City, Metro Manila, Philippines',
      website: 'nextwavetechconn.com',
      period: 'FY 2026-Q4 (Dec 2026)',
      vatRate: 12
    },
    coa: [
      { code:'1010', name:'Cash on Hand & Petty Cash', type:'Asset', normal:'Debit', balance:85000, active:true },
      { code:'1020', name:'Cash in Bank - BDO Corporate', type:'Asset', normal:'Debit', balance:1840000, active:true },
      { code:'1030', name:'Cash in Bank - BPI / GCash', type:'Asset', normal:'Debit', balance:620000, active:true },
      { code:'1100', name:'Accounts Receivable - FTTH & Solar', type:'Asset', normal:'Debit', balance:495000, active:true },
      { code:'1200', name:'Inventory - ONU, CPE, Fiber & Solar', type:'Asset', normal:'Debit', balance:780000, active:true },
      { code:'1500', name:'Fixed Assets - Servers, Fiber & Solar', type:'Asset', normal:'Debit', balance:3450000, active:true },
      { code:'2000', name:'Accounts Payable - Vendors', type:'Liability', normal:'Credit', balance:310000, active:true },
      { code:'2100', name:'Output VAT Payable', type:'Liability', normal:'Credit', balance:198000, active:true },
      { code:'2200', name:'SSS / PhilHealth / Pag-IBIG / WTax Payable', type:'Liability', normal:'Credit', balance:112000, active:true },
      { code:'3000', name:'Paid-In Capital & Retained Earnings', type:'Equity', normal:'Credit', balance:4200000, active:true },
      { code:'4000', name:'FTTH Subscription & Solar Revenue', type:'Revenue', normal:'Credit', balance:3680000, active:true },
      { code:'5000', name:'COGS - Bandwidth, CPE & Solar Panels', type:'COGS', normal:'Debit', balance:1140000, active:true },
      { code:'6000', name:'Salaries, Wages & Benefits', type:'Expense', normal:'Debit', balance:640000, active:true },
      { code:'6100', name:'Operations, Utilities & Logistics', type:'Expense', normal:'Debit', balance:320000, active:true }
    ],
    journals: [
      { id:'JE-2601', date:'2026-12-05', ref:'INV-2026-101', memo:'FTTH & commercial solar billing', status:'Posted', lines:[{code:'1100',memo:'AR',dr:280000,cr:0},{code:'4000',memo:'Rev',dr:0,cr:250000},{code:'2100',memo:'12% VAT',dr:0,cr:30000}]},
      { id:'JE-2602', date:'2026-12-12', ref:'BILL-2026-204', memo:'Upstream fiber & solar inverter PO', status:'Posted', lines:[{code:'5000',memo:'COGS',dr:190000,cr:0},{code:'2000',memo:'AP',dr:0,cr:190000}]},
      { id:'JE-2603', date:'2026-12-18', ref:'PAY-2026-12A', memo:'Mid-month payroll accrual', status:'Draft', lines:[{code:'6000',memo:'Payroll',dr:165000,cr:0},{code:'2200',memo:'Statutory',dr:0,cr:165000}]}
    ],
    customers: [
      { code:'CUS-001', name:'Barangay 176 Community Hub', plan:'FTTH Enterprise 500Mbps', loc:'Brgy 176, Caloocan', balance:84000, status:'Active' },
      { code:'CUS-002', name:'NorthGate Solar Mini-Mart', plan:'Solar + Fiber Bundle', loc:'Phase 8B, Caloocan', balance:112000, status:'Active' },
      { code:'CUS-003', name:'Elena Mendoza (Res.)', plan:'FTTH 200Mbps', loc:'Package 4, Caloocan', balance:1900, status:'Active' }
    ],
    vendors: [
      { code:'VND-001', name:'Luzon Fiber Backbone Corp.', category:'Fiber & Bandwidth', tin:'214-558-901-000', terms:'Net 30' },
      { code:'VND-002', name:'SunGrid Philippines Trading', category:'Solar Inverters & Panels', tin:'309-441-220-000', terms:'Net 15' },
      { code:'VND-003', name:'J&T / LBC Commercial Logistics', category:'Courier & Hardware', tin:'118-902-331-000', terms:'COD / Net 7' }
    ],
    invoices: [
      { no:'INV-2026-101', customer:'NorthGate Solar Mini-Mart', desc:'Hybrid Solar + FTTH Setup', due:'2026-11-10', total:112000, status:'Overdue' },
      { no:'INV-2026-102', customer:'Barangay 176 Community Hub', desc:'Dec 2026 Enterprise Fiber', due:'2026-12-28', total:84000, status:'Open' },
      { no:'INV-2026-103', customer:'Elena Mendoza (Res.)', desc:'Dec 2026 FTTH 200Mbps', due:'2026-12-15', total:1900, status:'Paid' }
    ],
    bills: [
      { no:'BILL-2026-204', vendor:'Luzon Fiber Backbone Corp.', cat:'Bandwidth / Fiber', due:'2026-11-18', amount:145000, status:'Overdue' },
      { no:'BILL-2026-205', vendor:'SunGrid Philippines Trading', cat:'Solar Hardware', due:'2027-01-05', amount:165000, status:'Open' }
    ],
    payments: [
      { ref:'RCP-901', date:'2026-12-20', type:'Receipt', chan:'GCash', party:'Elena Mendoza (Res.)', amount:1900 },
      { ref:'DSB-402', date:'2026-12-21', type:'Disbursement', chan:'BPI InstaPay', party:'LBC Commercial', amount:14500 }
    ],
    budgets: [
      { dept:'FTTH & Network Ops', budget:1200000, actual:1140000 },
      { dept:'Solar Deployment', budget:850000, actual:790000 },
      { dept:'HR & Payroll', budget:700000, actual:640000 },
      { dept:'Admin & Logistics', budget:360000, actual:320000 }
    ],
    assets: [
      { tag:'FA-001', name:'Core Edge Router & OLT Rack', cat:'Servers & Fiber', cost:1450000, life:5, accum:435000 },
      { tag:'FA-002', name:'HQ Demo Solar Array (10kW)', cat:'Solar Arrays', cost:920000, life:10, accum:184000 },
      { tag:'FA-003', name:'Field Service Pickup Truck', cat:'Vehicles', cost:1080000, life:7, accum:308571 }
    ],
    warehouses: [
      { code:'WH-HQ', name:'Caloocan HQ & Data Center', addr:'Phase 8B Pkg 4 Blk 9 Lot 9, Brgy 176, Caloocan', custodian:'R. Villanueva' },
      { code:'WH-FLD', name:'North Caloocan Field Depot', addr:'Deparo / Camarin Staging Hub', custodian:'M. Cruz' }
    ],
    inventory: [
      { sku:'ONU-X6', name:'XPON Dual-Band ONU Modem', wh:'WH-HQ', qty:140, reorder:40, cost:1450 },
      { sku:'SOL-550', name:'550W Mono Solar Panel', wh:'WH-HQ', qty:22, reorder:30, cost:9800 },
      { sku:'FBR-1C', name:'Drop Fiber Cable (1km drum)', wh:'WH-FLD', qty:18, reorder:10, cost:6200 }
    ],
    pos: [
      { no:'PO-2026-051', vendor:'SunGrid Philippines Trading', sku:'SOL-550', qty:20, total:196000, status:'Approved' }
    ],
    employees: [
      { id:'EMP-01', name:'Carlo Bautista', role:'FTTH Network Lead', dept:'Operations', basic:38000, status:'Active' },
      { id:'EMP-02', name:'Jessa Ramos', role:'Senior Accountant', dept:'Finance', basic:42000, status:'Active' },
      { id:'EMP-03', name:'Paolo Gonzales', role:'Solar Installer', dept:'Solar Ops', basic:24000, status:'Active' }
    ],
    compliance: [
      { item:'SEC eFAST / AFS Annual Filing', owner:'Finance', status:'Verified' },
      { item:'BMBE Certificate of Authority Check', owner:'Legal', status:'In Review' },
      { item:'DTI / Mayor Business Permit Renewal', owner:'Admin', status:'Verified' },
      { item:'DOLE Rule 1020 & Wage Compliance', owner:'HR', status:'Verified' }
    ],
    projects: [
      { code:'PRJ-FTTH-08', name:'Brgy 176 Phase 8B Expansion', milestone:'NAP Splicing 85%', budget:950000, actual:810000, status:'On Track' },
      { code:'PRJ-SOL-03', name:'Commercial Rooftop Solar Rollout', milestone:'Inverter Commissioning', budget:640000, actual:665000, status:'Watch' }
    ],
    documents: [
      { ref:'DOC-01', title:'SEC Certificate & Articles', cat:'Legal', date:'2026-01-15', body:'NEXTWAVE TECH-CONN CORPORATION — SEC Registration Record.' },
      { ref:'DOC-02', title:'Luzon Fiber SLA Contract', cat:'Contracts', date:'2026-03-02', body:'Upstream 10Gbps SLA and escalation terms.' }
    ],
    audit: [
      { time:'2026-12-23 18:00', module:'System', action:'Initialized NEXTWAVE TECH-CONN FMS v2.0 database' }
    ]
  };
}

let db = loadDB();
let jeDraft = [
  { code:'1020', memo:'Debit line', dr:10000, cr:0 },
  { code:'4000', memo:'Credit line', dr:0, cr:10000 }
];
let activeTaxTab = '2550Q';
let charts = {};

function loadDB() {
  try { const r = localStorage.getItem(DB_KEY); if (r) return JSON.parse(r); } catch(e){}
  return seedDB();
}
function saveDB() { try { localStorage.setItem(DB_KEY, JSON.stringify(db)); } catch(e){} }
function logAudit(module, action) {
  db.audit.unshift({ time: new Date().toISOString().slice(0,16).replace('T',' '), module, action });
  saveDB();
}
function peso(n) { return '₱' + Number(n||0).toLocaleString('en-PH', { minimumFractionDigits:2, maximumFractionDigits:2 }); }
function toast(msg) {
  const el = document.createElement('div'); el.className = 'toast'; el.textContent = msg;
  document.getElementById('toasts').appendChild(el); setTimeout(()=>el.remove(), 3000);
}
function toggleDrawer(force) {
  const sb = document.getElementById('sidebar'), bd = document.getElementById('backdrop');
  const open = typeof force === 'boolean' ? force : !sb.classList.contains('open');
  sb.classList.toggle('open', open); bd.classList.toggle('open', open);
}
function toggleTheme() {
  db.theme = db.theme === 'dark' ? 'light' : 'dark';
  document.documentElement.setAttribute('data-theme', db.theme);
  document.getElementById('themeBtn').textContent = db.theme === 'dark' ? '☀️' : '🌙';
  saveDB();
}
function printCurrentView() { window.print(); }
function resetZoom(id) { if (charts[id]?.resetZoom) charts[id].resetZoom(); }
function openModal(title, bodyHtml, footHtml) {
  document.getElementById('modalTitle').textContent = title;
  document.getElementById('modalBody').innerHTML = bodyHtml;
  document.getElementById('modalFoot').innerHTML = footHtml || '<button class="btn btn-sm" onclick="closeModal()">Close</button>';
  document.getElementById('modalBg').classList.add('open');
}
function closeModal() { document.getElementById('modalBg').classList.remove('open'); }

function buildNav(filter='') {
  const q = filter.toLowerCase().trim();
  let idx = 1, html = '';
  for (const [group, items] of MODULES) {
    const filtered = items.filter(([,label]) => !q || label.toLowerCase().includes(q) || group.toLowerCase().includes(q));
    if (!filtered.length) continue;
    html += `<div class="nav-group"><div class="nav-group-label">${group}</div>`;
    for (const [id, label] of filtered) {
      html += `<button class="nav-btn" data-id="${id}" onclick="go('${id}')"><span class="nav-idx">${String(idx++).padStart(2,'0')}</span><span>${label}</span></button>`;
    }
    html += `</div>`;
  }
  document.getElementById('navList').innerHTML = html;
}
function filterNav() { buildNav(document.getElementById('quickJump').value); highlightNav(currentPage); }
let currentPage = 'dashboard';
function highlightNav(id) { document.querySelectorAll('.nav-btn').forEach(b => b.classList.toggle('active', b.dataset.id === id)); }
function go(id) {
  const sec = document.getElementById(id);
  if (!sec) return;
  currentPage = id;
  document.querySelectorAll('.page').forEach(p => p.classList.remove('active'));
  sec.classList.add('active');
  highlightNav(id);
  const label = MODULES.flatMap(([,x])=>x).find(([k])=>k===id)?.[1] || id;
  document.getElementById('pageTitle').textContent = label;
  document.getElementById('pageCrumb').textContent = `${db.settings.name} / ${label}`;
  toggleDrawer(false);
  renderAll();
}

function bucketFor(due) {
  const days = Math.floor((new Date('2026-12-23') - new Date(due)) / 86400000);
  if (days <= 30) return '0-30 Days';
  if (days <= 60) return '31-60 Days';
  if (days <= 90) return '61-90 Days';
  return '90+ Days';
}
function badge(s) {
  const l = String(s).toLowerCase();
  if (['active','posted','paid','verified','on track','approved'].includes(l)) return 'b-ok';
  if (['draft','open','in review','watch'].includes(l)) return 'b-warn';
  if (['overdue','reversed'].includes(l)) return 'b-bad';
  return 'b-info';
}

/* Dashboard */
function renderDashboard() {
  const rev = db.coa.filter(a=>a.type==='Revenue').reduce((s,a)=>s+a.balance,0);
  const exp = db.coa.filter(a=>['COGS','Expense'].includes(a.type)).reduce((s,a)=>s+a.balance,0);
  const cash = db.coa.filter(a=>a.code.startsWith('10')).reduce((s,a)=>s+a.balance,0);
  const ar = db.invoices.filter(i=>i.status!=='Paid').reduce((s,i)=>s+i.total,0);
  const ap = db.bills.filter(b=>b.status!=='Paid').reduce((s,b)=>s+b.amount,0);
  document.getElementById('dRev').textContent = peso(rev);
  document.getElementById('dExp').textContent = peso(exp);
  document.getElementById('dCash').textContent = peso(cash);
  document.getElementById('dArAp').textContent = peso(ar - ap);
  document.getElementById('dArApSub').textContent = `AR ${peso(ar)} vs AP ${peso(ap)}`;

  const buckets = ['0-30 Days','31-60 Days','61-90 Days','90+ Days'];
  document.getElementById('dAgingBody').innerHTML = buckets.map(b => {
    const arB = db.invoices.filter(i=>i.status!=='Paid'&&bucketFor(i.due)===b).reduce((s,i)=>s+i.total,0);
    const apB = db.bills.filter(x=>x.status!=='Paid'&&bucketFor(x.due)===b).reduce((s,x)=>s+x.amount,0);
    return `<tr><td>${b}</td><td class="num">${peso(arB)}</td><td class="num">${peso(apB)}</td></tr>`;
  }).join('');
  document.getElementById('dJeBody').innerHTML = db.journals.slice(0,5).map(j=>`<tr><td><strong>${j.id}</strong></td><td>${j.date}</td><td>${j.memo}</td><td><span class="badge ${badge(j.status)}">${j.status}</span></td></tr>`).join('');
}

/* COA */
function renderCOA() {
  const q = (document.getElementById('coaSearch')?.value||'').toLowerCase();
  const tf = document.getElementById('coaTypeFilter')?.value||'';
  const rows = db.coa.filter(a => (!tf||a.type===tf) && (`${a.code} ${a.name}`.toLowerCase().includes(q)));
  document.getElementById('coaBody').innerHTML = rows.map(a => `
    <tr><td><strong>${a.code}</strong></td><td>${a.name}</td><td>${a.type}</td><td>${a.normal}</td><td class="num">${peso(a.balance)}</td>
    <td><span class="badge ${a.active?'b-ok':'b-muted'}">${a.active?'Active':'Inactive'}</span></td>
    <td><button class="btn btn-sm" onclick="toggleCoaActive('${a.code}')">Toggle</button></td></tr>
  `).join('');
}
function openCoaModal() {
  openModal('Add Account', `<div class="form-grid-2">
    <div class="field"><label>Code</label><input id="mCoaCode" placeholder="6200"/></div>
    <div class="field"><label>Name</label><input id="mCoaName" placeholder="Solar Maintenance"/></div>
    <div class="field"><label>Type</label><select id="mCoaType"><option>Asset</option><option>Liability</option><option>Equity</option><option>Revenue</option><option>COGS</option><option>Expense</option></select></div>
    <div class="field"><label>Opening Balance (₱)</label><input type="number" id="mCoaBal" value="0"/></div>
  </div>`, `<button class="btn btn-sm btn-primary" onclick="saveCoaModal()">Save</button>`);
}
function saveCoaModal() {
  const type = document.getElementById('mCoaType').value;
  db.coa.push({ code:mCoaCode.value.trim(), name:mCoaName.value.trim(), type, normal:['Asset','COGS','Expense'].includes(type)?'Debit':'Credit', balance:parseFloat(mCoaBal.value||0), active:true });
  logAudit('COA', `Added account ${mCoaCode.value}`); closeModal(); renderAll(); toast('Account added.');
}
function toggleCoaActive(code) { const a = db.coa.find(x=>x.code===code); if(a){ a.active=!a.active; saveDB(); renderCOA(); } }

/* Journals */
function renderJeDraftLines() {
  const opts = db.coa.map(a=>`<option value="${a.code}">${a.code} - ${a.name}</option>`).join('');
  let dr=0, cr=0;
  document.getElementById('jeDraftLines').innerHTML = jeDraft.map((l,i)=>{
    dr+=Number(l.dr||0); cr+=Number(l.cr||0);
    return `<tr><td><select onchange="jeDraft[${i}].code=this.value">${opts.replace(`value="${l.code}"`,`value="${l.code}" selected`)}</select></td>
      <td><input value="${l.memo}" oninput="jeDraft[${i}].memo=this.value"/></td>
      <td class="num"><input type="number" step="0.01" style="width:105px" value="${l.dr}" oninput="jeDraft[${i}].dr=parseFloat(this.value||0);renderJeDraftLines()"/></td>
      <td class="num"><input type="number" step="0.01" style="width:105px" value="${l.cr}" oninput="jeDraft[${i}].cr=parseFloat(this.value||0);renderJeDraftLines()"/></td>
      <td><button class="btn btn-sm btn-bad" onclick="jeDraft.splice(${i},1);renderJeDraftLines()">✕</button></td></tr>`;
  }).join('');
  const pill = document.getElementById('jeBalancePill');
  const diff = Math.abs(dr-cr);
  pill.textContent = diff < 0.01 ? `Balanced: ${peso(dr)}` : `Diff: ${peso(diff)}`;
  pill.style.background = diff < 0.01 ? 'var(--success-bg)' : 'var(--danger-bg)';
  pill.style.color = diff < 0.01 ? 'var(--success)' : 'var(--danger)';
}
function addJeDraftLine() { jeDraft.push({ code:db.coa[0].code, memo:'', dr:0, cr:0 }); renderJeDraftLines(); }
function saveJournalDraft(postNow) {
  const date = document.getElementById('jeDate').value || '2026-12-23';
  const ref = document.getElementById('jeRef').value || `JV-${Date.now().toString().slice(-4)}`;
  const memo = document.getElementById('jeMemo').value || 'Manual journal entry';
  const dr = jeDraft.reduce((s,l)=>s+Number(l.dr||0),0);
  const cr = jeDraft.reduce((s,l)=>s+Number(l.cr||0),0);
  if (Math.abs(dr-cr) > 0.01) return toast('Debit and Credit must balance before saving.');
  const entry = { id:`JE-${String(db.journals.length+2601)}`, date, ref, memo, status: postNow?'Posted':'Draft', lines: JSON.parse(JSON.stringify(jeDraft)) };
  db.journals.unshift(entry);
  if (postNow) applyJEBalances(entry, 1);
  logAudit('Journals', `${postNow?'Posted':'Saved draft'} ${entry.id}`);
  renderAll(); toast(`Journal ${entry.id} saved.`);
}
function applyJEBalances(entry, sign) {
  entry.lines.forEach(l => {
    const a = db.coa.find(x=>x.code===l.code);
    if (!a) return;
    const delta = (a.normal==='Debit' ? (l.dr-l.cr) : (l.cr-l.dr)) * sign;
    a.balance = Math.max(0, a.balance + delta);
  });
}
function postJE(id) { const j = db.journals.find(x=>x.id===id); if(j && j.status==='Draft'){ j.status='Posted'; applyJEBalances(j,1); logAudit('Journals',`Posted ${id}`); renderAll(); toast(`${id} posted.`); } }
function reverseJE(id) { const j = db.journals.find(x=>x.id===id); if(j && j.status==='Posted'){ j.status='Reversed'; applyJEBalances(j,-1); logAudit('Journals',`Reversed ${id}`); renderAll(); toast(`${id} reversed.`); } }
function renderJournals() {
  const q = (document.getElementById('jeSearch')?.value||'').toLowerCase();
  const sf = document.getElementById('jeStatusFilter')?.value||'';
  document.getElementById('jeBody').innerHTML = db.journals.filter(j=>(!sf||j.status===sf)&&(`${j.id} ${j.ref} ${j.memo}`.toLowerCase().includes(q))).map(j=>{
    const dr = j.lines.reduce((s,l)=>s+l.dr,0), cr = j.lines.reduce((s,l)=>s+l.cr,0);
    return `<tr><td><strong>${j.id}</strong></td><td>${j.date}</td><td>${j.ref}</td><td>${j.memo}</td><td class="num">${peso(dr)}</td><td class="num">${peso(cr)}</td>
      <td><span class="badge ${badge(j.status)}">${j.status}</span></td>
      <td>${j.status==='Draft'?`<button class="btn btn-sm btn-ok" onclick="postJE('${j.id}')">Post</button>`:j.status==='Posted'?`<button class="btn btn-sm btn-warn" onclick="reverseJE('${j.id}')">Reverse</button>`:'—'}</td></tr>`;
  }).join('');
}

/* Ledger, TB, Statements, Ratios, Report Cards */
function renderLedger() {
  const sel = document.getElementById('ledgerAcct');
  const prev = sel.value;
  sel.innerHTML = db.coa.map(a=>`<option value="${a.code}">${a.code} — ${a.name}</option>`).join('');
  if (prev) sel.value = prev;
  const code = sel.value;
  let bal = db.coa.find(a=>a.code===code)?.balance || 0;
  const rows = [];
  db.journals.filter(j=>j.status==='Posted').forEach(j=>j.lines.filter(l=>l.code===code).forEach(l=>{
    bal += (l.dr - l.cr);
    rows.push(`<tr><td>${j.date}</td><td>${j.id}</td><td>${j.memo}</td><td class="num">${peso(l.dr)}</td><td class="num">${peso(l.cr)}</td><td class="num">${peso(bal)}</td></tr>`);
  }));
  document.getElementById('ledgerBody').innerHTML = rows.join('') || `<tr><td colspan="6">Opening Balance: ${peso(bal)}</td></tr>`;
}
function renderTB() {
  let dr=0, cr=0;
  document.getElementById('tbBody').innerHTML = db.coa.map(a=>{
    const d = a.normal==='Debit'?a.balance:0, c = a.normal==='Credit'?a.balance:0;
    dr+=d; cr+=c;
    return `<tr><td>${a.code}</td><td>${a.name}</td><td class="num">${d?peso(d):'—'}</td><td class="num">${c?peso(c):'—'}</td></tr>`;
  }).join('');
  document.getElementById('tbDr').textContent = peso(dr);
  document.getElementById('tbCr').textContent = peso(cr);
  document.getElementById('tbNotice').textContent = `Trial Balance Snapshot · Total Debits ${peso(dr)} vs Total Credits ${peso(cr)}`;
}
function renderPnL() {
  const mult = parseFloat(document.getElementById('pnlPeriod')?.value || '1');
  const rev = db.coa.filter(a=>a.type==='Revenue').reduce((s,a)=>s+a.balance,0);
  const cogs = db.coa.filter(a=>a.type==='COGS').reduce((s,a)=>s+a.balance,0);
  const opex = db.coa.filter(a=>a.type==='Expense').reduce((s,a)=>s+a.balance,0);
  const gp = rev - cogs, ni = gp - opex;
  const items = [['Revenue',rev],['Cost of Goods Sold',-cogs],['Gross Profit',gp],['Operating Expenses',-opex],['Net Income',ni]];
  document.getElementById('pnlBody').innerHTML = items.map(([k,v])=>{
    const comp = v*mult, pct = comp ? (((v-comp)/Math.abs(comp))*100).toFixed(1)+'%' : '0.0%';
    return `<tr><td><strong>${k}</strong></td><td class="num">${peso(v)}</td><td class="num">${peso(comp)}</td><td class="num">${pct}</td></tr>`;
  }).join('');
}
function renderBS() {
  const sum = t => db.coa.filter(a=>a.type===t).reduce((s,a)=>s+a.balance,0);
  const ast = sum('Asset'), liab = sum('Liability'), eq = sum('Equity');
  const diff = ast - (liab + eq);
  document.getElementById('bsEqNotice').className = `notice ${Math.abs(diff)<1?'ok':'warn'}`;
  document.getElementById('bsEqNotice').textContent = `Assets (${peso(ast)}) vs Liabilities + Equity (${peso(liab+eq)}) · Variance: ${peso(diff)}`;
  document.getElementById('bsBody').innerHTML = `<tr><td><strong>Total Assets</strong></td><td class="num">${peso(ast)}</td></tr><tr><td>Total Liabilities</td><td class="num">${peso(liab)}</td></tr><tr><td>Total Equity</td><td class="num">${peso(eq)}</td></tr>`;
}
function renderCF() {
  const rcp = db.payments.filter(p=>p.type==='Receipt').reduce((s,p)=>s+p.amount,0);
  const dsb = db.payments.filter(p=>p.type==='Disbursement').reduce((s,p)=>s+p.amount,0);
  const capex = db.assets.reduce((s,a)=>s+a.cost,0)*0.05;
  document.getElementById('cfBody').innerHTML = `<tr><td>Operating Cash Receipts</td><td class="num">${peso(rcp)}</td></tr><tr><td>Operating Cash Disbursements</td><td class="num">${peso(-dsb)}</td></tr><tr><td>Investing (FTTH & Solar CAPEX)</td><td class="num">${peso(-capex)}</td></tr><tr><td><strong>Net Cash Change</strong></td><td class="num"><strong>${peso(rcp-dsb-capex)}</strong></td></tr>`;
}
function renderRatios() {
  const ca = db.coa.filter(a=>['1010','1020','1030','1100','1200'].includes(a.code)).reduce((s,a)=>s+a.balance,0);
  const cl = db.coa.filter(a=>a.type==='Liability').reduce((s,a)=>s+a.balance,0)||1;
  const rev = db.coa.filter(a=>a.type==='Revenue').reduce((s,a)=>s+a.balance,0)||1;
  const exp = db.coa.filter(a=>['COGS','Expense'].includes(a.type)).reduce((s,a)=>s+a.balance,0);
  const cr = (ca/cl).toFixed(2), pm = (((rev-exp)/rev)*100).toFixed(1), de = (cl/3000000).toFixed(2), arTurn = (rev/495000).toFixed(1);
  document.getElementById('ratioCards').innerHTML = [
    ['Current Ratio', cr+'x', 'ok'], ['Net Margin', pm+'%', 'ok'], ['Debt / Equity', de+'x', 'warn'], ['AR Turnover', arTurn+'x', '']
  ].map(([l,v,c])=>`<div class="kpi ${c}"><div class="kpi-lbl">${l}</div><div class="kpi-val">${v}</div><div class="kpi-sub">Live PFRS ratio</div></div>`).join('');
}
function renderReportCards() {
  const rows = [
    ['FTTH Collection Rate',95,93.4],['Solar Gross Margin',34,36.2],['PO Cycle SLA (Days)',5,4.1],['BIR Filing Timeliness',100,100]
  ];
  document.getElementById('rcBody').innerHTML = rows.map(([d,t,a])=>`<tr><td><strong>${d}</strong></td><td class="num">${t}</td><td class="num">${a}</td><td>${((a/t)*100).toFixed(1)}%</td><td><span class="badge b-ok">Target Met</span></td></tr>`).join('');
}

/* AR/AP, Customers, Vendors, Invoices, Bills, Payments, Banking */
function renderARAP() {
  document.getElementById('arBody').innerHTML = db.invoices.filter(i=>i.status!=='Paid').map(i=>`<tr><td>${i.no}</td><td>${i.customer}</td><td>${i.due}</td><td>${bucketFor(i.due)}</td><td class="num">${peso(i.total)}</td><td><button class="btn btn-sm btn-ok" onclick="markInvPaid('${i.no}')">Record Collection</button></td></tr>`).join('');
  document.getElementById('apBody').innerHTML = db.bills.filter(b=>b.status!=='Paid').map(b=>`<tr><td>${b.no}</td><td>${b.vendor}</td><td>${b.due}</td><td>${bucketFor(b.due)}</td><td class="num">${peso(b.amount)}</td><td><button class="btn btn-sm btn-primary" onclick="markBillPaid('${b.no}')">Schedule Pay</button></td></tr>`).join('');
}
function renderCustomers() {
  const q = (document.getElementById('custSearch')?.value||'').toLowerCase();
  document.getElementById('custBody').innerHTML = db.customers.filter(c=>`${c.code} ${c.name} ${c.plan} ${c.loc}`.toLowerCase().includes(q)).map(c=>`<tr><td>${c.code}</td><td><strong>${c.name}</strong></td><td>${c.plan}</td><td>${c.loc}</td><td class="num">${peso(c.balance)}</td><td><span class="badge ${badge(c.status)}">${c.status}</span></td><td><button class="btn btn-sm" onclick="toast('Customer ${c.code} reviewed')">View</button></td></tr>`).join('');
}
function openCustomerModal() {
  openModal('Add Customer', `<div class="form-grid-2"><div class="field"><label>Name</label><input id="mCustName"/></div><div class="field"><label>Plan</label><input id="mCustPlan" value="FTTH 200Mbps"/></div><div class="field"><label>Location</label><input id="mCustLoc" value="Brgy 176, Caloocan"/></div><div class="field"><label>Balance (₱)</label><input type="number" id="mCustBal" value="0"/></div></div>`, `<button class="btn btn-sm btn-primary" onclick="db.customers.push({code:'CUS-00'+String(db.customers.length+1),name:mCustName.value,plan:mCustPlan.value,loc:mCustLoc.value,balance:parseFloat(mCustBal.value||0),status:'Active'});closeModal();renderAll();toast('Customer added.')">Save</button>`);
}
function renderVendors() {
  const q = (document.getElementById('vendSearch')?.value||'').toLowerCase();
  document.getElementById('vendBody').innerHTML = db.vendors.filter(v=>`${v.code} ${v.name} ${v.category} ${v.tin}`.toLowerCase().includes(q)).map(v=>`<tr><td>${v.code}</td><td><strong>${v.name}</strong></td><td>${v.category}</td><td>${v.tin}</td><td>${v.terms}</td><td><button class="btn btn-sm" onclick="toast('Vendor ${v.code} active')">Info</button></td></tr>`).join('');
}
function openVendorModal() {
  openModal('Add Vendor', `<div class="form-grid-2"><div class="field"><label>Name</label><input id="mVendName"/></div><div class="field"><label>Category</label><input id="mVendCat" value="Fiber Supplies"/></div><div class="field"><label>TIN</label><input id="mVendTin" value="000-000-000-000"/></div><div class="field"><label>Terms</label><input id="mVendTerms" value="Net 30"/></div></div>`, `<button class="btn btn-sm btn-primary" onclick="db.vendors.push({code:'VND-00'+String(db.vendors.length+1),name:mVendName.value,category:mVendCat.value,tin:mVendTin.value,terms:mVendTerms.value});closeModal();renderAll();toast('Vendor added.')">Save</button>`);
}
function addInvoice(e) {
  e.preventDefault();
  const base = parseFloat(invAmt.value), vat = base * (db.settings.vatRate/100);
  db.invoices.unshift({ no:`INV-2026-${String(db.invoices.length+101)}`, customer:invCust.value, desc:invDesc.value, due:invDue.value, total:base+vat, status:'Open' });
  logAudit('Invoices', `Issued invoice for ${invCust.value}`); e.target.reset(); renderAll(); toast('Invoice issued with 12% VAT.');
}
function markInvPaid(no) { const i = db.invoices.find(x=>x.no===no); if(i){ i.status='Paid'; db.payments.unshift({ref:'RCP-'+Date.now().toString().slice(-4),date:'2026-12-23',type:'Receipt',chan:'GCash',party:i.customer,amount:i.total}); logAudit('AR',`Collected ${no}`); renderAll(); toast(`${no} marked Paid.`); } }
function addBill(e) {
  e.preventDefault();
  db.bills.unshift({ no:`BILL-2026-${String(db.bills.length+204)}`, vendor:billVend.value, cat:billCat.value, due:billDue.value, amount:parseFloat(billAmt.value), status:'Open' });
  logAudit('Bills', `Recorded bill for ${billVend.value}`); e.target.reset(); renderAll(); toast('Vendor bill recorded.');
}
function markBillPaid(no) { const b = db.bills.find(x=>x.no===no); if(b){ b.status='Paid'; db.payments.unshift({ref:'DSB-'+Date.now().toString().slice(-4),date:'2026-12-23',type:'Disbursement',chan:'BPI InstaPay',party:b.vendor,amount:b.amount}); logAudit('AP',`Paid ${no}`); renderAll(); toast(`${no} paid.`); } }
function addPayment(e) {
  e.preventDefault();
  db.payments.unshift({ ref:'PMT-'+Date.now().toString().slice(-4), date:'2026-12-23', type:payType.value, chan:payChan.value, party:payParty.value, amount:parseFloat(payAmt.value) });
  logAudit('Payments', `Logged ${payType.value} (${peso(payAmt.value)})`); e.target.reset(); renderAll(); toast('Transaction saved.');
}
function renderInvBillsPay() {
  document.getElementById('invCust').innerHTML = db.customers.map(c=>`<option>${c.name}</option>`).join('');
  document.getElementById('billVend').innerHTML = db.vendors.map(v=>`<option>${v.name}</option>`).join('');
  document.getElementById('invBody').innerHTML = db.invoices.map(i=>`<tr><td><strong>${i.no}</strong></td><td>${i.customer}</td><td>${i.desc}</td><td>${i.due}</td><td class="num">${peso(i.total)}</td><td><span class="badge ${badge(i.status)}">${i.status}</span></td><td><button class="btn btn-sm" onclick="printInvoice('${i.no}')">Print</button></td></tr>`).join('');
  document.getElementById('billBody').innerHTML = db.bills.map(b=>`<tr><td><strong>${b.no}</strong></td><td>${b.vendor}</td><td>${b.cat}</td><td>${b.due}</td><td class="num">${peso(b.amount)}</td><td><span class="badge ${badge(b.status)}">${b.status}</span></td><td>${b.status!=='Paid'?`<button class="btn btn-sm btn-ok" onclick="markBillPaid('${b.no}')">Pay</button>`:'—'}</td></tr>`).join('');
  document.getElementById('payBody').innerHTML = db.payments.map(p=>`<tr><td>${p.ref}</td><td>${p.date}</td><td>${p.type}</td><td>${p.chan}</td><td>${p.party}</td><td class="num">${peso(p.amount)}</td></tr>`).join('');
}
function printInvoice(no) {
  const i = db.invoices.find(x=>x.no===no);
  openModal(`Invoice Preview — ${no}`, `<p><strong>${db.settings.name}</strong><br>${db.settings.address}</p><hr style="margin:10px 0"><p>Bill To: <strong>${i.customer}</strong><br>Item: ${i.desc}<br>Due: ${i.due}<br>Total (incl. 12% VAT): <strong>${peso(i.total)}</strong></p>`, `<button class="btn btn-sm btn-primary" onclick="window.print()">Print</button>`);
}
function renderBanking() {
  const book = db.coa.find(a=>a.code==='1020')?.balance || 1840000;
  const stmt = parseFloat(document.getElementById('bankStmtAmt')?.value || book);
  document.getElementById('bankVar').value = peso(stmt - book);
  document.getElementById('bankBody').innerHTML = db.payments.map(p=>`<tr><td>${p.ref}</td><td>${p.date}</td><td>${p.party} (${p.chan})</td><td class="num">${peso(p.amount)}</td><td><span class="badge b-ok">Cleared</span></td></tr>`).join('');
}
function reconcileBank() { logAudit('Banking', 'Completed bank reconciliation'); toast('Bank reconciliation saved.'); }

/* Budgets, Assets, Inventory, Warehouses, POs */
function renderBudgets() {
  document.getElementById('budBody').innerHTML = db.budgets.map(b=>{
    const pct = (((b.actual-b.budget)/b.budget)*100).toFixed(1);
    return `<tr><td><strong>${b.dept}</strong></td><td class="num">${peso(b.budget)}</td><td class="num">${peso(b.actual)}</td><td><span class="badge ${b.actual<=b.budget?'b-ok':'b-warn'}">${pct}%</span></td></tr>`;
  }).join('');
}
function renderAssets() {
  document.getElementById('faBody').innerHTML = db.assets.map(a=>{
    const nbv = a.cost - a.accum;
    return `<tr><td>${a.tag}</td><td><strong>${a.name}</strong></td><td>${a.cat}</td><td class="num">${peso(a.cost)}</td><td>${a.life}</td><td class="num">${peso(a.accum)}</td><td class="num"><strong>${peso(nbv)}</strong></td></tr>`;
  }).join('');
}
function openAssetModal() {
  openModal('Add Fixed Asset', `<div class="form-grid-2"><div class="field"><label>Name</label><input id="mFaName"/></div><div class="field"><label>Category</label><input id="mFaCat" value="Solar Arrays"/></div><div class="field"><label>Cost (₱)</label><input type="number" id="mFaCost" value="250000"/></div><div class="field"><label>Life (Yrs)</label><input type="number" id="mFaLife" value="10"/></div></div>`, `<button class="btn btn-sm btn-primary" onclick="db.assets.push({tag:'FA-00'+String(db.assets.length+1),name:mFaName.value,cat:mFaCat.value,cost:parseFloat(mFaCost.value||0),life:parseInt(mFaLife.value||5),accum:0});closeModal();renderAll();toast('Asset added.')">Save</button>`);
}
function renderInvWhPO() {
  document.getElementById('invBody').innerHTML = db.inventory.map(i=>`<tr><td><strong>${i.sku}</strong></td><td>${i.name}</td><td>${i.wh}</td><td class="num">${i.qty}</td><td>${i.reorder}</td><td class="num">${peso(i.cost)}</td><td><span class="badge ${i.qty<=i.reorder?'b-bad':'b-ok'}">${i.qty<=i.reorder?'Reorder':'OK'}</span></td></tr>`).join('');
  document.getElementById('whBody').innerHTML = db.warehouses.map(w=>`<tr><td><strong>${w.code}</strong></td><td>${w.name}</td><td>${w.addr}</td><td>${w.custodian}</td></tr>`).join('');
  document.getElementById('poVend').innerHTML = db.vendors.map(v=>`<option>${v.name}</option>`).join('');
  document.getElementById('poSku').innerHTML = db.inventory.map(i=>`<option>${i.sku}</option>`).join('');
  document.getElementById('poBody').innerHTML = db.pos.map(p=>`<tr><td><strong>${p.no}</strong></td><td>${p.vendor}</td><td>${p.sku}</td><td class="num">${p.qty}</td><td class="num">${peso(p.total)}</td><td><span class="badge ${badge(p.status)}">${p.status}</span></td><td>${p.status!=='Received'?`<button class="btn btn-sm btn-ok" onclick="receivePO('${p.no}')">Receive</button>`:'—'}</td></tr>`).join('');
}
function openStockModal() {
  const opts = db.inventory.map(i=>`<option value="${i.sku}">${i.sku} - ${i.name}</option>`).join('');
  openModal('Stock Adjustment', `<div class="form-grid-2"><div class="field"><label>SKU</label><select id="mSku">${opts}</select></div><div class="field"><label>Delta Qty (+/-)</label><input type="number" id="mDelta" value="10"/></div></div>`, `<button class="btn btn-sm btn-primary" onclick="const it=db.inventory.find(x=>x.sku===mSku.value);it.qty=Math.max(0,it.qty+parseInt(mDelta.value||0));logAudit('Inventory','Adjusted '+it.sku);closeModal();renderAll();toast('Stock updated.')">Apply</button>`);
}
function openTransferModal() {
  const opts = db.inventory.map(i=>`<option value="${i.sku}">${i.sku}</option>`).join('');
  openModal('Transfer Stock', `<div class="form-grid-2"><div class="field"><label>SKU</label><select id="mTrSku">${opts}</select></div><div class="field"><label>Destination</label><select><option>WH-FLD</option><option>WH-HQ</option></select></div></div>`, `<button class="btn btn-sm btn-primary" onclick="logAudit('Warehouses','Transferred '+mTrSku.value);closeModal();toast('Transfer logged.')">Transfer</button>`);
}
function addPO(e) {
  e.preventDefault();
  const item = db.inventory.find(i=>i.sku===poSku.value);
  const qty = parseInt(poQty.value,10);
  db.pos.unshift({ no:`PO-2026-${String(db.pos.length+51)}`, vendor:poVend.value, sku:poSku.value, qty, total:(item?.cost||1000)*qty, status:'Approved' });
  logAudit('Procurement', `Issued PO for ${poSku.value}`); renderAll(); toast('PO issued.');
}
function receivePO(no) {
  const p = db.pos.find(x=>x.no===no);
  if(p && p.status!=='Received'){ p.status='Received'; const it = db.inventory.find(x=>x.sku===p.sku); if(it) it.qty+=p.qty; logAudit('Procurement',`Received ${no} into inventory`); renderAll(); toast(`${no} received.`); }
}

/* HR & Payroll */
function renderHRPayroll() {
  document.getElementById('hrBody').innerHTML = db.employees.map(e=>`<tr><td>${e.id}</td><td><strong>${e.name}</strong></td><td>${e.role}</td><td>${e.dept}</td><td class="num">${peso(e.basic)}</td><td><span class="badge b-ok">${e.status}</span></td></tr>`).join('');
  document.getElementById('payRunBody').innerHTML = db.employees.map(e=>{
    const sss = Math.min(e.basic*0.045, 1350), ph = Math.min(e.basic*0.025, 2500), hdmf = 200;
    const tax = Math.max(0, (e.basic - sss - ph - hdmf - 20833)*0.15);
    const net = e.basic - sss - ph - hdmf - tax;
    return `<tr><td><strong>${e.name}</strong></td><td class="num">${peso(e.basic)}</td><td class="num">${peso(sss)}</td><td class="num">${peso(ph)}</td><td class="num">${peso(hdmf)}</td><td class="num">${peso(tax)}</td><td class="num"><strong>${peso(net)}</strong></td><td><button class="btn btn-sm" onclick="openPayslip('${e.name}',${e.basic},${net})">Slip</button></td></tr>`;
  }).join('');
}
function openEmpModal() {
  openModal('Add Employee', `<div class="form-grid-2"><div class="field"><label>Name</label><input id="mEmpN"/></div><div class="field"><label>Role</label><input id="mEmpR" value="Technician"/></div><div class="field"><label>Dept</label><input id="mEmpD" value="Operations"/></div><div class="field"><label>Basic (₱)</label><input type="number" id="mEmpB" value="25000"/></div></div>`, `<button class="btn btn-sm btn-primary" onclick="db.employees.push({id:'EMP-0'+String(db.employees.length+1),name:mEmpN.value,role:mEmpR.value,dept:mEmpD.value,basic:parseFloat(mEmpB.value||20000),status:'Active'});closeModal();renderAll();toast('Employee added.')">Save</button>`);
}
function openPayslip(name, basic, net) { openModal(`Payslip — ${name}`, `<p><strong>${db.settings.name}</strong><br>Period: ${db.settings.period}<br>Basic Pay: ${peso(basic)}<br>Net Pay: <strong>${peso(net)}</strong></p>`, `<button class="btn btn-sm btn-primary" onclick="window.print()">Print</button>`); }
function postPayrollRun() {
  const total = db.employees.reduce((s,e)=>s+e.basic,0);
  db.journals.unshift({ id:`JE-PAY-${Date.now().toString().slice(-4)}`, date:'2026-12-23', ref:'PAY-DEC', memo:'Monthly payroll posting', status:'Posted', lines:[{code:'6000',memo:'Payroll',dr:total,cr:0},{code:'1020',memo:'Bank',dr:0,cr:total}] });
  const a = db.coa.find(x=>x.code==='6000'); if(a) a.balance+=total;
  logAudit('Payroll', `Posted payroll JE (${peso(total)})`); renderAll(); toast('Payroll posted to General Journal.');
}

/* Tax, Compliance, Workflows, Projects, Docs, Settings */
function renderTaxTab(tab, btn) {
  activeTaxTab = tab;
  if (btn) { document.querySelectorAll('#taxTabs .tab').forEach(t=>t.classList.remove('active')); btn.classList.add('active'); }
  const map = {
    '2550Q': ['BIR Form 2550Q — Quarterly VAT', [['Output VAT (12%)','FTTH & Solar Vatable Sales',3680000,441600],['Input VAT','Creditable Purchases',1140000,-136800]]],
    'EWT': ['EWT / 0619-E / 1601-EQ', [['0619-E','Expanded Withholding Tax',420000,12600],['1601-EQ','Quarterly EWT Summary',1260000,37800]]],
    '1601C': ['BIR Form 1601-C — Compensation Tax', [['1601-C','Monthly Payroll Withholding',640000,48200]]],
    'ANNUAL': ['Annual Returns 1604-E / 1604-C / 1604-F', [['1604-E','Annual Info Return of Payees',2400000,0],['1604-C','Annual Compensation Alphalist',6400000,0]]],
    'CERTS': ['Tax Certificates 2307 & 2316', [['BIR 2307','Creditable Tax Withheld at Source',495000,9900],['BIR 2316','Employee Compensation Certs',3,0]]],
    'RECON': ['Tax Reconciliation (GL vs Returns)', [['VAT GL Check','Output VAT vs 2550Q',441600,0]]]
  };
  const [title, rows] = map[activeTaxTab];
  document.getElementById('taxTitle').textContent = title;
  document.getElementById('taxBody').innerHTML = rows.map(r=>`<tr><td><strong>${r[0]}</strong></td><td>${r[1]}</td><td class="num">${peso(r[2])}</td><td class="num">${peso(r[3])}</td></tr>`).join('');
}
function renderCompliance() {
  document.getElementById('compChecklist').innerHTML = db.compliance.map((c,i)=>`<div style="display:flex;justify-content:space-between;align-items:center;padding:8px;border:1px solid var(--border);border-radius:8px;margin-bottom:7px;"><div><strong>${c.item}</strong><br><small style="color:var(--text-muted)">Owner: ${c.owner}</small></div><button class="btn btn-sm" onclick="db.compliance[${i}].status=db.compliance[${i}].status==='Verified'?'In Review':'Verified';saveDB();renderCompliance()"><span class="badge ${badge(c.status)}">${c.status}</span></button></div>`).join('');
  document.getElementById('auditBody').innerHTML = db.audit.slice(0,20).map(a=>`<tr><td>${a.time}</td><td>${a.module}</td><td>${a.action}</td></tr>`).join('');
}
function renderWorkflows() {
  const wf = [
    ['Journal Posting','Accountant','Finance Admin','Auditor','CFO','All Amounts'],
    ['Purchase Orders','Ops Lead','Procurement','Finance','GM','> ₱50,000'],
    ['Payroll Run','HR','Finance Admin','Legal','CEO','Monthly'],
    ['BIR Tax Filings','Tax Officer','Finance Admin','External CPA','CEO','Statutory']
  ];
  document.getElementById('wfBody').innerHTML = wf.map(r=>`<tr><td><strong>${r[0]}</strong></td><td>${r[1]}</td><td>${r[2]}</td><td>${r[3]}</td><td>${r[4]}</td><td><span class="badge b-info">${r[5]}</span></td></tr>`).join('');
}
function renderProjects() {
  document.getElementById('projBody').innerHTML = db.projects.map(p=>`<tr><td>${p.code}</td><td><strong>${p.name}</strong></td><td>${p.milestone}</td><td class="num">${peso(p.budget)}</td><td class="num">${peso(p.actual)}</td><td><span class="badge ${badge(p.status)}">${p.status}</span></td></tr>`).join('');
}
function openProjModal() {
  openModal('Add Project', `<div class="form-grid-2"><div class="field"><label>Name</label><input id="mPrjN"/></div><div class="field"><label>Milestone</label><input id="mPrjM" value="Site Survey"/></div><div class="field"><label>Budget (₱)</label><input type="number" id="mPrjB" value="500000"/></div><div class="field"><label>Actual (₱)</label><input type="number" id="mPrjA" value="120000"/></div></div>`, `<button class="btn btn-sm btn-primary" onclick="db.projects.push({code:'PRJ-0'+String(db.projects.length+1),name:mPrjN.value,milestone:mPrjM.value,budget:parseFloat(mPrjB.value||0),actual:parseFloat(mPrjA.value||0),status:'On Track'});closeModal();renderAll();toast('Project added.')">Save</button>`);
}
function renderDocs() {
  document.getElementById('docBody').innerHTML = db.documents.map((d,i)=>`<tr><td>${d.ref}</td><td><strong>${d.title}</strong></td><td>${d.cat}</td><td>${d.date}</td><td><button class="btn btn-sm" onclick="downloadDoc(${i})">Download</button></td></tr>`).join('');
}
function openDocModal() {
  openModal('Add Document', `<div class="form-grid-2"><div class="field"><label>Title</label><input id="mDocT"/></div><div class="field"><label>Category</label><input id="mDocC" value="Permits"/></div><div class="field" style="grid-column:1/-1"><label>Notes / Content</label><textarea id="mDocB" rows="3"></textarea></div></div>`, `<button class="btn btn-sm btn-primary" onclick="db.documents.unshift({ref:'DOC-0'+String(db.documents.length+1),title:mDocT.value,cat:mDocC.value,date:'2026-12-23',body:mDocB.value});closeModal();renderAll();toast('Document indexed.')">Save</button>`);
}
function downloadDoc(i) {
  const d = db.documents[i];
  const blob = new Blob([`${d.title}\n${d.date}\n\n${d.body}`], {type:'text/plain'});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `${d.ref}.txt`; a.click();
}
function renderSettings() {
  cfgName.value = db.settings.name; cfgAddr.value = db.settings.address; cfgWeb.value = db.settings.website; cfgPeriod.value = db.settings.period; cfgVat.value = db.settings.vatRate;
  document.getElementById('periodPill').textContent = db.settings.period;
}
function saveSettingsForm(e) {
  e.preventDefault();
  db.settings = { name:cfgName.value, address:cfgAddr.value, website:cfgWeb.value, period:cfgPeriod.value, vatRate:parseFloat(cfgVat.value||12) };
  logAudit('Settings', 'Updated company settings'); renderAll(); toast('Settings saved.');
}

/* JSON / CSV / Reset */
function exportAllJSON() {
  const blob = new Blob([JSON.stringify(db, null, 2)], {type:'application/json'});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = 'nextwave-fms-v2.0-backup.json'; a.click();
  toast('Exported JSON backup.');
}
function importAllJSON(e) {
  const f = e.target.files[0]; if(!f) return;
  const r = new FileReader();
  r.onload = () => { try { db = JSON.parse(r.result); saveDB(); renderAll(); toast('JSON backup imported.'); } catch(err){ toast('Invalid JSON file.'); } };
  r.readAsText(f);
}
function resetDemoData() { localStorage.removeItem(DB_KEY); db = seedDB(); saveDB(); renderAll(); toast('Demo data restored.'); }
function exportCSVFile(name, headers, rows) {
  const csv = [headers.join(','), ...rows.map(r=>r.map(c=>`"${String(c??'').replace(/"/g,'""')}"`).join(','))].join('\n');
  const blob = new Blob([csv], {type:'text/csv;charset=utf-8;'});
  const a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = `${name}.csv`; a.click();
  toast(`Exported ${name}.csv`);
}
function exportTableCSV(key) {
  const arr = db[key] || []; if(!arr.length) return;
  const keys = Object.keys(arr[0]);
  exportCSVFile(`nextwave_${key}`, keys, arr.map(o=>keys.map(k=>o[k])));
}
function exportLedgerCSV() { exportCSVFile('nextwave_ledger', ['Code','Name','Type','Balance'], db.coa.map(a=>[a.code,a.name,a.type,a.balance])); }
function exportTBCSV() { exportLedgerCSV(); }
function exportPayrollCSV() { exportCSVFile('nextwave_payroll', ['ID','Name','Role','Basic'], db.employees.map(e=>[e.id,e.name,e.role,e.basic])); }
function exportTaxCSV() { exportCSVFile(`nextwave_tax_${activeTaxTab}`, ['Tab','Period','VAT_Rate'], [[activeTaxTab,db.settings.period,db.settings.vatRate]]); }

/* Charts */
function initCharts() {
  const zoom = { zoom:{ wheel:{enabled:true}, pinch:{enabled:true}, mode:'xy' }, pan:{ enabled:true, mode:'xy' } };
  charts.chRevExp = new Chart(document.getElementById('chRevExp'), {
    type:'bar', data:{ labels:['Jul','Aug','Sep','Oct','Nov','Dec'], datasets:[{label:'Revenue',data:[520,560,590,610,650,750],backgroundColor:'#1a73e8',borderRadius:6},{label:'Expenses',data:[310,330,340,355,365,375],backgroundColor:'#0b1c2e',borderRadius:6}]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{position:'bottom'}, zoom } }
  });
  charts.chCash = new Chart(document.getElementById('chCash'), {
    type:'line', data:{ labels:['Jul','Aug','Sep','Oct','Nov','Dec'], datasets:[{label:'Net Cashflow (₱k)',data:[210,230,250,255,285,375],borderColor:'#0d9488',backgroundColor:'rgba(13,148,136,0.14)',fill:true,tension:0.35}]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{position:'bottom'}, zoom } }
  });
  charts.chRatios = new Chart(document.getElementById('chRatios'), {
    type:'bar', data:{ labels:['Current Ratio','AR Turnover','Gross Margin %'], datasets:[{label:'Actual',data:[4.1,7.4,69.0],backgroundColor:'#1a73e8',borderRadius:6},{label:'Benchmark',data:[2.0,6.0,55.0],backgroundColor:'#94a3b8',borderRadius:6}]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{position:'bottom'}, zoom } }
  });
  charts.chBud = new Chart(document.getElementById('chBud'), {
    type:'bar', data:{ labels:db.budgets.map(b=>b.dept), datasets:[{label:'Budget',data:db.budgets.map(b=>b.budget),backgroundColor:'#0b1c2e'},{label:'Actual',data:db.budgets.map(b=>b.actual),backgroundColor:'#1a73e8'}]},
    options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{position:'bottom'}, zoom } }
  });
}

function renderAll() {
  saveDB();
  renderDashboard(); renderCOA(); renderJeDraftLines(); renderJournals(); renderLedger();
  renderTB(); renderPnL(); renderBS(); renderCF(); renderRatios(); renderReportCards();
  renderARAP(); renderCustomers(); renderVendors(); renderInvBillsPay(); renderBanking();
  renderBudgets(); renderAssets(); renderInvWhPO(); renderHRPayroll(); renderTaxTab(activeTaxTab);
  renderCompliance(); renderWorkflows(); renderProjects(); renderDocs(); renderSettings();
}

window.onload = function () {
  document.documentElement.setAttribute('data-theme', db.theme || 'light');
  document.getElementById('themeBtn').textContent = db.theme === 'dark' ? '☀️' : '🌙';
  document.getElementById('jeDate').value = '2026-12-23';
  document.getElementById('invDue').value = '2027-01-15';
  document.getElementById('billDue').value = '2027-01-10';
  buildNav();
  highlightNav('dashboard');
  initCharts();
  renderAll();
};
</script>
</body>
</html>
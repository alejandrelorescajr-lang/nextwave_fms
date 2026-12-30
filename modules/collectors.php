<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>NEXTWAVE People and Governance v2.0</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/hammerjs@2.0.8/hammer.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-zoom@2.0.1/dist/chartjs-plugin-zoom.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0/dist/chartjs-plugin-datalabels.min.js"></script>
<style>
:root {
  --navy: #0b1c2e;
  --navy-2: #132a42;
  --blue: #1a73e8;
  --blue-dark: #1557b0;
  --bg: #f0f4f8;
  --surface: #ffffff;
  --line: #e2e8f0;
  --text: #1e293b;
  --muted: #64748b;
  --green: #059669;
  --green-bg: #ecfdf5;
  --orange: #d97706;
  --orange-bg: #fffbeb;
  --red: #dc2626;
  --red-bg: #fef2f2;
  --purple: #7c3aed;
  --shadow: 0 1px 3px rgba(15,23,42,.06), 0 1px 2px rgba(15,23,42,.04);
  --shadow-md: 0 4px 12px rgba(15,23,42,.08);
  --radius: 12px;
  --radius-sm: 8px;
  --topbar-bg: #ffffff;
  --input-bg: #ffffff;
  --input-border: #d0dae6;
  --th-bg: #f8fafc;
  --hover-row: #f8fafc;
  --notice-bg: #eff6ff;
  --notice-color: #1e40af;
  --notice-warn-bg: #fffbeb;
  --notice-warn-color: #92400e;
  --secondary-btn: #e8eef5;
  --secondary-btn-hover: #d8e2ed;
  --secondary-btn-text: #334155;
  --period-bg: #eef4ff;
  --report-icon-bg: #eef4ff;
  --toast-bg: #0f172a;
}

[data-theme="dark"] {
  --navy: #060e18;
  --navy-2: #0c1a2b;
  --blue: #3b8ef0;
  --blue-dark: #5ba0f5;
  --bg: #0b1220;
  --surface: #111827;
  --line: #1e293b;
  --text: #e2e8f0;
  --muted: #94a3b8;
  --green: #34d399;
  --green-bg: #064e3b;
  --orange: #fbbf24;
  --orange-bg: #78350f;
  --red: #f87171;
  --red-bg: #7f1d1d;
  --purple: #a78bfa;
  --shadow: 0 1px 3px rgba(0,0,0,.3), 0 1px 2px rgba(0,0,0,.2);
  --shadow-md: 0 4px 16px rgba(0,0,0,.4);
  --topbar-bg: #111827;
  --input-bg: #0f172a;
  --input-border: #334155;
  --th-bg: #0f172a;
  --hover-row: #1e293b;
  --notice-bg: #0c1a2e;
  --notice-color: #93c5fd;
  --notice-warn-bg: #2a1a05;
  --notice-warn-color: #fcd34d;
  --secondary-btn: #1e293b;
  --secondary-btn-hover: #334155;
  --secondary-btn-text: #e2e8f0;
  --period-bg: #1e3a5f;
  --report-icon-bg: #1e3a5f;
  --toast-bg: #1e293b;
}

* { box-sizing: border-box; margin: 0; padding: 0; }
body {
  font: 14px/1.5 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
  color: var(--text);
  background: var(--bg);
  -webkit-font-smoothing: antialiased;
  transition: background .2s ease, color .2s ease;
  overflow-x: hidden;
}
.app { display: flex; min-height: 100vh; }

/* Sidebar */
.sidebar {
  width: 264px;
  background: linear-gradient(180deg, var(--navy) 0%, #0f2438 100%);
  color: #fff;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  position: sticky;
  top: 0;
  height: 100vh;
  overflow-y: auto;
  z-index: 40;
  transition: transform .25s ease;
}
.sidebar-backdrop { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.5); z-index: 35; }
.sidebar-backdrop.show { display: block; }
.brand { padding: 20px 20px 16px; border-bottom: 1px solid rgba(255,255,255,.08); display: flex; align-items: center; justify-content: space-between; }
.brand-title { font-size: 20px; font-weight: 800; letter-spacing: .4px; display: flex; align-items: center; gap: 10px; }
.brand-title .logo { width: 32px; height: 32px; background: var(--blue); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 800; }
.brand small { display: block; font-size: 10px; color: #8fa7bd; font-weight: 500; letter-spacing: 1.4px; margin-top: 5px; text-transform: uppercase; }
.mobile-close { display: none; background: transparent; border: 0; color: #c5d4e3; font-size: 20px; cursor: pointer; padding: 4px 8px; }
.nav { padding: 10px 12px 24px; flex: 1; }
.nav-label { font-size: 10px; color: #7a93ab; font-weight: 700; letter-spacing: 1.3px; padding: 14px 12px 6px; text-transform: uppercase; }
.nav button { width: 100%; border: 0; background: transparent; color: #c5d4e3; text-align: left; padding: 9px 12px; border-radius: 8px; cursor: pointer; font: inherit; font-size: 13px; margin: 1px 0; display: flex; align-items: center; gap: 10px; transition: all .15s ease; }
.nav button:hover { background: rgba(255,255,255,.08); color: #fff; }
.nav button.active { background: var(--blue); color: #fff; box-shadow: 0 2px 8px rgba(26,115,232,.35); }
.nav button .icon { width: 22px; font-size: 15px; opacity: .9; text-align: center; flex-shrink: 0; }
.sidebar-footer { padding: 14px 20px; border-top: 1px solid rgba(255,255,255,.08); font-size: 11px; color: #7a93ab; }

/* Main */
.main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.topbar { height: 64px; background: var(--topbar-bg); border-bottom: 1px solid var(--line); display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 0 24px; position: sticky; top: 0; z-index: 25; box-shadow: var(--shadow); transition: background .2s ease; }
.topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
.menu-btn { display: none; width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface); color: var(--text); font-size: 18px; align-items: center; justify-content: center; cursor: pointer; padding: 0; }
.topbar strong { font-size: 15.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.breadcrumb { color: var(--muted); font-size: 12px; white-space: nowrap; }

/* Quick Jump Search */
.quick-jump { position: relative; flex: 1; max-width: 310px; margin: 0 8px; }
.quick-jump input { width: 100%; padding: 7px 12px 7px 32px; border: 1px solid var(--input-border); border-radius: 20px; background: var(--input-bg); color: var(--text); font: inherit; font-size: 12.5px; }
.quick-jump input:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px rgba(26,115,232,.15); }
.quick-jump .qj-icon { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); font-size: 12px; color: var(--muted); pointer-events: none; }
.qj-results { position: absolute; top: calc(100% + 6px); left: 0; right: 0; background: var(--surface); border: 1px solid var(--line); border-radius: 10px; box-shadow: var(--shadow-md); max-height: 290px; overflow-y: auto; z-index: 60; }
.qj-results button { width: 100%; border: 0; background: transparent; color: var(--text); text-align: left; padding: 9px 13px; font: inherit; font-size: 12.5px; border-radius: 0; display: flex; justify-content: space-between; align-items: center; cursor: pointer; }
.qj-results button:hover { background: var(--hover-row); color: var(--blue); }
.qj-results small { color: var(--muted); font-size: 11px; }

.user-area { display: flex; align-items: center; gap: 12px; font-size: 13px; color: var(--muted); flex-shrink: 0; }
.period-badge { background: var(--period-bg); color: var(--blue); padding: 5px 12px; border-radius: 20px; font-weight: 600; font-size: 12px; white-space: nowrap; }
.theme-toggle { width: 36px; height: 36px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface); color: var(--text); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 16px; transition: all .15s ease; padding: 0; }
.theme-toggle:hover { background: var(--secondary-btn); border-color: var(--muted); }
.avatar { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, var(--blue), var(--purple)); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; }

.content { padding: 26px 26px 40px; max-width: 1440px; margin: 0 auto; width: 100%; }

/* Page head */
.page-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 22px; flex-wrap: wrap; }
.page-head h1 { font-size: 24px; font-weight: 700; letter-spacing: -.3px; }
.page-head p { margin-top: 4px; color: var(--muted); font-size: 13.5px; }
.head-actions { display: flex; gap: 8px; flex-wrap: wrap; }

/* Buttons */
button, .btn { border: 0; border-radius: var(--radius-sm); padding: 10px 16px; background: var(--blue); color: #fff; font-weight: 600; font-size: 13px; cursor: pointer; transition: all .15s ease; display: inline-flex; align-items: center; gap: 6px; font-family: inherit; }
button:hover, .btn:hover { background: var(--blue-dark); }
.btn.secondary { background: var(--secondary-btn); color: var(--secondary-btn-text); }
.btn.secondary:hover { background: var(--secondary-btn-hover); }
.btn.green { background: var(--green); color: #fff; }
.btn.green:hover { filter: brightness(1.08); }
.btn.danger { background: var(--red); color: #fff; }
.btn.danger:hover { filter: brightness(1.08); }
.btn.outline { background: transparent; border: 1px solid var(--line); color: var(--text); }
.btn.outline:hover { background: var(--hover-row); }
.btn.sm { padding: 6px 12px; font-size: 12px; }
.btn.xs { padding: 4px 8px; font-size: 11px; border-radius: 6px; }

/* Cards & panels */
.cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 22px; }
.card, .panel { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow); }
.card { transition: transform .15s ease, box-shadow .15s ease; }
.card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
.metric-label { color: var(--muted); font-size: 12.5px; font-weight: 500; display: flex; align-items: center; justify-content: space-between; }
.metric-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 15px; }
.metric { font-size: 27px; font-weight: 700; margin-top: 10px; letter-spacing: -.5px; }
.metric-note { font-size: 12px; color: var(--muted); margin-top: 4px; }
.metric-trend { font-size: 12px; font-weight: 600; margin-top: 8px; display: inline-flex; align-items: center; gap: 4px; }
.trend-up { color: var(--green); }
.trend-down { color: var(--red); }

.grid2 { display: grid; grid-template-columns: 1.4fr 1fr; gap: 18px; }
.panel h2 { font-size: 15px; font-weight: 700; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.panel-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; margin-bottom: 14px; flex-wrap: wrap; }

/* Tables */
.table-wrap { overflow: auto; border-radius: 8px; }
table { width: 100%; border-collapse: collapse; white-space: nowrap; }
th, td { text-align: left; padding: 11px 12px; border-bottom: 1px solid var(--line); font-size: 13px; }
th { color: var(--muted); background: var(--th-bg); font-weight: 600; font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px; position: sticky; top: 0; }
td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
tr:hover td { background: var(--hover-row); }
tr:last-child td { border-bottom: 0; }

/* Status badges */
.status { font-size: 11.5px; padding: 4px 10px; border-radius: 20px; font-weight: 600; display: inline-block; background: var(--green-bg); color: var(--green); }
.status.pending { background: var(--orange-bg); color: var(--orange); }
.status.approved { background: var(--period-bg); color: var(--blue); }
.status.draft { background: var(--secondary-btn); color: var(--muted); }
.status.rejected { background: var(--red-bg); color: var(--red); }
.risk-badge { font-size: 11px; padding: 3px 9px; border-radius: 20px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
.risk-badge.critical { background: var(--red-bg); color: var(--red); }
.risk-badge.high { background: var(--orange-bg); color: var(--orange); }
.risk-badge.medium { background: var(--period-bg); color: var(--blue); }
.risk-badge.low { background: var(--green-bg); color: var(--green); }

/* Tabs */
.tabs { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 18px; padding-bottom: 2px; }
.tabs button { background: var(--secondary-btn); color: var(--secondary-btn-text); padding: 8px 14px; font-size: 13px; }
.tabs button.active { background: var(--blue); color: #fff; box-shadow: 0 2px 6px rgba(26,115,232,.3); }
.tabs button:hover:not(.active) { background: var(--secondary-btn-hover); }

/* Forms */
.form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.field label { display: block; font-size: 12px; color: var(--muted); font-weight: 600; margin-bottom: 6px; }
.field input, .field select, .field textarea { width: 100%; padding: 9px 12px; border: 1px solid var(--input-border); border-radius: var(--radius-sm); background: var(--input-bg); color: var(--text); font: inherit; transition: border-color .15s, box-shadow .15s; }
.field input:focus, .field select:focus, .field textarea:focus { outline: none; border-color: var(--blue); box-shadow: 0 0 0 3px rgba(26,115,232,.15); }
.field input[readonly] { background: var(--th-bg); color: var(--muted); }
.field textarea { min-height: 76px; resize: vertical; }
.inline-field { display: flex; gap: 6px; align-items: center; }
.wide { grid-column: 1 / -1; }
.actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; padding-top: 14px; border-top: 1px solid var(--line); flex-wrap: wrap; }

.muted { color: var(--muted); }
.notice { padding: 12px 16px; border-radius: var(--radius-sm); background: var(--notice-bg); color: var(--notice-color); margin-bottom: 16px; font-size: 13px; border-left: 3px solid var(--blue); display: flex; align-items: flex-start; gap: 10px; }
.notice.warn { background: var(--notice-warn-bg); color: var(--notice-warn-color); border-left-color: var(--orange); }
.notice.good { background: var(--green-bg); color: var(--green); border-left-color: var(--green); }

/* Report cards */
.report-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
.report { border: 1px solid var(--line); border-radius: var(--radius); padding: 18px; background: var(--surface); cursor: pointer; transition: all .15s ease; display: flex; flex-direction: column; gap: 6px; }
.report:hover { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(26,115,232,.1); transform: translateY(-1px); }
.report b { font-size: 14px; }
.report small { color: var(--muted); font-size: 12.5px; }
.report .report-icon { width: 36px; height: 36px; border-radius: 8px; background: var(--report-icon-bg); color: var(--blue); display: flex; align-items: center; justify-content: center; font-size: 16px; margin-bottom: 4px; }

.hidden { display: none !important; }
.footer { color: #94a3b8; font-size: 12px; text-align: center; padding: 28px 16px 8px; }

/* Search bar */
.search-bar { display: flex; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; align-items: center; }
.search-bar input { flex: 1; min-width: 200px; padding: 9px 14px; border: 1px solid var(--input-border); border-radius: var(--radius-sm); background: var(--input-bg); color: var(--text); font: inherit; }
.search-bar select { padding: 9px 12px; border: 1px solid var(--input-border); border-radius: var(--radius-sm); background: var(--input-bg); color: var(--text); font: inherit; }

/* Controls list */
.controls-list { list-style: none; }
.controls-list li { padding: 8px 0; display: flex; align-items: center; gap: 10px; font-size: 13.5px; border-bottom: 1px solid var(--line); }
.controls-list li:last-child { border-bottom: 0; }
.check-icon { width: 20px; height: 20px; border-radius: 50%; background: var(--green-bg); color: var(--green); display: flex; align-items: center; justify-content: center; font-size: 11px; flex-shrink: 0; }

/* Modal */
.modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,.55); z-index: 100; display: flex; align-items: center; justify-content: center; padding: 16px; }
.modal-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow-md); width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; padding: 24px; }
.modal-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--line); }
.modal-head h2 { margin: 0; font-size: 18px; }
.modal-close { background: transparent; border: 0; color: var(--muted); font-size: 20px; cursor: pointer; padding: 4px 8px; }
.modal-close:hover { color: var(--text); background: var(--hover-row); }

/* Payslip box */
.payslip-box { border: 1px solid var(--line); border-radius: 10px; padding: 20px; background: var(--th-bg); }
.payslip-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0; }
.payslip-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px; border-bottom: 1px dashed var(--line); }

/* Toast */
.toast { position: fixed; bottom: 28px; right: 28px; background: var(--toast-bg); color: #fff; padding: 14px 20px; border-radius: 10px; box-shadow: 0 8px 24px rgba(0,0,0,.35); font-size: 13.5px; z-index: 120; transform: translateY(80px); opacity: 0; transition: all .3s ease; max-width: 380px; }
.toast.show { transform: translateY(0); opacity: 1; }
.toast.success { background: #065f46; }
.toast.error { background: #991b1b; }

/* Charts */
.chart-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 4px; }
.chart-toolbar h2 { margin: 0; flex: 1; }
.chart-hint { font-size: 11px; color: var(--muted); margin-top: 6px; }
.chart-grid { display: grid; grid-template-columns: 1.4fr 1fr; gap: 18px; margin-bottom: 22px; }
.chart-box { position: relative; height: 280px; width: 100%; }
.chart-box.tall { height: 300px; }

/* Workflow diagram */
.workflow-flow { display: flex; align-items: stretch; gap: 9px; margin: 22px 0 12px; }
.wf-step { position: relative; flex: 1; min-width: 0; padding: 16px 12px 14px; border: 1px solid var(--line); border-radius: 11px; background: var(--surface); box-shadow: var(--shadow); text-align: center; }
.wf-step h3 { font-size: 13px; margin: 7px 0 5px; color: var(--text); }
.wf-step p { font-size: 11px; color: var(--muted); line-height: 1.45; min-height: 44px; }
.wf-step small { display: block; color: var(--blue); font-size: 10px; font-weight: 700; margin-top: 9px; }
.wf-number { position: absolute; top: 8px; left: 10px; font-size: 10px; font-weight: 800; color: var(--muted); }
.wf-icon { font-size: 24px; margin-top: 7px; }
.wf-arrow { display: flex; align-items: center; color: var(--blue); font-size: 20px; font-weight: 800; }
.wf-step.final { border-color: var(--green); background: var(--green-bg); }
.wf-branch { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 10px 0 18px; padding: 0 8%; }
.wf-branch-card { padding: 11px 14px; border-radius: 9px; display: flex; flex-direction: column; gap: 3px; font-size: 12px; }
.wf-branch-card.reject { background: var(--red-bg); color: var(--red); border: 1px solid var(--red); }
.wf-branch-card.pass { background: var(--green-bg); color: var(--green); border: 1px solid var(--green); }

/* Feature modules */
.feature-kpis, .v14-kpis { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin: 14px 0; }
.feature-kpi, .v14-kpi { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 15px; box-shadow: var(--shadow); }
.feature-kpi small, .v14-kpi small { display: block; color: var(--muted); margin-bottom: 6px; font-size: 12px; }
.feature-kpi strong, .v14-kpi strong { font-size: 1.3rem; display: block; }
.feature-grid, .v14-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.feature-form, .v14-form { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 11px; }
.feature-form label, .v14-form label { display: flex; flex-direction: column; gap: 5px; font-size: .84rem; color: var(--muted); font-weight: 600; }
.feature-form input, .feature-form select, .feature-form textarea,
.v14-form input, .v14-form select, .v14-form textarea { width: 100%; padding: 9px 10px; border: 1px solid var(--input-border); border-radius: 8px; background: var(--input-bg); color: var(--text); font: inherit; }
.feature-form .wide, .v14-form .wide { grid-column: 1 / -1; }
.feature-actions, .v14-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
.feature-note, .v14-note { padding: 11px 13px; border-radius: 9px; background: var(--notice-bg); color: var(--notice-color); font-size: .86rem; margin: 12px 0; }
.v14-flow { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
.v14-flow div { padding: 12px; border: 1px solid var(--line); border-radius: 10px; background: var(--surface); text-align: center; }
.v14-flow b { display: block; margin-bottom: 4px; font-size: 12.5px; }
.pill-warning { color: var(--orange); font-weight: 700; }
.pill-good { color: var(--green); font-weight: 700; }

/* Responsive */
@media (max-width: 1200px) { .workflow-flow { flex-wrap: wrap; } .wf-step { flex: 1 1 28%; } .wf-arrow { display: none; } }
@media (max-width: 1100px) { .cards, .feature-kpis, .v14-kpis { grid-template-columns: repeat(2, 1fr); } .grid2, .chart-grid, .feature-grid, .v14-grid { grid-template-columns: 1fr; } .report-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 860px) { .sidebar { position: fixed; left: 0; top: 0; bottom: 0; transform: translateX(-100%); } .sidebar.open { transform: translateX(0); } .menu-btn, .mobile-close { display: flex; } .quick-jump { max-width: 180px; } .breadcrumb, .period-badge { display: none; } }
@media (max-width: 640px) { .content { padding: 16px 12px; } .cards, .feature-kpis, .v14-kpis { grid-template-columns: 1fr 1fr; } .form-grid, .report-grid, .feature-form, .v14-form, .wf-branch, .payslip-grid { grid-template-columns: 1fr; } .v14-flow { grid-template-columns: repeat(2, 1fr); } .quick-jump { display: none; } .wf-branch { padding: 0; } }
@media print { .sidebar, .topbar, .toast, .head-actions, .actions, .search-bar, .chart-hint, .modal-close { display: none !important; } .content { padding: 0; } }
</style>
</head>
<body>
<div class="app">
  <div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar(false)"></div>
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div><div class="brand-title"><div class="logo">NW</div>NEXTWAVE</div><small>Financial Management System</small></div>
      <button class="mobile-close" onclick="toggleSidebar(false)" aria-label="Close menu">✕</button>
    </div>
    <nav class="nav" id="mainNav">
      <div class="nav-label">Workspace</div>
      <button class="active" data-page="dashboard"><span class="icon">▦</span>Dashboard</button>
      <div class="nav-label">Process & Controls</div>
      <button data-page="workflow"><span class="icon">⇢</span>Workflow Diagram</button>
      <div class="nav-label">Transactions</div>
      <button data-page="vouchers"><span class="icon">▤</span>Voucher Management</button>
      <button data-page="journal"><span class="icon">≡</span>Journal Entries</button>
      <div class="nav-label">People & Governance</div>
      <button data-page="hr"><span class="icon">👥</span>HR Management</button>
      <button data-page="payroll"><span class="icon">♙</span>Payroll & Benefits</button>
      <div class="nav-label">Operations & Treasury</div>
      <button data-page="receivables"><span class="icon">₱</span>Receivables & Payables</button>
      <button data-page="banking"><span class="icon">⇄</span>Bank & Cash Management</button>
      <button data-page="treasury"><span class="icon">◈</span>Treasury & Cash Control</button>
      <button data-page="checks"><span class="icon">▣</span>Check Register & Custody</button>
      <button data-page="subscriber"><span class="icon">⌁</span>Subscriber Revenue</button>
      <button data-page="budget"><span class="icon">▤</span>Budget & Forecast</button>
      <button data-page="assets"><span class="icon">◫</span>Fixed Assets & CAPEX</button>
      <button data-page="procurement"><span class="icon">🛒</span>Procurement & Purchasing</button>
      <button data-page="inventory"><span class="icon">▦</span>Inventory & Warehouse</button>
      <button data-page="branches"><span class="icon">⌖</span>Branches & Area Operators</button>
      <button data-page="projects"><span class="icon">⌁</span>Project Costing</button>
      <button data-page="financing"><span class="icon">🏦</span>Loans & Financing</button>
      <div class="nav-label">Accounting</div>
      <button data-page="accounts"><span class="icon">◎</span>Chart of Accounts</button>
      <button data-page="ledger"><span class="icon">▥</span>General Ledger</button>
      <button data-page="books"><span class="icon">▤</span>Books of Accounts</button>
      <button data-page="trial"><span class="icon">Σ</span>Trial Balance</button>
      <button data-page="financial"><span class="icon">▥</span>Financial Statements</button>
      <button data-page="ratios"><span class="icon">%</span>Ratios & Reports</button>
      <div class="nav-label">Tax & Compliance</div>
      <button data-page="tax"><span class="icon">₱</span>BIR Tax Center</button>
      <button data-page="compliance"><span class="icon">🛡️</span>Compliance & Regulatory</button>
      <button data-page="documents"><span class="icon">▤</span>Document Center</button>
      <button data-page="sales"><span class="icon">↗</span>Sales & Purchases</button>
      <button data-page="alphalist"><span class="icon">▧</span>Alphalist / SAWT / QAP</button>
      <div class="nav-label">Administration</div>
      <button data-page="settings"><span class="icon">⬡</span>Company & Settings</button>
      <button data-page="users"><span class="icon">⚙</span>Audit & Internal Controls</button>
    </nav>
    <div class="sidebar-footer">v2.0 · HR, Payroll, Compliance & Audit Suite</div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div class="topbar-left">
        <button class="menu-btn" onclick="toggleSidebar(true)" aria-label="Open menu">☰</button>
        <strong id="topTitle">Dashboard</strong>
        <span class="breadcrumb" id="breadcrumb">Overview</span>
      </div>
      <div class="quick-jump">
        <span class="qj-icon">🔍</span>
        <input type="search" id="quickJumpInput" placeholder="Jump to module (e.g. HR, Payroll, Compliance)..." autocomplete="off">
        <div class="qj-results hidden" id="quickJumpResults"></div>
      </div>
      <div class="user-area">
        <button class="theme-toggle" id="themeToggle" title="Toggle dark mode" aria-label="Toggle dark mode">🌙</button>
        <span class="period-badge" id="topbarPeriod">Period: December 2026</span>
        <span>Administrator</span>
        <div class="avatar">AD</div>
      </div>
    </header>

    <div class="content">
      <!-- 1. DASHBOARD -->
      <section id="dashboard" class="page">
        <div class="page-head">
          <div><h1>Financial Overview</h1><p>Centralized voucher, accounting, HR, payroll, compliance, and audit workspace.</p></div>
          <div class="head-actions">
            <button class="btn secondary" onclick="showPage('compliance')">Compliance Center</button>
            <button class="btn secondary" onclick="showPage('payroll')">Run Payroll</button>
            <button onclick="showPage('vouchers')">＋ Create Voucher</button>
          </div>
        </div>
        <div class="cards">
          <div class="card"><div class="metric-label">Total Vouchers <span class="metric-icon" style="background:var(--report-icon-bg);color:var(--blue)">▤</span></div><div class="metric" id="metricVouchers">0</div><div class="metric-note">Current accounting period</div><div class="metric-trend trend-up">Live persisted count</div></div>
          <div class="card"><div class="metric-label">For Accountant Review <span class="metric-icon" style="background:var(--orange-bg);color:var(--orange)">⏳</span></div><div class="metric" id="metricReview">0</div><div class="metric-note">Submitted / awaiting approval</div><div class="metric-trend trend-down">Action needed</div></div>
          <div class="card"><div class="metric-label">Posted Journal Entries <span class="metric-icon" style="background:var(--green-bg);color:var(--green)">✓</span></div><div class="metric" id="metricPostedJE">0</div><div class="metric-note">Posted to the general ledger</div><div class="metric-trend trend-up">Balanced double-entry</div></div>
          <div class="card"><div class="metric-label">Active Employees <span class="metric-icon" style="background:var(--period-bg);color:var(--purple)">👥</span></div><div class="metric" id="metricEmployees">0</div><div class="metric-note" id="metricComplianceNote">Compliance Score: 0%</div><div class="metric-trend trend-up">Synced with Payroll</div></div>
        </div>
        <div class="chart-grid">
          <div class="panel"><div class="chart-toolbar"><h2>Revenue vs Expenses <span class="muted" style="font-weight:500;font-size:12px">Last 6 months</span></h2><button type="button" class="btn secondary sm" onclick="resetChartZoom('revExp')">Reset zoom</button></div><div class="chart-box"><canvas id="chartRevenueExpense"></canvas></div><div class="chart-hint">Scroll to zoom · Drag to pan · Double-click or Reset to restore</div></div>
          <div class="panel"><h2>Voucher Status Mix <span class="muted" style="font-weight:500;font-size:12px">Live</span></h2><div class="chart-box"><canvas id="chartVoucherStatus"></canvas></div></div>
        </div>
        <div class="chart-grid">
          <div class="panel"><div class="chart-toolbar"><h2>Cash Flow Trend <span class="muted" style="font-weight:500;font-size:12px">Collections vs Disbursements</span></h2><button type="button" class="btn secondary sm" onclick="resetChartZoom('cashFlow')">Reset zoom</button></div><div class="chart-box"><canvas id="chartCashFlow"></canvas></div><div class="chart-hint">Scroll to zoom · Drag to pan · Double-click or Reset to restore</div></div>
          <div class="panel"><div class="chart-toolbar"><h2>Expense Breakdown</h2><button type="button" class="btn secondary sm" onclick="resetChartZoom('expense')">Reset zoom</button></div><div class="chart-box"><canvas id="chartExpenseBreakdown"></canvas></div><div class="chart-hint">Scroll to zoom · Drag to pan · Double-click or Reset to restore</div></div>
        </div>
        <div class="grid2">
          <div class="panel"><h2>Recent Vouchers <button class="btn secondary sm" onclick="showPage('vouchers')">View all</button></h2><div class="table-wrap"><table><thead><tr><th>Voucher No.</th><th>Type</th><th>Payee / Source</th><th class="num">Amount</th><th>Status</th></tr></thead><tbody id="recentRows"></tbody></table></div></div>
          <div class="panel"><h2>Governance & Controls (v2.0)</h2><ul class="controls-list"><li><span class="check-icon">✓</span> HR Masterlist → Live Payroll Sync</li><li><span class="check-icon">✓</span> TRAIN Law & Statutory Calculators</li><li><span class="check-icon">✓</span> BIR, SSS, SEC & LGU Compliance Tracker</li><li><span class="check-icon">✓</span> Live Audit Trail & CAPA Findings</li><li><span class="check-icon">✓</span> Segregation of Duties (SoD) Matrix</li><li><span class="check-icon">✓</span> Connected Voucher → JE → GL Posting</li></ul><div class="notice" style="margin-top:16px"><span>ℹ</span><span>v2.0 persists all HR, Payroll, Compliance, Audit, and Accounting records in localStorage.</span></div></div>
        </div>
      </section>

      <!-- 2. WORKFLOW DIAGRAM -->
      <section id="workflow" class="page hidden">
        <div class="page-head"><div><h1>Financial Process Workflow</h1><p>End-to-end transaction lifecycle, approval responsibilities, and accounting controls.</p></div><button onclick="showPage('vouchers')">＋ Create Voucher</button></div>
        <div class="notice"><strong>Recommended control:</strong> A transaction must not affect the General Ledger, trial balance, financial statements, or tax registers until it has passed the required approvals and accounting validation.</div>
        <div class="panel">
          <div class="panel-head"><div><h2>End-to-End Transaction Workflow</h2><p class="muted">From source document to reports and compliance outputs</p></div><span class="status">Standard workflow</span></div>
          <div class="workflow-flow">
            <div class="wf-step"><span class="wf-number">01</span><div class="wf-icon">📄</div><h3>Source Document</h3><p>Invoice, OR, SI, contract, payroll, receipt, or payment request</p><small>Originating dept</small></div><div class="wf-arrow">→</div>
            <div class="wf-step"><span class="wf-number">02</span><div class="wf-icon">✍️</div><h3>Voucher Encoding</h3><p>Select voucher type, enter party, amount, tax details, and attach evidence</p><small>Voucher Encoder</small></div><div class="wf-arrow">→</div>
            <div class="wf-step"><span class="wf-number">03</span><div class="wf-icon">🔎</div><h3>Initial Validation</h3><p>Check completeness, duplicate reference, period, arithmetic, and attachments</p><small>System checks</small></div><div class="wf-arrow">→</div>
            <div class="wf-step"><span class="wf-number">04</span><div class="wf-icon">🛡️</div><h3>Approval</h3><p>Approve, reject, or return with comments and recorded approver identity</p><small>Authorized Approver</small></div><div class="wf-arrow">→</div>
            <div class="wf-step"><span class="wf-number">05</span><div class="wf-icon">📚</div><h3>Accounting Review</h3><p>Assign accounts, validate VAT / withholding, and prepare balanced JE</p><small>Accountant</small></div>
          </div>
          <div class="wf-branch"><div class="wf-branch-card reject"><strong>Rejected / Incomplete</strong><span>Return to Encoder with reason → revise voucher → resubmit</span></div><div class="wf-branch-card pass"><strong>Approved and Validated</strong><span>Continue to posting authorization and ledger update</span></div></div>
          <div class="workflow-flow">
            <div class="wf-step"><span class="wf-number">06</span><div class="wf-icon">⚖️</div><h3>Posting Control</h3><p>Final review, debit-credit balance, open-period check, and authorization</p><small>Accounting Manager</small></div><div class="wf-arrow">→</div>
            <div class="wf-step"><span class="wf-number">07</span><div class="wf-icon">📒</div><h3>Books & Ledgers</h3><p>Post to General Journal, subsidiary records, and General Ledger</p><small>Posting engine</small></div><div class="wf-arrow">→</div>
            <div class="wf-step"><span class="wf-number">08</span><div class="wf-icon">📊</div><h3>Reports & Recon</h3><p>Trial balance, financial statements, AR/AP aging, and bank recon</p><small>Accounting / Mgmt</small></div><div class="wf-arrow">→</div>
            <div class="wf-step"><span class="wf-number">09</span><div class="wf-icon">🧾</div><h3>Tax & Compliance</h3><p>VAT and withholding registers, alphalists, return schedules, and filing</p><small>Tax Officer</small></div><div class="wf-arrow">→</div>
            <div class="wf-step final"><span class="wf-number">10</span><div class="wf-icon">🔐</div><h3>Close & Archive</h3><p>Period close, locked records, audit trail, backups, and retention</p><small>Manager / Admin</small></div>
          </div>
        </div>
      </section>

      <!-- 3. VOUCHER MANAGEMENT -->
      <section id="vouchers" class="page hidden">
        <div class="page-head"><div><h1>Voucher Management</h1><p>Create, approve, and post source transactions directly into Journal Entries & General Ledger.</p></div><div class="head-actions"><button class="btn secondary" onclick="exportVouchersCSV()">⇩ Export CSV</button></div></div>
        <div class="panel">
          <div class="tabs" id="voucherTabs">
            <button class="active" data-type="Cash Collection">Cash Collection</button><button data-type="Check Collection">Check Collection</button>
            <button data-type="Cash Disbursement">Cash Disbursement</button><button data-type="Check Disbursement">Check Disbursement</button>
            <button data-type="Petty Cash">Petty Cash</button><button data-type="Revolving Fund">Revolving Fund</button><button data-type="General Journal">General Journal</button>
          </div>
          <form id="voucherForm"><div class="form-grid">
            <div class="field"><label>Voucher Type</label><input id="vType" value="Cash Collection" readonly></div>
            <div class="field"><label>Voucher Number</label><input id="vNumber" readonly></div>
            <div class="field"><label>Transaction Date</label><input type="date" id="vDate" value="2026-12-23" required></div>
            <div class="field"><label>Payee / Customer / Supplier</label><input id="vParty" placeholder="Enter registered name" required></div>
            <div class="field"><label>TIN</label><input id="vTin" placeholder="000-000-000-000"></div>
            <div class="field"><label>Invoice / OR / Reference No.</label><input id="vRef" placeholder="Document reference"></div>
            <div class="field"><label>Payment Method</label><select id="vMethod"><option>Cash</option><option>Check</option><option>Bank Transfer</option><option>Petty Cash</option><option>Other</option></select></div>
            <div class="field"><label>VAT Classification</label><select id="vVat"><option>Not applicable</option><option>VATable 12%</option><option>Zero-rated</option><option>VAT-exempt</option><option>Non-VAT</option></select></div>
            <div class="field"><label>Gross Amount (₱)</label><div class="inline-field"><input type="number" id="vAmount" min="0" step=".01" placeholder="0.00" required><button type="button" class="btn secondary sm" onclick="calcVat12()">12% VAT</button></div></div>
            <div class="field"><label>Input / Output VAT (₱)</label><input type="number" id="vVatAmount" min="0" step=".01" placeholder="0.00"></div>
            <div class="field"><label>Withholding Tax (₱)</label><input type="number" id="vWt" min="0" step=".01" placeholder="0.00"></div>
            <div class="field"><label>ATC / Tax Code</label><input id="vAtc" placeholder="e.g. WI010, WC010"></div>
            <div class="field wide"><label>Description / Business Purpose</label><textarea id="vDesc" placeholder="Describe the transaction and its business purpose"></textarea></div>
          </div><div class="actions"><button type="button" class="btn secondary" id="btnSaveDraft">Save Draft</button><button class="btn" type="submit">Submit Voucher</button></div></form>
        </div>
        <div class="panel" style="margin-top:18px"><h2>Voucher Register</h2><div class="search-bar"><input type="search" id="voucherSearch" placeholder="Search by voucher no., payee, or type…"><select id="voucherStatusFilter"><option value="">All statuses</option><option value="Posted">Posted</option><option value="Approved">Approved</option><option value="Submitted">Submitted</option><option value="For review">For review</option><option value="Draft">Draft</option></select></div><div class="table-wrap"><table><thead><tr><th>Voucher No.</th><th>Date</th><th>Type</th><th>Payee / Source</th><th class="num">Amount</th><th class="num">VAT</th><th>Status</th><th>Action</th></tr></thead><tbody id="voucherRows"></tbody></table></div></div>
      </section>

      <!-- 4. JOURNAL ENTRIES -->
      <section id="journal" class="page hidden">
        <div class="page-head"><div><h1>Journal Entries</h1><p>Accountant review, account assignment, balancing, and posting.</p></div><button class="btn secondary" onclick="postAllApproved()">Post Approved Vouchers</button></div>
        <div class="panel"><div class="notice"><span>ℹ</span><span>Posted vouchers and payroll runs automatically generate balanced debit/credit journal lines and sync directly to the General Ledger.</span></div><div class="table-wrap"><table><thead><tr><th>Journal No.</th><th>Source Voucher</th><th>Date</th><th>Account</th><th class="num">Debit</th><th class="num">Credit</th><th>Status</th></tr></thead><tbody id="journalRows"></tbody><tfoot><tr style="background:var(--th-bg);font-weight:700"><td colspan="4">Total Journal Lines</td><td class="num" id="jeTotalDebit">₱0.00</td><td class="num" id="jeTotalCredit">₱0.00</td><td id="jeBalanceStatus">Balanced</td></tr></tfoot></table></div></div>
      </section>

      <!-- NEW: HR MANAGEMENT MODULE -->
      <section id="hr" class="page hidden">
        <div class="page-head">
          <div><h1>HR Management</h1><p>Employee masterlist, statutory IDs, leave & attendance tracking, and onboarding checklists.</p></div>
          <div class="head-actions">
            <button class="btn secondary" onclick="exportEmployeesCSV()">⇩ Export Masterlist CSV</button>
            <button type="button" onclick="toggleAddEmployeeForm()">＋ Add Employee</button>
          </div>
        </div>
        <div class="feature-kpis">
          <div class="feature-kpi"><small>Total Headcount</small><strong id="kpiHrTotal">0</strong><span>All employee records</span></div>
          <div class="feature-kpi"><small>Active Employees</small><strong id="kpiHrActive" class="pill-good">0</strong><span>Included in Payroll</span></div>
          <div class="feature-kpi"><small>Pending Leave Requests</small><strong id="kpiHrLeavePending" class="pill-warning">0</strong><span>Awaiting HR approval</span></div>
          <div class="feature-kpi"><small>Attendance Rate</small><strong id="kpiHrAttendance">96.8%</strong><span>Current period estimate</span></div>
        </div>

        <div class="panel hidden" id="addEmployeePanel" style="margin-bottom:16px">
          <h2>Add New Employee</h2>
          <form id="addEmployeeForm" class="form-grid">
            <div class="field"><label>Employee ID *</label><input id="empId" placeholder="e.g. EMP-009" required></div>
            <div class="field"><label>Full Name *</label><input id="empName" placeholder="Last, First MI" required></div>
            <div class="field"><label>Department *</label><select id="empDept"><option>Executive</option><option>Finance & Accounting</option><option>Network Operations</option><option>Sales & Marketing</option><option>HR & Admin</option><option>Field Support</option></select></div>
            <div class="field"><label>Position *</label><input id="empPos" placeholder="e.g. Network Technician" required></div>
            <div class="field"><label>Employment Type</label><select id="empType"><option>Regular</option><option>Probationary</option><option>Project-Based</option><option>Part-Time</option></select></div>
            <div class="field"><label>Hire Date *</label><input id="empHireDate" type="date" value="2026-12-23" required></div>
            <div class="field"><label>Basic Monthly Salary (₱) *</label><input id="empSalary" type="number" min="0" step="0.01" required placeholder="25000"></div>
            <div class="field"><label>SSS No.</label><input id="empSss" placeholder="34-0000000-0"></div>
            <div class="field"><label>PhilHealth No.</label><input id="empPhilHealth" placeholder="12-000000000-0"></div>
            <div class="field"><label>Pag-IBIG MID No.</label><input id="empPagibig" placeholder="1210-0000-0000"></div>
            <div class="field"><label>TIN</label><input id="empTin" placeholder="000-000-000-000"></div>
            <div class="field"><label>Status</label><select id="empStatus"><option>Active</option><option>On Leave</option><option>Resigned</option></select></div>
            <div class="wide actions" style="margin-top:4px;padding-top:12px"><button type="button" class="btn secondary" onclick="toggleAddEmployeeForm(false)">Cancel</button><button type="submit">Save Employee</button></div>
          </form>
        </div>

        <div class="tabs" id="hrTabs">
          <button class="active" data-hrtab="masterlist">Employee Masterlist</button>
          <button data-hrtab="leave">Leave & Attendance Tracker</button>
          <button data-hrtab="onboarding">Performance / Onboarding Checklist</button>
        </div>

        <div id="hrtab-masterlist" class="hrtab-panel">
          <div class="panel">
            <div class="search-bar">
              <input type="search" id="hrSearch" placeholder="Search by ID, name, department, or position…">
              <select id="hrStatusFilter"><option value="">All statuses</option><option value="Active">Active</option><option value="On Leave">On Leave</option><option value="Resigned">Resigned</option></select>
            </div>
            <div class="table-wrap"><table><thead><tr><th>Emp ID</th><th>Name</th><th>Department</th><th>Position</th><th>Type</th><th>Hire Date</th><th class="num">Basic Salary</th><th>Statutory IDs (SSS/PH/TIN)</th><th>Status</th><th>Action</th></tr></thead><tbody id="hrEmployeeRows"></tbody></table></div>
          </div>
        </div>

        <div id="hrtab-leave" class="hrtab-panel hidden">
          <div class="feature-grid">
            <div class="panel">
              <h2>Submit Leave Request</h2>
              <form id="leaveForm" class="feature-form">
                <label>Employee<select id="leaveEmpId" required></select></label>
                <label>Leave Type<select id="leaveType"><option>Vacation</option><option>Sick</option><option>Emergency</option><option>Leave Without Pay</option></select></label>
                <label>Start Date<input id="leaveStart" type="date" value="2026-12-28" required></label>
                <label>End Date<input id="leaveEnd" type="date" value="2026-12-29" required></label>
                <label class="wide">Reason / Notes<input id="leaveReason" placeholder="Brief reason for leave" required></label>
                <div class="wide feature-actions"><button type="submit">Submit Request</button><button type="reset" class="btn secondary">Clear</button></div>
              </form>
            </div>
            <div class="panel">
              <h2>Attendance Snapshot</h2>
              <ul class="controls-list">
                <li><span class="check-icon">✓</span> Biometric / Daily Time Record (DTR) synced</li>
                <li><span class="check-icon">✓</span> Holiday & Overtime rules configured (PH Labor Code)</li>
                <li><span class="check-icon">✓</span> Leave Without Pay auto-flagged for Payroll deduction</li>
              </ul>
              <div class="notice" style="margin-top:14px"><span>ℹ</span><span>Approving a leave request updates the Audit Trail automatically.</span></div>
            </div>
          </div>
          <div class="panel" style="margin-top:16px">
            <h2>Leave Request Register</h2>
            <div class="table-wrap"><table><thead><tr><th>Ref</th><th>Employee</th><th>Type</th><th>Dates</th><th>Days</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead><tbody id="hrLeaveRows"></tbody></table></div>
          </div>
        </div>

        <div id="hrtab-onboarding" class="hrtab-panel hidden">
          <div class="panel">
            <h2>Onboarding & Compliance Checklist</h2>
            <div class="table-wrap"><table><thead><tr><th>Task</th><th>Owner</th><th>Category</th><th>Status</th><th>Action</th></tr></thead><tbody id="hrOnboardingRows"></tbody></table></div>
          </div>
        </div>
      </section>

      <!-- ENHANCED: PAYROLL & BENEFITS -->
      <section id="payroll" class="page hidden">
        <div class="page-head">
          <div><h1>Payroll & Employee Benefits</h1><p>Dynamically linked to HR Employee Masterlist with SSS, PhilHealth, Pag-IBIG, and TRAIN Law tax estimators.</p></div>
          <div class="head-actions">
            <button class="btn secondary" onclick="exportPayrollCSV()">⇩ Export Register CSV</button>
            <button class="btn green" onclick="postPayrollToGL()">✓ Post Payroll to JE & Voucher</button>
          </div>
        </div>
        <div class="feature-kpis">
          <div class="feature-kpi"><small>Active Employees</small><strong id="kpiPayCount">0</strong><span>Pulled from HR Masterlist</span></div>
          <div class="feature-kpi"><small>Gross Payroll</small><strong id="kpiPayGross">₱0.00</strong><span>Basic + OT + Allowances</span></div>
          <div class="feature-kpi"><small>Total Statutory Deductions</small><strong id="kpiPayDed" class="pill-warning">₱0.00</strong><span>SSS + PH + Pag-IBIG + Tax</span></div>
          <div class="feature-kpi"><small>Net Pay Disbursed</small><strong id="kpiPayNet" class="pill-good">₱0.00</strong><span>Take-home total</span></div>
        </div>
        <div class="panel" style="margin-bottom:16px">
          <div class="panel-head">
            <h2>Interactive Payroll Run Calculator</h2>
            <div class="inline-field">
              <select id="payPeriod" style="padding:8px 12px;border:1px solid var(--input-border);border-radius:8px;background:var(--input-bg);color:var(--text)">
                <option value="Monthly — Dec 2026">Monthly — Dec 2026</option>
                <option value="Dec 16–31, 2026 (2nd Half)">Dec 16–31, 2026 (2nd Half)</option>
                <option value="Dec 1–15, 2026 (1st Half)">Dec 1–15, 2026 (1st Half)</option>
              </select>
              <button type="button" onclick="runPayroll()">▶ Run Payroll</button>
            </div>
          </div>
          <div class="notice"><span>ℹ</span><span>Estimates use PH statutory formulas: <strong>SSS</strong> (4.5% EE / 9.5% ER est., capped), <strong>PhilHealth</strong> (5% total split 50/50), <strong>Pag-IBIG</strong> (₱200 cap EE/ER), and <strong>BIR Withholding Tax</strong> (TRAIN Law monthly table estimate).</span></div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Employee</th>
                  <th>Position</th>
                  <th class="num">Basic Pay</th>
                  <th class="num">OT / Allowance</th>
                  <th class="num">Other Ded.</th>
                  <th class="num">Gross Pay</th>
                  <th class="num">SSS (EE)</th>
                  <th class="num">PhilHealth</th>
                  <th class="num">Pag-IBIG</th>
                  <th class="num">BIR Tax</th>
                  <th class="num">Net Pay</th>
                  <th>Payslip</th>
                </tr>
              </thead>
              <tbody id="payrollRows"></tbody>
            </table>
          </div>
        </div>
      </section>

      <!-- 5. RECEIVABLES & PAYABLES -->
      <section id="receivables" class="page hidden">
        <div class="page-head"><div><h1>Receivables & Payables</h1><p>Track customer balances, supplier obligations, due dates, collections, and payment commitments.</p></div><button class="btn secondary" onclick="exportArApCSV()">⇩ Export CSV</button></div>
        <div class="feature-kpis"><div class="feature-kpi"><small>Accounts Receivable</small><strong>₱425,000.00</strong><span class="pill-warning">₱82,000 overdue</span></div><div class="feature-kpi"><small>Accounts Payable</small><strong>₱186,500.00</strong><span>₱54,000 due this week</span></div><div class="feature-kpi"><small>Collections this month</small><strong>₱318,000.00</strong><span class="pill-good">+8.4% vs prior month</span></div><div class="feature-kpi"><small>Supplier payments</small><strong>₱142,750.00</strong><span>Current month</span></div></div>
        <div class="feature-grid">
          <div class="panel"><h2>Record Receivable / Payable</h2><form id="arApForm" class="feature-form"><label>Entry type<select id="arType"><option>Customer Receivable</option><option>Supplier Payable</option></select></label><label>Customer / Supplier<input id="arParty" required placeholder="Business or account name"></label><label>Reference / Invoice No.<input id="arRef" required placeholder="INV-0001"></label><label>Transaction date<input id="arDate" type="date" value="2026-12-23"></label><label>Due date<input id="arDue" type="date" value="2026-12-31"></label><label>Amount (₱)<input id="arAmount" type="number" min="0.01" step="0.01" required placeholder="0.00"></label><div class="wide feature-actions"><button type="submit">＋ Add to Register</button><button class="btn secondary" type="reset">Clear</button></div></form></div>
          <div class="panel"><h2>Receivable Aging</h2><div class="table-wrap"><table><thead><tr><th>Aging bucket</th><th class="num">Amount</th><th>Action</th></tr></thead><tbody><tr><td>Current</td><td class="num">₱248,000.00</td><td class="pill-good">Monitor</td></tr><tr><td>1–30 days</td><td class="num">₱95,000.00</td><td>Follow up</td></tr><tr><td>31–60 days</td><td class="num">₱52,000.00</td><td class="pill-warning">Urgent</td></tr><tr><td>61–90 days</td><td class="num">₱21,000.00</td><td class="pill-warning">Escalate</td></tr><tr><td>Over 90 days</td><td class="num">₱9,000.00</td><td class="pill-warning">Review</td></tr></tbody></table></div></div>
        </div>
        <div class="panel" style="margin-top:16px"><div class="panel-head"><h2>AR / AP Register</h2><input id="arSearch" placeholder="Search party or reference..." style="max-width:260px;padding:7px 10px;border:1px solid var(--input-border);border-radius:8px;background:var(--input-bg);color:var(--text)"></div><div class="table-wrap"><table><thead><tr><th>Type</th><th>Party</th><th>Reference</th><th>Date</th><th>Due</th><th class="num">Amount</th><th>Status</th></tr></thead><tbody id="arRows"></tbody></table></div></div>
      </section>

      <!-- 6. BANKING -->
      <section id="banking" class="page hidden">
        <div class="page-head"><div><h1>Bank & Cash Management</h1><p>Monitor bank accounts, cash position, statement imports, and reconciliation differences.</p></div><button onclick="showToast('Bank statement import is ready for API integration.')">⇧ Import Statement</button></div>
        <div class="feature-kpis"><div class="feature-kpi"><small>Total bank balance</small><strong>₱1,245,800.00</strong><span>Illustrative</span></div><div class="feature-kpi"><small>Book balance</small><strong>₱1,218,300.00</strong><span>As of Dec 23</span></div><div class="feature-kpi"><small>Unreconciled items</small><strong>12</strong><span class="pill-warning">Needs review</span></div><div class="feature-kpi"><small>Difference</small><strong>₱27,500.00</strong><span class="pill-warning">Unmatched</span></div></div>
        <div class="feature-grid">
          <div class="panel"><h2>Reconciliation Workspace</h2><div class="feature-form"><label>Bank account<select><option>Security Bank — Operating</option><option>Cash on Hand</option><option>GCash Business</option></select></label><label>Statement date<input type="date" value="2026-12-23"></label><label>Statement ending balance<input id="bkStmt" type="number" value="1245800" step=".01"></label><label>Book ending balance<input id="bkBook" type="number" value="1218300" step=".01"></label></div><div class="feature-actions"><button type="button" onclick="calcBankDiff()">Calculate Difference</button><button type="button" class="btn secondary" onclick="showToast('Reconciliation saved as draft.')">Save Draft</button></div><div class="feature-note" id="bkDiffMsg">Control: unreconciled differences must be investigated before finalizing.</div></div>
          <div class="panel"><h2>Cash Position by Account</h2><div class="table-wrap"><table><thead><tr><th>Account</th><th class="num">Book balance</th><th>Last reconciled</th></tr></thead><tbody><tr><td>Security Bank — Operating</td><td class="num">₱925,000.00</td><td>Nov 30, 2026</td></tr><tr><td>GCash Business</td><td class="num">₱218,300.00</td><td>Nov 30, 2026</td></tr><tr><td>Cash on Hand</td><td class="num">₱75,000.00</td><td>Dec 20, 2026</td></tr></tbody></table></div></div>
        </div>
      </section>

      <!-- 7. TREASURY & CASH CONTROL -->
      <section id="treasury" class="page hidden">
        <div class="page-head"><div><h1>Treasury & Cash Control Center</h1><p>Manage liquidity, bank reconciliation, fund transfers, scheduled payments, and petty cash across Nextwave.</p></div></div>
        <div class="feature-kpis"><div class="feature-kpi"><small>Verified available cash</small><strong>₱1,254,000.00</strong><span>Consolidated</span></div><div class="feature-kpi"><small>Transfers in transit</small><strong>₱25,000.00</strong><span class="pill-warning">Pending</span></div><div class="feature-kpi"><small>Payments due in 7 days</small><strong>₱86,500.00</strong><span>Commitments</span></div><div class="feature-kpi"><small>Petty cash outstanding</small><strong>₱12,500.00</strong><span>For liquidation</span></div></div>
        <div class="feature-grid">
          <div class="panel"><h2>Bank Reconciliation Workspace</h2><form id="treasuryReconForm" class="feature-form"><label>Bank / account<select id="trReconBank"><option>Security Bank — Operating</option><option>GCash Business</option></select></label><label>Statement ending date<input id="trReconDate" type="date" value="2026-12-23" required></label><label>Statement ending balance (₱)<input id="trStatementBal" type="number" min="0" step=".01" required placeholder="0.00"></label><label>Book balance (₱)<input id="trBookBal" type="number" min="0" step=".01" required placeholder="0.00"></label><label>Prepared by<input id="trReconBy" required placeholder="Treasury staff"></label><label>Statement ref<input id="trStatementRef" placeholder="Statement ID"></label></form><div class="feature-actions"><button type="button" onclick="calculateTreasuryRecon()">Calculate Difference</button><button type="button" class="btn secondary" onclick="saveTreasuryRecon()">Save Recon Draft</button></div><div id="trReconResult" class="feature-note">Enter statement and book balances to calculate the difference.</div></div>
          <div class="panel"><h2>Record Fund Transfer</h2><form id="treasuryTransferForm" class="feature-form"><label>Transfer date<input id="trTransferDate" type="date" value="2026-12-23" required></label><label>From account<select id="trFrom"><option>Security Bank — Operating</option><option>GCash Business</option><option>Cash on Hand</option></select></label><label>To account<select id="trTo"><option>GCash Business</option><option>Security Bank — Operating</option><option>Cash on Hand</option></select></label><label>Amount (₱)<input id="trTransferAmount" type="number" min=".01" step=".01" required></label><label>Reference number<input id="trTransferRef" required placeholder="Bank ref"></label><label>Prepared by<input id="trTransferBy" required placeholder="Name"></label><div class="wide feature-actions"><button type="submit">Record Transfer</button></div></form></div>
          <div class="panel"><h2>Payment Schedule</h2><form id="treasuryPaymentForm" class="feature-form"><label>Payee / supplier<input id="trPayee" required placeholder="Supplier"></label><label>Category<select id="trPayCat"><option>Supplier</option><option>Payroll</option><option>Loan amortization</option><option>Utilities</option><option>Taxes</option></select></label><label>Due date<input id="trDueDate" type="date" value="2026-12-30" required></label><label>Amount (₱)<input id="trPayAmount" type="number" min=".01" step=".01" required></label><label>Reference<input id="trPayRef" placeholder="Voucher / INV"></label><label>Priority<select id="trPriority"><option>Normal</option><option>High</option><option>Critical</option></select></label><div class="wide feature-actions"><button type="submit">Add Scheduled Payment</button></div></form></div>
          <div class="panel"><h2>Petty Cash Control</h2><form id="treasuryPettyForm" class="feature-form"><label>Date<input id="trPettyDate" type="date" value="2026-12-23" required></label><label>Type<select id="trPettyType"><option>Disbursement</option><option>Replenishment</option><option>Cash advance</option><option>Liquidation return</option></select></label><label>Custodian<input id="trCustodian" required placeholder="Employee"></label><label>Amount (₱)<input id="trPettyAmount" type="number" min=".01" step=".01" required></label><label>Purpose<input id="trPettyPurpose" required placeholder="Transportation, supplies"></label><label>Receipt / ref<input id="trPettyRef" placeholder="OR / ref"></label><div class="wide feature-actions"><button type="submit">Record Petty Cash</button></div></form></div>
        </div>
        <div class="panel" style="margin-top:16px"><h2>Upcoming Cash Commitments</h2><div class="table-wrap"><table><thead><tr><th>Due date</th><th>Payee</th><th>Category</th><th>Ref</th><th class="num">Amount</th><th>Priority</th><th>Status</th></tr></thead><tbody id="treasuryPaymentRows"></tbody></table></div></div>
        <div class="feature-grid" style="margin-top:16px">
          <div class="panel"><h2>Fund Transfer Register</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>From</th><th>To</th><th>Ref</th><th class="num">Amount</th><th>Status</th></tr></thead><tbody id="treasuryTransferRows"></tbody></table></div></div>
          <div class="panel"><h2>Petty Cash Activity</h2><div class="table-wrap"><table><thead><tr><th>Date</th><th>Custodian</th><th>Type</th><th>Purpose</th><th class="num">Amount</th><th>Ref</th></tr></thead><tbody id="treasuryPettyRows"></tbody></table></div></div>
        </div>
      </section>

      <!-- 8. CHECK REGISTER -->
      <section id="checks" class="page hidden">
        <div class="page-head"><div><h1>Check Register & Custody Management</h1><p>Control incoming checks received and outgoing checks released with duplicate prevention per bank.</p></div></div>
        <div class="v14-kpis"><div class="v14-kpi"><small>Received checks on hand</small><strong>₱125,000.00</strong><span>Not yet deposited</span></div><div class="v14-kpi"><small>For clearing / deposit</small><strong>₱85,000.00</strong><span class="pill-warning">Pending clearing</span></div><div class="v14-kpi"><small>Issued checks outstanding</small><strong>₱210,000.00</strong><span>Not yet cleared</span></div><div class="v14-kpi"><small>Checks returned / voided</small><strong>₱0.00</strong><span>Clean</span></div></div>
        <div class="v14-grid">
          <div class="panel"><h2>Record Check Received</h2><form id="checkInForm" class="v14-form"><label>Check number<input id="inNo" required placeholder="001246"></label><label>Issuing bank<input id="inBank" required placeholder="Bank name"></label><label>Drawer / issuer<input id="inDrawer" required placeholder="Payer name"></label><label>Amount (₱)<input id="inAmount" type="number" min="0.01" step=".01" required></label><label>Date received<input id="inReceived" type="date" value="2026-12-23" required></label><label>Check date<input id="inDate" type="date" value="2026-12-23" required></label><label>Receipt / reference<input id="inRef" placeholder="OR / CR ref"></label><label>Received by<input id="inBy" required placeholder="Employee"></label><label class="wide">Status<select id="inStatus"><option>Received - On Hand</option><option>Deposited - Clearing</option><option>Cleared</option><option>Returned / Dishonored</option><option>Voided</option></select></label><div class="wide v14-actions"><button type="submit">＋ Add Received Check</button><button type="reset" class="btn secondary">Clear</button></div></form></div>
          <div class="panel"><h2>Record Check Released</h2><form id="checkOutForm" class="v14-form"><label>Check number<input id="outNo" required placeholder="000875"></label><label>Company bank account<select id="outBank"><option>Company Bank Account 1</option><option>Company Bank Account 2</option></select></label><label>Payee<input id="outPayee" required placeholder="Supplier / payee"></label><label>Amount (₱)<input id="outAmount" type="number" min="0.01" step=".01" required></label><label>Check date<input id="outDate" type="date" value="2026-12-23" required></label><label>Release date<input id="outRelease" type="date" value="2026-12-23" required></label><label>Voucher / ref<input id="outRef" required placeholder="CV-2026-xxxx"></label><label>Prepared / Approved<input id="outPrepared" required placeholder="Treasury / GM"></label><label>Released to<input id="outRecipient" required placeholder="Recipient"></label><label>Status<select id="outStatus"><option>Prepared - For Approval</option><option>Approved - For Release</option><option>Released - Outstanding</option><option>Cleared</option><option>Stopped</option><option>Voided</option></select></label><div class="wide v14-actions"><button type="submit">＋ Add Released Check</button><button type="reset" class="btn secondary">Clear</button></div></form></div>
        </div>
        <div class="panel" style="margin-top:15px"><div class="panel-head"><h2>Received Check Register</h2><div style="display:flex;gap:8px"><input id="checkInSearch" placeholder="Search check / issuer" style="padding:7px 10px;border:1px solid var(--input-border);border-radius:8px;background:var(--input-bg);color:var(--text)"><button class="btn secondary sm" onclick="exportChecksCSV('in')">⇩ CSV</button></div></div><div class="table-wrap"><table><thead><tr><th>Check No.</th><th>Bank</th><th>Drawer</th><th>Received</th><th>Check Date</th><th class="num">Amount</th><th>Ref</th><th>By</th><th>Status</th></tr></thead><tbody id="checkInRows"></tbody></table></div></div>
        <div class="panel" style="margin-top:15px"><div class="panel-head"><h2>Released Check Register</h2><div style="display:flex;gap:8px"><input id="checkOutSearch" placeholder="Search check / payee" style="padding:7px 10px;border:1px solid var(--input-border);border-radius:8px;background:var(--input-bg);color:var(--text)"><button class="btn secondary sm" onclick="exportChecksCSV('out')">⇩ CSV</button></div></div><div class="table-wrap"><table><thead><tr><th>Check No.</th><th>Bank Account</th><th>Payee</th><th>Check Date</th><th>Release</th><th class="num">Amount</th><th>Voucher</th><th>By</th><th>To</th><th>Status</th></tr></thead><tbody id="checkOutRows"></tbody></table></div></div>
      </section>

      <!-- 9. SUBSCRIBER REVENUE -->
      <section id="subscriber" class="page hidden">
        <div class="page-head"><div><h1>Subscriber Revenue & Collections</h1><p>Recurring ISP subscriptions, service invoices, and collection reconciliation.</p></div></div>
        <div class="feature-kpis"><div class="feature-kpi"><small>Active subscribers</small><strong>1,250</strong><span>Illustrative</span></div><div class="feature-kpi"><small>Monthly recurring revenue</small><strong>₱1,087,500</strong><span>Sample plan mix</span></div><div class="feature-kpi"><small>Collections this month</small><strong>₱842,300</strong><span class="pill-good">77.4% of MRR</span></div><div class="feature-kpi"><small>Past due accounts</small><strong>86</strong><span class="pill-warning">Follow-up</span></div></div>
        <div class="feature-grid">
          <div class="panel"><h2>Subscriber Collection Entry</h2><form id="subscriberForm" class="feature-form"><label>Subscriber ID<input id="subId" required placeholder="NW-000123"></label><label>Subscriber name<input id="subName" required placeholder="Customer name"></label><label>Billing period<input type="month" id="subPeriod" value="2026-12"></label><label>Plan / package<select id="subPlan"><option value="799">Residential 35 Mbps — ₱799</option><option value="999">Residential 60 Mbps — ₱999</option><option value="1099">Residential 90 Mbps — ₱1,099</option><option value="1199">WFH 100 Mbps — ₱1,199</option><option value="1399">WFH 200 Mbps — ₱1,399</option><option value="1699">SME 300 Mbps — ₱1,699</option></select></label><label>Amount collected (₱)<input id="subPaid" type="number" min="0" step=".01" required></label><label>Payment channel<select id="subChannel"><option>GCash</option><option>Bank Transfer</option><option>Cash</option><option>Check</option><option>Authorized Collection Partner</option></select></label><div class="wide feature-actions"><button type="submit">Record Collection</button><button type="reset" class="btn secondary">Clear</button></div></form></div>
          <div class="panel"><h2>Revenue Recognition Control</h2><ol style="padding-left:18px;font-size:13px;line-height:1.7"><li>Import approved subscriber billing batch.</li><li>Validate subscriber, service period, plan, and discounts.</li><li>Reconcile collections against bank / e-wallet settlement.</li><li>Post revenue and receivables per accounting policy.</li><li>Review aging, uncollected accounts, and service credits.</li></ol></div>
        </div>
        <div class="panel" style="margin-top:16px"><h2>Recent Subscriber Collections</h2><div class="table-wrap"><table><thead><tr><th>Subscriber ID</th><th>Name</th><th>Period</th><th class="num">Plan fee</th><th class="num">Collected</th><th>Channel</th></tr></thead><tbody id="subRows"></tbody></table></div></div>
      </section>

      <!-- 10. BUDGET -->
      <section id="budget" class="page hidden">
        <div class="page-head"><div><h1>Budget & Financial Forecast</h1><p>Annual and monthly budgets, commitments, and cash projections.</p></div></div>
        <div class="feature-kpis"><div class="feature-kpi"><small>Annual operating budget</small><strong>₱8,400,000</strong><span>FY 2027</span></div><div class="feature-kpi"><small>Actual year-to-date</small><strong>₱6,125,000</strong><span>73% utilized</span></div><div class="feature-kpi"><small>Open commitments</small><strong>₱485,000</strong><span>Approved PRs</span></div><div class="feature-kpi"><small>Remaining budget</small><strong>₱1,790,000</strong><span class="pill-good">Within plan</span></div></div>
        <div class="feature-grid">
          <div class="panel"><h2>Budget Allocation</h2><div class="table-wrap"><table><thead><tr><th>Cost center</th><th class="num">Annual budget</th><th class="num">Actual</th><th>Utilization</th></tr></thead><tbody><tr><td>Network Operations</td><td class="num">₱3,000,000</td><td class="num">₱2,280,000</td><td>76%</td></tr><tr><td>Sales & Marketing</td><td class="num">₱1,200,000</td><td class="num">₱760,000</td><td>63%</td></tr><tr><td>General & Admin</td><td class="num">₱1,500,000</td><td class="num">₱1,210,000</td><td>81%</td></tr><tr><td>CAPEX / Expansion</td><td class="num">₱2,700,000</td><td class="num">₱1,875,000</td><td>69%</td></tr></tbody></table></div></div>
          <div class="panel"><h2>Cash Forecast Assumptions</h2><form id="forecastForm" class="feature-form"><label>Opening cash balance<input id="fcCash" type="number" value="1200000"></label><label>Expected monthly collections<input id="fcIn" type="number" value="950000"></label><label>Expected monthly payments<input id="fcOut" type="number" value="780000"></label><label>Forecast months<select id="fcMonths"><option>3</option><option selected>6</option><option>12</option></select></label><div class="wide feature-actions"><button type="submit">Generate Forecast</button></div></form><div id="forecastResult" class="feature-note">Enter assumptions and generate a simple cash projection.</div></div>
        </div>
      </section>

      <!-- 12. FIXED ASSETS -->
      <section id="assets" class="page hidden">
        <div class="page-head">
          <div><h1>Fixed Assets & CAPEX</h1><p>Track network infrastructure, office equipment, asset custody, depreciation, and expansion projects.</p></div>
          <div class="head-actions">
            <button class="btn secondary" onclick="exportAssetsCSV()">⇩ Export CSV</button>
            <button type="button" onclick="toggleAddAssetForm()">＋ Register Asset</button>
          </div>
        </div>
        <div class="feature-kpis">
          <div class="feature-kpi"><small>Gross asset cost</small><strong id="kpiAssetGross">₱0.00</strong><span>Persisted register</span></div>
          <div class="feature-kpi"><small>Accumulated depreciation</small><strong id="kpiAssetDep">₱0.00</strong><span>Sample / tracked</span></div>
          <div class="feature-kpi"><small>Net book value</small><strong id="kpiAssetNBV">₱0.00</strong><span class="pill-good">Live NBV</span></div>
          <div class="feature-kpi"><small>Registered assets</small><strong id="kpiAssetCount">0</strong><span>In service / active</span></div>
        </div>
        <div class="panel hidden" id="addAssetPanel" style="margin-bottom:16px">
          <h2>Register New Fixed Asset</h2>
          <form id="addAssetForm" class="feature-form">
            <label>Asset ID *<input id="assetId" required placeholder="e.g. NW-FA-0005"></label>
            <label>Description *<input id="assetDesc" required placeholder="e.g. Fusion Splicer Machine"></label>
            <label>Category<select id="assetCat"><option>Network Equipment</option><option>Office Equipment</option><option>Power Equipment</option><option>Tools & Field Gear</option><option>Vehicles</option></select></label>
            <label>Custodian / Location *<input id="assetLoc" required placeholder="e.g. NOC / Field Team 1"></label>
            <label>Acquisition Cost (₱) *<input id="assetCost" type="number" min="0.01" step=".01" required></label>
            <label>Accumulated Depr. (₱)<input id="assetDep" type="number" min="0" step=".01" value="0"></label>
            <label>Status<select id="assetStatus"><option>In service</option><option>Under maintenance</option><option>In storage</option><option>For disposal</option></select></label>
            <label>Serial / Asset Tag<input id="assetSerial" placeholder="Optional serial number"></label>
            <div class="wide feature-actions"><button type="button" class="btn secondary" onclick="toggleAddAssetForm(false)">Cancel</button><button type="submit">Save Asset</button></div>
          </form>
        </div>
        <div class="feature-grid">
          <div class="panel"><h2>Asset Register</h2><div class="table-wrap"><table><thead><tr><th>Asset ID</th><th>Description</th><th>Category</th><th>Location</th><th class="num">Cost</th><th class="num">NBV</th><th>Status</th></tr></thead><tbody id="assetRows"></tbody></table></div></div>
          <div class="panel"><h2>Capital Project Tracker</h2><div class="table-wrap"><table><thead><tr><th>Project</th><th class="num">Budget</th><th class="num">Committed</th><th>Stage</th></tr></thead><tbody><tr><td>Barangay FTTH Expansion</td><td class="num">₱1,200,000</td><td class="num">₱450,000</td><td>Procurement</td></tr><tr><td>NOC Equipment Upgrade</td><td class="num">₱650,000</td><td class="num">₱385,000</td><td>Implementation</td></tr><tr><td>Solar Backup Deployment</td><td class="num">₱300,000</td><td class="num">₱120,000</td><td>Planning</td></tr></tbody></table></div></div>
        </div>
      </section>

      <!-- 13. PROCUREMENT -->
      <section id="procurement" class="page hidden">
        <div class="page-head"><div><h1>Procurement & Purchasing</h1><p>Purchase requests, canvassing, PO issuance, receiving, and 3-way matching.</p></div><div class="head-actions"><button class="btn secondary" onclick="exportProcurementCSV()">⇩ Export CSV</button></div></div>
        <div class="v14-kpis">
          <div class="v14-kpi"><small>Pending PR / Canvass</small><strong id="kpiPrPending">0</strong><span>Awaiting approval</span></div>
          <div class="v14-kpi"><small>Open Purchase Orders</small><strong id="kpiPoOpen">₱0.00</strong><span>Committed spend</span></div>
          <div class="v14-kpi"><small>Received / Completed</small><strong id="kpiPrReceived">0</strong><span class="pill-good">Ready for 3-way match</span></div>
          <div class="v14-kpi"><small>Total PR/PO Records</small><strong id="kpiPrTotal">0</strong><span>Persisted</span></div>
        </div>
        <div class="v14-grid">
          <div class="panel"><h2>Purchase Request</h2><form id="prForm" class="v14-form"><label>Department<select id="prDept"><option>Network Operations</option><option>Admin & Finance</option><option>Sales & Marketing</option><option>NOC</option></select></label><label>Requested by<input id="prBy" required placeholder="Employee name"></label><label>Item / service<input id="prItem" required placeholder="Fiber cable, router"></label><label>Quantity<input id="prQty" type="number" min="1" value="1"></label><label>Estimated unit cost (₱)<input id="prCost" type="number" min="0" step=".01" required></label><label>Required date<input type="date" value="2026-12-30"></label><div class="wide v14-actions"><button type="submit">Submit Purchase Request</button><button type="reset" class="btn secondary">Clear</button></div></form></div>
          <div class="panel"><h2>Procurement Control Workflow</h2><div class="v14-flow"><div><b>1. Request</b><small>Dept</small></div><div><b>2. Canvass</b><small>Purchasing</small></div><div><b>3. Approve</b><small>Approver</small></div><div><b>4. Issue PO</b><small>Purchasing</small></div><div><b>5. Receive</b><small>Warehouse</small></div><div><b>6. Match</b><small>3-way</small></div><div><b>7. Voucher</b><small>Accounting</small></div><div><b>8. Pay</b><small>Treasury</small></div></div></div>
        </div>
        <div class="panel" style="margin-top:15px"><h2>Purchase Request & PO Register</h2><div class="table-wrap"><table><thead><tr><th>PR / PO No.</th><th>Department</th><th>Description</th><th class="num">Amount</th><th>Status</th><th>Action</th></tr></thead><tbody id="prRows"></tbody></table></div></div>
      </section>

      <!-- 14. INVENTORY -->
      <section id="inventory" class="page hidden">
        <div class="page-head"><div><h1>Inventory & Warehouse Management</h1><p>Stock levels, warehouse movements, serial numbers, and reorder alerts.</p></div><div class="head-actions"><button class="btn secondary" onclick="exportInventoryCSV()">⇩ Export CSV</button></div></div>
        <div class="v14-kpis">
          <div class="v14-kpi"><small>Active SKUs</small><strong id="kpiInvSkus">0</strong><span>Across warehouses</span></div>
          <div class="v14-kpi"><small>Low-stock alerts</small><strong class="pill-warning" id="kpiInvLow">0</strong><span>Reorder required</span></div>
          <div class="v14-kpi"><small>Available items</small><strong class="pill-good" id="kpiInvAvail">0</strong><span>In stock</span></div>
          <div class="v14-kpi"><small>Total movements</small><strong id="kpiInvTotal">0</strong><span>Stock ledger rows</span></div>
        </div>
        <div class="v14-grid">
          <div class="panel"><h2>Record Stock Movement</h2><form id="stockForm" class="v14-form"><label>Movement type<select id="stockType"><option>Stock In / Receiving</option><option>Stock Out / Issuance</option><option>Transfer</option><option>Return to Stock</option></select></label><label>Item / SKU<input id="stockSku" required placeholder="FIBER-DROP-1C"></label><label>Description<input id="stockDesc" required placeholder="1-core drop cable"></label><label>Quantity<input id="stockQty" type="number" min="1" required></label><label>Warehouse<select id="stockWh"><option>Main Warehouse</option><option>NOC Store</option><option>Field Team Stock</option></select></label><label>Reference<input id="stockRef" placeholder="RR / RIS no."></label><div class="wide v14-actions"><button type="submit">Record Movement</button><button type="reset" class="btn secondary">Clear</button></div></form></div>
          <div class="panel"><h2>Inventory Controls</h2><ul style="padding-left:18px;font-size:13px;line-height:1.7"><li>Unique SKU and item master for each material.</li><li>Multiple warehouses and custodian locations.</li><li>Serial / MAC / ONU tracking for equipment.</li><li>Reorder point alerts & physical count variance.</li></ul></div>
        </div>
        <div class="panel" style="margin-top:15px"><h2>Stock Ledger</h2><div class="table-wrap"><table><thead><tr><th>SKU</th><th>Item</th><th>Warehouse</th><th>On hand</th><th>Reorder</th><th>Unit cost</th><th>Status</th></tr></thead><tbody id="stockRows"></tbody></table></div></div>
      </section>

      <!-- 15. BRANCHES & AO -->
      <section id="branches" class="page hidden">
        <div class="page-head"><div><h1>Branches & Area Operator Accounting</h1><p>Consolidate collections, remittances, and AO performance across barangays.</p></div></div>
        <div class="v14-kpis"><div class="v14-kpi"><small>Active service areas</small><strong>4</strong><span>Locations</span></div><div class="v14-kpi"><small>Reported collections</small><strong>₱685,400</strong><span>MTD</span></div><div class="v14-kpi"><small>Remittances pending</small><strong>₱42,500</strong><span class="pill-warning">Reconcile</span></div><div class="v14-kpi"><small>Active subscribers</small><strong>1,250</strong><span>All areas</span></div></div>
        <div class="panel"><h2>Area Operator Daily Remittance</h2><form id="aoForm" class="v14-form"><label>Area / barangay<select id="aoArea"><option>Barangay 171</option><option>Barangay 175</option><option>Barangay 176</option><option>Barangay 179</option></select></label><label>Area Operator<input id="aoName" required placeholder="AO name"></label><label>Collection date<input id="aoDate" type="date" value="2026-12-23"></label><label>Subscribers billed<input id="aoBilled" type="number" min="0" value="0"></label><label>Amount collected (₱)<input id="aoCollected" type="number" min="0" step=".01" required></label><label>Amount remitted (₱)<input id="aoRemit" type="number" min="0" step=".01" required></label><div class="wide v14-actions"><button type="submit">Submit Remittance Report</button></div></form></div>
        <div class="panel" style="margin-top:15px"><h2>Area Performance & Reconciliation</h2><div class="table-wrap"><table><thead><tr><th>Area</th><th class="num">Subscribers</th><th class="num">Collections</th><th class="num">Remitted</th><th class="num">Variance</th><th>KPI</th><th>Status</th></tr></thead><tbody id="aoRows"></tbody></table></div></div>
      </section>

      <!-- 16. PROJECT COSTING -->
      <section id="projects" class="page hidden">
        <div class="page-head"><div><h1>Project Costing & Network Expansion</h1><p>Track project budgets, materials issued, labor, and contractors.</p></div></div>
        <div class="v14-kpis"><div class="v14-kpi"><small>Active projects</small><strong>7</strong><span>Network & solar</span></div><div class="v14-kpi"><small>Approved budgets</small><strong>₱3,850,000</strong><span>Combined</span></div><div class="v14-kpi"><small>Actual costs</small><strong>₱2,185,000</strong><span>Posted</span></div><div class="v14-kpi"><small>Remaining</small><strong>₱1,665,000</strong><span class="pill-good">43% left</span></div></div>
        <div class="v14-grid">
          <div class="panel"><h2>Project Cost Breakdown</h2><div class="table-wrap"><table><thead><tr><th>Category</th><th class="num">Budget</th><th class="num">Actual</th><th class="num">Variance</th></tr></thead><tbody><tr><td>Fiber & materials</td><td class="num">₱1,250,000</td><td class="num">₱785,000</td><td class="num">₱465,000</td></tr><tr><td>Equipment / OLT / ONU</td><td class="num">₱1,000,000</td><td class="num">₱640,000</td><td class="num">₱360,000</td></tr><tr><td>Labor & contractors</td><td class="num">₱850,000</td><td class="num">₱495,000</td><td class="num">₱355,000</td></tr><tr><td>Permits / other</td><td class="num">₱750,000</td><td class="num">₱265,000</td><td class="num">₱485,000</td></tr></tbody></table></div></div>
          <div class="panel"><h2>Project Cost Capture</h2><form id="projectCostForm" class="v14-form"><label>Project<select><option>Barangay 171 FTTH Expansion</option><option>Barangay 175 FTTH Expansion</option><option>NOC Upgrade</option><option>Solar Backup Deployment</option></select></label><label>Cost type<select><option>Materials</option><option>Labor</option><option>Contractor</option><option>Permits</option></select></label><label>Reference<input required placeholder="Voucher / PO"></label><label>Amount (₱)<input id="projectCost" type="number" min="0.01" step=".01" required></label><div class="wide v14-actions"><button type="submit">Add Project Cost</button></div></form><div id="projectCostMsg" class="v14-note">Every cost should trace to an approved source document.</div></div>
        </div>
      </section>

      <!-- 17. LOANS & FINANCING -->
      <section id="financing" class="page hidden">
        <div class="page-head"><div><h1>Loans & Financing Management</h1><p>Monitor loan drawdowns, principal, interest, amortization schedules, and covenants.</p></div></div>
        <div class="v14-kpis"><div class="v14-kpi"><small>Outstanding principal</small><strong>₱1,000,000</strong><span>Illustrative</span></div><div class="v14-kpi"><small>Monthly amortization</small><strong>₱32,500</strong><span>Estimate</span></div><div class="v14-kpi"><small>Next due date</small><strong>Jan 15, 2027</strong><span class="pill-warning">Upcoming</span></div><div class="v14-kpi"><small>Interest YTD</small><strong>₱68,400</strong><span>Accrued</span></div></div>
        <div class="v14-grid">
          <div class="panel"><h2>Loan Register</h2><div class="table-wrap"><table><thead><tr><th>Lender</th><th>Facility</th><th class="num">Principal</th><th class="num">Outstanding</th><th>Maturity</th></tr></thead><tbody><tr><td>Sample Lending Institution</td><td>Business expansion</td><td class="num">₱1,000,000</td><td class="num">₱1,000,000</td><td>Per agreement</td></tr></tbody></table></div></div>
          <div class="panel"><h2>Financing Controls</h2><ul style="padding-left:18px;font-size:13px;line-height:1.7"><li>Loan agreement and board resolution on file.</li><li>Principal / interest split per amortization.</li><li>Current vs non-current liability classification.</li><li>Reconcile lender statements to GL.</li></ul></div>
        </div>
      </section>

      <!-- 19. CHART OF ACCOUNTS -->
      <section id="accounts" class="page hidden">
        <div class="page-head"><div><h1>Chart of Accounts</h1><p>Maintain account codes, classifications, and financial statement mapping.</p></div><div class="head-actions"><button type="button" onclick="toggleAddAccountForm()">＋ Add Account</button></div></div>
        <div class="panel hidden" id="addAccountPanel" style="margin-bottom:16px">
          <h2>New Account</h2>
          <form id="addAccountForm" class="form-grid">
            <div class="field"><label>Account Code *</label><input id="coaCode" placeholder="e.g. 5400" required></div>
            <div class="field"><label>Account Name *</label><input id="coaName" placeholder="e.g. Marketing Expense" required></div>
            <div class="field"><label>Classification *</label><select id="coaClass" onchange="suggestAccountDefaults()"><option value="Asset">Asset</option><option value="Liability">Liability</option><option value="Equity">Equity</option><option value="Income">Income</option><option value="Expense">Expense</option></select></div>
            <div class="field"><label>Normal Balance *</label><select id="coaBalance"><option value="Debit">Debit</option><option value="Credit">Credit</option></select></div>
            <div class="field"><label>Statement Mapping *</label><select id="coaMapping"><option value="Financial Position">Financial Position</option><option value="Comprehensive Income">Comprehensive Income</option></select></div>
            <div class="wide actions" style="margin-top:4px;padding-top:12px"><button type="button" class="btn secondary" onclick="toggleAddAccountForm(false)">Cancel</button><button type="submit">Save Account</button></div>
          </form>
        </div>
        <div class="panel"><div class="search-bar"><input type="search" id="coaSearch" placeholder="Search accounts by code or name…"></div><div class="table-wrap"><table><thead><tr><th>Account Code</th><th>Account Name</th><th>Classification</th><th>Normal Balance</th><th>Statement Mapping</th></tr></thead><tbody id="coaRows"></tbody></table></div></div>
      </section>

      <!-- 20. GENERAL LEDGER -->
      <section id="ledger" class="page hidden">
        <div class="page-head"><div><h1>General Ledger</h1><p>Drill down from account balances to posted journal entries and source vouchers.</p></div><button class="btn secondary" onclick="window.print()">Print</button></div>
        <div class="panel"><div class="form-grid" style="margin-bottom:16px"><div class="field"><label>Filter Account</label><select id="ledgerAccountFilter" onchange="renderJournalsAndLedger()"><option value="">All Accounts</option></select></div><div class="field"><label>From</label><input type="date" value="2026-12-01"></div><div class="field"><label>To</label><input type="date" value="2026-12-31"></div></div><div class="table-wrap"><table><thead><tr><th>Date</th><th>Reference</th><th>Account</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead><tbody id="ledgerRows"></tbody></table></div></div>
      </section>

      <!-- 21. BOOKS OF ACCOUNTS -->
      <section id="books" class="page hidden">
        <div class="page-head"><div><h1>Books of Accounts</h1><p>Maintain chronological books and subsidiary records from posted transactions.</p></div></div>
        <div class="report-grid">
          <div class="report" onclick="showPage('journal')"><div class="report-icon">≡</div><b>General Journal</b><small>Chronological journal entries</small></div>
          <div class="report" onclick="showPage('vouchers')"><div class="report-icon">↗</div><b>Cash Receipts Book</b><small>Cash and check collections</small></div>
          <div class="report" onclick="showPage('vouchers')"><div class="report-icon">↙</div><b>Cash Disbursements Book</b><small>Cash and check payments</small></div>
          <div class="report" onclick="showPage('treasury')"><div class="report-icon">₱</div><b>Petty Cash Book</b><small>Petty cash activity</small></div>
          <div class="report" onclick="showPage('ledger')"><div class="report-icon">▥</div><b>General Ledger</b><small>Account-level balances</small></div>
          <div class="report" onclick="showPage('receivables')"><div class="report-icon">▤</div><b>Subsidiary Ledgers</b><small>Customer and supplier details</small></div>
        </div>
      </section>

      <!-- 22. TRIAL BALANCE -->
      <section id="trial" class="page hidden">
        <div class="page-head"><div><h1>Trial Balance</h1><p>Unadjusted, adjusted, and post-closing balanced trial balance.</p></div><div class="head-actions"><button class="btn secondary" onclick="exportTrialCSV()">⇩ Export CSV</button><button class="btn secondary" onclick="window.print()">Print</button></div></div>
        <div class="panel"><div class="tabs"><button class="active">Unadjusted</button><button>Adjusted</button><button>Post-Closing</button></div><div class="notice good"><span>✓</span><span>Balanced: Total Debits (₱1,135,000.00) equal Total Credits (₱1,135,000.00).</span></div><div class="table-wrap"><table><thead><tr><th>Account Code</th><th>Account Name</th><th class="num">Debit</th><th class="num">Credit</th></tr></thead><tbody id="tbRows"><tr><td>1000</td><td>Cash and Cash Equivalents</td><td class="num">₱428,300.00</td><td class="num">—</td></tr><tr><td>1100</td><td>Accounts Receivable</td><td class="num">₱120,000.00</td><td class="num">—</td></tr><tr><td>2000</td><td>Accounts Payable</td><td class="num">—</td><td class="num">₱85,000.00</td></tr><tr><td>3000</td><td>Capital Stock</td><td class="num">—</td><td class="num">₱200,000.00</td></tr><tr><td>4000</td><td>Service Revenue</td><td class="num">—</td><td class="num">₱850,000.00</td></tr><tr><td>5000</td><td>Operating Expenses</td><td class="num">₱520,000.00</td><td class="num">—</td></tr><tr><td>5100</td><td>Office Supplies Expense</td><td class="num">₱18,200.00</td><td class="num">—</td></tr><tr><td>5200</td><td>Professional Fees</td><td class="num">₱48,500.00</td><td class="num">—</td></tr><tr style="background:var(--th-bg);font-weight:700"><td colspan="2"><b>Total</b></td><td class="num"><b>₱1,135,000.00</b></td><td class="num"><b>₱1,135,000.00</b></td></tr></tbody></table></div></div>
      </section>

      <!-- 23. FINANCIAL STATEMENTS -->
      <section id="financial" class="page hidden">
        <div class="page-head"><div><h1>Financial Statements</h1><p>Generate reports by period using posted accounting records.</p></div><button class="btn secondary" onclick="window.print()">Print Reports</button></div>
        <div class="report-grid">
          <div class="report" onclick="showToast('Statement of Financial Position preview ready.')"><div class="report-icon">▥</div><b>Statement of Financial Position</b><small>Assets, liabilities, and equity</small></div>
          <div class="report" onclick="showToast('Statement of Comprehensive Income preview ready.')"><div class="report-icon">📈</div><b>Statement of Comprehensive Income</b><small>Revenue, expenses, and profit or loss</small></div>
          <div class="report" onclick="showToast('Statement of Cash Flows preview ready.')"><div class="report-icon">💰</div><b>Statement of Cash Flows</b><small>Operating, investing, and financing</small></div>
          <div class="report" onclick="showToast('Statement of Changes in Equity preview ready.')"><div class="report-icon">⇄</div><b>Statement of Changes in Equity</b><small>Capital and retained earnings</small></div>
          <div class="report" onclick="showToast('Notes and schedules ready.')"><div class="report-icon">📝</div><b>Notes and Supporting Schedules</b><small>Account breakdowns and disclosures</small></div>
          <div class="report" onclick="showToast('Comparative statements ready.')"><div class="report-icon">📊</div><b>Comparative Statements</b><small>Monthly, quarterly, and annual</small></div>
        </div>
      </section>

      <!-- 24. RATIOS & REPORTS -->
      <section id="ratios" class="page hidden">
        <div class="page-head"><div><h1>Management Reports & Financial Ratios</h1><p>Liquidity, profitability, leverage, and efficiency metrics from sample period balances.</p></div><button class="btn secondary" onclick="window.print()">Export / Print</button></div>
        <div class="tabs" id="ratioTabs"><button class="active" data-rtab="overview">Ratio Overview</button><button data-rtab="trends">Ratio Trends</button><button data-rtab="mgmt">Management Reports</button><button data-rtab="variance">Budget vs Actual</button></div>
        <div id="rtab-overview" class="rtab-panel">
          <div class="cards"><div class="card"><div class="metric-label">Current Ratio</div><div class="metric">2.15</div><div class="metric-trend trend-up">Healthy (&gt; 1.5)</div></div><div class="card"><div class="metric-label">Net Profit Margin</div><div class="metric">18.4%</div><div class="metric-trend trend-up">↑ 1.2 pts</div></div><div class="card"><div class="metric-label">Debt-to-Equity</div><div class="metric">0.42</div><div class="metric-trend">Conservative</div></div><div class="card"><div class="metric-label">Return on Equity</div><div class="metric">22.1%</div><div class="metric-trend trend-up">Strong return</div></div></div>
          <div class="panel" style="margin-bottom:18px">
            <h2>Liquidity Ratios</h2>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Ratio</th><th>Formula</th><th class="num">Value</th><th>Benchmark</th></tr></thead>
                <tbody>
                  <tr><td><b>Current Ratio</b></td><td class="muted">Current Assets ÷ Current Liabilities</td><td class="num">2.15</td><td>&gt; 1.5</td></tr>
                  <tr><td><b>Quick Ratio</b></td><td class="muted">(Cash + AR) ÷ Current Liabilities</td><td class="num">1.68</td><td>&gt; 1.0</td></tr>
                  <tr><td><b>Cash Ratio</b></td><td class="muted">Cash ÷ Current Liabilities</td><td class="num">0.95</td><td>&gt; 0.5</td></tr>
                  <tr><td><b>Working Capital</b></td><td class="muted">Current Assets − Current Liabilities</td><td class="num">₱185,000</td><td>Positive</td></tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="panel" style="margin-bottom:18px">
            <h2>Profitability Ratios</h2>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Ratio</th><th class="num">Value</th><th>Assessment</th></tr></thead>
                <tbody>
                  <tr><td>Gross Profit Margin</td><td class="num">42.5%</td><td><span class="status">Strong</span></td></tr>
                  <tr><td>Operating Margin</td><td class="num">24.8%</td><td><span class="status">Strong</span></td></tr>
                  <tr><td>Net Profit Margin</td><td class="num">18.4%</td><td><span class="status">Strong</span></td></tr>
                  <tr><td>Return on Assets (ROA)</td><td class="num">14.2%</td><td><span class="status">Good</span></td></tr>
                  <tr><td>Return on Equity (ROE)</td><td class="num">22.1%</td><td><span class="status">Strong</span></td></tr>
                </tbody>
              </table>
            </div>
          </div>
          <div class="panel">
            <h2>Leverage &amp; Efficiency</h2>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Ratio</th><th class="num">Value</th><th>Assessment</th></tr></thead>
                <tbody>
                  <tr><td>Debt-to-Equity</td><td class="num">0.42</td><td><span class="status">Conservative</span></td></tr>
                  <tr><td>Debt Ratio</td><td class="num">0.30</td><td><span class="status">Low risk</span></td></tr>
                  <tr><td>Interest Coverage</td><td class="num">8.5×</td><td><span class="status">Strong</span></td></tr>
                  <tr><td>Asset Turnover</td><td class="num">1.35×</td><td><span class="status">Good</span></td></tr>
                  <tr><td>AR Turnover (days)</td><td class="num">32 days</td><td><span class="status">Healthy</span></td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div id="rtab-trends" class="rtab-panel hidden"><div class="chart-grid"><div class="panel"><h2>Profitability Trend</h2><div class="chart-box"><canvas id="chartRatioProfit"></canvas></div></div><div class="panel"><h2>Liquidity Trend</h2><div class="chart-box"><canvas id="chartRatioLiquidity"></canvas></div></div></div><div class="panel"><h2>ROE vs ROA</h2><div class="chart-box tall"><canvas id="chartRatioReturns"></canvas></div></div></div>
        <div id="rtab-mgmt" class="rtab-panel hidden">
          <div class="report-grid">
            <div class="report" onclick="showToast('Executive Summary ready.')"><div class="report-icon">📋</div><b>Executive Summary</b><small>High-level P&amp;L, cash, and KPI snapshot for leadership</small></div>
            <div class="report" onclick="showToast('Departmental Expenses ready.')"><div class="report-icon">🏢</div><b>Departmental Expenses</b><small>Cost center breakdown and period comparison</small></div>
            <div class="report" onclick="showToast('Cash Position ready.')"><div class="report-icon">💰</div><b>Cash Position</b><small>Bank balances, projected inflows and outflows</small></div>
            <div class="report" onclick="showToast('AR Aging Analysis ready.')"><div class="report-icon">📅</div><b>AR Aging Analysis</b><small>Receivables by aging bucket and customer</small></div>
            <div class="report" onclick="showToast('AP Aging Analysis ready.')"><div class="report-icon">📤</div><b>AP Aging Analysis</b><small>Payables by aging bucket and supplier</small></div>
            <div class="report" onclick="showToast('KPI Scorecard ready.')"><div class="report-icon">🎯</div><b>KPI Scorecard</b><small>Target vs actual for key operating metrics</small></div>
          </div>
          <div class="panel" style="margin-top:18px">
            <h2>Sample AR Aging (illustrative)</h2>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Customer</th><th class="num">Current</th><th class="num">1–30</th><th class="num">31–60</th><th class="num">61–90</th><th class="num">&gt; 90</th><th class="num">Total</th></tr></thead>
                <tbody>
                  <tr><td>Acme Trading Corp</td><td class="num">₱45,000</td><td class="num">₱12,000</td><td class="num">—</td><td class="num">—</td><td class="num">—</td><td class="num"><b>₱57,000</b></td></tr>
                  <tr><td>Beta Solutions Inc.</td><td class="num">₱28,000</td><td class="num">₱8,500</td><td class="num">₱5,000</td><td class="num">—</td><td class="num">—</td><td class="num"><b>₱41,500</b></td></tr>
                  <tr><td>Gamma Enterprises</td><td class="num">₱15,000</td><td class="num">—</td><td class="num">₱6,500</td><td class="num">₱3,200</td><td class="num">₱1,800</td><td class="num"><b>₱26,500</b></td></tr>
                  <tr style="background:var(--th-bg);font-weight:700"><td><b>Total</b></td><td class="num"><b>₱88,000</b></td><td class="num"><b>₱20,500</b></td><td class="num"><b>₱11,500</b></td><td class="num"><b>₱3,200</b></td><td class="num"><b>₱1,800</b></td><td class="num"><b>₱125,000</b></td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div id="rtab-variance" class="rtab-panel hidden">
          <div class="panel" style="margin-bottom:18px"><h2>Budget vs Actual</h2><div class="chart-box"><canvas id="chartBudgetActual"></canvas></div></div>
          <div class="panel">
            <h2>Variance Summary</h2>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Line Item</th><th class="num">Budget</th><th class="num">Actual</th><th class="num">Variance</th><th class="num">%</th></tr></thead>
                <tbody>
                  <tr><td>Service Revenue</td><td class="num">₱800,000</td><td class="num">₱850,000</td><td class="num" style="color:var(--green)">+₱50,000</td><td class="num" style="color:var(--green)">+6.3%</td></tr>
                  <tr><td>Operating Expenses</td><td class="num">₱500,000</td><td class="num">₱520,000</td><td class="num" style="color:var(--red)">+₱20,000</td><td class="num" style="color:var(--red)">+4.0%</td></tr>
                  <tr><td>Professional Fees</td><td class="num">₱40,000</td><td class="num">₱48,500</td><td class="num" style="color:var(--red)">+₱8,500</td><td class="num" style="color:var(--red)">+21.3%</td></tr>
                  <tr><td>Office Supplies</td><td class="num">₱20,000</td><td class="num">₱18,200</td><td class="num" style="color:var(--green)">−₱1,800</td><td class="num" style="color:var(--green)">−9.0%</td></tr>
                  <tr style="background:var(--th-bg);font-weight:700"><td><b>Net Income (est.)</b></td><td class="num"><b>₱140,000</b></td><td class="num"><b>₱156,400</b></td><td class="num" style="color:var(--green)"><b>+₱16,400</b></td><td class="num" style="color:var(--green)"><b>+11.7%</b></td></tr>
                </tbody>
              </table>
            </div>
            <div class="notice" style="margin-top:16px;margin-bottom:0"><span>ℹ</span><span>Illustrative figures only. Live variance reports require budget masters and posted actuals.</span></div>
          </div>
        </div>
      </section>

      <!-- 18. DOCUMENT CENTER -->
      <section id="documents" class="page hidden">
        <div class="page-head"><div><h1>Document Center & Compliance Calendar</h1><p>Central index for vouchers, invoices, contracts, permits, and tax filings.</p></div></div>
        <div class="v14-kpis"><div class="v14-kpi"><small>Indexed documents</small><strong>1,284</strong><span>Count</span></div><div class="v14-kpi"><small>Pending validation</small><strong>18</strong><span>Review</span></div><div class="v14-kpi"><small>Upcoming deadlines</small><strong>6</strong><span class="pill-warning">Next 30 days</span></div><div class="v14-kpi"><small>Expiring permits</small><strong>3</strong><span>Renewal</span></div></div>
        <div class="v14-grid">
          <div class="panel"><h2>Document Index</h2><div class="table-wrap"><table><thead><tr><th>Doc ID</th><th>Category</th><th>Reference</th><th>Owner</th><th>Status</th></tr></thead><tbody><tr><td>DOC-0001</td><td>Corporate</td><td>SEC registration</td><td>Admin</td><td><span class="status">Verified</span></td></tr><tr><td>DOC-0002</td><td>Tax</td><td>BIR registration</td><td>Accounting</td><td><span class="status">Verified</span></td></tr><tr><td>DOC-0003</td><td>Financing</td><td>Loan agreement</td><td>Treasury</td><td><span class="status pending">Review</span></td></tr></tbody></table></div></div>
          <div class="panel"><h2>Compliance Calendar</h2><div class="table-wrap"><table><thead><tr><th>Obligation</th><th>Responsible</th><th>Status</th></tr></thead><tbody><tr><td>Monthly withholding review</td><td>Accountant</td><td>Scheduled</td></tr><tr><td>Quarterly VAT (2550Q)</td><td>Tax Officer</td><td>Scheduled</td></tr><tr><td>Annual GIS filing</td><td>Corp Sec</td><td>Scheduled</td></tr></tbody></table></div></div>
        </div>
      </section>

      <!-- 26. SALES & PURCHASES -->
      <section id="sales" class="page hidden">
        <div class="page-head"><div><h1>Sales & Purchase Registers</h1><p>Invoice-level records sourced from vouchers and approved documents.</p></div></div>
        <div class="tabs" id="salesTabs"><button class="active">Sales Register</button><button>Purchase Register</button><button>VAT Sales</button><button>VAT Purchases</button><button>SLSP</button></div>
        <div class="panel"><div class="table-wrap"><table><thead><tr><th>Date</th><th>Invoice No.</th><th>TIN</th><th>Customer / Supplier</th><th>VAT Type</th><th class="num">Net Amount</th><th class="num">VAT</th></tr></thead><tbody><tr><td>2026-12-01</td><td>SI-000125</td><td>000-000-000-000</td><td>Acme Trading Corp</td><td>VATable</td><td class="num">₱100,000.00</td><td class="num">₱12,000.00</td></tr><tr><td>2026-12-10</td><td>SI-000127</td><td>987-654-321-000</td><td>Beta Solutions Inc.</td><td>Zero-rated</td><td class="num">₱50,000.00</td><td class="num">₱0.00</td></tr></tbody></table></div></div>
      </section>

      <!-- 27. ALPHALIST -->
      <section id="alphalist" class="page hidden">
        <div class="page-head"><div><h1>Alphalist, SAWT & QAP</h1><p>Payee-level withholding schedules from validated transaction records.</p></div></div>
        <div class="report-grid"><div class="report" onclick="showToast('QAP export ready.')"><div class="report-icon">📋</div><b>QAP</b><small>Quarterly Alphalist of Payees</small></div><div class="report" onclick="showToast('SAWT export ready.')"><div class="report-icon">📊</div><b>SAWT</b><small>Summary Alphalist of Withholding Taxes</small></div><div class="report" onclick="showToast('Annual EWT ready.')"><div class="report-icon">📅</div><b>Annual Alphalist – EWT</b><small>Expanded withholding tax payees</small></div></div>
      </section>

      <!-- 28. COMPANY & SETTINGS -->
      <section id="settings" class="page hidden">
        <div class="page-head"><div><h1>Company Setup & Settings</h1><p>Persisted to localStorage automatically when saved.</p></div><button class="btn" id="btnSaveSettings" type="button">Save Changes</button></div>
        <div class="tabs" id="settingsTabs"><button class="active" data-stab="company">Company Information</button><button data-stab="accounting">Accounting</button><button data-stab="tax">Tax & BIR</button><button data-stab="numbering">Voucher Numbering</button><button data-stab="system">System Preferences</button></div>
        <div id="stab-company" class="stab-panel"><div class="panel"><h2>Legal Entity Profile & Signatories</h2><div class="form-grid"><div class="field wide"><label>Registered Company Name</label><input id="coName"></div><div class="field"><label>TIN</label><input id="coTin"></div><div class="field"><label>RDO Code</label><input id="coRdo"></div><div class="field"><label>Current Period</label><input id="coPeriod"></div><div class="field"><label>President / CEO</label><input id="coCeo"></div><div class="field"><label>Treasurer</label><input id="coTreasurer"></div><div class="field"><label>Chief Accountant</label><input id="coAccountant"></div></div></div></div>
        <div id="stab-accounting" class="stab-panel hidden"><div class="panel"><h2>Fiscal & Accounting Controls</h2><p class="muted">Calendar year, PHP base currency, PFRS for SMEs.</p></div></div>
        <div id="stab-tax" class="stab-panel hidden"><div class="panel"><h2>Tax & BIR Defaults</h2><p class="muted">VAT-registered (12%), EWT default ATC WI010 (5%).</p></div></div>
        <div id="stab-numbering" class="stab-panel hidden"><div class="panel"><h2>Document Number Series</h2><p class="muted">Prefixes: CRV, CCV, CDV, CKDV, PCDV, RFDV, GJV, JE, PR, PO.</p></div></div>
        <div id="stab-system" class="stab-panel hidden"><div class="panel"><h2>Data & Backup</h2><div class="notice warn"><span>⚠</span><span>Resetting demo data will clear all locally saved records.</span></div><button type="button" class="btn danger" onclick="resetDemoData()">↺ Reset Demo Data</button></div></div>
      </section>

      <!-- ENHANCED: AUDIT & INTERNAL CONTROLS (formerly users) -->
      <section id="users" class="page hidden">
        <div class="page-head">
          <div><h1>Audit & Internal Controls</h1><p>Live audit trail, CAPA findings register, and Segregation of Duties (SoD) matrix.</p></div>
          <div class="head-actions"><button class="btn secondary" onclick="exportAuditCSV()">⇩ Export Audit Trail CSV</button></div>
        </div>
        <div class="feature-kpis">
          <div class="feature-kpi"><small>Total Audit Events</small><strong id="kpiAuditTotal">0</strong><span>Live persisted log</span></div>
          <div class="feature-kpi"><small>High-Risk / Critical Actions</small><strong id="kpiAuditHigh" class="pill-warning">0</strong><span>Flagged for review</span></div>
          <div class="feature-kpi"><small>Open Audit Findings</small><strong id="kpiAuditOpen">0</strong><span>CAPA items pending</span></div>
          <div class="feature-kpi"><small>Control Pass Rate</small><strong id="kpiAuditPass" class="pill-good">92%</strong><span>Internal controls</span></div>
        </div>
        <div class="tabs" id="auditTabs">
          <button class="active" data-atab="trail">Live Audit Trail</button>
          <button data-atab="findings">Audit Findings & CAPA Register</button>
          <button data-atab="sod">Segregation of Duties (SoD) Matrix</button>
        </div>
        <div id="atab-trail" class="atab-panel">
          <div class="panel">
            <div class="search-bar">
              <input type="search" id="auditSearch" placeholder="Search action, user, or details…">
              <select id="auditModuleFilter"><option value="">All modules</option><option value="System">System</option><option value="Vouchers">Vouchers</option><option value="HR">HR</option><option value="Payroll">Payroll</option><option value="Compliance">Compliance</option><option value="Audit">Audit</option><option value="Procurement">Procurement</option><option value="Assets">Assets</option><option value="Accounts">Accounts</option><option value="Settings">Settings</option></select>
            </div>
            <div class="table-wrap"><table><thead><tr><th>Timestamp</th><th>User</th><th>Module</th><th>Action</th><th>Risk</th><th>Details</th></tr></thead><tbody id="auditRows"></tbody></table></div>
          </div>
        </div>
        <div id="atab-findings" class="atab-panel hidden">
          <div class="panel" style="margin-bottom:16px">
            <h2>Add Audit Finding (CAPA)</h2>
            <form id="findingForm" class="form-grid">
              <div class="field"><label>Area / Process *</label><input id="findArea" required placeholder="e.g. Petty Cash / Payroll"></div>
              <div class="field"><label>Severity</label><select id="findSeverity"><option>Critical</option><option>High</option><option>Medium</option><option>Low</option></select></div>
              <div class="field"><label>Remediation Owner *</label><input id="findOwner" required placeholder="Manager / Staff"></div>
              <div class="field"><label>Target Date *</label><input id="findTarget" type="date" value="2027-01-15" required></div>
              <div class="field wide"><label>Finding Description & Action Plan *</label><input id="findDesc" required placeholder="Describe observation and corrective action"></div>
              <div class="wide actions" style="margin-top:4px;padding-top:12px"><button type="submit">＋ Add Finding</button></div>
            </form>
          </div>
          <div class="panel">
            <h2>CAPA Register</h2>
            <div class="table-wrap"><table><thead><tr><th>ID</th><th>Area</th><th>Severity</th><th>Description</th><th>Owner</th><th>Target</th><th>Status</th><th>Action</th></tr></thead><tbody id="findingRows"></tbody></table></div>
          </div>
        </div>
        <div id="atab-sod" class="atab-panel hidden">
          <div class="panel">
            <h2>Segregation of Duties (SoD) Matrix</h2>
            <p class="muted" style="margin-bottom:14px">Role vs Permission baseline to prevent fraud and unauthorized posting.</p>
            <div class="table-wrap">
              <table>
                <thead><tr><th>Permission / Control</th><th>Encoder</th><th>Approver</th><th>Accountant</th><th>HR Officer</th><th>Auditor</th><th>Admin</th></tr></thead>
                <tbody>
                  <tr><td>Create / Draft Vouchers</td><td>✓</td><td>—</td><td>✓</td><td>—</td><td>View</td><td>✓</td></tr>
                  <tr><td>Approve Vouchers / POs</td><td>—</td><td>✓</td><td>—</td><td>—</td><td>View</td><td>✓</td></tr>
                  <tr><td>Post to General Ledger</td><td>—</td><td>—</td><td>✓</td><td>—</td><td>View</td><td>✓</td></tr>
                  <tr><td>Manage HR Masterlist & Leave</td><td>—</td><td>—</td><td>—</td><td>✓</td><td>View</td><td>✓</td></tr>
                  <tr><td>Run Payroll Calculator</td><td>—</td><td>—</td><td>Review</td><td>✓</td><td>View</td><td>✓</td></tr>
                  <tr><td>Post Payroll to GL</td><td>—</td><td>✓</td><td>✓</td><td>—</td><td>View</td><td>✓</td></tr>
                  <tr><td>File / Update Compliance</td><td>—</td><td>—</td><td>✓</td><td>Partial</td><td>View</td><td>✓</td></tr>
                  <tr><td>Manage Audit Findings (CAPA)</td><td>—</td><td>—</td><td>—</td><td>—</td><td>✓</td><td>✓</td></tr>
                  <tr><td>System Settings & Reset</td><td>—</td><td>—</td><td>—</td><td>—</td><td>—</td><td>✓</td></tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </section>

      <div class="footer">NEXTWAVE Financial Management System · v2.0 · HR, Payroll, Compliance & Audit Suite · Sample data only</div>
    </div>
  </main>
</div>

<!-- Payslip Modal -->
<div class="modal-backdrop hidden" id="payslipModal" onclick="if(event.target===this)closePayslip()">
  <div class="modal-card">
    <div class="modal-head">
      <h2>Employee Payslip Preview</h2>
      <button class="modal-close" onclick="closePayslip()" aria-label="Close">✕</button>
    </div>
    <div id="payslipContent"></div>
    <div class="actions">
      <button type="button" class="btn secondary" onclick="closePayslip()">Close</button>
      <button type="button" onclick="window.print()">🖨 Print Payslip</button>
    </div>
  </div>
</div>

<div class="toast" id="toast"></div>

<script>
const STORAGE_KEY = 'nw_fms_v20_full';

const defaultState = {
  theme: 'light',
  settings: { coName: 'NEXTWAVE Business Solutions Inc.', coTin: '000-123-456-000', coRdo: '038', coPeriod: 'December 2026', coCeo: 'Juan Dela Cruz', coTreasurer: 'Maria Santos', coAccountant: 'Pedro Reyes, CPA' },
  employees: [
    { id: 'EMP-001', name: 'Dela Cruz, Juan M.', dept: 'Executive', pos: 'General Manager', type: 'Regular', hireDate: '2022-01-10', salary: 55000, sss: '34-1002003-1', philhealth: '12-000111222-3', pagibig: '1210-1000-0001', tin: '123-456-789-000', status: 'Active' },
    { id: 'EMP-002', name: 'Reyes, Pedro S.', dept: 'Finance & Accounting', pos: 'Chief Accountant', type: 'Regular', hireDate: '2022-03-15', salary: 42000, sss: '34-1002003-2', philhealth: '12-000111222-4', pagibig: '1210-1000-0002', tin: '123-456-789-001', status: 'Active' },
    { id: 'EMP-003', name: 'Santos, Maria L.', dept: 'Finance & Accounting', pos: 'Treasury Officer', type: 'Regular', hireDate: '2023-02-01', salary: 28000, sss: '34-1002003-3', philhealth: '12-000111222-5', pagibig: '1210-1000-0003', tin: '123-456-789-002', status: 'Active' },
    { id: 'EMP-004', name: 'Mendoza, Carlo R.', dept: 'Network Operations', pos: 'Senior Network Technician', type: 'Regular', hireDate: '2023-06-20', salary: 26000, sss: '34-1002003-4', philhealth: '12-000111222-6', pagibig: '1210-1000-0004', tin: '123-456-789-003', status: 'Active' },
    { id: 'EMP-005', name: 'Villanueva, Liza T.', dept: 'HR & Admin', pos: 'HR & Compliance Officer', type: 'Regular', hireDate: '2024-01-08', salary: 24000, sss: '34-1002003-5', philhealth: '12-000111222-7', pagibig: '1210-1000-0005', tin: '123-456-789-004', status: 'Active' },
    { id: 'EMP-006', name: 'Garcia, Kevin D.', dept: 'Field Support', pos: 'FTTH Installer', type: 'Probationary', hireDate: '2026-09-01', salary: 19500, sss: '34-1002003-6', philhealth: '12-000111222-8', pagibig: '1210-1000-0006', tin: '123-456-789-005', status: 'Active' }
  ],
  leaves: [
    { id: 'LV-001', empId: 'EMP-004', empName: 'Mendoza, Carlo R.', type: 'Vacation', start: '2026-12-28', end: '2026-12-29', days: 2, reason: 'Family holiday trip', status: 'Pending' },
    { id: 'LV-002', empId: 'EMP-003', empName: 'Santos, Maria L.', type: 'Sick', start: '2026-12-10', end: '2026-12-10', days: 1, reason: 'Medical checkup', status: 'Approved' }
  ],
  onboarding: [
    { task: 'Collect NBI Clearance & Medical Certificate', owner: 'HR Officer', cat: 'Pre-Employment', done: true },
    { task: 'Encode SSS / PhilHealth / Pag-IBIG / TIN in Masterlist', owner: 'HR Officer', cat: 'Statutory', done: true },
    { task: 'Issue Company ID, ONU Tester & PPE Kit', owner: 'NOC Lead', cat: 'Assets', done: false },
    { task: 'Data Privacy & Information Security Orientation', owner: 'Compliance Officer', cat: 'Governance', done: false }
  ],
  payrollAdjustments: {},
  compliance: [
    { id: 'CMP-01', name: 'BIR Form 2550Q (Quarterly VAT)', agency: 'BIR', freq: 'Quarterly', due: '2027-01-25', owner: 'Tax Officer', risk: 'Critical', status: 'Pending' },
    { id: 'CMP-02', name: 'BIR Form 1601-EQ (Quarterly EWT)', agency: 'BIR', freq: 'Quarterly', due: '2027-01-31', owner: 'Tax Officer', risk: 'Critical', status: 'In Progress' },
    { id: 'CMP-03', name: 'BIR Form 1601-C (Compensation WT)', agency: 'BIR', freq: 'Monthly', due: '2027-01-10', owner: 'Accountant', risk: 'High', status: 'Pending' },
    { id: 'CMP-04', name: 'BIR Form 1604-C / 1604-E (Annual)', agency: 'BIR', freq: 'Annual', due: '2027-01-31', owner: 'Tax Officer', risk: 'Critical', status: 'Pending' },
    { id: 'CMP-05', name: 'SSS Monthly Contribution Remittance', agency: 'SSS', freq: 'Monthly', due: '2026-12-31', owner: 'HR Officer', risk: 'High', status: 'Filed/Compliant' },
    { id: 'CMP-06', name: 'PhilHealth Monthly Remittance', agency: 'PhilHealth', freq: 'Monthly', due: '2026-12-31', owner: 'HR Officer', risk: 'High', status: 'Filed/Compliant' },
    { id: 'CMP-07', name: 'Pag-IBIG Monthly Remittance', agency: 'Pag-IBIG', freq: 'Monthly', due: '2026-12-20', owner: 'HR Officer', risk: 'Medium', status: 'Overdue' },
    { id: 'CMP-08', name: 'SEC GIS & Annual Financial Statements', agency: 'SEC', freq: 'Annual', due: '2027-04-15', owner: 'Corp Sec', risk: 'High', status: 'Pending' },
    { id: 'CMP-09', name: 'LGU Business Permit Renewal (Caloocan)', agency: 'LGU Caloocan', freq: 'Annual', due: '2027-01-20', owner: 'Admin', risk: 'Critical', status: 'In Progress' },
    { id: 'CMP-10', name: 'NTC / ISP Annual Compliance Report', agency: 'NTC / ISP', freq: 'Annual', due: '2027-03-01', owner: 'General Manager', risk: 'High', status: 'Filed/Compliant' }
  ],
  findings: [
    { id: 'AUD-001', area: 'Petty Cash', severity: 'Medium', desc: 'Two petty cash vouchers missing official receipts.', owner: 'Treasury Officer', target: '2027-01-10', status: 'Open' },
    { id: 'AUD-002', area: 'Payroll', severity: 'High', desc: 'Ensure Pag-IBIG remittance cutoff is automated before due date.', owner: 'HR Officer', target: '2027-01-05', status: 'In Progress' }
  ],
  vouchers: [
    { no: 'CDV-2026-0001', date: '2026-12-01', type: 'Cash Disbursement', party: 'ABC Office Supplies', amount: 10000, vat: 1071.43, status: 'Posted' },
    { no: 'CRV-2026-0002', date: '2026-12-02', type: 'Cash Collection', party: 'Acme Trading Corp', amount: 85000, vat: 9107.14, status: 'Posted' },
    { no: 'CKDV-2026-0003', date: '2026-12-05', type: 'Check Disbursement', party: 'XYZ Services Inc.', amount: 48500, vat: 5196.43, status: 'Approved' },
    { no: 'PCDV-2026-0004', date: '2026-12-18', type: 'Petty Cash', party: 'Office Snacks', amount: 1250, vat: 0, status: 'Draft' }
  ],
  journalEntries: [
    { jeNo: 'JE-2026-0001', voucher: 'CDV-2026-0001', date: '2026-12-01', account: 'Office Supplies Expense', debit: 10000, credit: 0, status: 'Posted' },
    { jeNo: 'JE-2026-0001', voucher: 'CDV-2026-0001', date: '2026-12-01', account: 'Cash and Cash Equivalents', debit: 0, credit: 10000, status: 'Posted' },
    { jeNo: 'JE-2026-0002', voucher: 'CRV-2026-0002', date: '2026-12-02', account: 'Cash and Cash Equivalents', debit: 85000, credit: 0, status: 'Posted' },
    { jeNo: 'JE-2026-0002', voucher: 'CRV-2026-0002', date: '2026-12-02', account: 'Service Revenue', debit: 0, credit: 85000, status: 'Posted' }
  ],
  arAp: [
    { type: 'Customer Receivable', party: 'Acme Trading Corp', ref: 'SI-2026-0125', date: '2026-12-01', due: '2026-12-31', amount: 85000, status: 'Open' },
    { type: 'Supplier Payable', party: 'Fiber Materials Supply', ref: 'PINV-2026-041', date: '2026-12-10', due: '2026-12-27', amount: 54000, status: 'Due soon' }
  ],
  checksIn: [{ no: '001245', bank: 'BDO', drawer: 'Sample Customer', received: '2026-12-20', date: '2026-12-20', amount: 50000, ref: 'CR-0001', by: 'Treasury', status: 'Received - On Hand' }],
  checksOut: [{ no: '000874', bank: 'Company Bank Account 1', payee: 'Sample Fiber Supplier', date: '2026-12-18', release: '2026-12-18', amount: 75000, ref: 'CV-2026-0142', by: 'Treasury / GM', to: 'Supplier Rep', status: 'Released - Outstanding' }],
  transfers: [{ date: '2026-12-22', from: 'Security Bank', to: 'GCash Business', ref: 'TRX-SAMPLE-01', amount: 25000, status: 'In transit' }],
  payments: [{ due: '2026-12-26', payee: 'Fiber materials supplier', cat: 'Supplier', ref: 'AP-2026-122', amount: 35000, priority: 'High', status: 'Scheduled' }],
  petty: [{ date: '2026-12-22', custodian: 'Sample custodian', type: 'Disbursement', purpose: 'Field transportation', amount: 1500, ref: 'PC-1222' }],
  subscribers: [{ id: 'NW-000021', name: 'Sample Subscriber', period: '2026-12', plan: 999, paid: 999, channel: 'GCash' }],
  prs: [
    { no: 'PR-2026-0142', dept: 'Network Operations', desc: 'FTTH drop cable', amount: 85000, status: 'For canvass' },
    { no: 'PO-2026-0088', dept: 'NOC', desc: 'Core network equipment', amount: 285000, status: 'Partially received' }
  ],
  stocks: [
    { sku: 'FIBER-DROP-1C', item: 'Drop Fiber Cable', wh: 'Main Warehouse', qty: '24,500 m', reorder: '5,000 m', cost: '₱8.50/m', status: 'Available' },
    { sku: 'ONU-GPON', item: 'GPON ONU', wh: 'NOC Store', qty: '18 pcs', reorder: '30 pcs', cost: '₱1,250', status: 'Reorder' }
  ],
  assets: [
    { id: 'NW-FA-0001', desc: 'Core Router', cat: 'Network Equipment', loc: 'NOC', cost: 385000, dep: 38500, status: 'In service', serial: 'CR-2024-881' },
    { id: 'NW-FA-0002', desc: 'OLT Equipment', cat: 'Network Equipment', loc: 'Central Office', cost: 135559, dep: 13555, status: 'In service', serial: 'OLT-2024-102' },
    { id: 'NW-FA-0003', desc: 'Office Workstations', cat: 'Office Equipment', loc: 'Office', cost: 240000, dep: 48000, status: 'In service', serial: 'WS-SET-04' },
    { id: 'NW-FA-0004', desc: 'Solar Backup System', cat: 'Power Equipment', loc: 'NOC', cost: 185000, dep: 18500, status: 'In service', serial: 'SOL-5KW-01' }
  ],
  aos: [
    { area: 'Barangay 171', subs: 320, col: 185000, rem: 180000, kpi: '97%', status: 'For reconciliation' },
    { area: 'Barangay 175', subs: 285, col: 156500, rem: 156500, kpi: '100%', status: 'Reconciled' }
  ],
  accounts: [
    { code: '1000', name: 'Cash and Cash Equivalents', cls: 'Asset', balance: 'Debit', mapping: 'Financial Position' },
    { code: '1100', name: 'Accounts Receivable', cls: 'Asset', balance: 'Debit', mapping: 'Financial Position' },
    { code: '1200', name: 'Input VAT', cls: 'Asset', balance: 'Debit', mapping: 'Financial Position' },
    { code: '1500', name: 'Property and Equipment', cls: 'Asset', balance: 'Debit', mapping: 'Financial Position' },
    { code: '2000', name: 'Accounts Payable', cls: 'Liability', balance: 'Credit', mapping: 'Financial Position' },
    { code: '2100', name: 'Output VAT', cls: 'Liability', balance: 'Credit', mapping: 'Financial Position' },
    { code: '2200', name: 'Withholding Tax Payable', cls: 'Liability', balance: 'Credit', mapping: 'Financial Position' },
    { code: '2300', name: 'SSS / PhilHealth / Pag-IBIG Payable', cls: 'Liability', balance: 'Credit', mapping: 'Financial Position' },
    { code: '3000', name: 'Capital Stock', cls: 'Equity', balance: 'Credit', mapping: 'Financial Position' },
    { code: '3100', name: 'Retained Earnings', cls: 'Equity', balance: 'Credit', mapping: 'Financial Position' },
    { code: '4000', name: 'Service Revenue', cls: 'Income', balance: 'Credit', mapping: 'Comprehensive Income' },
    { code: '4100', name: 'Sales', cls: 'Income', balance: 'Credit', mapping: 'Comprehensive Income' },
    { code: '5000', name: 'Operating Expenses', cls: 'Expense', balance: 'Debit', mapping: 'Comprehensive Income' },
    { code: '5100', name: 'Office Supplies Expense', cls: 'Expense', balance: 'Debit', mapping: 'Comprehensive Income' },
    { code: '5200', name: 'Professional Fees', cls: 'Expense', balance: 'Debit', mapping: 'Comprehensive Income' },
    { code: '5300', name: 'Depreciation Expense', cls: 'Expense', balance: 'Debit', mapping: 'Comprehensive Income' },
    { code: '5400', name: 'Salaries and Wages Expense', cls: 'Expense', balance: 'Debit', mapping: 'Comprehensive Income' }
  ],
  audit: [
    { ts: '2026-12-23 17:40', user: 'Administrator', module: 'System', action: 'System Upgraded', risk: 'Low', details: 'NEXTWAVE upgraded to v2.0 (HR, Payroll, Compliance & Audit Suite)' }
  ]
};

let state = (() => {
  try {
    const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY));
    return parsed ? { ...JSON.parse(JSON.stringify(defaultState)), ...parsed } : JSON.parse(JSON.stringify(defaultState));
  } catch(e) { return JSON.parse(JSON.stringify(defaultState)); }
})();
const saveState = () => { try { localStorage.setItem(STORAGE_KEY, JSON.stringify(state)); } catch(e) {} };
const money = n => '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const logAudit = (action, details, module = 'System', risk = 'Low') => {
  state.audit.unshift({ ts: new Date().toISOString().slice(0,16).replace('T',' '), user: 'Administrator', module, action, risk, details });
  saveState();
  renderAudit();
};

const titles = {
  dashboard:'Dashboard', workflow:'Financial Process Workflow', vouchers:'Voucher Management', journal:'Journal Entries',
  hr:'HR Management', payroll:'Payroll & Employee Benefits',
  receivables:'Receivables & Payables', banking:'Bank & Cash Management', treasury:'Treasury & Cash Control Center',
  checks:'Check Register & Custody Management', subscriber:'Subscriber Revenue & Collections', budget:'Budget & Financial Forecast',
  assets:'Fixed Assets & CAPEX', procurement:'Procurement & Purchasing', inventory:'Inventory & Warehouse',
  branches:'Branches & Area Operator Accounting', projects:'Project Costing & Network Expansion',
  financing:'Loans & Financing', documents:'Document Center & Compliance Calendar', accounts:'Chart of Accounts',
  ledger:'General Ledger', books:'Books of Accounts', trial:'Trial Balance', financial:'Financial Statements',
  ratios:'Ratios & Reports', tax:'BIR Tax Compliance', compliance:'Compliance & Regulatory Center',
  sales:'Sales & Purchases', alphalist:'Alphalist / SAWT / QAP', settings:'Company & Settings', users:'Audit & Internal Controls'
};
const breadcrumbs = {
  dashboard:'Overview', workflow:'Process & Controls', vouchers:'Transactions', journal:'Transactions',
  hr:'People & Governance', payroll:'People & Governance',
  receivables:'Operations & Treasury', banking:'Operations & Treasury', treasury:'Treasury & Cash Control',
  checks:'Treasury & Cash Control', subscriber:'Operations & Treasury', budget:'Planning & Control',
  assets:'Capital Management', procurement:'Supply Chain', inventory:'Inventory & Warehouse',
  branches:'Branch Operations', projects:'Project Controls', financing:'Treasury & Financing',
  documents:'Tax & Compliance', accounts:'Accounting', ledger:'Accounting', books:'Accounting',
  trial:'Accounting', financial:'Accounting', ratios:'Accounting', tax:'Tax & Compliance',
  compliance:'Tax & Compliance', sales:'Tax & Compliance', alphalist:'Tax & Compliance',
  settings:'Administration', users:'Administration'
};

function toggleSidebar(open) { document.getElementById('sidebar').classList.toggle('open', open); document.getElementById('sidebarBackdrop').classList.toggle('show', open); }
function showPage(id) {
  document.querySelectorAll('.page').forEach(p => p.classList.add('hidden'));
  document.getElementById(id)?.classList.remove('hidden');
  document.querySelectorAll('#mainNav button').forEach(b => b.classList.toggle('active', b.dataset.page === id));
  document.getElementById('topTitle').textContent = titles[id] || id;
  document.getElementById('breadcrumb').textContent = breadcrumbs[id] || '';
  toggleSidebar(false);
  window.scrollTo({ top: 0, behavior: 'smooth' });
  if (id === 'dashboard' || id === 'tax' || id === 'ratios') setTimeout(initCharts, 50);
  if (id === 'payroll') renderPayroll();
}
window.toggleSidebar = toggleSidebar;
window.showPage = showPage;
document.querySelectorAll('#mainNav button').forEach(b => b.addEventListener('click', () => showPage(b.dataset.page)));

const qjInput = document.getElementById('quickJumpInput'), qjResults = document.getElementById('quickJumpResults');
qjInput.addEventListener('input', () => {
  const q = qjInput.value.trim().toLowerCase();
  if (!q) { qjResults.classList.add('hidden'); return; }
  const matches = Object.entries(titles).filter(([id, t]) => t.toLowerCase().includes(q) || (breadcrumbs[id]||'').toLowerCase().includes(q));
  if (!matches.length) { qjResults.classList.add('hidden'); return; }
  qjResults.innerHTML = matches.map(([id, t]) => `<button type="button" onclick="showPage('${id}');qjInput.value='';qjResults.classList.add('hidden')"><span>${t}</span><small>${breadcrumbs[id]||''}</small></button>`).join('');
  qjResults.classList.remove('hidden');
});
document.addEventListener('click', e => { if (!e.target.closest('.quick-jump')) qjResults.classList.add('hidden'); });

function showToast(msg, type = 'success') {
  const t = document.getElementById('toast'); t.textContent = msg;
  t.className = 'toast show' + (type === 'error' ? ' error' : type === 'success' ? ' success' : '');
  setTimeout(() => t.classList.remove('show'), 3200);
}

/* ==================== STATUTORY & TRAIN LAW CALCULATOR ==================== */
function calcPayrollLine(emp) {
  const adj = state.payrollAdjustments[emp.id] || { ot: 0, ded: 0 };
  const periodFactor = (document.getElementById('payPeriod')?.value || '').includes('Half') ? 0.5 : 1;
  const basic = Number(emp.salary || 0) * periodFactor;
  const ot = Number(adj.ot || 0);
  const otherDed = Number(adj.ded || 0);
  const gross = basic + ot;

  // Monthlyized base for statutory estimates
  const mSalary = Number(emp.salary || 0);
  const sssMsc = Math.min(Math.max(mSalary, 4000), 30000);
  const sssEE = (sssMsc * 0.045) * periodFactor;
  const sssER = (sssMsc * 0.095) * periodFactor;
  const philHealthTotal = Math.min(Math.max(mSalary, 10000), 100000) * 0.05;
  const philHealthEE = (philHealthTotal / 2) * periodFactor;
  const pagibigEE = Math.min(mSalary * 0.02, 200) * periodFactor;

  // BIR TRAIN Law Monthly Withholding Tax estimate
  const taxableMonthly = Math.max(0, mSalary - (sssMsc * 0.045) - (philHealthTotal / 2) - Math.min(mSalary * 0.02, 200));
  let wtMonthly = 0;
  if (taxableMonthly > 666667) wtMonthly = 183541.67 + (taxableMonthly - 666667) * 0.35;
  else if (taxableMonthly > 166667) wtMonthly = 33541.67 + (taxableMonthly - 166667) * 0.30;
  else if (taxableMonthly > 66667) wtMonthly = 8541.80 + (taxableMonthly - 66667) * 0.25;
  else if (taxableMonthly > 33333) wtMonthly = 1875 + (taxableMonthly - 33333) * 0.20;
  else if (taxableMonthly > 20833) wtMonthly = (taxableMonthly - 20833) * 0.15;
  const wt = wtMonthly * periodFactor;

  const totalDed = sssEE + philHealthEE + pagibigEE + wt + otherDed;
  const net = Math.max(0, gross - totalDed);
  return { basic, ot, otherDed, gross, sssEE, sssER, philHealthEE, pagibigEE, wt, totalDed, net };
}

function updatePayrollAdj(empId, field, val) {
  if (!state.payrollAdjustments[empId]) state.payrollAdjustments[empId] = { ot: 0, ded: 0 };
  state.payrollAdjustments[empId][field] = Number(val || 0);
  saveState();
  renderPayroll();
}

function renderPayroll() {
  const activeEmps = state.employees.filter(e => e.status === 'Active');
  let totGross = 0, totDed = 0, totNet = 0;
  const tbody = document.getElementById('payrollRows');
  if (!tbody) return;
  tbody.innerHTML = activeEmps.map(e => {
    const c = calcPayrollLine(e);
    totGross += c.gross; totDed += c.totalDed; totNet += c.net;
    return `<tr>
      <td><b>${e.name}</b><br><small class="muted">${e.id}</small></td>
      <td>${e.pos}</td>
      <td class="num">${money(c.basic)}</td>
      <td class="num"><input type="number" step="50" min="0" value="${c.ot}" onchange="updatePayrollAdj('${e.id}','ot',this.value)" style="width:82px;padding:4px 6px;border:1px solid var(--input-border);border-radius:6px;background:var(--input-bg);color:var(--text);text-align:right"></td>
      <td class="num"><input type="number" step="50" min="0" value="${c.otherDed}" onchange="updatePayrollAdj('${e.id}','ded',this.value)" style="width:82px;padding:4px 6px;border:1px solid var(--input-border);border-radius:6px;background:var(--input-bg);color:var(--text);text-align:right"></td>
      <td class="num"><b>${money(c.gross)}</b></td>
      <td class="num">${money(c.sssEE)}</td>
      <td class="num">${money(c.philHealthEE)}</td>
      <td class="num">${money(c.pagibigEE)}</td>
      <td class="num">${money(c.wt)}</td>
      <td class="num"><b class="pill-good">${money(c.net)}</b></td>
      <td><button class="btn secondary xs" onclick="openPayslip('${e.id}')">Payslip</button></td>
    </tr>`;
  }).join('');
  document.getElementById('kpiPayCount').textContent = activeEmps.length;
  document.getElementById('kpiPayGross').textContent = money(totGross);
  document.getElementById('kpiPayDed').textContent = money(totDed);
  document.getElementById('kpiPayNet').textContent = money(totNet);
}

function runPayroll() {
  renderPayroll();
  const period = document.getElementById('payPeriod').value;
  logAudit('Payroll Calculated', `Calculated payroll for ${period} (${state.employees.filter(e=>e.status==='Active').length} active employees)`, 'Payroll', 'Medium');
  showToast(`Payroll calculated for ${period}.`);
}

function openPayslip(empId) {
  const e = state.employees.find(x => x.id === empId); if (!e) return;
  const c = calcPayrollLine(e);
  const period = document.getElementById('payPeriod').value;
  document.getElementById('payslipContent').innerHTML = `
    <div class="payslip-box">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid var(--line);padding-bottom:10px">
        <div><h3 style="margin:0">${state.settings.coName}</h3><small class="muted">TIN: ${state.settings.coTin} · Caloocan, Metro Manila</small></div>
        <div style="text-align:right"><b>PAYSLIP</b><br><small class="muted">${period}</small></div>
      </div>
      <div style="margin:12px 0;font-size:13px"><b>${e.name}</b> (${e.id}) · ${e.pos} — ${e.dept}</div>
      <div class="payslip-grid">
        <div>
          <b style="font-size:12px;color:var(--muted);text-transform:uppercase">Earnings</b>
          <div class="payslip-row"><span>Basic Pay</span><span>${money(c.basic)}</span></div>
          <div class="payslip-row"><span>OT / Allowances</span><span>${money(c.ot)}</span></div>
          <div class="payslip-row"><b>Gross Pay</b><b>${money(c.gross)}</b></div>
        </div>
        <div>
          <b style="font-size:12px;color:var(--muted);text-transform:uppercase">Deductions</b>
          <div class="payslip-row"><span>SSS (EE)</span><span>${money(c.sssEE)}</span></div>
          <div class="payslip-row"><span>PhilHealth (EE)</span><span>${money(c.philHealthEE)}</span></div>
          <div class="payslip-row"><span>Pag-IBIG (EE)</span><span>${money(c.pagibigEE)}</span></div>
          <div class="payslip-row"><span>BIR Withholding Tax</span><span>${money(c.wt)}</span></div>
          <div class="payslip-row"><span>Other Deductions</span><span>${money(c.otherDed)}</span></div>
          <div class="payslip-row"><b>Total Deductions</b><b>${money(c.totalDed)}</b></div>
        </div>
      </div>
      <div style="background:var(--green-bg);color:var(--green);padding:12px;border-radius:8px;display:flex;justify-content:space-between;font-size:16px;font-weight:700">
        <span>NET TAKE-HOME PAY</span><span>${money(c.net)}</span>
      </div>
    </div>`;
  document.getElementById('payslipModal').classList.remove('hidden');
}
function closePayslip() { document.getElementById('payslipModal').classList.add('hidden'); }

function postPayrollToGL() {
  const activeEmps = state.employees.filter(e => e.status === 'Active');
  if (!activeEmps.length) return showToast('No active employees in HR Masterlist.', 'error');
  let gross = 0, statutory = 0, wt = 0, net = 0;
  activeEmps.forEach(e => {
    const c = calcPayrollLine(e);
    gross += c.gross; statutory += (c.sssEE + c.philHealthEE + c.pagibigEE); wt += c.wt; net += (c.gross - (c.sssEE + c.philHealthEE + c.pagibigEE + c.wt));
  });
  const period = document.getElementById('payPeriod').value;
  const vNo = 'CDV-2026-' + String(state.vouchers.length + 1).padStart(4, '0');
  const jeNo = 'JE-2026-' + String(new Set(state.journalEntries.map(j => j.jeNo)).size + 1).padStart(4, '0');
  const today = new Date().toISOString().slice(0,10);

  state.vouchers.unshift({ no: vNo, date: today, type: 'Cash Disbursement', party: `Payroll Run — ${period}`, amount: gross, vat: 0, status: 'Posted' });
  state.journalEntries.unshift(
    { jeNo, voucher: vNo, date: today, account: 'Salaries and Wages Expense', debit: gross, credit: 0, status: 'Posted' },
    { jeNo, voucher: vNo, date: today, account: 'Cash and Cash Equivalents', debit: 0, credit: net, status: 'Posted' },
    { jeNo, voucher: vNo, date: today, account: 'SSS / PhilHealth / Pag-IBIG Payable', debit: 0, credit: statutory, status: 'Posted' },
    { jeNo, voucher: vNo, date: today, account: 'Withholding Tax Payable', debit: 0, credit: wt, status: 'Posted' }
  );
  saveState();
  logAudit('Payroll Posted to GL', `${period}: ${vNo} → ${jeNo} (Gross ${money(gross)})`, 'Payroll', 'High');
  renderAll();
  showToast(`Payroll posted! Created ${vNo} & balanced ${jeNo}.`);
}

/* ==================== HR FUNCTIONS ==================== */
function toggleAddEmployeeForm(force) {
  const panel = document.getElementById('addEmployeePanel'); if (!panel) return;
  const show = typeof force === 'boolean' ? force : panel.classList.contains('hidden');
  panel.classList.toggle('hidden', !show); if (show) document.getElementById('empId')?.focus();
}
function toggleEmployeeStatus(id) {
  const e = state.employees.find(x => x.id === id); if (!e) return;
  e.status = e.status === 'Active' ? 'On Leave' : e.status === 'On Leave' ? 'Resigned' : 'Active';
  saveState(); logAudit('Employee Status Changed', `${e.id} (${e.name}) → ${e.status}`, 'HR', 'Medium'); renderAll(); showToast(`${e.name} marked as ${e.status}.`);
}
function updateLeaveStatus(id, status) {
  const l = state.leaves.find(x => x.id === id); if (!l) return;
  l.status = status; saveState(); logAudit(`Leave ${status}`, `${l.id} — ${l.empName} (${l.type})`, 'HR', 'Low'); renderAll(); showToast(`Leave ${l.id} ${status}.`);
}
function toggleOnboarding(idx) {
  state.onboarding[idx].done = !state.onboarding[idx].done;
  saveState(); logAudit('Onboarding Updated', `${state.onboarding[idx].task} → ${state.onboarding[idx].done?'Done':'Pending'}`, 'HR', 'Low'); renderAll();
}

/* ==================== COMPLIANCE FUNCTIONS ==================== */
function toggleAddObligationTab() {
  document.querySelectorAll('#complianceTabs button').forEach(x => x.classList.toggle('active', x.dataset.ctab === 'add'));
  document.querySelectorAll('.ctab-panel').forEach(p => p.classList.add('hidden'));
  document.getElementById('ctab-add')?.classList.remove('hidden');
}
function cycleComplianceStatus(id) {
  const order = ['Pending', 'In Progress', 'Filed/Compliant', 'Overdue'];
  const c = state.compliance.find(x => x.id === id); if (!c) return;
  c.status = order[(order.indexOf(c.status) + 1) % order.length];
  saveState(); logAudit('Compliance Status Updated', `${c.name} → ${c.status}`, 'Compliance', c.status === 'Overdue' ? 'High' : 'Low'); renderAll(); showToast(`${c.name}: ${c.status}`);
}

/* ==================== AUDIT CAPA FUNCTIONS ==================== */
function cycleFindingStatus(id) {
  const order = ['Open', 'In Progress', 'Closed'];
  const f = state.findings.find(x => x.id === id); if (!f) return;
  f.status = order[(order.indexOf(f.status) + 1) % order.length];
  saveState(); logAudit('CAPA Finding Updated', `${f.id} (${f.area}) → ${f.status}`, 'Audit', 'Medium'); renderAll(); showToast(`Finding ${f.id}: ${f.status}`);
}

/* ==================== VOUCHERS & CORE ==================== */
let selectedType = 'Cash Collection';
const prefixes = { 'Cash Collection':'CRV', 'Check Collection':'CCV', 'Cash Disbursement':'CDV', 'Check Disbursement':'CKDV', 'Petty Cash':'PCDV', 'Revolving Fund':'RFDV', 'General Journal':'GJV' };
const updateNextVoucherNo = () => { const el = document.getElementById('vNumber'); if (el) el.value = prefixes[selectedType] + '-2026-' + String(state.vouchers.length + 1).padStart(4, '0'); };
document.querySelectorAll('#voucherTabs button').forEach(b => b.addEventListener('click', () => {
  document.querySelectorAll('#voucherTabs button').forEach(x => x.classList.remove('active'));
  b.classList.add('active'); selectedType = b.dataset.type; document.getElementById('vType').value = selectedType; updateNextVoucherNo();
}));
function calcVat12() { const g = Number(document.getElementById('vAmount').value || 0); if (g <= 0) return showToast('Enter Gross Amount first.', 'error'); document.getElementById('vVatAmount').value = (g - g / 1.12).toFixed(2); showToast('12% VAT calculated.'); }
function saveVoucher(status) {
  const party = document.getElementById('vParty').value.trim(), amount = Number(document.getElementById('vAmount').value || 0);
  if (!party || amount <= 0) return showToast('Fill in payee and valid amount.', 'error');
  const v = { no: document.getElementById('vNumber').value, date: document.getElementById('vDate').value, type: selectedType, party, amount, vat: Number(document.getElementById('vVatAmount').value || 0), status };
  state.vouchers.unshift(v); saveState(); logAudit(`Voucher ${status}`, `${v.no} — ${v.party} (${money(v.amount)})`, 'Vouchers', amount >= 50000 ? 'High' : 'Low');
  document.getElementById('voucherForm').reset(); document.getElementById('vType').value = selectedType; document.getElementById('vDate').value = '2026-12-23';
  updateNextVoucherNo(); renderAll(); showToast(`Voucher ${v.no} saved as ${status}.`);
}
document.getElementById('voucherForm').addEventListener('submit', e => { e.preventDefault(); saveVoucher('Submitted'); });
document.getElementById('btnSaveDraft').addEventListener('click', () => saveVoucher('Draft'));

function updateVoucherStatus(no, status) {
  const v = state.vouchers.find(x => x.no === no); if (!v) return;
  v.status = status;
  if (status === 'Posted') {
    const jeNo = 'JE-2026-' + String(new Set(state.journalEntries.map(j => j.jeNo)).size + 1).padStart(4, '0');
    const isCol = v.type.includes('Collection');
    state.journalEntries.unshift(
      { jeNo, voucher: v.no, date: v.date, account: isCol ? 'Cash and Cash Equivalents' : 'Operating Expenses', debit: v.amount, credit: 0, status: 'Posted' },
      { jeNo, voucher: v.no, date: v.date, account: isCol ? 'Service Revenue' : 'Cash and Cash Equivalents', debit: 0, credit: v.amount, status: 'Posted' }
    );
    logAudit('Posted to GL', `${v.no} → ${jeNo}`, 'Vouchers', 'High'); showToast(`${v.no} posted! Generated balanced ${jeNo}.`);
  } else { logAudit(`Voucher ${status}`, v.no, 'Vouchers', 'Low'); showToast(`${v.no} marked as ${status}.`); }
  saveState(); renderAll();
}
function postAllApproved() { const approved = state.vouchers.filter(v => v.status === 'Approved'); if (!approved.length) return showToast('No approved vouchers to post.', 'error'); approved.forEach(v => updateVoucherStatus(v.no, 'Posted')); }

/* ==================== CSV EXPORTS ==================== */
function downloadCSV(name, rows) {
  const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g,'""')}"`).join(',')).join('\n');
  const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv;charset=utf-8;' })); a.download = name; a.click(); showToast(`Exported ${name}`);
}
const exportVouchersCSV = () => downloadCSV('vouchers_v2.0.csv', [['No','Date','Type','Payee','Amount','VAT','Status'], ...state.vouchers.map(v => [v.no,v.date,v.type,v.party,v.amount,v.vat,v.status])]);
const exportArApCSV = () => downloadCSV('arap_v2.0.csv', [['Type','Party','Ref','Date','Due','Amount','Status'], ...state.arAp.map(r => [r.type,r.party,r.ref,r.date,r.due,r.amount,r.status])]);
const exportChecksCSV = d => downloadCSV(`checks_${d}_v2.0.csv`, d==='in' ? [['No','Bank','Drawer','Date','Amount','Status'], ...state.checksIn.map(c=>[c.no,c.bank,c.drawer,c.date,c.amount,c.status])] : [['No','Bank','Payee','Date','Amount','Status'], ...state.checksOut.map(c=>[c.no,c.bank,c.payee,c.date,c.amount,c.status])]);
const exportTrialCSV = () => downloadCSV('trial_balance_v2.0.csv', [...document.querySelectorAll('#tbRows tr')].map(tr => [...tr.cells].map(td => td.textContent.trim())));
const exportProcurementCSV = () => downloadCSV('procurement_v2.0.csv', [['PR/PO No','Department','Description','Amount','Status'], ...state.prs.map(p => [p.no,p.dept,p.desc,p.amount,p.status])]);
const exportInventoryCSV = () => downloadCSV('inventory_v2.0.csv', [['SKU','Item','Warehouse','On Hand','Reorder','Cost','Status'], ...state.stocks.map(s => [s.sku,s.item,s.wh,s.qty,s.reorder,s.cost,s.status])]);
const exportAssetsCSV = () => downloadCSV('fixed_assets_v2.0.csv', [['Asset ID','Description','Category','Location','Cost','Accum Depr','NBV','Status','Serial'], ...state.assets.map(a => [a.id,a.desc,a.cat,a.loc,a.cost,a.dep,a.cost-a.dep,a.status,a.serial||''])]);
const exportEmployeesCSV = () => downloadCSV('employees_v2.0.csv', [['ID','Name','Dept','Position','Type','Hire Date','Salary','SSS','PhilHealth','Pag-IBIG','TIN','Status'], ...state.employees.map(e => [e.id,e.name,e.dept,e.pos,e.type,e.hireDate,e.salary,e.sss,e.philhealth,e.pagibig,e.tin,e.status])]);
const exportPayrollCSV = () => downloadCSV('payroll_register_v2.0.csv', [['ID','Name','Basic','OT','OtherDed','Gross','SSS','PhilHealth','PagIBIG','Tax','NetPay'], ...state.employees.filter(e=>e.status==='Active').map(e => { const c = calcPayrollLine(e); return [e.id,e.name,c.basic.toFixed(2),c.ot.toFixed(2),c.otherDed.toFixed(2),c.gross.toFixed(2),c.sssEE.toFixed(2),c.philHealthEE.toFixed(2),c.pagibigEE.toFixed(2),c.wt.toFixed(2),c.net.toFixed(2)]; })]);
const exportComplianceCSV = () => downloadCSV('compliance_v2.0.csv', [['ID','Obligation','Agency','Frequency','Due Date','Owner','Risk','Status'], ...state.compliance.map(c => [c.id,c.name,c.agency,c.freq,c.due,c.owner,c.risk,c.status])]);
const exportAuditCSV = () => downloadCSV('audit_trail_v2.0.csv', [['Timestamp','User','Module','Action','Risk','Details'], ...state.audit.map(a => [a.ts,a.user,a.module,a.action,a.risk,a.details])]);

function updatePrStatus(no, status) {
  const p = state.prs.find(x => x.no === no); if (!p) return;
  p.status = status;
  if (status === 'PO Issued' && p.no.startsWith('PR-')) p.no = p.no.replace('PR-', 'PO-');
  saveState(); logAudit(`Procurement: ${status}`, `${p.no} — ${p.desc}`, 'Procurement', 'Medium'); renderAll(); showToast(`${p.no} updated to ${status}.`);
}
function toggleAddAssetForm(force) {
  const panel = document.getElementById('addAssetPanel'); if (!panel) return;
  const show = typeof force === 'boolean' ? force : panel.classList.contains('hidden');
  panel.classList.toggle('hidden', !show); if (show) document.getElementById('assetId')?.focus();
}
function toggleAddAccountForm(force) {
  const panel = document.getElementById('addAccountPanel'); if (!panel) return;
  const show = typeof force === 'boolean' ? force : panel.classList.contains('hidden');
  panel.classList.toggle('hidden', !show); if (show) { suggestAccountDefaults(); document.getElementById('coaCode')?.focus(); }
}
function suggestAccountDefaults() {
  const cls = document.getElementById('coaClass')?.value, bal = document.getElementById('coaBalance'), map = document.getElementById('coaMapping');
  if (!bal || !map) return;
  bal.value = (cls === 'Asset' || cls === 'Expense') ? 'Debit' : 'Credit';
  map.value = (cls === 'Income' || cls === 'Expense') ? 'Comprehensive Income' : 'Financial Position';
}

/* ==================== RENDERING ==================== */
const badgeClass = s => ['Posted','Cleared','Reconciled','Filed/Compliant','Approved','Closed','Active'].includes(s) ? 'status' : s==='Draft' ? 'status draft' : s==='Overdue'||s==='Rejected'||s==='Resigned' ? 'status rejected' : 'status pending';
const riskClass = r => 'risk-badge ' + (r || 'low').toLowerCase();

function renderVouchers() {
  const q = (document.getElementById('voucherSearch')?.value||'').toLowerCase(), f = document.getElementById('voucherStatusFilter')?.value||'';
  const rows = state.vouchers.filter(v => (!q || `${v.no} ${v.party} ${v.type}`.toLowerCase().includes(q)) && (!f || v.status === f));
  document.getElementById('voucherRows').innerHTML = rows.map(v => {
    const act = v.status==='Draft' ? `<button class="btn secondary xs" onclick="updateVoucherStatus('${v.no}','Submitted')">Submit</button>`
      : v.status==='Submitted'||v.status==='For review' ? `<button class="btn xs" onclick="updateVoucherStatus('${v.no}','Approved')">Approve</button>`
      : v.status==='Approved' ? `<button class="btn green xs" onclick="updateVoucherStatus('${v.no}','Posted')">Post</button>` : '<span class="muted">Posted</span>';
    return `<tr><td><b>${v.no}</b></td><td>${v.date}</td><td>${v.type}</td><td>${v.party}</td><td class="num">${money(v.amount)}</td><td class="num">${money(v.vat)}</td><td><span class="${badgeClass(v.status)}">${v.status}</span></td><td>${act}</td></tr>`;
  }).join('');
  document.getElementById('recentRows').innerHTML = state.vouchers.slice(0,5).map(v => `<tr><td>${v.no}</td><td>${v.type}</td><td>${v.party}</td><td class="num">${money(v.amount)}</td><td><span class="${badgeClass(v.status)}">${v.status}</span></td></tr>`).join('');
  document.getElementById('metricVouchers').textContent = state.vouchers.length;
  document.getElementById('metricReview').textContent = state.vouchers.filter(v => v.status==='Submitted'||v.status==='For review').length;
  document.getElementById('metricPostedJE').textContent = new Set(state.journalEntries.map(j => j.jeNo)).size;
  document.getElementById('metricEmployees').textContent = state.employees.filter(e => e.status === 'Active').length;
}
function renderHR() {
  const q = (document.getElementById('hrSearch')?.value||'').toLowerCase(), sf = document.getElementById('hrStatusFilter')?.value||'';
  const rows = state.employees.filter(e => (!q || `${e.id} ${e.name} ${e.dept} ${e.pos}`.toLowerCase().includes(q)) && (!sf || e.status === sf));
  document.getElementById('hrEmployeeRows').innerHTML = rows.map(e => `<tr><td><b>${e.id}</b></td><td>${e.name}</td><td>${e.dept}</td><td>${e.pos}</td><td>${e.type}</td><td>${e.hireDate}</td><td class="num">${money(e.salary)}</td><td><small class="muted">${e.sss||'—'}<br>${e.tin||'—'}</small></td><td><span class="${badgeClass(e.status)}">${e.status}</span></td><td><button class="btn secondary xs" onclick="toggleEmployeeStatus('${e.id}')">Cycle</button></td></tr>`).join('');
  document.getElementById('kpiHrTotal').textContent = state.employees.length;
  document.getElementById('kpiHrActive').textContent = state.employees.filter(e => e.status==='Active').length;
  document.getElementById('kpiHrLeavePending').textContent = state.leaves.filter(l => l.status==='Pending').length;
  const leaveSel = document.getElementById('leaveEmpId');
  if (leaveSel) leaveSel.innerHTML = state.employees.map(e => `<option value="${e.id}">${e.id} — ${e.name}</option>`).join('');
  document.getElementById('hrLeaveRows').innerHTML = state.leaves.map(l => `<tr><td><b>${l.id}</b></td><td>${l.empName}</td><td>${l.type}</td><td>${l.start} to ${l.end}</td><td>${l.days}</td><td>${l.reason}</td><td><span class="${badgeClass(l.status)}">${l.status}</span></td><td>${l.status==='Pending' ? `<button class="btn green xs" onclick="updateLeaveStatus('${l.id}','Approved')">Approve</button> <button class="btn danger xs" onclick="updateLeaveStatus('${l.id}','Rejected')">Reject</button>` : '<span class="muted">Done</span>'}</td></tr>`).join('');
  document.getElementById('hrOnboardingRows').innerHTML = state.onboarding.map((o,i) => `<tr><td>${o.task}</td><td>${o.owner}</td><td>${o.cat}</td><td><span class="${o.done?'status':'status pending'}">${o.done?'Completed':'Pending'}</span></td><td><button class="btn secondary xs" onclick="toggleOnboarding(${i})">${o.done?'Reopen':'Mark Done'}</button></td></tr>`).join('');
}
function renderCompliance() {
  const rowsEl = document.getElementById('compRows');
  if (!rowsEl) return;
  const q = (document.getElementById('compSearch')?.value||'').toLowerCase(), rf = document.getElementById('compRiskFilter')?.value||'';
  const rows = state.compliance.filter(c => (!q || `${c.name} ${c.agency} ${c.owner}`.toLowerCase().includes(q)) && (!rf || c.risk === rf));
  rowsEl.innerHTML = rows.map(c => `<tr><td><b>${c.name}</b></td><td>${c.agency}</td><td>${c.freq}</td><td>${c.due}</td><td>${c.owner}</td><td><span class="${riskClass(c.risk)}">${c.risk}</span></td><td><span class="${badgeClass(c.status)}">${c.status}</span></td><td><button class="btn secondary xs" onclick="cycleComplianceStatus('${c.id}')">Next Status</button></td></tr>`).join('');
  const total = state.compliance.length || 1;
  const compliant = state.compliance.filter(c => c.status==='Filed/Compliant').length;
  const score = Math.round((compliant / total) * 100);
  const kpiScore = document.getElementById('kpiCompScore');
  const kpiUpcoming = document.getElementById('kpiCompUpcoming');
  const kpiOverdue = document.getElementById('kpiCompOverdue');
  const kpiVerified = document.getElementById('kpiCompVerified');
  if (kpiScore) kpiScore.textContent = score + '%';
  if (kpiUpcoming) kpiUpcoming.textContent = state.compliance.filter(c => c.status==='Pending'||c.status==='In Progress').length;
  if (kpiOverdue) kpiOverdue.textContent = state.compliance.filter(c => c.status==='Overdue').length;
  if (kpiVerified) kpiVerified.textContent = compliant;
  const dashNote = document.getElementById('metricComplianceNote');
  if (dashNote) dashNote.textContent = `Compliance Score: ${score}%`;
}
function renderAudit() {
  const q = (document.getElementById('auditSearch')?.value||'').toLowerCase(), mf = document.getElementById('auditModuleFilter')?.value||'';
  const rows = state.audit.filter(a => (!q || `${a.action} ${a.user} ${a.details}`.toLowerCase().includes(q)) && (!mf || (a.module||'System') === mf));
  document.getElementById('auditRows').innerHTML = rows.map(a => `<tr><td>${a.ts}</td><td>${a.user}</td><td>${a.module||'System'}</td><td><b>${a.action}</b></td><td><span class="${riskClass(a.risk||'Low')}">${a.risk||'Low'}</span></td><td>${a.details}</td></tr>`).join('');
  document.getElementById('kpiAuditTotal').textContent = state.audit.length;
  document.getElementById('kpiAuditHigh').textContent = state.audit.filter(a => a.risk==='High'||a.risk==='Critical').length;
  document.getElementById('kpiAuditOpen').textContent = state.findings.filter(f => f.status!=='Closed').length;
  document.getElementById('findingRows').innerHTML = state.findings.map(f => `<tr><td><b>${f.id}</b></td><td>${f.area}</td><td><span class="${riskClass(f.severity)}">${f.severity}</span></td><td>${f.desc}</td><td>${f.owner}</td><td>${f.target}</td><td><span class="${badgeClass(f.status)}">${f.status}</span></td><td><button class="btn secondary xs" onclick="cycleFindingStatus('${f.id}')">Cycle</button></td></tr>`).join('');
}
function renderJournalsAndLedger() {
  let d = 0, c = 0;
  document.getElementById('journalRows').innerHTML = state.journalEntries.map(j => {
    d += Number(j.debit); c += Number(j.credit);
    return `<tr><td>${j.jeNo}</td><td>${j.voucher}</td><td>${j.date}</td><td>${j.account}</td><td class="num">${j.debit?money(j.debit):'—'}</td><td class="num">${j.credit?money(j.credit):'—'}</td><td><span class="status">${j.status}</span></td></tr>`;
  }).join('');
  document.getElementById('jeTotalDebit').textContent = money(d); document.getElementById('jeTotalCredit').textContent = money(c);
  document.getElementById('jeBalanceStatus').textContent = Math.abs(d-c)<0.01 ? '✓ Balanced' : 'Out of Balance';
  const af = document.getElementById('ledgerAccountFilter')?.value||'';
  document.getElementById('ledgerRows').innerHTML = state.journalEntries.filter(j => !af || j.account===af).map(j => `<tr><td>${j.date}</td><td>${j.voucher}</td><td>${j.account}</td><td class="num">${j.debit?money(j.debit):'—'}</td><td class="num">${j.credit?money(j.credit):'—'}</td></tr>`).join('');
}
function renderAccounts() {
  const sorted = [...state.accounts].sort((a, b) => a.code.localeCompare(b.code, undefined, { numeric: true }));
  const q = (document.getElementById('coaSearch')?.value || '').toLowerCase();
  const rows = sorted.filter(a => !q || `${a.code} ${a.name} ${a.cls} ${a.balance} ${a.mapping}`.toLowerCase().includes(q));
  document.getElementById('coaRows').innerHTML = rows.map(a => `<tr><td><b>${a.code}</b></td><td>${a.name}</td><td>${a.cls}</td><td>${a.balance}</td><td>${a.mapping}</td></tr>`).join('');
  const sel = document.getElementById('ledgerAccountFilter');
  if (sel) { const prev = sel.value; sel.innerHTML = '<option value="">All Accounts</option>' + sorted.map(a => `<option value="${a.name}">${a.code} — ${a.name}</option>`).join(''); sel.value = prev; }
}
function renderAll() {
  renderVouchers(); renderHR(); renderPayroll(); renderCompliance(); renderJournalsAndLedger(); renderAccounts(); renderAudit(); updateNextVoucherNo();
  const aq = (document.getElementById('arSearch')?.value||'').toLowerCase();
  document.getElementById('arRows').innerHTML = state.arAp.filter(r => !aq || `${r.party} ${r.ref}`.toLowerCase().includes(aq)).map(r => `<tr><td>${r.type}</td><td>${r.party}</td><td>${r.ref}</td><td>${r.date}</td><td>${r.due}</td><td class="num">${money(r.amount)}</td><td><span class="status pending">${r.status}</span></td></tr>`).join('');
  const ciq = (document.getElementById('checkInSearch')?.value||'').toLowerCase();
  document.getElementById('checkInRows').innerHTML = state.checksIn.filter(x=>!ciq||`${x.no} ${x.drawer} ${x.bank}`.toLowerCase().includes(ciq)).map(x=>`<tr><td>${x.no}</td><td>${x.bank}</td><td>${x.drawer}</td><td>${x.received}</td><td>${x.date}</td><td class="num">${money(x.amount)}</td><td>${x.ref}</td><td>${x.by}</td><td>${x.status}</td></tr>`).join('');
  const coq = (document.getElementById('checkOutSearch')?.value||'').toLowerCase();
  document.getElementById('checkOutRows').innerHTML = state.checksOut.filter(x=>!coq||`${x.no} ${x.payee} ${x.ref}`.toLowerCase().includes(coq)).map(x=>`<tr><td>${x.no}</td><td>${x.bank}</td><td>${x.payee}</td><td>${x.date}</td><td>${x.release}</td><td class="num">${money(x.amount)}</td><td>${x.ref}</td><td>${x.by}</td><td>${x.to}</td><td>${x.status}</td></tr>`).join('');
  document.getElementById('treasuryTransferRows').innerHTML = state.transfers.map(t=>`<tr><td>${t.date}</td><td>${t.from}</td><td>${t.to}</td><td>${t.ref}</td><td class="num">${money(t.amount)}</td><td><span class="pill-warning">${t.status}</span></td></tr>`).join('');
  document.getElementById('treasuryPaymentRows').innerHTML = state.payments.map(p=>`<tr><td>${p.due}</td><td>${p.payee}</td><td>${p.cat}</td><td>${p.ref}</td><td class="num">${money(p.amount)}</td><td>${p.priority}</td><td><span class="pill-warning">${p.status}</span></td></tr>`).join('');
  document.getElementById('treasuryPettyRows').innerHTML = state.petty.map(p=>`<tr><td>${p.date}</td><td>${p.custodian}</td><td>${p.type}</td><td>${p.purpose}</td><td class="num">${money(p.amount)}</td><td>${p.ref}</td></tr>`).join('');
  document.getElementById('subRows').innerHTML = state.subscribers.map(s=>`<tr><td>${s.id}</td><td>${s.name}</td><td>${s.period}</td><td class="num">${money(s.plan)}</td><td class="num">${money(s.paid)}</td><td>${s.channel}</td></tr>`).join('');
  document.getElementById('prRows').innerHTML = state.prs.map(p=>{
    const act = p.status==='Draft for approval'||p.status==='For canvass' ? `<button class="btn xs" onclick="updatePrStatus('${p.no}','PO Issued')">Issue PO</button>`
      : p.status==='PO Issued'||p.status==='Partially received' ? `<button class="btn green xs" onclick="updatePrStatus('${p.no}','Received')">Mark Received</button>` : '<span class="muted">Complete</span>';
    return `<tr><td><b>${p.no}</b></td><td>${p.dept}</td><td>${p.desc}</td><td class="num">${money(p.amount)}</td><td><span class="${badgeClass(p.status==='Received'?'Posted':p.status==='PO Issued'?'Approved':'Draft')}">${p.status}</span></td><td>${act}</td></tr>`;
  }).join('');
  document.getElementById('kpiPrPending').textContent = state.prs.filter(p => p.status==='Draft for approval'||p.status==='For canvass').length;
  document.getElementById('kpiPoOpen').textContent = money(state.prs.filter(p => p.status==='PO Issued'||p.status==='Partially received').reduce((s,p)=>s+Number(p.amount||0),0));
  document.getElementById('kpiPrReceived').textContent = state.prs.filter(p => p.status==='Received').length;
  document.getElementById('kpiPrTotal').textContent = state.prs.length;
  document.getElementById('stockRows').innerHTML = state.stocks.map(s=>`<tr><td><b>${s.sku}</b></td><td>${s.item}</td><td>${s.wh}</td><td>${s.qty}</td><td>${s.reorder}</td><td>${s.cost}</td><td><span class="${s.status==='Reorder'?'pill-warning':s.status==='Available'?'pill-good':''}">${s.status}</span></td></tr>`).join('');
  document.getElementById('kpiInvSkus').textContent = new Set(state.stocks.map(s=>s.sku)).size;
  document.getElementById('kpiInvLow').textContent = state.stocks.filter(s=>s.status==='Reorder').length;
  document.getElementById('kpiInvAvail').textContent = state.stocks.filter(s=>s.status==='Available').length;
  document.getElementById('kpiInvTotal').textContent = state.stocks.length;
  document.getElementById('assetRows').innerHTML = state.assets.map(a=>`<tr><td><b>${a.id}</b></td><td>${a.desc}</td><td>${a.cat}</td><td>${a.loc}</td><td class="num">${money(a.cost)}</td><td class="num">${money(a.cost-a.dep)}</td><td><span class="status">${a.status}</span></td></tr>`).join('');
  const gross = state.assets.reduce((s,a)=>s+Number(a.cost||0),0), dep = state.assets.reduce((s,a)=>s+Number(a.dep||0),0);
  document.getElementById('kpiAssetGross').textContent = money(gross); document.getElementById('kpiAssetDep').textContent = money(dep);
  document.getElementById('kpiAssetNBV').textContent = money(gross - dep); document.getElementById('kpiAssetCount').textContent = state.assets.length;
  document.getElementById('aoRows').innerHTML = state.aos.map(a=>`<tr><td>${a.area}</td><td class="num">${a.subs}</td><td class="num">${money(a.col)}</td><td class="num">${money(a.rem)}</td><td class="num">${money(a.col-a.rem)}</td><td>${a.kpi}</td><td>${a.status}</td></tr>`).join('');
  document.getElementById('coName').value = state.settings.coName; document.getElementById('coTin').value = state.settings.coTin;
  document.getElementById('coRdo').value = state.settings.coRdo; document.getElementById('coPeriod').value = state.settings.coPeriod;
  document.getElementById('coCeo').value = state.settings.coCeo; document.getElementById('coTreasurer').value = state.settings.coTreasurer;
  document.getElementById('coAccountant').value = state.settings.coAccountant; document.getElementById('topbarPeriod').textContent = 'Period: ' + state.settings.coPeriod;
}

/* ==================== EVENT LISTENERS ==================== */
['voucherSearch','voucherStatusFilter'].forEach(id => document.getElementById(id)?.addEventListener('input', renderVouchers));
['hrSearch','hrStatusFilter'].forEach(id => document.getElementById(id)?.addEventListener('input', renderHR));
['compSearch','compRiskFilter'].forEach(id => document.getElementById(id)?.addEventListener('input', renderCompliance));
['auditSearch','auditModuleFilter'].forEach(id => document.getElementById(id)?.addEventListener('input', renderAudit));
['arSearch','checkInSearch','checkOutSearch'].forEach(id => document.getElementById(id)?.addEventListener('input', renderAll));
document.getElementById('coaSearch')?.addEventListener('input', renderAccounts);

document.getElementById('addEmployeeForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const id = document.getElementById('empId').value.trim(), name = document.getElementById('empName').value.trim();
  if (state.employees.some(x => x.id.toLowerCase() === id.toLowerCase())) return showToast(`Employee ID "${id}" already exists.`, 'error');
  state.employees.unshift({ id, name, dept: document.getElementById('empDept').value, pos: document.getElementById('empPos').value.trim(), type: document.getElementById('empType').value, hireDate: document.getElementById('empHireDate').value, salary: Number(document.getElementById('empSalary').value), sss: document.getElementById('empSss').value, philhealth: document.getElementById('empPhilHealth').value, pagibig: document.getElementById('empPagibig').value, tin: document.getElementById('empTin').value, status: document.getElementById('empStatus').value });
  saveState(); logAudit('Employee Added', `${id} — ${name}`, 'HR', 'Medium'); e.target.reset(); toggleAddEmployeeForm(false); renderAll(); showToast(`Employee ${name} added and synced with Payroll.`);
});

document.getElementById('leaveForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const empId = document.getElementById('leaveEmpId').value, emp = state.employees.find(x => x.id === empId);
  const start = document.getElementById('leaveStart').value, end = document.getElementById('leaveEnd').value;
  const days = Math.max(1, Math.round((new Date(end) - new Date(start)) / 86400000) + 1);
  const id = 'LV-' + String(state.leaves.length + 1).padStart(3, '0');
  state.leaves.unshift({ id, empId, empName: emp?.name || empId, type: document.getElementById('leaveType').value, start, end, days, reason: document.getElementById('leaveReason').value, status: 'Pending' });
  saveState(); logAudit('Leave Submitted', `${id} — ${emp?.name || empId} (${days}d)`, 'HR', 'Low'); e.target.reset(); renderAll(); showToast(`Leave request ${id} submitted.`);
});

document.getElementById('addObligationForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const id = 'CMP-' + String(state.compliance.length + 1).padStart(2, '0'), name = document.getElementById('compName').value.trim();
  state.compliance.unshift({ id, name, agency: document.getElementById('compAgency').value, freq: document.getElementById('compFreq').value, due: document.getElementById('compDue').value, owner: document.getElementById('compOwner').value.trim(), risk: document.getElementById('compRisk').value, status: 'Pending' });
  saveState(); logAudit('Obligation Added', `${name}`, 'Compliance', 'Medium'); e.target.reset(); renderAll();
  document.querySelectorAll('#complianceTabs button')[0].click(); showToast(`Obligation "${name}" added.`);
});

document.getElementById('findingForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const id = 'AUD-' + String(state.findings.length + 1).padStart(3, '0'), area = document.getElementById('findArea').value.trim(), sev = document.getElementById('findSeverity').value;
  state.findings.unshift({ id, area, severity: sev, desc: document.getElementById('findDesc').value.trim(), owner: document.getElementById('findOwner').value.trim(), target: document.getElementById('findTarget').value, status: 'Open' });
  saveState(); logAudit('Audit Finding Logged', `${id} — ${area} (${sev})`, 'Audit', sev === 'Critical' || sev === 'High' ? 'High' : 'Medium'); e.target.reset(); renderAll(); showToast(`Audit finding ${id} added.`);
});

document.getElementById('addAccountForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const code = document.getElementById('coaCode').value.trim(), name = document.getElementById('coaName').value.trim();
  if (state.accounts.some(a => a.code.toLowerCase() === code.toLowerCase())) return showToast(`Account Code "${code}" already exists.`, 'error');
  state.accounts.push({ code, name, cls: document.getElementById('coaClass').value, balance: document.getElementById('coaBalance').value, mapping: document.getElementById('coaMapping').value });
  saveState(); logAudit('Account Added', `${code} — ${name}`, 'Accounts', 'Low'); e.target.reset(); suggestAccountDefaults(); toggleAddAccountForm(false); renderAccounts(); showToast(`Account ${code} added.`);
});
document.getElementById('prForm').addEventListener('submit', e => {
  e.preventDefault();
  const nextNo = 'PR-2026-' + String(state.prs.length + 143).padStart(4, '0');
  state.prs.unshift({ no: nextNo, dept: document.getElementById('prDept').value, desc: document.getElementById('prItem').value, amount: Number(document.getElementById('prQty').value)*Number(document.getElementById('prCost').value), status: 'For canvass' });
  saveState(); logAudit('Purchase Request Created', `${nextNo} — ${document.getElementById('prItem').value}`, 'Procurement', 'Low'); e.target.reset(); renderAll(); showToast(`Purchase request ${nextNo} submitted.`);
});
document.getElementById('addAssetForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const id = document.getElementById('assetId').value.trim(), desc = document.getElementById('assetDesc').value.trim(), cost = Number(document.getElementById('assetCost').value || 0), dep = Number(document.getElementById('assetDep').value || 0);
  if (state.assets.some(a => a.id.toLowerCase() === id.toLowerCase())) return showToast(`Asset ID "${id}" already exists.`, 'error');
  state.assets.unshift({ id, desc, cat: document.getElementById('assetCat').value, loc: document.getElementById('assetLoc').value.trim(), cost, dep, status: document.getElementById('assetStatus').value, serial: document.getElementById('assetSerial').value.trim() });
  saveState(); logAudit('Asset Registered', `${id} — ${desc} (${money(cost)})`, 'Assets', 'Medium'); e.target.reset(); toggleAddAssetForm(false); renderAll(); showToast(`Asset ${id} registered.`);
});
document.getElementById('stockForm').addEventListener('submit', e => { e.preventDefault(); state.stocks.unshift({ sku: document.getElementById('stockSku').value, item: document.getElementById('stockDesc').value, wh: document.getElementById('stockWh').value, qty: document.getElementById('stockQty').value+' units', reorder: '—', cost: 'Pending', status: document.getElementById('stockType').value }); saveState(); logAudit('Stock Movement', document.getElementById('stockSku').value, 'Inventory', 'Low'); e.target.reset(); renderAll(); showToast('Stock movement recorded.'); });
document.getElementById('arApForm').addEventListener('submit', e => { e.preventDefault(); state.arAp.unshift({ type: document.getElementById('arType').value, party: document.getElementById('arParty').value.trim(), ref: document.getElementById('arRef').value.trim(), date: document.getElementById('arDate').value, due: document.getElementById('arDue').value, amount: Number(document.getElementById('arAmount').value), status: 'Open' }); saveState(); logAudit('AR/AP Added', document.getElementById('arRef').value, 'Vouchers', 'Low'); e.target.reset(); renderAll(); showToast('AR/AP entry added.'); });
document.getElementById('checkInForm').addEventListener('submit', e => { e.preventDefault(); const no = document.getElementById('inNo').value.trim(), bank = document.getElementById('inBank').value.trim(); if (state.checksIn.some(c => c.no===no && c.bank.toLowerCase()===bank.toLowerCase())) return showToast('Duplicate check number!', 'error'); state.checksIn.unshift({ no, bank, drawer: document.getElementById('inDrawer').value, received: document.getElementById('inReceived').value, date: document.getElementById('inDate').value, amount: Number(document.getElementById('inAmount').value), ref: document.getElementById('inRef').value||'—', by: document.getElementById('inBy').value, status: document.getElementById('inStatus').value }); saveState(); logAudit('Check Received', `${bank} #${no}`, 'Treasury', 'Low'); e.target.reset(); renderAll(); showToast('Received check recorded.'); });
document.getElementById('checkOutForm').addEventListener('submit', e => { e.preventDefault(); const no = document.getElementById('outNo').value.trim(), bank = document.getElementById('outBank').value; if (state.checksOut.some(c => c.no===no && c.bank===bank)) return showToast('Duplicate check number!', 'error'); state.checksOut.unshift({ no, bank, payee: document.getElementById('outPayee').value, date: document.getElementById('outDate').value, release: document.getElementById('outRelease').value, amount: Number(document.getElementById('outAmount').value), ref: document.getElementById('outRef').value, by: document.getElementById('outPrepared').value, to: document.getElementById('outRecipient').value, status: document.getElementById('outStatus').value }); saveState(); logAudit('Check Released', `${bank} #${no}`, 'Treasury', 'Medium'); e.target.reset(); renderAll(); showToast('Released check recorded.'); });
document.getElementById('treasuryTransferForm').addEventListener('submit', e => { e.preventDefault(); if (document.getElementById('trFrom').value===document.getElementById('trTo').value) return showToast('Choose different accounts.', 'error'); state.transfers.unshift({ date: document.getElementById('trTransferDate').value, from: document.getElementById('trFrom').value, to: document.getElementById('trTo').value, ref: document.getElementById('trTransferRef').value, amount: Number(document.getElementById('trTransferAmount').value), status: 'In transit' }); saveState(); logAudit('Fund Transfer', document.getElementById('trTransferRef').value, 'Treasury', 'Medium'); e.target.reset(); renderAll(); showToast('Transfer recorded.'); });
document.getElementById('treasuryPaymentForm').addEventListener('submit', e => { e.preventDefault(); state.payments.unshift({ due: document.getElementById('trDueDate').value, payee: document.getElementById('trPayee').value, cat: document.getElementById('trPayCat').value, ref: document.getElementById('trPayRef').value||'—', amount: Number(document.getElementById('trPayAmount').value), priority: document.getElementById('trPriority').value, status: 'Scheduled' }); saveState(); logAudit('Payment Scheduled', document.getElementById('trPayee').value, 'Treasury', 'Low'); e.target.reset(); renderAll(); showToast('Payment scheduled.'); });
document.getElementById('treasuryPettyForm').addEventListener('submit', e => { e.preventDefault(); state.petty.unshift({ date: document.getElementById('trPettyDate').value, custodian: document.getElementById('trCustodian').value, type: document.getElementById('trPettyType').value, purpose: document.getElementById('trPettyPurpose').value, amount: Number(document.getElementById('trPettyAmount').value), ref: document.getElementById('trPettyRef').value||'—' }); saveState(); logAudit('Petty Cash', document.getElementById('trPettyPurpose').value, 'Treasury', 'Low'); e.target.reset(); renderAll(); showToast('Petty cash recorded.'); });
document.getElementById('subscriberForm').addEventListener('submit', e => { e.preventDefault(); state.subscribers.unshift({ id: document.getElementById('subId').value, name: document.getElementById('subName').value, period: document.getElementById('subPeriod').value, plan: Number(document.getElementById('subPlan').value), paid: Number(document.getElementById('subPaid').value), channel: document.getElementById('subChannel').value }); saveState(); logAudit('Subscriber Collection', document.getElementById('subId').value, 'Vouchers', 'Low'); e.target.reset(); renderAll(); showToast('Collection recorded.'); });
document.getElementById('aoForm').addEventListener('submit', e => { e.preventDefault(); state.aos.unshift({ area: document.getElementById('aoArea').value, subs: Number(document.getElementById('aoBilled').value||0), col: Number(document.getElementById('aoCollected').value), rem: Number(document.getElementById('aoRemit').value), kpi: 'Pending', status: 'Submitted' }); saveState(); e.target.reset(); renderAll(); showToast('AO remittance submitted.'); });
document.getElementById('projectCostForm').addEventListener('submit', e => { e.preventDefault(); document.getElementById('projectCostMsg').textContent = `Draft cost of ${money(document.getElementById('projectCost').value)} captured.`; e.target.reset(); showToast('Project cost draft captured.'); });
document.getElementById('forecastForm').addEventListener('submit', e => { e.preventDefault(); const c=Number(document.getElementById('fcCash').value),i=Number(document.getElementById('fcIn').value),o=Number(document.getElementById('fcOut').value),m=Number(document.getElementById('fcMonths').value); document.getElementById('forecastResult').textContent = `Net monthly movement: ${money(i-o)}. Projected cash after ${m} months: ${money(c+(i-o)*m)}.`; });
function calcBankDiff() { const d = Number(document.getElementById('bkStmt').value)-Number(document.getElementById('bkBook').value); document.getElementById('bkDiffMsg').textContent = `Statement less book: ${money(d)}. ${Math.abs(d)<0.01?'Balances match!':'Investigate reconciling items.'}`; }
function calculateTreasuryRecon() { const d = Number(document.getElementById('trStatementBal').value)-Number(document.getElementById('trBookBal').value); document.getElementById('trReconResult').textContent = `Statement less book: ${money(d)}. ${Math.abs(d)<0.01?'Balances agree.':'Investigate differences.'}`; }
function saveTreasuryRecon() { const d = Number(document.getElementById('trStatementBal').value)-Number(document.getElementById('trBookBal').value); state.transfers.unshift({ date: document.getElementById('trReconDate').value, from: document.getElementById('trReconBank').value, to: 'Recon Draft', ref: document.getElementById('trStatementRef').value||'—', amount: d, status: 'Draft' }); saveState(); renderAll(); showToast('Reconciliation draft saved.'); }

document.getElementById('btnSaveSettings').addEventListener('click', () => { state.settings = { coName: document.getElementById('coName').value, coTin: document.getElementById('coTin').value, coRdo: document.getElementById('coRdo').value, coPeriod: document.getElementById('coPeriod').value, coCeo: document.getElementById('coCeo').value, coTreasurer: document.getElementById('coTreasurer').value, coAccountant: document.getElementById('coAccountant').value }; saveState(); logAudit('Settings Saved', state.settings.coName, 'Settings', 'Medium'); renderAll(); showToast('Settings saved to localStorage.'); });
function resetDemoData() { localStorage.removeItem(STORAGE_KEY); state = JSON.parse(JSON.stringify(defaultState)); saveState(); applyTheme(state.theme); renderAll(); initCharts(); showToast('Demo data reset to v2.0 defaults.'); }

// Tabs wiring
const bindTabs = (containerSel, attr, panelCls, prefix, cb) => {
  document.querySelectorAll(`${containerSel} button`).forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll(`${containerSel} button`).forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    document.querySelectorAll(`.${panelCls}`).forEach(p => p.classList.add('hidden'));
    document.getElementById(`${prefix}-${b.dataset[attr]}`)?.classList.remove('hidden');
    if (cb) cb();
  }));
};
bindTabs('#settingsTabs', 'stab', 'stab-panel', 'stab');
bindTabs('#ratioTabs', 'rtab', 'rtab-panel', 'rtab', () => setTimeout(initCharts, 40));
bindTabs('#hrTabs', 'hrtab', 'hrtab-panel', 'hrtab');
bindTabs('#complianceTabs', 'ctab', 'ctab-panel', 'ctab');
bindTabs('#auditTabs', 'atab', 'atab-panel', 'atab');
document.querySelectorAll('#salesTabs button, #trial .tabs button').forEach(b => b.addEventListener('click', function(){ [...this.parentElement.children].forEach(x=>x.classList.remove('active')); this.classList.add('active'); }));

/* ==================== CHARTS ==================== */
const chartInstances = {};
if (typeof Chart !== 'undefined' && typeof ChartDataLabels !== 'undefined') Chart.register(ChartDataLabels);
function resetChartZoom(key) { if (chartInstances[key]?.resetZoom) { chartInstances[key].resetZoom(); showToast('Zoom reset'); } }
function initCharts() {
  if (typeof Chart === 'undefined') return;
  Object.values(chartInstances).forEach(ch => { try { ch.destroy(); } catch(e){} });
  const dark = state.theme === 'dark';
  const c = { text: dark?'#94a3b8':'#64748b', grid: dark?'rgba(148,163,184,0.12)':'rgba(100,116,139,0.12)', blue:'#3b8ef0', green:'#34d399', orange:'#fbbf24', red:'#f87171', purple:'#a78bfa', teal:'#2dd4bf' };
  const base = { responsive: true, maintainAspectRatio: false, plugins: { legend: { labels: { color: c.text } }, zoom: { pan: { enabled: true, mode: 'xy' }, zoom: { wheel: { enabled: true }, pinch: { enabled: true }, mode: 'xy' } }, datalabels: { color: c.text, font: { size: 9, weight: '600' }, display: 'auto', formatter: v => typeof v==='number' && Math.abs(v)>=1000 ? '₱'+(v/1000).toFixed(0)+'k' : v } }, scales: { x: { ticks: { color: c.text }, grid: { color: c.grid } }, y: { ticks: { color: c.text }, grid: { color: c.grid } } } };
  const m = ['Jul','Aug','Sep','Oct','Nov','Dec'];
  if (document.getElementById('chartRevenueExpense')) chartInstances.revExp = new Chart(document.getElementById('chartRevenueExpense'), { type:'bar', data:{ labels:m, datasets:[{label:'Revenue',data:[620000,710000,680000,790000,820000,850000],backgroundColor:c.blue,borderRadius:6},{label:'Expenses',data:[410000,450000,480000,500000,530000,586700],backgroundColor:c.orange,borderRadius:6}] }, options: base });
  if (document.getElementById('chartVoucherStatus')) { const cnt = { Posted:0, Approved:0, Submitted:0, Draft:0 }; state.vouchers.forEach(v => cnt[v.status] = (cnt[v.status]||0)+1); chartInstances.voucherStatus = new Chart(document.getElementById('chartVoucherStatus'), { type:'doughnut', data:{ labels:Object.keys(cnt), datasets:[{data:Object.values(cnt),backgroundColor:[c.green,c.blue,c.orange,c.text],borderWidth:0}] }, options:{ responsive:true, maintainAspectRatio:false, cutout:'62%', plugins:{ legend:{position:'bottom',labels:{color:c.text}}, datalabels:{color:'#fff',font:{weight:'700'}} } } }); }
  if (document.getElementById('chartCashFlow')) chartInstances.cashFlow = new Chart(document.getElementById('chartCashFlow'), { type:'line', data:{ labels:m, datasets:[{label:'Collections',data:[380000,420000,390000,510000,480000,540000],borderColor:c.green,tension:.35},{label:'Disbursements',data:[290000,310000,340000,360000,390000,420000],borderColor:c.red,tension:.35}] }, options: base });
  if (document.getElementById('chartExpenseBreakdown')) chartInstances.expense = new Chart(document.getElementById('chartExpenseBreakdown'), { type:'bar', data:{ labels:['Salaries','Prof. Fees','Supplies','Utilities','Depreciation'], datasets:[{data:[280000,48500,18200,32000,15000],backgroundColor:[c.blue,c.purple,c.teal,c.orange,c.red],borderRadius:6}] }, options:{ ...base, indexAxis:'y', plugins:{ ...base.plugins, legend:{display:false} } } });
  if (document.getElementById('chartVat')) chartInstances.vat = new Chart(document.getElementById('chartVat'), { type:'bar', data:{ labels:['Q1','Q2','Q3','Q4'], datasets:[{label:'Output VAT',data:[42000,51000,48000,60000],backgroundColor:c.blue,borderRadius:6},{label:'Input VAT',data:[18000,22000,20000,24000],backgroundColor:c.teal,borderRadius:6}] }, options: base });
  if (document.getElementById('chartWithholding')) chartInstances.wh = new Chart(document.getElementById('chartWithholding'), { type:'doughnut', data:{ labels:['EWT Payable','CWT Receivable','Comp WT'], datasets:[{data:[12500,8000,18500],backgroundColor:[c.orange,c.green,c.purple],borderWidth:0}] }, options:{ responsive:true, maintainAspectRatio:false, cutout:'58%', plugins:{ legend:{position:'bottom',labels:{color:c.text}}, datalabels:{color:'#fff'} } } });
  if (document.getElementById('chartRatioProfit')) chartInstances.rp = new Chart(document.getElementById('chartRatioProfit'), { type:'line', data:{ labels:m, datasets:[{label:'Gross Margin %',data:[40.2,41.0,40.5,41.8,42.1,42.5],borderColor:c.blue,tension:.35},{label:'Net Margin %',data:[15.1,16.0,15.8,17.2,17.9,18.4],borderColor:c.green,tension:.35}] }, options: base });
  if (document.getElementById('chartRatioLiquidity')) chartInstances.rl = new Chart(document.getElementById('chartRatioLiquidity'), { type:'line', data:{ labels:m, datasets:[{label:'Current Ratio',data:[1.85,1.92,1.98,2.05,2.10,2.15],borderColor:c.blue,tension:.35},{label:'Quick Ratio',data:[1.40,1.48,1.52,1.58,1.62,1.68],borderColor:c.teal,tension:.35}] }, options: base });
  if (document.getElementById('chartRatioReturns')) chartInstances.rr = new Chart(document.getElementById('chartRatioReturns'), { type:'bar', data:{ labels:m, datasets:[{label:'ROE %',data:[18.5,19.2,19.8,20.5,21.2,22.1],backgroundColor:c.blue,borderRadius:6},{label:'ROA %',data:[11.2,11.8,12.4,13.0,13.6,14.2],backgroundColor:c.green,borderRadius:6}] }, options: base });
  if (document.getElementById('chartBudgetActual')) chartInstances.ba = new Chart(document.getElementById('chartBudgetActual'), { type:'bar', data:{ labels:['Revenue','OpEx','Net Income'], datasets:[{label:'Budget',data:[800000,500000,140000],backgroundColor:'#94a3b8',borderRadius:6},{label:'Actual',data:[850000,520000,156400],backgroundColor:c.blue,borderRadius:6}] }, options: base });
}

function applyTheme(t) { state.theme = t; saveState(); document.documentElement.setAttribute('data-theme', t === 'dark' ? 'dark' : 'light'); document.getElementById('themeToggle').textContent = t === 'dark' ? '☀️' : '🌙'; setTimeout(initCharts, 50); }
document.getElementById('themeToggle').addEventListener('click', () => applyTheme(state.theme === 'dark' ? 'light' : 'dark'));
window.addEventListener('DOMContentLoaded', () => { applyTheme(state.theme || 'light'); renderAll(); });
</script>
</body>
</html>
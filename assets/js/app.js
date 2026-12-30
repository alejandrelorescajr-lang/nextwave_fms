
const titles = {
  dashboard: 'Dashboard',
  receivables: 'Receivables & Payables',
  banking: 'Bank & Cash Management',
  checks: 'Check Register & Custody Management',
  subscriber: 'Subscriber Revenue & Collections',
  budget: 'Budget & Financial Forecast',
  payroll: 'Payroll & Employee Benefits',
  assets: 'Fixed Assets & CAPEX',
  procurement: 'Procurement & Purchasing',
  inventory: 'Inventory & Warehouse',
  branches: 'Branches & Area Operator Accounting',
  projects: 'Project Costing & Network Expansion',
  financing: 'Loans & Financing',
  documents: 'Document Center & Compliance Calendar',
  vouchers: 'Voucher Management',
  journal: 'Journal Entries',
  accounts: 'Chart of Accounts',
  ledger: 'General Ledger',
  books: 'Books of Accounts',
  trial: 'Trial Balance',
  financial: 'Financial Statements',
  ratios: 'Ratios & Reports',
  tax: 'Tax Compliance',
  sales: 'Sales & Purchases',
  alphalist: 'Alphalist / SAWT / QAP',
  settings: 'Company & Settings',
  users: 'Users & Audit Trail',
  workflow: 'Financial Process Workflow'
};

const breadcrumbs = {
  dashboard: 'Overview',
  receivables: 'Operations & Treasury',
  banking: 'Operations & Treasury',
  checks: 'Treasury & Cash Control',
  subscriber: 'Operations & Treasury',
  budget: 'Planning & Control',
  payroll: 'People & Administration',
  assets: 'Capital Management',
  procurement: 'Procurement & Supply Chain',
  inventory: 'Inventory & Warehouse',
  branches: 'Branch Operations',
  projects: 'Project Controls',
  financing: 'Treasury & Financing',
  documents: 'Administration & Compliance',
  vouchers: 'Transactions',
  journal: 'Transactions',
  accounts: 'Accounting',
  ledger: 'Accounting',
  books: 'Accounting',
  trial: 'Accounting',
  financial: 'Accounting',
  ratios: 'Accounting',
  tax: 'Tax & Compliance',
  sales: 'Tax & Compliance',
  alphalist: 'Tax & Compliance',
  settings: 'Administration',
  users: 'Administration',
  workflow: 'Process & Controls'
};

function showPage(id) {
  const inModuleFolder = (document.body.dataset.moduleBase || 'modules/').startsWith('../');
  const target = id === 'dashboard'
    ? (inModuleFolder ? '../index.php' : 'index.php')
    : (inModuleFolder ? '../modules/' : 'modules/') + id + '.php';
  window.location.href = target;
}



// Voucher type tabs
let selectedType = 'Cash Collection';
const prefixes = {
  'Cash Collection': 'CRV',
  'Check Collection': 'CCV',
  'Cash Disbursement': 'CDV',
  'Check Disbursement': 'CKDV',
  'Petty Cash': 'PCDV',
  'Revolving Fund': 'RFDV',
  'General Journal': 'GJV'
};

document.querySelectorAll('#voucherTabs button').forEach(b => {
  b.addEventListener('click', () => {
    document.querySelectorAll('#voucherTabs button').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    selectedType = b.dataset.type;
    document.getElementById('vType').value = selectedType;
    const count = document.querySelectorAll('#voucherRows tr').length + 1;
    document.getElementById('vNumber').value = prefixes[selectedType] + '-2026-' + String(count).padStart(4, '0');
  });
});

// Toast notification
function showToast(msg, type = 'success') {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast show' + (type === 'error' ? ' error' : type === 'success' ? ' success' : '');
  setTimeout(() => t.classList.remove('show'), 3200);
}

// Voucher form submit
document.getElementById('voucherForm')?.addEventListener('submit', e => {
  if (e.currentTarget.dataset.server === '1') return;
  e.preventDefault();
  const party = document.getElementById('vParty').value.trim();
  const amount = Number(document.getElementById('vAmount').value || 0);
  const no = document.getElementById('vNumber').value;
  const date = document.getElementById('vDate').value;

  if (!party || amount <= 0) {
    showToast('Please fill in payee and a valid amount.', 'error');
    return;
  }

  const tr = document.createElement('tr');
  tr.dataset.status = 'Submitted';
  tr.innerHTML = `
    <td>${no}</td>
    <td>${date}</td>
    <td>${selectedType}</td>
    <td></td>
    <td class="num"></td>
    <td><span class="status pending">Submitted</span></td>
  `;
  tr.children[3].textContent = party;
  tr.children[4].textContent = amount.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
  document.getElementById('voucherRows').prepend(tr);

  // Also add to recent
  const recentTr = document.createElement('tr');
  recentTr.innerHTML = `
    <td>${no}</td>
    <td>${selectedType}</td>
    <td></td>
    <td class="num"></td>
    <td><span class="status pending">Submitted</span></td>
  `;
  recentTr.children[2].textContent = party;
  recentTr.children[3].textContent = amount.toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
  document.getElementById('recentRows')?.prepend(recentTr);

  const metric = document.getElementById('metricVouchers');
  if (metric) metric.textContent = Number(metric.textContent) + 1;

  showToast(`Voucher ${no} submitted successfully.`);
  e.target.reset();
  document.getElementById('vType').value = selectedType;
  const newCount = document.querySelectorAll('#voucherRows tr').length + 1;
  document.getElementById('vNumber').value = prefixes[selectedType] + '-2026-' + String(newCount).padStart(4, '0');
});

document.getElementById('btnSaveDraft')?.addEventListener('click', () => {
  showToast('Saved as draft in this demo only.');
});

// Voucher search & filter
function filterVouchers() {
  const q = (document.getElementById('voucherSearch')?.value || '').toLowerCase();
  const status = document.getElementById('voucherStatusFilter')?.value || '';
  document.querySelectorAll('#voucherRows tr').forEach(tr => {
    const text = tr.textContent.toLowerCase();
    const matchQ = !q || text.includes(q);
    const matchS = !status || tr.dataset.status === status;
    tr.style.display = matchQ && matchS ? '' : 'none';
  });
}
document.getElementById('voucherSearch')?.addEventListener('input', filterVouchers);
document.getElementById('voucherStatusFilter')?.addEventListener('change', filterVouchers);

// COA search
document.getElementById('coaSearch')?.addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  document.querySelectorAll('#coaRows tr').forEach(tr => {
    tr.style.display = !q || tr.textContent.toLowerCase().includes(q) ? '' : 'none';
  });
});

// Sales tabs (visual only)
document.querySelectorAll('#salesTabs button').forEach(b => {
  b.addEventListener('click', () => {
    document.querySelectorAll('#salesTabs button').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
  });
});

// Ratio / management report tabs
document.querySelectorAll('#ratioTabs button').forEach(b => {
  b.addEventListener('click', () => {
    document.querySelectorAll('#ratioTabs button').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    const tab = b.dataset.rtab;
    document.querySelectorAll('.rtab-panel').forEach(p => p.classList.add('hidden'));
    const panel = document.getElementById('rtab-' + tab);
    if (panel) panel.classList.remove('hidden');
    // Ensure charts render when tab becomes visible
    if (typeof initRatioCharts === 'function') setTimeout(initRatioCharts, 30);
  });
});

// Settings tabs
document.querySelectorAll('#settingsTabs button').forEach(b => {
  b.addEventListener('click', () => {
    document.querySelectorAll('#settingsTabs button').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
    const tab = b.dataset.stab;
    document.querySelectorAll('.stab-panel').forEach(p => p.classList.add('hidden'));
    const panel = document.getElementById('stab-' + tab);
    if (panel) panel.classList.remove('hidden');
  });
});

document.getElementById('btnSaveSettings')?.addEventListener('click', () => {
  const name = document.getElementById('coName')?.value?.trim() || 'Company';
  showToast('Settings saved for ' + name + ' (demo only — not persisted to a server).');
});

// Trial balance tabs (visual only)
document.querySelectorAll('#trial .tabs button').forEach(b => {
  b.addEventListener('click', () => {
    document.querySelectorAll('#trial .tabs button').forEach(x => x.classList.remove('active'));
    b.classList.add('active');
  });
});


// ── Charts ──────────────────────────────────────────────
const chartInstances = {};

// Register datalabels plugin (Chart.js 3+/4 requires explicit register)
if (typeof Chart !== 'undefined' && typeof ChartDataLabels !== 'undefined') {
  Chart.register(ChartDataLabels);
}


function chartColors() {
  const dark = document.documentElement.getAttribute('data-theme') === 'dark';
  return {
    text: dark ? '#94a3b8' : '#64748b',
    grid: dark ? 'rgba(148,163,184,0.12)' : 'rgba(100,116,139,0.12)',
    blue: '#3b8ef0',
    green: '#34d399',
    orange: '#fbbf24',
    red: '#f87171',
    purple: '#a78bfa',
    teal: '#2dd4bf',
    pink: '#f472b6',
    surface: dark ? '#111827' : '#ffffff',
  };
}

function baseOptions(c) {
  return {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
      legend: {
        labels: { color: c.text, boxWidth: 12, padding: 14, font: { size: 12 } }
      },
      tooltip: {
        backgroundColor: c.surface === '#111827' ? '#1e293b' : '#0f172a',
        titleColor: '#fff',
        bodyColor: '#e2e8f0',
        borderColor: c.grid,
        borderWidth: 1,
        padding: 10,
        cornerRadius: 8,
      },
      zoom: {
        pan: {
          enabled: true,
          mode: 'xy',
          modifierKey: null,
        },
        zoom: {
          wheel: { enabled: true, speed: 0.1 },
          pinch: { enabled: true },
          drag: {
            enabled: false  // pan handles drag; wheel/pinch for zoom
          },
          mode: 'xy',
        },
        limits: {
          x: { min: 'original', max: 'original' },
          y: { min: 'original', max: 'original' },
        }
      },
      datalabels: {
        color: c.text,
        font: { size: 10, weight: '600' },
        anchor: 'end',
        align: 'top',
        offset: 2,
        clamp: true,
        display: 'auto',
        formatter: (value) => {
          if (value == null || isNaN(value)) return '';
          if (Math.abs(value) >= 1000) return '₱' + (value / 1000).toFixed(0) + 'k';
          return '₱' + value;
        }
      }
    },
    scales: {
      x: {
        ticks: { color: c.text, font: { size: 11 } },
        grid: { color: c.grid, drawBorder: false },
        border: { display: false }
      },
      y: {
        ticks: { color: c.text, font: { size: 11 } },
        grid: { color: c.grid, drawBorder: false },
        border: { display: false }
      }
    }
  };
}

function resetChartZoom(key) {
  const ch = chartInstances[key];
  if (ch && typeof ch.resetZoom === 'function') {
    ch.resetZoom();
    showToast('Zoom reset');
  }
}


function initRatioCharts() {
  if (typeof Chart === 'undefined') return;
  const c = chartColors();
  const months = ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

  ['ratioProfit', 'ratioLiquidity', 'ratioReturns', 'ratioBudget'].forEach(k => {
    if (chartInstances[k]) {
      try { chartInstances[k].destroy(); } catch (e) {}
      delete chartInstances[k];
    }
  });

  const elP = document.getElementById('chartRatioProfit');
  if (elP) {
    chartInstances.ratioProfit = new Chart(elP, {
      type: 'line',
      data: {
        labels: months,
        datasets: [
          { label: 'Gross Margin %', data: [40.2, 41.0, 40.5, 41.8, 42.1, 42.5], borderColor: c.blue, tension: 0.35, pointRadius: 4, pointBackgroundColor: c.blue },
          { label: 'Net Margin %', data: [15.1, 16.0, 15.8, 17.2, 17.9, 18.4], borderColor: c.green, tension: 0.35, pointRadius: 4, pointBackgroundColor: c.green },
          { label: 'Operating Margin %', data: [22.0, 22.8, 23.1, 23.9, 24.2, 24.8], borderColor: c.purple, tension: 0.35, pointRadius: 4, pointBackgroundColor: c.purple }
        ]
      },
      options: {
        ...baseOptions(c),
        interaction: { mode: 'index', intersect: false },
        plugins: {
          ...baseOptions(c).plugins,
          datalabels: { display: (ctx) => ctx.dataIndex === ctx.dataset.data.length - 1, color: c.text, font: { size: 9, weight: '600' }, align: 'top', formatter: (v) => v.toFixed(1) + '%' },
          tooltip: { ...baseOptions(c).plugins.tooltip, callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.raw.toFixed(1)}%` } }
        },
        scales: {
          ...baseOptions(c).scales,
          y: { ...baseOptions(c).scales.y, ticks: { color: c.text, font: { size: 11 }, callback: v => v + '%' } }
        }
      }
    });
  }

  const elL = document.getElementById('chartRatioLiquidity');
  if (elL) {
    chartInstances.ratioLiquidity = new Chart(elL, {
      type: 'line',
      data: {
        labels: months,
        datasets: [
          { label: 'Current Ratio', data: [1.85, 1.92, 1.98, 2.05, 2.10, 2.15], borderColor: c.blue, tension: 0.35, pointRadius: 4, pointBackgroundColor: c.blue },
          { label: 'Quick Ratio', data: [1.40, 1.48, 1.52, 1.58, 1.62, 1.68], borderColor: c.teal, tension: 0.35, pointRadius: 4, pointBackgroundColor: c.teal }
        ]
      },
      options: {
        ...baseOptions(c),
        interaction: { mode: 'index', intersect: false },
        plugins: {
          ...baseOptions(c).plugins,
          datalabels: { display: (ctx) => ctx.dataIndex === ctx.dataset.data.length - 1, color: c.text, font: { size: 9, weight: '600' }, align: 'top', formatter: (v) => v.toFixed(2) },
          tooltip: { ...baseOptions(c).plugins.tooltip, callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.raw.toFixed(2)}` } }
        }
      }
    });
  }

  const elR = document.getElementById('chartRatioReturns');
  if (elR) {
    chartInstances.ratioReturns = new Chart(elR, {
      type: 'bar',
      data: {
        labels: months,
        datasets: [
          { label: 'ROE %', data: [18.5, 19.2, 19.8, 20.5, 21.2, 22.1], backgroundColor: c.blue, borderRadius: 6, barPercentage: 0.7 },
          { label: 'ROA %', data: [11.2, 11.8, 12.4, 13.0, 13.6, 14.2], backgroundColor: c.green, borderRadius: 6, barPercentage: 0.7 }
        ]
      },
      options: {
        ...baseOptions(c),
        plugins: {
          ...baseOptions(c).plugins,
          datalabels: { color: c.text, font: { size: 9, weight: '600' }, anchor: 'end', align: 'top', display: 'auto', formatter: (v) => v.toFixed(1) + '%' },
          tooltip: { ...baseOptions(c).plugins.tooltip, callbacks: { label: ctx => ` ${ctx.dataset.label}: ${ctx.raw.toFixed(1)}%` } }
        },
        scales: {
          ...baseOptions(c).scales,
          y: { ...baseOptions(c).scales.y, ticks: { color: c.text, font: { size: 11 }, callback: v => v + '%' } }
        }
      }
    });
  }

  const elB = document.getElementById('chartBudgetActual');
  if (elB) {
    chartInstances.ratioBudget = new Chart(elB, {
      type: 'bar',
      data: {
        labels: ['Revenue', 'OpEx', 'Prof. Fees', 'Supplies', 'Net Income'],
        datasets: [
          { label: 'Budget', data: [800000, 500000, 40000, 20000, 140000], backgroundColor: '#94a3b8', borderRadius: 6, barPercentage: 0.7 },
          { label: 'Actual', data: [850000, 520000, 48500, 18200, 156400], backgroundColor: c.blue, borderRadius: 6, barPercentage: 0.7 }
        ]
      },
      options: {
        ...baseOptions(c),
        plugins: {
          ...baseOptions(c).plugins,
          datalabels: { color: c.text, font: { size: 9, weight: '600' }, anchor: 'end', align: 'top', display: 'auto', formatter: (v) => v >= 1000 ? '₱' + (v/1000).toFixed(0) + 'k' : '₱' + v },
          tooltip: { ...baseOptions(c).plugins.tooltip, callbacks: { label: ctx => ` ${ctx.dataset.label}: ₱${ctx.raw.toLocaleString()}` } }
        },
        scales: {
          ...baseOptions(c).scales,
          y: { ...baseOptions(c).scales.y, ticks: { color: c.text, font: { size: 11 }, callback: v => '₱' + (v >= 1000 ? (v/1000) + 'k' : v) } }
        }
      }
    });
  }

  ['ratioProfit', 'ratioLiquidity', 'ratioReturns', 'ratioBudget'].forEach(k => {
    if (chartInstances[k]) enableDblClickReset(chartInstances[k]);
  });
}

function enableDblClickReset(chart) {
  if (!chart || !chart.canvas) return;
  chart.canvas.addEventListener('dblclick', () => {
    if (typeof chart.resetZoom === 'function') chart.resetZoom();
  });
}

function destroyCharts() {
  Object.values(chartInstances).forEach(ch => { try { ch.destroy(); } catch(e){} });
  for (const k of Object.keys(chartInstances)) delete chartInstances[k];
}

function initCharts() {
  if (typeof Chart === 'undefined') return;
  destroyCharts();
  const c = chartColors();
  const months = ['Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

  // Revenue vs Expenses – grouped bar
  const el1 = document.getElementById('chartRevenueExpense');
  if (el1) {
    chartInstances.revExp = new Chart(el1, {
      type: 'bar',
      data: {
        labels: months,
        datasets: [
          {
            label: 'Revenue',
            data: [620000, 710000, 680000, 790000, 820000, 850000],
            backgroundColor: c.blue,
            borderRadius: 6,
            barPercentage: 0.7,
          },
          {
            label: 'Expenses',
            data: [410000, 450000, 480000, 500000, 530000, 586700],
            backgroundColor: c.orange,
            borderRadius: 6,
            barPercentage: 0.7,
          }
        ]
      },
      options: {
        ...baseOptions(c),
        plugins: {
          ...baseOptions(c).plugins,
          tooltip: {
            ...baseOptions(c).plugins.tooltip,
            callbacks: {
              label: ctx => ` ${ctx.dataset.label}: ₱${ctx.raw.toLocaleString()}`
            }
          },
          datalabels: {
            color: c.text,
            font: { size: 9, weight: '600' },
            anchor: 'end',
            align: 'top',
            offset: 0,
            clamp: true,
            display: 'auto',
            formatter: (value) => value >= 1000 ? '₱' + (value/1000).toFixed(0) + 'k' : '₱' + value
          }
        },
        scales: {
          ...baseOptions(c).scales,
          y: {
            ...baseOptions(c).scales.y,
            ticks: {
              color: c.text,
              font: { size: 11 },
              callback: v => '₱' + (v >= 1000 ? (v/1000) + 'k' : v)
            }
          }
        }
      }
    });
  }

  // Voucher status doughnut
  const el2 = document.getElementById('chartVoucherStatus');
  if (el2) {
    chartInstances.voucherStatus = new Chart(el2, {
      type: 'doughnut',
      data: {
        labels: ['Posted', 'For review', 'Draft', 'Submitted'],
        datasets: [{
          data: [95, 18, 8, 7],
          backgroundColor: [c.green, c.orange, c.text, c.blue],
          borderWidth: 0,
          hoverOffset: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '62%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: { color: c.text, boxWidth: 12, padding: 12, font: { size: 12 } }
          },
          tooltip: {
            backgroundColor: c.surface === '#111827' ? '#1e293b' : '#0f172a',
            callbacks: {
              label: ctx => ` ${ctx.label}: ${ctx.raw} vouchers`
            }
          },
          datalabels: {
            color: '#fff',
            font: { size: 11, weight: '700' },
            formatter: (value, ctx) => {
              const total = ctx.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
              const pct = total ? Math.round(value / total * 100) : 0;
              return pct >= 8 ? pct + '%' : '';
            }
          }
        }
      }
    });
  }

  // Cash flow line
  const el3 = document.getElementById('chartCashFlow');
  if (el3) {
    chartInstances.cashFlow = new Chart(el3, {
      type: 'line',
      data: {
        labels: months,
        datasets: [
          {
            label: 'Collections',
            data: [380000, 420000, 390000, 510000, 480000, 540000],
            borderColor: c.green,
            backgroundColor: c.green + '22',
            fill: true,
            tension: 0.35,
            pointRadius: 4,
            pointBackgroundColor: c.green,
          },
          {
            label: 'Disbursements',
            data: [290000, 310000, 340000, 360000, 390000, 420000],
            borderColor: c.red,
            backgroundColor: c.red + '18',
            fill: true,
            tension: 0.35,
            pointRadius: 4,
            pointBackgroundColor: c.red,
          }
        ]
      },
      options: {
        ...baseOptions(c),
        interaction: { mode: 'index', intersect: false },
        plugins: {
          ...baseOptions(c).plugins,
          tooltip: {
            ...baseOptions(c).plugins.tooltip,
            callbacks: {
              label: ctx => ` ${ctx.dataset.label}: ₱${ctx.raw.toLocaleString()}`
            }
          },
          datalabels: {
            color: c.text,
            font: { size: 9, weight: '600' },
            align: 'top',
            anchor: 'end',
            offset: 4,
            // Only show label on the last point of each series
            display: (ctx) => ctx.dataIndex === ctx.dataset.data.length - 1,
            formatter: (value) => value >= 1000 ? '₱' + (value/1000).toFixed(0) + 'k' : '₱' + value
          }
        },
        scales: {
          ...baseOptions(c).scales,
          y: {
            ...baseOptions(c).scales.y,
            ticks: {
              color: c.text,
              font: { size: 11 },
              callback: v => '₱' + (v >= 1000 ? (v/1000) + 'k' : v)
            }
          }
        }
      }
    });
  }

  // Expense breakdown horizontal bar
  const el4 = document.getElementById('chartExpenseBreakdown');
  if (el4) {
    chartInstances.expense = new Chart(el4, {
      type: 'bar',
      data: {
        labels: ['Salaries', 'Professional Fees', 'Office Supplies', 'Utilities', 'Depreciation', 'Other'],
        datasets: [{
          label: 'Amount',
          data: [280000, 48500, 18200, 32000, 15000, 45000],
          backgroundColor: [c.blue, c.purple, c.teal, c.orange, c.pink, c.text],
          borderRadius: 6,
          barPercentage: 0.65,
        }]
      },
      options: {
        indexAxis: 'y',
        ...baseOptions(c),
        plugins: {
          ...baseOptions(c).plugins,
          legend: { display: false },
          tooltip: {
            ...baseOptions(c).plugins.tooltip,
            callbacks: {
              label: ctx => ` ₱${ctx.raw.toLocaleString()}`
            }
          },
          datalabels: {
            color: c.text,
            font: { size: 10, weight: '600' },
            anchor: 'end',
            align: 'right',
            offset: 4,
            clamp: true,
            formatter: (value) => '₱' + value.toLocaleString()
          }
        },
        scales: {
          ...baseOptions(c).scales,
          x: {
            ...baseOptions(c).scales.x,
            ticks: {
              color: c.text,
              font: { size: 11 },
              callback: v => '₱' + (v >= 1000 ? (v/1000) + 'k' : v)
            }
          }
        }
      }
    });
  }

  // VAT quarterly
  const el5 = document.getElementById('chartVat');
  if (el5) {
    chartInstances.vat = new Chart(el5, {
      type: 'bar',
      data: {
        labels: ['Q1', 'Q2', 'Q3', 'Q4'],
        datasets: [
          {
            label: 'Output VAT',
            data: [42000, 51000, 48000, 60000],
            backgroundColor: c.blue,
            borderRadius: 6,
            barPercentage: 0.7,
          },
          {
            label: 'Input VAT',
            data: [18000, 22000, 20000, 24000],
            backgroundColor: c.teal,
            borderRadius: 6,
            barPercentage: 0.7,
          }
        ]
      },
      options: {
        ...baseOptions(c),
        plugins: {
          ...baseOptions(c).plugins,
          tooltip: {
            ...baseOptions(c).plugins.tooltip,
            callbacks: {
              label: ctx => ` ${ctx.dataset.label}: ₱${ctx.raw.toLocaleString()}`
            }
          },
          datalabels: {
            color: c.text,
            font: { size: 9, weight: '600' },
            anchor: 'end',
            align: 'top',
            clamp: true,
            display: 'auto',
            formatter: (value) => value >= 1000 ? '₱' + (value/1000).toFixed(0) + 'k' : '₱' + value
          }
        },
        scales: {
          ...baseOptions(c).scales,
          y: {
            ...baseOptions(c).scales.y,
            ticks: {
              color: c.text,
              font: { size: 11 },
              callback: v => '₱' + (v >= 1000 ? (v/1000) + 'k' : v)
            }
          }
        }
      }
    });
  }

  // Withholding overview
  const el6 = document.getElementById('chartWithholding');
  if (el6) {
    chartInstances.withholding = new Chart(el6, {
      type: 'doughnut',
      data: {
        labels: ['EWT Payable', 'CWT Receivable', 'Compensation WT'],
        datasets: [{
          data: [12500, 8000, 18500],
          backgroundColor: [c.orange, c.green, c.purple],
          borderWidth: 0,
          hoverOffset: 6
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '58%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: { color: c.text, boxWidth: 12, padding: 12, font: { size: 12 } }
          },
          tooltip: {
            backgroundColor: c.surface === '#111827' ? '#1e293b' : '#0f172a',
            callbacks: {
              label: ctx => ` ${ctx.label}: ₱${ctx.raw.toLocaleString()}`
            }
          },
          datalabels: {
            color: '#fff',
            font: { size: 10, weight: '700' },
            formatter: (value) => {
              if (value >= 1000) return '₱' + (value / 1000).toFixed(1) + 'k';
              return '₱' + value;
            }
          }
        }
      }
    });
  }

  // Enable double-click reset on zoomable (cartesian) charts
  ['revExp', 'cashFlow', 'expense', 'vat'].forEach(k => {
    if (chartInstances[k]) enableDblClickReset(chartInstances[k]);
  });

  // Ratio / management report charts
  if (typeof initRatioCharts === 'function') initRatioCharts();
}

// Init charts after DOM ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initCharts);
} else {
  initCharts();
}


// Dark mode toggle
(function initTheme() {
  const root = document.documentElement;
  const btn = document.getElementById('themeToggle');
  const saved = localStorage.getItem('nw-theme');
  const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
  const theme = saved || (prefersDark ? 'dark' : 'light');

  function apply(t) {
    if (t === 'dark') {
      root.setAttribute('data-theme', 'dark');
      if (btn) btn.textContent = '☀️';
    } else {
      root.removeAttribute('data-theme');
      if (btn) btn.textContent = '🌙';
    }
    localStorage.setItem('nw-theme', t);
    // Refresh charts so colors match theme
    if (typeof initCharts === 'function') {
      setTimeout(initCharts, 50);
    }
  }

  apply(theme);

  if (btn) {
    btn.addEventListener('click', () => {
      const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      apply(next);
    });
  }
})();

// v1.3 feature-module interactions (prototype-only, in-memory)
document.getElementById('arApForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const type = document.getElementById('arType').value;
  const party = document.getElementById('arParty').value.trim();
  const ref = document.getElementById('arRef').value.trim();
  const date = document.getElementById('arDate').value;
  const due = document.getElementById('arDue').value || '—';
  const amount = Number(document.getElementById('arAmount').value);
  if (!party || !ref || amount <= 0) return showToast('Enter a party, reference, and valid amount.', 'error');
  const row = document.createElement('tr');
  [type, party, ref, date, due, '₱' + amount.toLocaleString('en-PH',{minimumFractionDigits:2}), 'Draft'].forEach(v => {
    const td = document.createElement('td'); td.textContent = v; row.appendChild(td);
  });
  document.getElementById('arRows').prepend(row);
  e.target.reset(); showToast('Entry added to the prototype register.');
});
document.getElementById('arSearch')?.addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  document.querySelectorAll('#arRows tr').forEach(r => r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none');
});
document.getElementById('subscriberForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const id = document.getElementById('subId').value.trim();
  const name = document.getElementById('subName').value.trim();
  const period = document.getElementById('subPeriod').value;
  const plan = Number(document.getElementById('subPlan').value);
  const paid = Number(document.getElementById('subPaid').value);
  const channel = document.getElementById('subChannel').value;
  if (!id || !name || paid <= 0) return showToast('Enter subscriber details and a valid collection amount.', 'error');
  const row = document.createElement('tr');
  [id,name,period,'₱'+plan.toLocaleString('en-PH',{minimumFractionDigits:2}),'₱'+paid.toLocaleString('en-PH',{minimumFractionDigits:2}),channel].forEach(v=>{const td=document.createElement('td');td.textContent=v;row.appendChild(td);});
  document.getElementById('subRows').prepend(row); e.target.reset(); showToast('Collection added to the sample register.');
});
document.getElementById('forecastForm')?.addEventListener('submit', e => {
  e.preventDefault();
  const cash = Number(document.getElementById('fcCash').value);
  const incoming = Number(document.getElementById('fcIn').value);
  const outgoing = Number(document.getElementById('fcOut').value);
  const months = Number(document.getElementById('fcMonths').value);
  const net = incoming - outgoing;
  const ending = cash + net * months;
  document.getElementById('forecastResult').textContent =
    `Estimated net monthly cash movement: ₱${net.toLocaleString('en-PH',{minimumFractionDigits:2})}. Projected cash after ${months} months: ₱${ending.toLocaleString('en-PH',{minimumFractionDigits:2})}. This is a simple assumption-based estimate, not a cash flow statement.`;
});



// Check register prototype interactions — in-memory only
function addCheckRow(tbodyId, values) {
  const tr=document.createElement('tr'); values.forEach(v=>{const td=document.createElement('td');td.textContent=v;tr.appendChild(td)}); document.getElementById(tbodyId).prepend(tr);
}
function money(v){return '₱'+Number(v).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2})}
document.getElementById('checkInForm')?.addEventListener('submit',e=>{
 e.preventDefault(); const no=document.getElementById('inNo').value.trim(), bank=document.getElementById('inBank').value.trim(), amount=Number(document.getElementById('inAmount').value);
 const duplicate=[...document.querySelectorAll('#checkInRows tr')].some(r=>r.cells[0]?.textContent===no && r.cells[1]?.textContent===bank);
 if(duplicate)return showToast('This check number is already recorded for that bank.','error');
 addCheckRow('checkInRows',[no,bank,document.getElementById('inDrawer').value,document.getElementById('inReceived').value,document.getElementById('inDate').value,money(amount),document.getElementById('inRef').value||'—',document.getElementById('inBy').value,document.getElementById('inStatus').value]);
 e.target.reset(); showToast('Received check recorded. Verify the physical check and supporting receipt.');
});
document.getElementById('checkOutForm')?.addEventListener('submit',e=>{
 e.preventDefault(); const no=document.getElementById('outNo').value.trim(), bank=document.getElementById('outBank').value, amount=Number(document.getElementById('outAmount').value);
 const duplicate=[...document.querySelectorAll('#checkOutRows tr')].some(r=>r.cells[0]?.textContent===no && r.cells[1]?.textContent===bank);
 if(duplicate)return showToast('This check number is already recorded for that bank account.','error');
 addCheckRow('checkOutRows',[no,bank,document.getElementById('outPayee').value,document.getElementById('outDate').value,document.getElementById('outRelease').value,money(amount),document.getElementById('outRef').value,document.getElementById('outPrepared').value+' / '+document.getElementById('outApproved').value,document.getElementById('outRecipient').value,document.getElementById('outStatus').value]);
 e.target.reset(); showToast('Outgoing check recorded. Confirm approval and recipient acknowledgment.');
});
[['checkInSearch','checkInRows'],['checkOutSearch','checkOutRows']].forEach(([inputId,rowsId])=>document.getElementById(inputId)?.addEventListener('input',e=>{const q=e.target.value.toLowerCase();document.querySelectorAll('#'+rowsId+' tr').forEach(r=>r.style.display=r.textContent.toLowerCase().includes(q)?'':'none')}));


// v1.4 enterprise module interactions — in-memory prototype only
document.getElementById('prForm')?.addEventListener('submit',e=>{
 e.preventDefault(); const item=document.getElementById('prItem').value.trim(), by=document.getElementById('prBy').value.trim(), qty=Number(document.getElementById('prQty').value), cost=Number(document.getElementById('prCost').value);
 if(!item||!by||qty<1||cost<0)return showToast('Complete the purchase request fields.','error');
 const tr=document.createElement('tr'); [ 'PR-DRAFT', 'Requesting department', item, '₱'+(qty*cost).toLocaleString('en-PH',{minimumFractionDigits:2}), 'Draft for approval'].forEach(v=>{let td=document.createElement('td');td.textContent=v;tr.appendChild(td)});document.getElementById('prRows').prepend(tr);e.target.reset();showToast('Purchase request added to the prototype register.');
});
document.getElementById('stockForm')?.addEventListener('submit',e=>{
 e.preventDefault(); const sku=document.getElementById('stockSku').value.trim(), desc=document.getElementById('stockDesc').value.trim(), qty=Number(document.getElementById('stockQty').value), type=document.getElementById('stockType').value, ref=document.getElementById('stockRef').value||'—';
 if(!sku||!desc||qty<1)return showToast('Enter valid item and quantity.','error');
 const tr=document.createElement('tr'); [sku,desc,'Selected warehouse',qty+' units','—','Pending valuation',type+' · '+ref].forEach(v=>{let td=document.createElement('td');td.textContent=v;tr.appendChild(td)});document.getElementById('stockRows').prepend(tr);e.target.reset();showToast('Stock movement recorded in the prototype register. Confirm valuation and authorization.');
});
document.getElementById('aoForm')?.addEventListener('submit',e=>{
 e.preventDefault(); const area=document.getElementById('aoArea').value,name=document.getElementById('aoName').value.trim(),col=Number(document.getElementById('aoCollected').value),rem=Number(document.getElementById('aoRemit').value),variance=col-rem;
 if(!name||col<0||rem<0)return showToast('Complete the AO report fields.','error');
 const tr=document.createElement('tr'); [area,'—','₱'+col.toLocaleString('en-PH',{minimumFractionDigits:2}),'₱'+rem.toLocaleString('en-PH',{minimumFractionDigits:2}),'₱'+variance.toLocaleString('en-PH',{minimumFractionDigits:2}),'Pending','Submitted by '+name].forEach(v=>{let td=document.createElement('td');td.textContent=v;tr.appendChild(td)});document.getElementById('aoRows').prepend(tr);e.target.reset();showToast('AO remittance report submitted for reconciliation.');
});
document.getElementById('projectCostForm')?.addEventListener('submit',e=>{
 e.preventDefault(); const amount=Number(document.getElementById('projectCost').value); if(amount<=0)return showToast('Enter a valid project cost.','error');document.getElementById('projectCostMsg').textContent='Cost of ₱'+amount.toLocaleString('en-PH',{minimumFractionDigits:2})+' captured as an unposted draft. Link to source voucher and project code before posting.';e.target.reset();showToast('Project cost draft captured.');
});


// Version 1.7 — Treasury & Cash Control prototype interactions
(function(){
  const money = n => '₱' + Number(n||0).toLocaleString('en-PH',{minimumFractionDigits:2,maximumFractionDigits:2});
  const val = id => document.getElementById(id)?.value ?? '';
  const addRow = (id, cells) => {
    const body=document.getElementById(id); if(!body) return;
    const tr=document.createElement('tr');
    cells.forEach((v)=>{const td=document.createElement('td');td.textContent=String(v);tr.appendChild(td)});
    body.prepend(tr);
  };
  window.calculateTreasuryRecon = function(){
    const statement=Number(val('trStatementBal')), book=Number(val('trBookBal'));
    if(!val('trReconDate') || !val('trReconBy') || !val('trStatementBal') || !val('trBookBal')) return showToast('Complete the reconciliation details first.','error');
    const diff=statement-book;
    const box=document.getElementById('trReconResult');
    box.textContent='Statement less book balance: '+money(diff)+'. '+(Math.abs(diff)<0.005?'Balances agree. Complete transaction matching and approval before finalizing.':'Difference requires investigation. Review outstanding checks, deposits in transit, bank fees, and unrecorded credits.');
    box.dataset.difference=String(diff);
    box.style.color=Math.abs(diff)<0.005?'var(--green)':'var(--red)';
  };
  window.saveTreasuryRecon = function(){
    if(!val('trReconDate') || !val('trReconBy') || !val('trStatementBal') || !val('trBookBal')) return showToast('Complete the reconciliation details first.','error');
    const diff=Number(val('trStatementBal'))-Number(val('trBookBal'));
    addRow('treasuryTransferRows',['Recon draft',val('trReconBank'),val('trReconDate'),val('trStatementRef')||'—',money(diff),'Draft — not approved']);
    showToast('Reconciliation draft saved in this session. Match individual statement lines before approval.');
  };
  document.getElementById('treasuryTransferForm')?.addEventListener('submit',e=>{
    e.preventDefault();
    const amount=Number(val('trTransferAmount'));
    if(amount<=0 || val('trFrom')===val('trTo')) return showToast('Enter a valid amount and choose different source and destination accounts.','error');
    addRow('treasuryTransferRows',[val('trTransferDate'),val('trFrom'),val('trTo'),val('trTransferRef'),money(amount),'Pending confirmation']);
    e.target.reset(); showToast('Fund transfer recorded as pending. Confirm receipt before marking completed.');
  });
  document.getElementById('treasuryPaymentForm')?.addEventListener('submit',e=>{
    e.preventDefault();
    const amount=Number(val('trPayAmount')); if(amount<=0) return showToast('Enter a valid payment amount.','error');
    addRow('treasuryPaymentRows',[val('trDueDate'),val('trPayee'),val('trPayCat'),val('trPayRef')||'—',money(amount),val('trPriority'), 'Scheduled']);
    e.target.reset(); showToast('Payment added to the cash commitment schedule. It is not yet a payment or posted expense.');
  });
  document.getElementById('treasuryPettyForm')?.addEventListener('submit',e=>{
    e.preventDefault();
    const amount=Number(val('trPettyAmount')); if(amount<=0) return showToast('Enter a valid petty cash amount.','error');
    addRow('treasuryPettyRows',[val('trPettyDate'),val('trCustodian'),val('trPettyType'),val('trPettyPurpose'),money(amount),val('trPettyRef')||'Pending supporting document']);
    e.target.reset(); showToast('Petty cash activity recorded in this session. Attach proof and obtain approval.');
  });
})();


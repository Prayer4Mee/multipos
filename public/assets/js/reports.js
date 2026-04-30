// JS for Views/restaurant/reports.php
// ============================================================
// reports.js — Reports Page (no PHP tags)
// All PHP/CI4 values are passed in via window.REPORTS_CONFIG
// which is defined in the view file as a small inline <script>.
// ============================================================

const reportsCfg = window.REPORTS_CONFIG;

let salesChart, paymentChart;

// ============================================================
// DATE HELPERS
// ============================================================

// Global date formatting function
function formatDateISO(d) {
    const year  = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day   = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

// Global preset dates function
function getPresetDates(preset) {
    const today = new Date();

    switch (preset) {
        case 'today': {
            const dateStr = formatDateISO(today);
            return { from: dateStr, to: dateStr };
        }
        case 'yesterday': {
            const yesterday = new Date(today);
            yesterday.setDate(today.getDate() - 1);
            const dateStr = formatDateISO(yesterday);
            return { from: dateStr, to: dateStr };
        }
        case 'week': {
            const weekStart = new Date(today);
            const diff = weekStart.getDate() - weekStart.getDay();
            weekStart.setDate(diff);
            return {
                from: formatDateISO(weekStart),
                to:   formatDateISO(today)
            };
        }
        case 'month': {
            const monthStart = new Date(today.getFullYear(), today.getMonth(), 1);
            return {
                from: formatDateISO(monthStart),
                to:   formatDateISO(today)
            };
        }
        default:
            return null;
    }
}

// Helper function to detect which preset a date range matches
function detectPreset(fromDate, toDate) {
    const todayStr = formatDateISO(new Date());

    if (fromDate === toDate) {
        if (fromDate === todayStr) return 'today';

        const yesterday = new Date();
        yesterday.setDate(yesterday.getDate() - 1);
        if (fromDate === formatDateISO(yesterday)) return 'yesterday';
    }

    // Check "this week"
    const weekDates = getPresetDates('week');
    if (fromDate === weekDates.from && toDate === weekDates.to) return 'week';

    // Check "this month"
    const monthDates = getPresetDates('month');
    if (fromDate === monthDates.from && toDate === monthDates.to) return 'month';

    return 'custom';
}

// ============================================================
// DATE RANGE UI
// ============================================================
function handleDateRangeChange() {
    const dateRange = $('#dateRange').val();

    // Show/hide custom date inputs
    if (dateRange === 'custom') {
        $('#customDateRange, #customDateRange2').show();
    } else {
        $('#customDateRange, #customDateRange2').hide();
        // Update the date inputs with preset values
        const dates = getPresetDates(dateRange);
        if (dates) {
            $('#fromDate').val(dates.from);
            $('#toDate').val(dates.to);
        }
    }

    // Only reinitialize charts immediately if the data already matches
    // (i.e. the rangeType in the URL matches what was just selected).
    // For yesterday specifically, the config data is server-rendered for
    // the current page load — reinitializing without a reload would show
    // the wrong dataset. So we only refresh charts when the selection
    // matches the rangeType already in the URL (data is already correct).
    const urlParams       = new URLSearchParams(window.location.search);
    const currentRangeType = urlParams.get('rangeType') || 'month';
    if (dateRange === currentRangeType) {
        initializeCharts();
    }
    // Otherwise the user should click "Apply Filter" to reload with correct data.
}

// ============================================================
// CHARTS
// ============================================================
function initializeCharts() {
    try {
        // Check what data we should use based on the current range
        const dateRange = $('#dateRange').val();
        const isHourly  = (dateRange === 'today' || dateRange === 'yesterday');

        let chartLabels = [];
        let chartData   = [];
        let chartTitle  = 'Sales Trend';

        if (isHourly) {
            // Use hourly data from config
            const hourlyData = reportsCfg.hourlySales;

            // Create labels and data for all 24 hours
            for (let i = 0; i < 24; i++) {
                const hour = String(i).padStart(2, '0');
                chartLabels.push(hour + ':00');

                // Find data for this hour
                const hourData = hourlyData.find(item => parseInt(item.hour) === i);
                chartData.push(hourData ? parseFloat(hourData.total_sales) : 0);
            }

            chartTitle = dateRange === 'today' ? 'Hourly Sales - Today' : 'Hourly Sales - Yesterday';
        } else {
            // Use daily data from config
            const salesData = reportsCfg.dailySales;
            chartLabels = salesData.map(item => item.sale_date);
            chartData   = salesData.map(item => parseFloat(item.total_daily_sales));
            chartTitle  = 'Daily Sales Trend';
        }

        // Update the chart title
        $('#chartTitle').text(chartTitle);

        const salesCtx = document.getElementById('salesChart').getContext('2d');

        // Destroy existing chart if it exists
        if (salesChart) {
            salesChart.destroy();
        }

        salesChart = new Chart(salesCtx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: chartTitle,
                    data: chartData,
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1,
                    fill: true,
                    pointRadius: 4,
                    pointBackgroundColor: 'rgb(75, 192, 192)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 3,
                    hoverOffset: 20,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function (value) {
                                return '₱' + value.toLocaleString('en-US', { minimumFractionDigits: 0 });
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return '₱' + context.parsed.y.toLocaleString('en-US', { minimumFractionDigits: 2 });
                            }
                        }
                    }
                }
            }
        });

        // Initialize Payment Methods Chart
        const paymentData = reportsCfg.paymentMethods;
        const paymentCtx  = document.getElementById('paymentChart').getContext('2d');

        // Destroy existing payment chart if it exists
        if (paymentChart) {
            paymentChart.destroy();
        }

        paymentChart = new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: paymentData.map(p => {
                    const method = p.payment_method || 'unknown';
                    return method.charAt(0).toUpperCase() + method.slice(1);
                }),
                datasets: [{
                    data: paymentData.map(p => parseFloat(p.total_amount)),
                    backgroundColor: [
                        '#CE8147',
                        '#783F8E',
                        '#A52422',
                        '#202c59',
                        '#581f18'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 20,       // added
                    hoverBorderWidth: 5,   // added
                    hoverBorderColor: '#ffffff' // added
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: {
                    animateScale: true,  // added
                },
                hover: {
                    animationDuration: 150,  // added
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 16,
                            usePointStyle: false, // squared back
                            font: { size: 13 }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const pct   = ((context.parsed / total) * 100).toFixed(1);
                                return ` ₱${context.parsed.toLocaleString('en-US', { minimumFractionDigits: 2 })} (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });

    } catch (error) {
        console.error('Error initializing charts:', error);
    }
}
// ============================================================
// Switch toggle for hourly sales (AVG and SUM)
// ============================================================
function switchHourlyView(mode) {
    const totalBody  = document.getElementById('hourlyTotalBody');
    const avgBody    = document.getElementById('hourlyAvgBody');
    const btnTotal   = document.getElementById('btnTotal');
    const btnAverage = document.getElementById('btnAverage');
    const header     = document.getElementById('hourlySalesHeader');

    if (mode === 'total') {
        totalBody.classList.remove('hidden');
        avgBody.classList.add('hidden');
        btnTotal.classList.add('bg-red-500', 'text-white');
        btnTotal.classList.remove('bg-white', 'text-slate-500');
        btnAverage.classList.add('bg-white', 'text-slate-500');
        btnAverage.classList.remove('bg-red-500', 'text-white');
        header.textContent = 'Sales';
    } else {
        avgBody.classList.remove('hidden');
        totalBody.classList.add('hidden');
        btnAverage.classList.add('bg-red-500', 'text-white');
        btnAverage.classList.remove('bg-white', 'text-slate-500');
        btnTotal.classList.add('bg-white', 'text-slate-500');
        btnTotal.classList.remove('bg-red-500', 'text-white');
        header.textContent = 'Avg Sales / Day';
    }

    // Sync the visible tbody's rows to match the Show More/Less button state
    const bodyId      = mode === 'total' ? 'hourlyTotalBody' : 'hourlyAvgBody';
    const rowClass    = mode === 'total' ? '.hourly-row' : '.hourly-avg-row';
    const showMoreBtn = document.querySelector(`#${bodyId} button`);

    if (showMoreBtn) {
        const isExpanded = showMoreBtn.dataset.expanded === 'true';
        document.querySelectorAll(`#${bodyId} ${rowClass}`).forEach((row, i) => {
            if (i >= 5) {
                row.classList.toggle('d-none', !isExpanded);
            }
        });
    }
}
// ============================================================
// TABLE TOGGLE
// ============================================================
function toggleHourlyRows(btn) {
    const isExpanded = btn.dataset.expanded === 'true';

    // Determine which tbody is currently visible
    const totalBody = document.getElementById('hourlyTotalBody');
    const isTotal   = !totalBody.classList.contains('hidden');
    const bodyId    = isTotal ? 'hourlyTotalBody' : 'hourlyAvgBody';
    const rowClass  = isTotal ? '.hourly-row' : '.hourly-avg-row';

    document.querySelectorAll(`#${bodyId} ${rowClass}`).forEach((row, i) => {
        if (i >= 5) {
            row.classList.toggle('d-none', isExpanded);
        }
    });

    btn.dataset.expanded = isExpanded ? 'false' : 'true';
    btn.innerHTML = isExpanded
        ? 'Show More <i class="fas fa-chevron-down ml-1"></i>'
        : 'Show Less <i class="fas fa-chevron-up ms-1"></i>';
}

function switchHourlyView(mode) {
    const totalBody  = document.getElementById('hourlyTotalBody');
    const avgBody    = document.getElementById('hourlyAvgBody');
    const btnTotal   = document.getElementById('btnTotal');
    const btnAverage = document.getElementById('btnAverage');
    const header     = document.getElementById('hourlySalesHeader');
    const showMoreBtn = document.getElementById('hourlyShowMoreBtn');

    if (mode === 'total') {
        totalBody.classList.remove('hidden');
        avgBody.classList.add('hidden');
        btnTotal.classList.add('bg-red-500', 'text-white');
        btnTotal.classList.remove('bg-white', 'text-slate-500');
        btnAverage.classList.add('bg-white', 'text-slate-500');
        btnAverage.classList.remove('bg-red-500', 'text-white');
        header.textContent = 'Sales';
    } else {
        avgBody.classList.remove('hidden');
        totalBody.classList.add('hidden');
        btnAverage.classList.add('bg-red-500', 'text-white');
        btnAverage.classList.remove('bg-white', 'text-slate-500');
        btnTotal.classList.add('bg-white', 'text-slate-500');
        btnTotal.classList.remove('bg-red-500', 'text-white');
        header.textContent = 'Avg Sales / Day';
    }

    // Apply the same expanded state to the newly visible tbody
    if (showMoreBtn) {
        const isExpanded  = showMoreBtn.dataset.expanded === 'true';
        const bodyId      = mode === 'total' ? 'hourlyTotalBody' : 'hourlyAvgBody';
        const rowClass    = mode === 'total' ? '.hourly-row' : '.hourly-avg-row';

        document.querySelectorAll(`#${bodyId} ${rowClass}`).forEach((row, i) => {
            if (i >= 5) {
                row.classList.toggle('d-none', !isExpanded);
            }
        });
    }
}

// ============================================================
// TABLE TOGGLE (for Recent Orders, Top Items, etc.)
// ============================================================
function toggleRows(containerId, rowSelector, collapsedCount, expandedCount, btn) {
    const rows = containerId
        ? document.querySelectorAll(`#${containerId} ${rowSelector}`)
        : document.querySelectorAll(rowSelector);

    const isExpanded = btn.dataset.expanded === 'true';

    rows.forEach((row, i) => {
        if (i < collapsedCount) {
            // Always make sure the first N rows are visible
            row.classList.remove('d-none');
        } else {
            if (isExpanded) {
                row.classList.add('d-none');
            } else {
                row.classList.remove('d-none');
            }
        }
    });

    btn.dataset.expanded = isExpanded ? 'false' : 'true';
    btn.innerHTML = isExpanded
        ? 'Show More <i class="fas fa-chevron-down ms-1"></i>'
        : 'Show Less <i class="fas fa-chevron-up ms-1"></i>';
}

// ============================================================
// INIT
// ============================================================
$(document).ready(function () {
    const urlParams      = new URLSearchParams(window.location.search);
    const fromDateParam  = urlParams.get('fromDate');
    const toDateParam    = urlParams.get('toDate');
    const rangeTypeParam = urlParams.get('rangeType');

    // 1. Check if we have dates in the URL first
    if (fromDateParam && toDateParam) {
        $('#fromDate').val(fromDateParam);
        $('#toDate').val(toDateParam);

        // 2. Decide what the dropdown should show
        if (rangeTypeParam) {
            $('#dateRange').val(rangeTypeParam);
        } else {
            const detected = detectPreset(fromDateParam, toDateParam);
            $('#dateRange').val(detected);
        }

        // 3. Show/hide custom inputs based on the selection
        if ($('#dateRange').val() === 'custom') {
            $('#customDateRange, #customDateRange2').show();
        } else {
            $('#customDateRange, #customDateRange2').hide();
        }
    } else {
        // DEFAULT: Use "This Month"
        const defaultDates = getPresetDates('month');
        $('#dateRange').val('month');
        $('#fromDate').val(defaultDates.from);
        $('#toDate').val(defaultDates.to);
        $('#customDateRange, #customDateRange2').hide();
    }

    // Initialize charts
    initializeCharts();
});

// ============================================================
// REPORT ACTIONS
// ============================================================
function updateReports() {
    const dateRange = $('#dateRange').val();
    let fromDate, toDate;

    if (dateRange === 'custom') {
        fromDate = $('#fromDate').val();
        toDate   = $('#toDate').val();

        if (!fromDate || !toDate) {
            alert('Please select both from and to dates');
            return;
        }

        if (!/^\d{4}-\d{2}-\d{2}$/.test(fromDate) || !/^\d{4}-\d{2}-\d{2}$/.test(toDate)) {
            alert('Invalid date format');
            return;
        }

        if (new Date(fromDate) > new Date(toDate)) {
            alert('From date must be before or equal to to date');
            return;
        }
    } else {
        const dates = getPresetDates(dateRange);
        if (dates) {
            fromDate = dates.from;
            toDate   = dates.to;
        } else {
            alert('Invalid date range selection');
            return;
        }
    }

    const url = `${reportsCfg.baseUrl}restaurant/${reportsCfg.tenantSlug}/reports?fromDate=${fromDate}&toDate=${toDate}&rangeType=${dateRange}`;
    window.location.href = url;
}

function exportReport() {
    const fromDate = $('#fromDate').val();
    const toDate   = $('#toDate').val();

    const baseExportUrl = `${reportsCfg.baseUrl}restaurant/${reportsCfg.tenantSlug}/reports/export`;
    window.location.href = `${baseExportUrl}?fromDate=${fromDate}&toDate=${toDate}`;
}

function refreshReports() {
    location.reload();
}
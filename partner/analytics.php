<?php
session_start();
if (!isset($_SESSION['partner_id'])) {
    header("Location: login.php");
    exit;
}

$pageTitle = "Analytics & Reports";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
require_once __DIR__ . '/includes/topbar.php';
?>

<main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-4 md:p-6 lg:p-8">
            
            <div class="flex flex-col md:flex-row justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Analytics Dashboard</h1>
                    <p class="text-slate-500 text-sm">Real-time performance and sales insights</p>
                </div>
                
                <div class="mt-4 md:mt-0 flex gap-2">
                    <input type="date" id="filter_start" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <input type="date" id="filter_end" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button onclick="loadAnalytics()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fa-solid fa-filter mr-1"></i> Filter
                    </button>
                    <a href="reports.php" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fa-solid fa-table mr-1"></i> Detailed Reports
                    </a>
                </div>
            </div>

            <!-- Top Widgets -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8" id="widgets-container">
                <!-- Skeleton Loader -->
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 animate-pulse">
                    <div class="h-4 bg-slate-200 rounded w-1/2 mb-4"></div>
                    <div class="h-8 bg-slate-200 rounded w-3/4"></div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 animate-pulse">
                    <div class="h-4 bg-slate-200 rounded w-1/2 mb-4"></div>
                    <div class="h-8 bg-slate-200 rounded w-3/4"></div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 animate-pulse">
                    <div class="h-4 bg-slate-200 rounded w-1/2 mb-4"></div>
                    <div class="h-8 bg-slate-200 rounded w-3/4"></div>
                </div>
                <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 animate-pulse">
                    <div class="h-4 bg-slate-200 rounded w-1/2 mb-4"></div>
                    <div class="h-8 bg-slate-200 rounded w-3/4"></div>
                </div>
            </div>

            <!-- Charts Row 1 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Lead Funnel -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Lead Funnel</h3>
                    <div class="relative h-64">
                        <canvas id="funnelChart"></canvas>
                    </div>
                </div>

                <!-- Monthly Sales Trend -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Sales Trend (Won Leads)</h3>
                    <div class="relative h-64">
                        <canvas id="salesChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Charts Row 2 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Commission Trend -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Commission Earned Trend</h3>
                    <div class="relative h-64">
                        <canvas id="commissionChart"></canvas>
                    </div>
                </div>

                <!-- Conversion Stats -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100 flex flex-col justify-center items-center text-center">
                    <div class="w-32 h-32 rounded-full border-8 border-green-100 flex items-center justify-center mb-4">
                        <span class="text-3xl font-bold text-green-600" id="conversion-rate">0%</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800">Lead Conversion Rate</h3>
                    <p class="text-slate-500 text-sm mt-2">Percentage of Total Leads that converted into Won Deals.</p>
                </div>
            </div>

        </main>
    </div>

    <!-- Scripts -->
    <script>
        // Chart instances to destroy before redrawing
        let funnelChartObj = null;
        let salesChartObj = null;
        let commissionChartObj = null;

        document.addEventListener("DOMContentLoaded", () => {
            loadAnalytics();
        });

        function loadAnalytics() {
            const start = document.getElementById('filter_start').value;
            const end = document.getElementById('filter_end').value;
            const query = `?start_date=${start}&end_date=${end}`;

            fetchWidgets(query);
            fetchFunnel(query);
            fetchSalesTrend();
            fetchCommissionTrend();
        }

        function fetchWidgets(query) {
            fetch('ajax/analytics_api.php?action=widgets' + query.replace('?', '&'))
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        const d = res.data;
                        const container = document.getElementById('widgets-container');
                        container.innerHTML = `
                            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 stat-card flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-500 mb-1">Total Leads</p>
                                    <h4 class="text-3xl font-bold text-slate-800">${d.total_leads}</h4>
                                </div>
                                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center text-xl">
                                    <i class="fa-solid fa-users"></i>
                                </div>
                            </div>
                            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 stat-card flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-500 mb-1">Qualified Leads</p>
                                    <h4 class="text-3xl font-bold text-slate-800">${d.qualified_leads}</h4>
                                </div>
                                <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-full flex items-center justify-center text-xl">
                                    <i class="fa-solid fa-filter"></i>
                                </div>
                            </div>
                            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 stat-card flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-500 mb-1">Won Deals</p>
                                    <h4 class="text-3xl font-bold text-slate-800">${d.won_leads}</h4>
                                </div>
                                <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-full flex items-center justify-center text-xl">
                                    <i class="fa-solid fa-check-circle"></i>
                                </div>
                            </div>
                            <div class="bg-white rounded-xl p-5 shadow-sm border border-slate-100 stat-card flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-medium text-slate-500 mb-1">Wallet Balance</p>
                                    <h4 class="text-3xl font-bold text-slate-800">₹${parseFloat(d.wallet_balance).toLocaleString()}</h4>
                                </div>
                                <div class="w-12 h-12 bg-purple-50 text-purple-600 rounded-full flex items-center justify-center text-xl">
                                    <i class="fa-solid fa-wallet"></i>
                                </div>
                            </div>
                        `;

                        document.getElementById('conversion-rate').textContent = d.conversion_rate + '%';
                    }
                });
        }

        function fetchFunnel(query) {
            fetch('ajax/analytics_api.php?action=funnel' + query.replace('?', '&'))
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const labels = res.data.map(item => item.status);
                        const data = res.data.map(item => item.count);

                        if (funnelChartObj) funnelChartObj.destroy();
                        
                        const ctx = document.getElementById('funnelChart').getContext('2d');
                        funnelChartObj = new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'Leads',
                                    data: data,
                                    backgroundColor: 'rgba(59, 130, 246, 0.7)',
                                    borderColor: 'rgba(59, 130, 246, 1)',
                                    borderWidth: 1,
                                    borderRadius: 4
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                indexAxis: 'y', // Makes it horizontal like a funnel
                                plugins: { legend: { display: false } },
                                scales: { x: { beginAtZero: true } }
                            }
                        });
                    }
                });
        }

        function fetchSalesTrend() {
            fetch('ajax/analytics_api.php?action=sales_trend')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const labels = res.data.map(item => item.month);
                        const data = res.data.map(item => item.total_sales);

                        if (salesChartObj) salesChartObj.destroy();

                        const ctx = document.getElementById('salesChart').getContext('2d');
                        salesChartObj = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'Sales (Won Leads)',
                                    data: data,
                                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                                    borderColor: 'rgba(16, 185, 129, 1)',
                                    borderWidth: 2,
                                    fill: true,
                                    tension: 0.4
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: { y: { beginAtZero: true } }
                            }
                        });
                    }
                });
        }

        function fetchCommissionTrend() {
            fetch('ajax/analytics_api.php?action=commission_trend')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const labels = res.data.map(item => item.month);
                        const data = res.data.map(item => item.total_commission);

                        if (commissionChartObj) commissionChartObj.destroy();

                        const ctx = document.getElementById('commissionChart').getContext('2d');
                        commissionChartObj = new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'Commission (₹)',
                                    data: data,
                                    backgroundColor: 'rgba(139, 92, 246, 0.7)',
                                    borderColor: 'rgba(139, 92, 246, 1)',
                                    borderWidth: 1,
                                    borderRadius: 4
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: { y: { beginAtZero: true } }
                            }
                        });
                    }
                });
        }
    <style>
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
    </style>
</main>
<?php require_once __DIR__ . '/includes/footer.php'; ?>

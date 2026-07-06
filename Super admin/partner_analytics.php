<?php
session_start();
// if (!isset($_SESSION['super_admin_id'])) { header("Location: login.php"); exit; }

$page_title = "Partner Analytics";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Partner Analytics - Super Admin</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
    </style>
</head>
<body class="bg-slate-50 text-slate-800">

    <!-- Header (Assuming there is one) -->
    <?php include 'includes/header.php'; ?>

    <div class="flex h-screen overflow-hidden mt-16">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto p-4 md:p-6 lg:p-8 ml-0 md:ml-64 transition-all duration-300">
            
            <div class="flex flex-col md:flex-row justify-between items-center mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">Partner Program Analytics</h1>
                    <p class="text-slate-500 text-sm">Global overview of partner network performance</p>
                </div>
                
                <div class="mt-4 md:mt-0 flex gap-2">
                    <input type="date" id="filter_start" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <input type="date" id="filter_end" class="border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <button onclick="loadAnalytics()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fa-solid fa-filter mr-1"></i> Filter
                    </button>
                    <a href="partner_reports_table.php" class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fa-solid fa-table mr-1"></i> Global Reports
                    </a>
                </div>
            </div>

            <!-- Top Widgets -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8" id="widgets-container">
                <!-- Placeholders -->
            </div>

            <!-- Charts Row 1 -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <!-- Partner Growth -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Partner Acquisition Growth</h3>
                    <div class="relative h-64">
                        <canvas id="growthChart"></canvas>
                    </div>
                </div>

                <!-- Revenue/Commission Trend -->
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Commission Payout Trend</h3>
                    <div class="relative h-64">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Charts Row 2 -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
                <!-- Top Partners List -->
                <div class="lg:col-span-1 bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="text-lg font-bold text-slate-800 mb-4">Top Performing Partners</h3>
                    <ul id="top-partners-list" class="divide-y divide-slate-100">
                        <li class="py-3 text-sm text-slate-500 text-center animate-pulse">Loading...</li>
                    </ul>
                </div>

                <!-- Add more global charts like territories, subscriptions etc if needed -->
            </div>

        </main>
    </div>

    <script>
        let growthChartObj = null;
        let revenueChartObj = null;

        document.addEventListener("DOMContentLoaded", () => {
            loadAnalytics();
        });

        function loadAnalytics() {
            const start = document.getElementById('filter_start').value;
            const end = document.getElementById('filter_end').value;
            const query = `?start_date=${start}&end_date=${end}`;

            fetchWidgets(query);
            fetchGrowthTrend();
            fetchRevenueTrend();
            fetchTopPartners();
        }

        function fetchWidgets(query) {
            fetch('ajax/partner_analytics_api.php?action=widgets' + query.replace('?', '&'))
                .then(res => res.json())
                .then(res => {
                    if (res.success) {
                        const d = res.data;
                        const container = document.getElementById('widgets-container');
                        container.innerHTML = `
                            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 stat-card">
                                <p class="text-xs font-medium text-slate-500 mb-1">Total Partners</p>
                                <h4 class="text-2xl font-bold text-slate-800">${d.total_partners}</h4>
                            </div>
                            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 stat-card">
                                <p class="text-xs font-medium text-slate-500 mb-1">Active Partners</p>
                                <h4 class="text-2xl font-bold text-green-600">${d.active_partners}</h4>
                            </div>
                            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 stat-card">
                                <p class="text-xs font-medium text-slate-500 mb-1">Pending Approvals</p>
                                <h4 class="text-2xl font-bold text-amber-500">${d.pending_partners}</h4>
                            </div>
                            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 stat-card">
                                <p class="text-xs font-medium text-slate-500 mb-1">Total Schools Onboarded</p>
                                <h4 class="text-2xl font-bold text-blue-600">${d.total_schools}</h4>
                            </div>
                            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 stat-card">
                                <p class="text-xs font-medium text-slate-500 mb-1">Total Won Deals</p>
                                <h4 class="text-2xl font-bold text-purple-600">${d.won_leads}</h4>
                            </div>
                            <div class="bg-white rounded-xl p-4 shadow-sm border border-slate-100 stat-card">
                                <p class="text-xs font-medium text-slate-500 mb-1">Total Comm. Paid</p>
                                <h4 class="text-xl font-bold text-slate-800">₹${parseFloat(d.commission_paid).toLocaleString()}</h4>
                            </div>
                        `;
                    }
                });
        }

        function fetchGrowthTrend() {
            fetch('ajax/partner_analytics_api.php?action=partner_growth')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const labels = res.data.map(item => item.month);
                        const data = res.data.map(item => item.new_partners);

                        if (growthChartObj) growthChartObj.destroy();
                        
                        const ctx = document.getElementById('growthChart').getContext('2d');
                        growthChartObj = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: labels,
                                datasets: [{
                                    label: 'New Partners',
                                    data: data,
                                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                    borderColor: 'rgba(59, 130, 246, 1)',
                                    borderWidth: 2,
                                    tension: 0.4,
                                    fill: true
                                }]
                            },
                            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
                        });
                    }
                });
        }

        function fetchRevenueTrend() {
            fetch('ajax/partner_analytics_api.php?action=revenue_trend')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const labels = res.data.map(item => item.month);
                        const approved = res.data.map(item => item.approved_commission);
                        const paid = res.data.map(item => item.paid_commission);

                        if (revenueChartObj) revenueChartObj.destroy();
                        
                        const ctx = document.getElementById('revenueChart').getContext('2d');
                        revenueChartObj = new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: labels,
                                datasets: [
                                    {
                                        label: 'Approved Commission',
                                        data: approved,
                                        backgroundColor: 'rgba(234, 179, 8, 0.7)'
                                    },
                                    {
                                        label: 'Paid Commission',
                                        data: paid,
                                        backgroundColor: 'rgba(34, 197, 94, 0.7)'
                                    }
                                ]
                            },
                            options: { responsive: true, maintainAspectRatio: false }
                        });
                    }
                });
        }

        function fetchTopPartners() {
            fetch('ajax/partner_analytics_api.php?action=top_partners')
                .then(res => res.json())
                .then(res => {
                    if (res.success && res.data) {
                        const list = document.getElementById('top-partners-list');
                        list.innerHTML = '';
                        res.data.forEach((p, index) => {
                            list.innerHTML += `
                                <li class="py-3 flex justify-between items-center">
                                    <div class="flex items-center">
                                        <div class="w-8 h-8 rounded-full bg-slate-100 flex items-center justify-center text-xs font-bold text-slate-500 mr-3">
                                            #${index + 1}
                                        </div>
                                        <div>
                                            <p class="text-sm font-bold text-slate-800">${p.company_name}</p>
                                            <p class="text-xs text-slate-500">${p.code}</p>
                                        </div>
                                    </div>
                                    <span class="text-sm font-bold text-green-600">${p.won_leads} Sales</span>
                                </li>
                            `;
                        });
                    }
                });
        }
    </script>
</body>
</html>

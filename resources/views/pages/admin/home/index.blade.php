@extends('layouts.admin.app')
@section('title', $page)

@push('styles')
    <style>
        .stat-panel {
            border-radius: 5px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        .stat-panel .panel-body {
            display: flex;
            align-items: center;
            padding: 20px;
        }
        .stat-panel .stat-icon {
            font-size: 48px;
            opacity: 0.3;
            margin-right: 15px;
        }
        .stat-panel .stat-info {
            text-align: right;
            flex-grow: 1;
        }
        .stat-panel .stat-info .stat-value {
            font-size: 2.5rem;
            font-weight: 600;
            display: block;
            line-height: 1;
        }
        .stat-panel .stat-info .stat-text {
            font-size: 1rem;
            color: #777;
            display: block;
        }
        .small-chart-wrapper {
            height: 340px; 
            display: flex; 
            justify-content: center; 
            align-items: center;
        }
        .small-chart-wrapper > div {
            max-width: 300px;
            width: 100%;
        }
    </style>
@endpush

@section('content')
    <div class="row">
        <div class="col-md-12">
            <div class="alert alert-success">
                {{ $welcomeMessage }}
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4 col-md-6">
            <div class="panel panel-default stat-panel">
                <div class="panel-body">
                    <i class="fa fa-users stat-icon"></i>
                    <div class="stat-info">
                        <span class="stat-value">{{ $totalCustomers }}</span>
                        <span class="stat-text">Total Customers</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="panel panel-default stat-panel">
                <div class="panel-body">
                    <i class="fa fa-truck stat-icon"></i>
                    <div class="stat-info">
                        <span class="stat-value">{{ $totalSuppliers }}</span>
                        <span class="stat-text">Total Suppliers</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="panel panel-default stat-panel">
                <div class="panel-body">
                    <i class="fa fa-flask stat-icon"></i>
                    <div class="stat-info">
                        <span class="stat-value">{{ $totalRawMaterials }}</span>
                        <span class="stat-text">Total Raw Materials</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
         <div class="col-lg-4 col-md-6">
            <div class="panel panel-default stat-panel">
                <div class="panel-body">
                    <i class="fa fa-cogs stat-icon"></i>
                    <div class="stat-info">
                        <span class="stat-value">{{ $totalFormulations }}</span>
                        <span class="stat-text">Total Formulations</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="panel panel-default stat-panel">
                <div class="panel-body">
                    <i class="fa fa-hourglass-half stat-icon"></i>
                    <div class="stat-info">
                        <span class="stat-value">{{ $pendingSampleRequests }}</span>
                        <span class="stat-text">Pending Samples</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4 col-md-6">
            <div class="panel panel-default stat-panel">
                <div class="panel-body">
                    <i class="fa fa-shipping-fast stat-icon"></i>
                    <div class="stat-info">
                        <span class="stat-value">{{ $pendingDeliveries }}</span>
                        <span class="stat-text">Pending Deliveries</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <hr>

    <div class="row">
        <div class="col-lg-6">
            <div class="panel panel-border panel-primary">
                <div class="panel-heading"><h3 class="panel-title">New Customers (Last 12 Months)</h3></div>
                <div class="panel-body">
                    <canvas id="customerBarChart" height="300"></canvas>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel panel-border panel-primary">
                <div class="panel-heading"><h3 class="panel-title">Sample Requests (Last 12 Months)</h3></div>
                <div class="panel-body">
                    <canvas id="sampleLineChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="panel panel-border panel-primary">
                <div class="panel-heading"><h3 class="panel-title">Sample Request Status</h3></div>
                <div class="panel-body small-chart-wrapper">
                    <div><canvas id="sampleStatusPieChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel panel-border panel-primary">
                <div class="panel-heading"><h3 class="panel-title">Samples by Product Category</h3></div>
                <div class="panel-body small-chart-wrapper">
                     <div><canvas id="categoryRadarChart"></canvas></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="panel panel-border panel-primary">
                <div class="panel-heading"><h3 class="panel-title">Raw Material Halal Status</h3></div>
                <div class="panel-body small-chart-wrapper">
                    <div><canvas id="halalPolarAreaChart"></canvas></div>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel panel-border panel-primary">
                <div class="panel-heading"><h3 class="panel-title">Top 5 Formulators (by Formulation Count)</h3></div>
                <div class="panel-body">
                    <canvas id="formulatorHBarChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {

            const chartColors = {
                blue: 'rgba(54, 162, 235, 0.5)',
                red: 'rgba(255, 99, 132, 0.5)',
                yellow: 'rgba(255, 206, 86, 0.5)',
                green: 'rgba(75, 192, 192, 0.5)',
                purple: 'rgba(153, 102, 255, 0.5)',
                orange: 'rgba(255, 159, 64, 0.5)',
            };
            const chartColorsSolid = {
                blue: 'rgba(54, 162, 235, 1)',
                red: 'rgba(255, 99, 132, 1)',
            };
            const multiColorPalette = [chartColors.blue, chartColors.red, chartColors.yellow, chartColors.green, chartColors.purple, chartColors.orange];

            new Chart(document.getElementById('customerBarChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($customerLabels) !!},
                    datasets: [{
                        label: 'New Customers',
                        data: {!! json_encode($customerCounts) !!},
                        backgroundColor: chartColors.blue,
                        borderColor: chartColorsSolid.blue,
                        borderWidth: 1
                    }]
                },
                options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 }}}}
            });

            new Chart(document.getElementById('sampleLineChart').getContext('2d'), {
                type: 'line',
                data: {
                    labels: {!! json_encode($sampleLabels) !!},
                    datasets: [{
                        label: 'Sample Requests',
                        data: {!! json_encode($sampleCounts) !!},
                        fill: false,
                        borderColor: chartColorsSolid.red,
                        tension: 0.1
                    }]
                },
                options: { scales: { y: { beginAtZero: true, ticks: { stepSize: 1 }}}}
            });

            new Chart(document.getElementById('sampleStatusPieChart').getContext('2d'), {
                type: 'pie',
                data: {
                    labels: {!! json_encode($sampleStatusLabels) !!},
                    datasets: [{
                        data: {!! json_encode($sampleStatusCounts) !!},
                        backgroundColor: multiColorPalette,
                    }]
                },
                options: { responsive: true }
            });

            new Chart(document.getElementById('categoryRadarChart').getContext('2d'), {
                type: 'radar',
                data: {
                    labels: {!! json_encode($categoryLabels) !!},
                    datasets: [{
                        label: 'Request Count',
                        data: {!! json_encode($categoryCounts) !!},
                        fill: true,
                        backgroundColor: chartColors.green,
                        borderColor: chartColors.green.replace('0.5', '1'),
                        pointBackgroundColor: chartColors.green.replace('0.5', '1'),
                    }]
                },
                options: { responsive: true }
            });

            new Chart(document.getElementById('halalPolarAreaChart').getContext('2d'), {
                type: 'polarArea',
                data: {
                    labels: {!! json_encode($halalLabels) !!},
                    datasets: [{
                        data: {!! json_encode($halalCounts) !!},
                        backgroundColor: [chartColors.green, chartColors.red, chartColors.yellow],
                    }]
                },
                options: { responsive: true }
            });

            new Chart(document.getElementById('formulatorHBarChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: {!! json_encode($formulatorLabels) !!},
                    datasets: [{
                        label: 'Total Formulations',
                        data: {!! json_encode($formulatorCounts) !!},
                        backgroundColor: chartColors.purple,
                        borderColor: chartColors.purple.replace('0.5', '1'),
                        borderWidth: 1
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    scales: { x: { beginAtZero: true, ticks: { stepSize: 1 }}}
                }
            });

        });
    </script>
@endpush
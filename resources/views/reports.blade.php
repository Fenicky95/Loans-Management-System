<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans Management System - Report Generator</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f4f8; /* Light blue-gray background */
        }
        /* Custom font style matching the logo */
        .rm-logo {
            font-family: serif; /* A classic serif font for the elegant look */
            font-style: italic;
            font-weight: 700;
            line-height: 1;
        }
        .report-toolbar {
            /* Mimics the grey bar with subtle borders */
            border: 1px solid #d1d5db;
            background-color: #e5e7eb;
        }
        .report-area {
             /* Light grey/off-white background for the report content */
            background-color: #ffffff; 
            border: 1px solid #d1d5db;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col p-4 bg-gray-50">
    @include('partials.api_token')

    <!-- Report Window Container (Mimicking a desktop application window) -->
    <div class="bg-white rounded-xl shadow-2xl overflow-hidden max-w-6xl w-full mx-auto border border-gray-300">

        <!-- Title Bar -->
        <header class="bg-blue-600 text-white p-3 flex justify-between items-center text-sm font-semibold">
            Report - Loan Management Overview
            <!-- Title bar controls removed: maximize, minimize, and close icons were unnecessary -->
        </header>

        <!-- Main Content Area -->
        <div class="p-6">
            <!-- Top Tabs Navigation (consistent with other pages) -->
            <div class="flex border-b border-gray-300 mb-4">
                <a href="{{ route('client.details', ['client_id' => request('client_id'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">Client Detail</a>
                <a href="{{ route('loan.details', ['client_id' => request('client_id'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">Loan Detail</a>
                <a href="{{ route('payment.details', ['client_id' => request('client_id'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">Payment</a>
                <span class="px-6 py-2 text-sm font-semibold text-blue-700 border-b-2 border-blue-700">Reports</span>
            </div>
            <div class="flex justify-between items-start mb-6 border-b pb-4">
                <h1 class="rm-logo text-5xl">
                    <span class="text-blue-600">Loans Management System</span>
                </h1>

                <!-- Report Selection and Filter Panel -->
                <form method="GET" action="{{ route('reports.pdf') }}" target="_blank" class="bg-gray-100 p-4 rounded-lg border border-gray-300 shadow-inner w-full max-w-xs space-y-3">
                    @csrf
                    <input type="hidden" name="api_token" value="{{ request('api_token') }}">
                    <h2 class="text-sm font-bold text-gray-700 uppercase mb-2">Report Filters</h2>
                    
                    <!-- 1. Report Selection Dropdown -->
                    <div>
                        <label for="report-select" class="block text-xs font-semibold text-gray-600 mb-1">Select Report</label>
                        <select id="report-select" name="report" class="w-full p-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500" required>
                            <option value="disbursements">List of Disbursements</option>
                            <option value="client-summary">List of Clients</option>
                            <option value="arrears-report">Due Payments</option>
                            <option value="closed-loans">Interest Collected</option>
                            <option value="payments-list">List of Payments</option>
                            <option value="loan-status">Loan Status</option>
                        </select>
                    </div>

                    <!-- 2. Date/Period Selection -->
                    <div class="border-t pt-3 border-dashed border-gray-300">
                        <label for="date-range-heading" class="block text-xs font-semibold text-gray-600 mb-2">Report Period</label>
                        
                        <div class="flex items-center space-x-2 mb-2">
                            <input type="checkbox" id="view-all" name="view_all" value="1" class="h-4 w-4 text-blue-600 rounded">
                            <label for="view-all" class="text-sm font-medium text-gray-700">View All</label>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label for="from-date" class="block text-xs text-gray-500">From:</label>
                                <input type="date" id="from-date" name="from" value="{{ now()->startOfMonth()->format('Y-m-d') }}" class="w-full p-1 border border-gray-300 rounded-md text-sm">
                            </div>
                            <div>
                                <label for="to-date" class="block text-xs text-gray-500">To:</label>
                                <input type="date" id="to-date" name="to" value="{{ now()->format('Y-m-d') }}" class="w-full p-1 border border-gray-300 rounded-md text-sm">
                            </div>
                        </div>
                    </div>

                    <!-- Generate Button -->
                    <button id="generate-report" type="submit" class="w-full bg-blue-600 text-white font-bold py-2 rounded-md hover:bg-blue-700 transition duration-150 shadow-md mt-4">
                        Generate Report
                    </button>
                </form>
            </div>

                
             

</body>
</html>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans Management System - Payments</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f4f8; /* Light blue-gray background */
        }
        .rm-logo { font-family: serif; font-style: italic; font-weight: 700; line-height: 1; }
        /* Custom scrollbar for the client list */
        .client-list::-webkit-scrollbar {
            width: 6px;
        }
        .client-list::-webkit-scrollbar-thumb {
            background-color: #cbd5e1;
            border-radius: 3px;
        }
        .client-list::-webkit-scrollbar-track {
            background: #f7fafc;
        }
        /* Highlight border for the payment content area, matching the blue-green in the image */
        .payment-highlight {
            border: 4px solid #00D5D8; /* Bright Cyan/Teal color */
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    @include('partials.api_token')

    <!-- Header / Logo Area -->
    <header class="bg-white shadow-lg p-4 border-b-4 border-blue-600">
        <div class="container mx-auto flex justify-between items-center">
            @include('partials.brand')
            <div class="flex items-center gap-3">
                <span class="text-sm text-gray-700">Welcome,
                    <strong>
                        {{ optional(Auth::user())->name ?? optional(Auth::user())->email ?? 'User' }}
                    </strong>
                </span>
                @if(Auth::check() && Auth::user()->isAdmin())
                    @php
                        $dbToken = request('api_token') ?: session('api_token');
                    @endphp
                    <a href="/database?db={{ session('user_database', 'sqlite') }}@if($dbToken)&api_token={{ urlencode($dbToken) }}@endif" class="text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 transition">Database</a>
                @endif
                <form method="POST" action="/logout" class="inline">
                    @csrf
                    <button type="submit" class="text-sm bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <!-- Search Bar (Top Panel) - dynamic client context -->
    <section class="bg-gray-100 p-4 border-b border-gray-200 shadow-sm">
        <div class="container mx-auto flex flex-wrap items-end gap-4">
            @include('partials.flash_toast')
            @if(session('success'))
                <div class="w-full">
                    <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-2 rounded">{{ session('success') }}</div>
                </div>
            @endif
            <div class="flex-1 min-w-[120px]">
                <label for="client-id" class="block text-xs font-semibold text-gray-600 mb-1">Client #</label>
                <input type="text" id="client-id" value="{{ $selectedClient?->client_id }}" readonly class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600">
            </div>
            <div class="flex-1 min-w-[120px]">
                <label for="title" class="block text-xs font-semibold text-gray-600 mb-1">Title</label>
                <input id="title" value="{{ $selectedClient?->title }}" readonly class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600">
            </div>
            <div class="flex-1 min-w-[120px]">
                <label for="first-name-search" class="block text-xs font-semibold text-gray-600 mb-1">First Name</label>
                <input type="text" id="first-name-search" value="{{ $selectedClient?->first_name }}" readonly class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600">
            </div>
            <div class="flex-1 min-w-[120px]">
                <label for="last-name-search" class="block text-xs font-semibold text-gray-600 mb-1">Last Name</label>
                <input type="text" id="last-name-search" value="{{ $selectedClient?->last_name }}" readonly class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600">
            </div>
            <a href="{{ route('clients.search') }}" class="bg-blue-600 text-white font-medium px-4 py-2 rounded-md hover:bg-blue-700 transition duration-150 shadow-md self-end">Search</a>
        </div>
    </section>

    <!-- Main Content Area (Sidebar and Form) -->
    <main class="grow container mx-auto p-4 flex flex-col lg:flex-row gap-4">
        
        <!-- Left Sidebar: Client List -->
        <div class="lg:w-1/4 w-full bg-white rounded-lg shadow-md p-0 overflow-hidden border-2 border-gray-300 min-h-[300px]">
            <div class="bg-blue-600 text-white p-3 font-semibold text-lg flex justify-between items-center">
                <span>Client Search Results</span>
                @if($selectedClient)
                <a href="/payment-details?@if(request('api_token'))api_token={{ urlencode(request('api_token')) }}@endif" class="bg-green-500 text-white text-xs font-medium px-3 py-1 rounded hover:bg-green-600 transition">
                    View All
                </a>
                @endif
            </div>
            <div class="client-list h-[calc(100%-48px)] overflow-y-auto" id="clientListContainer" tabindex="0">
                @forelse($clients as $client)
                    <div class="client-item block p-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 {{ $selectedClient && $selectedClient->id === $client->id ? 'bg-blue-50 border-l-4 border-blue-500 font-semibold text-gray-800' : '' }}"
                         data-client-id="{{ $client->client_id }}"
                         data-url="{{ route('payment.details', ['client_id' => $client->client_id, 'api_token' => request('api_token')]) }}">
                        {{ $client->list_display }}
                    </div>
                @empty
                    <div class="p-4 text-gray-500 text-center">No clients found.</div>
                @endforelse
            </div>
        </div>

        <!-- Right Content: Form Details -->
        <div class="lg:w-3/4 w-full bg-white rounded-lg shadow-2xl p-6">
            
            <!-- Tab Navigation -->
            <div class="flex border-b border-gray-300 mb-6 items-center">
                <a href="{{ route('client.details', ['client_id' => $selectedClient?->client_id, 'lock' => request('lock'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">Client Detail</a>
                <a href="{{ route('loan.details', ['client_id' => $selectedClient?->client_id, 'lock' => request('lock'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">Loan Detail</a>
                <span class="px-6 py-2 text-sm font-semibold text-blue-700 border-b-2 border-blue-700">Payment</span>
                <a href="{{ route('reports', ['api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover;border-b-2 hover:border-blue-600">Reports</a>

                @php
                    $statusConfig = [
                        'good' => ['label' => 'Good standing', 'classes' => 'bg-green-600 text-white border-green-700'],
                        'delinquent' => ['label' => 'Delinquent', 'classes' => 'bg-red-600 text-white border-red-700'],
                        'unclassified' => ['label' => 'Unclassified', 'classes' => 'bg-gray-200 text-gray-700 border-gray-300'],
                        'pending' => ['label' => 'Pending', 'classes' => 'bg-yellow-100 text-yellow-700 border-yellow-300'],
                    ];
                    $currentStatus = $borrowerStatus ?? 'unclassified';
                    $cfg = $statusConfig[$currentStatus] ?? $statusConfig['unclassified'];
                @endphp

                <div class="ml-auto flex items-center">
                    @if(isset($selectedClient) && $currentStatus === 'unclassified')
                        <a href="{{ route('clients.notepad', ['client' => $selectedClient->id, 'api_token' => request('api_token')]) }}" class="bg-gray-500 text-white text-sm px-3 py-1 rounded hover:bg-gray-600 transition">See notes</a>
                    @elseif($currentStatus !== 'unclassified')
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {{ $cfg['classes'] }}">
                            {{ $cfg['label'] }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- TAB CONTENT CONTAINER -->

            <!-- 1. Client Detail Form (Hidden) -->
            <form id="content-client-detail" class="space-y-6 hidden">
                <!-- Client Photo and Basic Info -->
                <div class="flex flex-col sm:flex-row gap-6 items-start">
                    <!-- Placeholder Photo -->
                    <div class="flex flex-col items-center">
                        <!-- Using a placeholder image URL for the photo -->
                        <img src="https://placehold.co/100x120/1d4ed8/ffffff?text=Photo" alt="Client Photo" class="w-24 h-30 object-cover rounded-md border border-gray-300 shadow-md mb-2">
                        <button type="button" class="text-xs text-blue-600 hover:underline">Add/Change</button>
                    </div>

                    <!-- Name Fields -->
                    <div class="grow grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 w-full">
                        <div>
                            <label for="detail-title" class="block text-xs font-semibold text-gray-600 mb-1">Title</label>
                            <select id="detail-title" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                                <option>MR</option>
                                <option selected>MISS</option>
                            </select>
                        </div>
                        <div>
                            <label for="detail-last-name" class="block text-xs font-semibold text-gray-600 mb-1">Last Name</label>
                            <input type="text" id="detail-last-name" value="CLARKE - TEST" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                        </div>
                        <div>
                            <label for="detail-first-name" class="block text-xs font-semibold text-gray-600 mb-1">First Name</label>
                            <input type="text" id="detail-first-name" value="MICHELE" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                        </div>
                        <div>
                            <label for="middle-name" class="block text-xs font-semibold text-gray-600 mb-1">Middle Name</label>
                            <input type="text" id="middle-name" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                        </div>
                        <div>
                            <label for="phone-1" class="block text-xs font-semibold text-gray-600 mb-1">Phone 1</label>
                            <input type="tel" id="phone-1" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                        </div>
                        <div>
                            <label for="phone-2" class="block text-xs font-semibold text-gray-600 mb-1">Phone 2</label>
                            <input type="tel" id="phone-2" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                        </div>
                    </div>
                </div>

                <!-- Address and Employment Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <div>
                        <label for="address-1" class="block text-xs font-semibold text-gray-600 mb-1">Address 1</label>
                        <input type="text" id="address-1" value="123 MAIN ST" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="address-2" class="block text-xs font-semibold text-gray-600 mb-1">Address 2</label>
                        <input type="text" id="address-2" value="GRAND CAYMAN" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="email" class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
                        <input type="email" id="email" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 pt-2 border-t border-dashed border-gray-300">
                    <div>
                        <label for="place-of-employment" class="block text-xs font-semibold text-gray-600 mb-1">Place of Employment</label>
                        <input type="text" id="place-of-employment" value="FINANCIAL CO" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="work-telephone" class="block text-xs font-semibold text-gray-600 mb-1">Work Telephone</label>
                        <input type="tel" id="work-telephone" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="grow">
                            <label for="exp-date-work-permit" class="block text-xs font-semibold text-gray-600 mb-1">Exp. date of Work Permit</label>
                            <input type="date" id="exp-date-work-permit" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                        </div>
                        <div class="flex items-center space-x-1 mb-1">
                            <input type="checkbox" id="work-permit-na" class="h-4 w-4 text-blue-600 rounded">
                            <label for="work-permit-na" class="text-xs font-medium text-gray-600">N/A</label>
                        </div>
                    </div>
                </div>
                <!-- Reference and Guarantor Details -->
                <h4 class="text-lg font-semibold text-gray-700 pt-4 border-t border-dashed border-gray-300">Reference Details</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                    <div><label for="ref-title" class="block text-xs font-semibold text-gray-600 mb-1">Title</label><select id="ref-title" class="w-full p-2 border border-gray-300 rounded-md text-sm"><option selected>MR</option></select></div>
                    <div><label for="ref-last-name" class="block text-xs font-semibold text-gray-600 mb-1">Reference Last Name</label><input type="text" id="ref-last-name" value="SMITH" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                    <div><label for="ref-first-name" class="block text-xs font-semibold text-gray-600 mb-1">Reference First Name</label><input type="text" id="ref-first-name" value="JOHN" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                    <div><label for="ref-phone" class="block text-xs font-semibold text-gray-600 mb-1">Phone</label><input type="tel" id="ref-phone" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                </div>
                <h4 class="text-lg font-semibold text-gray-700 pt-4 border-t border-dashed border-gray-300">Guarantor Details</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                    <div><label for="guarantor-title" class="block text-xs font-semibold text-gray-600 mb-1">Title</label><select id="guarantor-title" class="w-full p-2 border border-gray-300 rounded-md text-sm"><option></option></select></div>
                    <div><label for="guarantor-last-name" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Last Name</label><input type="text" id="guarantor-last-name" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                    <div><label for="guarantor-first-name" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor First Name</label><input type="text" id="guarantor-first-name" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                    <div><label for="guarantor-phone" class="block text-xs font-semibold text-gray-600 mb-1">Phone</label><input type="tel" id="guarantor-phone" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div><label for="guarantor-address-1" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Address 1</label><input type="text" id="guarantor-address-1" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                    <div><label for="guarantor-address-2" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Address 2</label><input type="text" id="guarantor-address-2" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                    <div><label for="guarantor-place-of-employment" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Place of Employment</label><input type="text" id="guarantor-place-of-employment" class="w-full p-2 border border-gray-300 rounded-md text-sm"></div>
                </div>
            </form>

            <!-- 2. Loan Detail Content (Hidden) -->
            <div id="content-loan-detail" class="space-y-6 hidden">
                <div class="text-xl font-bold text-gray-800 border-b pb-2 mb-4">
                    Contract #: <span id="contract-number-loan" class="text-blue-700">129836</span>
                </div>
                
                <!-- Loan Terms -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <label for="loan-amount" class="block text-xs font-semibold text-gray-600 mb-1">Loan Amount</label>
                        <input type="number" id="loan-amount" value="29" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="interest-rate" class="block text-xs font-semibold text-gray-600 mb-1">Interest Rate</label>
                        <input type="number" id="interest-rate" value="20" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="installments" class="block text-xs font-semibold text-gray-600 mb-1">No. of Installments</label>
                        <input type="number" id="installments" value="1" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="installment-type" class="block text-xs font-semibold text-gray-600 mb-1">Installment Type</label>
                        <select id="installment-type" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                            <option selected>Weekly</option>
                            <option>Monthly</option>
                        </select>
                    </div>
                </div>

                <!-- Payment Dates/Amounts -->
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 pt-4 border-t border-dashed border-gray-300">
                    <div>
                        <label for="disbursement-date" class="block text-xs font-semibold text-gray-600 mb-1">Disbursement Date</label>
                        <input type="date" id="disbursement-date" value="2025-10-08" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="first-payment-due" class="block text-xs font-semibold text-gray-600 mb-1">1st Payment Due on</label>
                        <input type="date" id="first-payment-due" value="2025-10-15" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                    <div>
                        <label for="weekly-payment" class="block text-xs font-semibold text-gray-600 mb-1">Weekly Payment</label>
                        <input type="number" id="weekly-payment" value="34.80" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                </div>

                <!-- Summary Calculation Area -->
                <div class="bg-gray-100 p-4 rounded-lg border border-gray-300 mt-6">
                    <div class="grid grid-cols-3 gap-4 font-bold text-white text-center rounded-t-lg overflow-hidden">
                        <div class="bg-gray-700 p-2 text-sm">Principal</div>
                        <div class="bg-gray-700 p-2 text-sm">Interest</div>
                        <div class="bg-gray-700 p-2 text-sm">Total</div>
                    </div>
                    <div class="grid grid-cols-3 gap-4 text-center p-2 border-b border-gray-300 bg-white">
                        <div class="p-2 text-lg font-semibold text-gray-800">$29.00</div>
                        <div class="p-2 text-lg font-semibold text-gray-800">$5.80</div>
                        <div class="p-2 text-lg font-semibold text-blue-600">$34.80</div>
                    </div>
                    
                    <!-- Penalty and Grand Total Row -->
                    <div class="flex justify-end items-center gap-4 mt-4">
                        <span class="text-sm font-semibold text-gray-700">Total Penalty</span>
                        <input type="text" value="$0.00" readonly class="w-24 p-2 border border-gray-300 rounded-md text-sm text-center bg-white font-medium">
                        <span class="text-sm font-semibold text-gray-700">Grand Total</span>
                        <input type="text" value="$34.80" readonly class="w-24 p-2 border border-gray-300 rounded-md text-sm text-center bg-blue-100 font-bold text-blue-800">
                    </div>
                </div>
                
                <!-- Action Buttons specific to the Loan Detail view -->
                <div class="flex justify-end pt-4">
                    <button class="bg-red-500 text-white font-semibold px-6 py-2 rounded-md hover:bg-red-600 transition duration-150 shadow-md">
                        Close Loan
                    </button>
                </div>


                <!-- Contract History Table -->
                <h4 class="text-lg font-semibold text-gray-700 pt-6 mt-6 border-t border-dashed border-gray-300">Contract History</h4>
                <div class="overflow-x-auto rounded-lg border border-gray-300 shadow-inner">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-blue-600 text-white">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Contract #</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Status</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Loan Amt</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Interest</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Disburst Date</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200 text-sm">
                            <tr class="bg-blue-50">
                                <td class="px-4 py-2 whitespace-nowrap font-semibold">129836</td>
                                <td class="px-4 py-2 whitespace-nowrap text-red-600 font-medium">CLOSED</td>
                                <td class="px-4 py-2 whitespace-nowrap">$100.00</td>
                                <td class="px-4 py-2 whitespace-nowrap">20%</td>
                               
                            </tr>
                            <tr>
                                <td class="px-4 py-2 whitespace-nowrap">26305</td>
                                <td class="px-4 py-2 whitespace-nowrap text-red-600 font-medium">CLOSED</td>
                                <td class="px-4 py-2 whitespace-nowrap">$100.00</td>
                                <td class="px-4 py-2 whitespace-nowrap">20%</td>
                                <td class="px-4 py-2 whitespace-nowrap">Nov 04 2021</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 whitespace-nowrap">6251</td>
                                <td class="px-4 py-2 whitespace-nowrap text-red-600 font-medium">CLOSED</td>
                                <td class="px-4 py-2 whitespace-nowrap">$420.00</td>
                                <td class="px-4 py-2 whitespace-nowrap">20%</td>
                                <td class="px-4 py-2 whitespace-nowrap">Sep 01 2021</td>
                            </tr>
                            <tr>
                                <td class="px-4 py-2 whitespace-nowrap">6250</td>
                                <td class="px-4 py-2 whitespace-nowrap text-red-600 font-medium">CLOSED</td>
                                <td class="px-4 py-2 whitespace-nowrap">$600.00</td>
                                <td class="px-4 py-2 whitespace-nowrap">20%</td>
                                <td class="px-4 py-2 whitespace-nowrap">Sep 12 2021</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- 3. Payment Content (Active for this mock) -->
            <div id="content-payment" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    
                    <!-- Payment Inputs (Left Column) -->
                    <div class="space-y-4">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-4">Make New Payment</h3>

                        <div>
                            <label for="payment-amount" class="block text-sm font-semibold text-gray-600 mb-1">Payment Amount</label>
                            <form method="POST" action="{{ $activeLoan ? route('loans.payments.store', $activeLoan) : '#' }}" class="space-y-4">
                                @csrf
                                <input type="hidden" name="api_token" value="{{ request('api_token') }}">
                                <input type="number" step="0.01" name="amount" id="payment-amount" value="" class="w-full p-2 border border-gray-300 rounded-md text-base" {{ $activeLoan ? '' : 'disabled' }}>
                                <label for="payment-date" class="block text-sm font-semibold text-gray-600 mb-1">Payment Date</label>
                                <input type="date" name="paid_on" id="payment-date" value="{{ now()->toDateString() }}" class="w-full p-2 border border-gray-300 rounded-md text-base" {{ $activeLoan ? '' : 'disabled' }}>
                                <label for="payment-due-on" class="block text-sm font-semibold text-gray-600 mb-1">Next Payment Due On</label>
                                <input type="date" name="payment_due_on" id="payment-due-on" value="{{ $activeLoan?->next_payment_due ?? '' }}" class="w-full p-2 border border-gray-300 rounded-md text-base" {{ $activeLoan ? '' : 'disabled' }}>
                                <label for="payment-method" class="block text-sm font-semibold text-gray-600 mb-1">Payment Method</label>
                                <select name="method" id="payment-method" class="w-full p-2 border border-gray-300 rounded-md text-base" {{ $activeLoan ? '' : 'disabled' }}>
                                    <option value="cash">Cash</option>
                                    <option value="check">Check</option>
                                    <option value="bank">Bank Transfer</option>
                                </select>
                                <label for="payment-notes" class="block text-sm font-semibold text-gray-600 mb-1">Notes</label>
                                <input type="text" name="notes" id="payment-notes" class="w-full p-2 border border-gray-300 rounded-md text-base" {{ $activeLoan ? '' : 'disabled' }}>
                                <button type="submit" class="bg-blue-600 text-white font-bold px-6 py-2 rounded-md shadow hover:bg-blue-700" {{ $activeLoan ? '' : 'disabled' }}>Submit Payment</button>
                                <!-- Modal for missing due date -->
                                <!-- Toast notification for missing due date will be shown by JS -->
                                <div id="due-date-warning" class="hidden mt-2 text-red-600 font-semibold text-sm">You must enter the next payment due date to proceed.</div>
                            </form>
                            <script>
                            // Show toast notification if user tries to submit payment without entering next payment due date
                            document.addEventListener('DOMContentLoaded', function() {
                                var paymentForm = document.querySelector('form[action*="loans.payments.store"]');
                                var dueDateInput = document.getElementById('payment-due-on');
                                if (paymentForm && dueDateInput) {
                                    paymentForm.addEventListener('submit', function(e) {
                                        if (!dueDateInput.value) {
                                            e.preventDefault();
                                            showToast('You must enter the next payment due date to proceed.', true);
                                            dueDateInput.focus();
                                        }
                                    });
                                }
                                // Toast function (mimics flash_toast)
                                function showToast(message, isError) {
                                    var oldToast = document.getElementById('flashToast');
                                    if (oldToast) oldToast.remove();
                                    var toast = document.createElement('div');
                                    toast.id = 'flashToast';
                                    toast.className = 'fixed top-4 right-4 z-9999 transition-opacity duration-500';
                                    toast.innerHTML = `
                                        <div class="shadow-lg rounded-md px-4 py-3 border ${isError ? 'bg-red-50 border-red-300 text-red-800' : 'bg-green-50 border-green-300 text-green-800'}">
                                            <div class="flex items-center gap-2">
                                                <svg xmlns=\"http://www.w3.org/2000/svg\" class=\"h-5 w-5 ${isError ? 'text-red-600' : 'text-green-600'}\" viewBox=\"0 0 20 20\" fill=\"currentColor\">${isError ? '<path fill-rule=\"evenodd\" d=\"M18 10A8 8 0 11.002 10 8 8 0 0118 10zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 102 0v-3a1 1 0 10-2 0z\" clip-rule=\"evenodd\" />' : '<path fill-rule=\"evenodd\" d=\"M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 10-1.414 1.414l2 2a1 1 0 001.414 0l4-4z\" clip-rule=\"evenodd\" />'}</svg>
                                                <div class="font-semibold text-sm">${message}</div>
                                                <button type="button" class="ml-2 text-xs text-gray-600 hover:text-gray-800" onclick="document.getElementById('flashToast')?.classList.add('opacity-0'); setTimeout(()=>document.getElementById('flashToast')?.remove(), 500);">Dismiss</button>
                                            </div>
                                        </div>
                                    `;
                                    document.body.appendChild(toast);
                                    setTimeout(function(){
                                        toast.classList.add('opacity-0');
                                        setTimeout(function(){ try { toast.remove(); } catch(e){} }, 600);
                                    }, 2500);
                                }
                            });
                            </script>
                        </div>

                    </div>

                    <!-- Payment Summary (Right Column) -->
                    <div class="space-y-4 pt-8 md:pt-0">
                        <h3 class="text-lg font-semibold text-gray-700 border-b pb-2 mb-4">Payment Details</h3>

                        @php
                            $paymentsCollection = ($payments ?? collect());
                            $hasPayments = $paymentsCollection->isNotEmpty();
                            $latestPayment = $hasPayments ? $paymentsCollection->first() : null;
                        @endphp

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="block text-sm font-semibold text-gray-600 mb-1">Active Contract</span>
                                <div class="p-2 border rounded">{{ $activeLoan ? $activeLoan->contract_number : 'No active loan' }}</div>
                            </div>
                            <div>
                                <span class="block text-sm font-semibold text-gray-600 mb-1">Amount Remaining</span>
                                <div class="p-2 border rounded">
                                    @if($activeLoan && isset($activeLoan->status) && $activeLoan->status === 'closed')
                                        0.00
                                    @else
                                        {{ $activeLoan ? number_format((float)($activeLoan->balance_amount ?? $activeLoan->grand_total), 2) : '0.00' }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="penalty-amount" class="block text-sm font-semibold text-gray-600 mb-1">Penalty Amount</label>
                            <input type="number" id="penalty-amount" value="0" class="w-full p-2 border border-gray-300 rounded-md text-base">
                        </div>

                        <!-- Summary Block -->
                        <div class="bg-gray-100 p-4 rounded-lg border border-gray-300 space-y-2">
                            <h4 class="text-sm font-bold uppercase text-gray-700 mb-2">Payment Summary</h4>
                            @php
                                $sumPaid = ($payments ?? collect())->sum('amount');
                            @endphp
                            <div class="flex justify-between text-base"><span class="font-medium text-gray-600">Total Paid:</span><span class="font-bold text-green-600">
                                @if($activeLoan && isset($activeLoan->status) && $activeLoan->status === 'closed')
                                    0.00
                                @else
                                    {{ number_format((float)$sumPaid, 2) }}
                                @endif
                            </span></div>
                            <div class="flex justify-between text-base"><span class="font-medium text-gray-600">Balance:</span><span class="font-bold text-red-600">
                                @if($activeLoan && isset($activeLoan->status) && $activeLoan->status === 'closed')
                                    0.00
                                @else
                                    {{ $activeLoan ? number_format(max(0, (float)$activeLoan->grand_total - (float)$sumPaid), 2) : '0.00' }}
                                @endif
                            </span></div>
                            <div class="flex justify-between text-base border-t border-dashed pt-2">
                                <span class="font-medium text-gray-600">Total Penalty:</span>
                                <span class="font-bold text-red-600">${{ $activeLoan ? number_format((float)($activeLoan->total_penalty ?? 0), 2) : '0.00' }}</span>
                            </div>
                            <div class="flex justify-between text-lg font-extrabold pt-2 border-t border-gray-400"><span class="text-gray-700">Grand Total:</span><span class="text-blue-700">
                                @if($activeLoan && isset($activeLoan->status) && $activeLoan->status === 'closed')
                                    0.00
                                @else
                                    {{ $activeLoan ? number_format((float)$activeLoan->grand_total, 2) : '0.00' }}
                                @endif
                            </span></div>
                        </div>
                    </div>
                </div>

                <!-- Payment Action Buttons -->
                <div class="flex justify-center gap-6 mt-8 p-4 border-t border-gray-200 payment-highlight rounded-xl">
                    <form method="GET" action="{{ ($activeLoan && $hasPayments) ? route('loans.receipt', ['loan' => $activeLoan->id, 'payment' => optional($latestPayment)->id, 'api_token' => request('api_token')]) : '#' }}" target="_blank" style="display:inline;">
                        <button type="submit"
                                class="bg-green-500 text-white font-semibold px-6 py-2 rounded-md shadow hover:bg-green-600 transition disabled:opacity-60 disabled:cursor-not-allowed"
                                @if(!($activeLoan && $hasPayments)) disabled aria-disabled="true" @endif>
                            Print Latest Receipt
                        </button>
                    </form>
                    <button type="button" id="cancel-payment-btn" class="bg-gray-400 text-white font-semibold px-6 py-2 rounded-md shadow hover:bg-gray-500 transition">
                        Cancel
                    </button>
                    <form method="GET" action="{{ route('reports.pdf') }}" target="_blank" style="display:inline;">
                        <input type="hidden" name="report" value="client-payments">
                        <input type="hidden" name="client_id" value="{{ $selectedClient?->client_id }}">
                        <input type="hidden" name="view_all" value="1">
                        <input type="hidden" name="api_token" value="{{ request('api_token') }}">
                        <button type="submit" class="bg-yellow-500 text-gray-800 font-semibold px-6 py-2 rounded-md shadow hover:bg-yellow-600 transition">
                            Payment History
                        </button>
                    </form>
    <script>
    // Cancel button: clear only the Payment Amount field
    document.addEventListener('DOMContentLoaded', function() {
        var cancelBtn = document.getElementById('cancel-payment-btn');
        var paymentAmount = document.getElementById('payment-amount');
        if (cancelBtn && paymentAmount) {
            cancelBtn.addEventListener('click', function() {
                paymentAmount.value = '';
            });
        }
    });
    </script>
                </div>

                <!-- Payment History Table -->
                <h4 class="text-lg font-semibold text-gray-700 pt-6 mt-6 border-t border-dashed border-gray-300">Transaction History</h4>
                <div class="overflow-x-auto rounded-lg border border-gray-300 shadow-inner">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-blue-600 text-white">
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Date</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Amount</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Method</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Notes</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Receipt</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200 text-sm">
                            @forelse(($payments ?? collect()) as $p)
                                <tr>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ optional($p->paid_on)->format('M d Y') }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">${{ number_format((float)$p->amount, 2) }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ $p->method }}</td>
                                    <td class="px-4 py-2">{{ $p->notes }}</td>
                                    <td class="px-4 py-2">
                                        @if($activeLoan)
                                            <form method="GET" action="{{ route('loans.receipt', ['loan' => $activeLoan->id, 'payment' => $p->id, 'api_token' => request('api_token')]) }}" target="_blank">
                                                <button type="submit" class="bg-green-500 text-white text-xs font-semibold px-3 py-1 rounded shadow hover:bg-green-600 transition">Receipt</button>
                                            </form>
                                        @else
                                            <span class="text-gray-400 text-xs">N/A</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-3 text-center text-gray-500">No payments yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- Action Buttons (Common to all tabs - hidden in this view as payment view has its own) -->
            <!-- <div class="flex justify-center gap-6 mt-8 p-4 border-t border-gray-200">
                <button class="bg-cyan-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-cyan-600 transition duration-150 transform hover:scale-105">
                    Create Loan
                </button>
                <button class="bg-orange-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-orange-600 transition duration-150 transform hover:scale-105">
                    Update
                </button>
                <button class="bg-gray-400 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-gray-500 transition duration-150 transform hover:scale-105">
                    Cancel
                </button>
                <button class="bg-blue-600 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-blue-700 transition duration-150 transform hover:scale-105">
                    Print Contract
                </button>
            </div> -->
        </div>

    </main>

    <script>
        // Client selection: single-click preview, double-click persist, arrow key navigation
        document.addEventListener('DOMContentLoaded', function() {
            const clientItems = document.querySelectorAll('.client-item');
            const container = document.getElementById('clientListContainer');
            let selectedIndex = -1;
            let singleClickTimer = null;

            // Find currently selected client
            clientItems.forEach((item, index) => {
                if (item.classList.contains('bg-blue-50') || item.classList.contains('border-blue-500')) {
                    selectedIndex = index;
                }
            });

            function selectClient(index, persist = false) {
                if (index < 0 || index >= clientItems.length) return;
                
                const item = clientItems[index];
                const url = item.dataset.url;

                // Update visual selection
                clientItems.forEach(i => {
                    i.classList.remove('bg-blue-50', 'border-l-4', 'border-blue-500', 'font-semibold', 'text-gray-800');
                });
                item.classList.add('bg-blue-50', 'border-l-4', 'border-blue-500', 'font-semibold', 'text-gray-800');
                selectedIndex = index;

                // Scroll into view
                item.scrollIntoView({ block: 'nearest', behavior: 'smooth' });

                // Navigate to URL
                if (url) {
                    if (persist) {
                        // Double-click: add lock parameter to persist in search pane
                        const urlObj = new URL(url, window.location.origin);
                        urlObj.searchParams.set('lock', '1');
                        window.location.href = urlObj.toString();
                    } else {
                        // Single-click: navigate normally (keeps client_id, no lock)
                        window.location.href = url;
                    }
                }
            }

            // Single click: navigate but show all clients
            // Double click: navigate and persist (lock) this client
            clientItems.forEach((item, index) => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Clear any existing timer
                    if (singleClickTimer) {
                        clearTimeout(singleClickTimer);
                        singleClickTimer = null;
                    }
                    
                    // Wait to see if it's a double-click
                    singleClickTimer = setTimeout(function() {
                        selectClient(index, false); // Single click
                    }, 250);
                });

                item.addEventListener('dblclick', function(e) {
                    e.preventDefault();
                    
                    // Cancel single-click action
                    if (singleClickTimer) {
                        clearTimeout(singleClickTimer);
                        singleClickTimer = null;
                    }
                    
                    selectClient(index, true); // Double click
                });
            });

            // Keyboard navigation
            if (container) {
                container.addEventListener('keydown', function(e) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        const nextIndex = selectedIndex + 1;
                        if (nextIndex < clientItems.length) {
                            selectClient(nextIndex, false);
                        }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        const prevIndex = selectedIndex - 1;
                        if (prevIndex >= 0) {
                            selectClient(prevIndex, false);
                        }
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        if (selectedIndex >= 0) {
                            selectClient(selectedIndex, true); // Enter = persist
                        }
                    }
                });
            }
        });
    </script>
    
</body>
</html>
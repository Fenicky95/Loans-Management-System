{{-- LoanDetails view removed as part of revert to pre-LoanDetails state. --}}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans Management System - Loan Process</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Prevent caching to avoid sticky disabled fields after navigation -->
    <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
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
    </style>
</head>
<body class="min-h-screen flex flex-col">
    @include('partials.api_token')
    <script>
        // Inline hard guard for tokenized navigation used by critical links
        function navigateWithToken(e, el) {
            try {
                const href = el && el.getAttribute ? el.getAttribute('href') : null;
                if (!href) return true;
                const isInternal = href.startsWith('/') || !href.startsWith('http');
                if (!isInternal) return true;
                const token = localStorage.getItem('api_token');
                if (!token) return true;
                const url = new URL(href, window.location.origin);
                if (!url.searchParams.has('api_token')) {
                    e.preventDefault();
                    url.searchParams.set('api_token', token);
                    // also add cache-bust params frequently used on this page
                    if (!url.searchParams.has('ts')) url.searchParams.set('ts', Date.now().toString());
                    if (!url.searchParams.has('fresh')) url.searchParams.set('fresh', '1');
                    window.location.href = url.toString();
                    return false;
                }
            } catch (_) { /* ignore */ }
            return true;
        }
    </script>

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
                    <a href="/database?db={{ session('user_database', 'sqlite') }}@if($dbToken)&api_token={{ urlencode($dbToken) }}@endif"
                       class="text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 transition">
                        Database
                    </a>
                @endif
                <form method="POST" action="/logout" class="inline">
                    @csrf
                    <button type="submit" class="text-sm bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition">
                        Logout
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- Search Bar (Top Panel) - dynamic from DB, mirrors ClientDetails read-only top row -->
    <section class="bg-gray-100 p-4 border-b border-gray-200 shadow-sm">
        <div class="container mx-auto">
            @include('partials.flash_toast')
            <form id="loanSearchForm" method="GET" action="/loan-details" class="flex flex-wrap items-end gap-4">
                <div class="flex-1 min-w-[120px]">
                    <label for="client-id" class="block text-xs font-semibold text-gray-600 mb-1">Client #</label>
                    <input type="text" name="client_id" id="client-id"
                           value="{{ $selectedClient ? $selectedClient->client_id : (request('client_id') ?? '') }}"
                           readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Title</label>
                    <input type="text" value="{{ $selectedClient ? $selectedClient->title : '' }}" readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">First Name</label>
                    <input type="text" value="{{ $selectedClient ? $selectedClient->first_name : '' }}" readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label class="block text-xs font-semibold text-gray-600 mb-1">Last Name</label>
                    <input type="text" value="{{ $selectedClient ? $selectedClient->last_name : '' }}" readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label for="search" class="block text-xs font-semibold text-gray-600 mb-1">General Search</label>
                    <input type="text" name="search" id="search" value="{{ request('search') }}"
                           placeholder="Search by name, client ID, or email"
                           class="w-full p-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm bg-yellow-100">
                </div>
                <button type="submit" class="bg-blue-600 text-white font-medium px-4 py-2 rounded-md hover:bg-blue-700 transition duration-150 shadow-md self-end">
                    Search
                </button>
                <button type="button" id="clearLoanSearchBtn" class="bg-gray-500 text-white font-medium px-4 py-2 rounded-md hover:bg-gray-600 transition duration-150 shadow-md self-end">
                    Clear
                </button>
            </form>
        </div>
    </section>

    <!-- Main Content Area (Sidebar and Form) -->
    <main class="grow container mx-auto p-4 flex flex-col lg:flex-row gap-4">
        
        <!-- Left Sidebar: Client List -->
        <div class="lg:w-1/4 w-full bg-white rounded-lg shadow-md p-0 overflow-hidden border-2 border-gray-300 min-h-[300px]">
            <div class="bg-blue-600 text-white p-3 font-semibold text-lg flex justify-between items-center">
                <span>Client Search Results</span>
                @if(isset($selectedClient) && $selectedClient)
                <a href="/loan-details?@if(request('api_token'))api_token={{ urlencode(request('api_token')) }}@endif" class="bg-green-500 text-white text-xs font-medium px-3 py-1 rounded hover:bg-green-600 transition">
                    View All
                </a>
                @endif
            </div>
            <div class="client-list h-[calc(100%-48px)] overflow-y-auto" id="clientListContainer" tabindex="0">
                @if(isset($clients) && $clients->isNotEmpty())
                    @foreach($clients as $client)
                        <div class="client-item block p-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 {{ isset($selectedClient) && $selectedClient && $selectedClient->id == $client->id ? 'bg-blue-50 border-l-4 border-blue-500 font-semibold text-gray-800' : '' }}"
                             data-client-id="{{ $client->client_id }}"
                             data-url="/loan-details?client_id={{ $client->client_id }}@if(request('api_token'))&api_token={{ urlencode(request('api_token')) }}@endif">
                            {{ $client->list_display }}
                        </div>
                    @endforeach
                @else
                    <div class="p-4 text-gray-500 text-center">No clients found.</div>
                @endif
            </div>
        </div>

        <!-- Right Content: Form Details -->
        <div class="lg:w-3/4 w-full bg-white rounded-lg shadow-2xl p-6">
            
            <!-- Tab Navigation -->
            <div class="flex border-b border-gray-300 mb-6 items-center">
                <a href="{{ route('client.details', ['client_id' => request('client_id'), 'lock' => request('lock'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">
                    Client Detail
                </a>
                <span class="px-6 py-2 text-sm font-semibold text-blue-700 border-b-2 border-blue-700">
                    Loan Detail
                </span>
                <a href="{{ route('payment.details', ['client_id' => request('client_id'), 'lock' => request('lock'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">
                    Payment
                </a>
                <a href="{{ route('reports', ['api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">
                    Reports
                </a>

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

            <!-- 1. Client Detail Form (Hidden by default for this mock) -->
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

                <!-- Address and Employment Details (Mock data simplified) -->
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
                <!-- Reference and Guarantor Details remain the same structure -->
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

            <!-- 2. Loan Detail Content (now dynamic) -->
            <div id="content-loan-detail" class="space-y-6">
                @php
                    $isCreate = isset($isCreateMode) && $isCreateMode;
                    $hasActive = isset($activeLoan) && $activeLoan;
                    // In create mode, always clear fields
                    if ($isCreate) {
                        \Session::forget([
                            'principal_amount',
                            'interest_rate',
                            'num_installments',
                            'installment_type',
                            'disbursement_date',
                            'first_payment_due_on',
                        ]);
                        $principal = '';
                        $rate = '';
                        $installments = '';
                        $installType = 'weekly';
                        $disbursed = '';
                        $firstDue = '';
                        $penalty = 0.00;
                        $installAmt = 0.00;
                        $total = 0.00;
                        $interest = 0.00;
                    } else if ($hasActive) {
                        $isClosed = isset($activeLoan->status) && $activeLoan->status === 'closed';
                        $principal = old('principal_amount', (float)$activeLoan->principal_amount);
                        $rate = old('interest_rate', (float)$activeLoan->interest_rate);
                        $installments = old('num_installments', (int)$activeLoan->num_installments);
                        $installType = old('installment_type', $activeLoan->installment_type);
                        $disbursed = old('disbursement_date', $activeLoan->disbursement_date ? $activeLoan->disbursement_date->format('Y-m-d') : '');
                        $firstDue = old('first_payment_due_on', $activeLoan->first_payment_due_on ? $activeLoan->first_payment_due_on->format('Y-m-d') : '');
                        $penalty = (float)$activeLoan->total_penalty;
                        $installAmt = (float)$activeLoan->weekly_payment;
                        $total = (float)$activeLoan->total;
                        $interest = (float)$activeLoan->total - (float)$activeLoan->principal_amount;
                    } else {
                        $principal = '';
                        $rate = '';
                        $installments = '';
                        $installType = 'weekly';
                        $disbursed = '';
                        $firstDue = '';
                        $penalty = 0.00;
                        $installAmt = 0.00;
                        $total = 0.00;
                        $interest = 0.00;
                    }
                @endphp

                @if(session('success'))
                    <div class="bg-green-100 border border-green-300 text-green-800 px-4 py-2 rounded">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="bg-red-100 border border-red-300 text-red-800 px-4 py-2 rounded">
                        <ul class="list-disc list-inside text-sm">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="flex items-center justify-between border-b pb-2 mb-4">
                    <div class="text-xl font-bold text-gray-800">
                        Contract #: <span id="contract-number" class="text-blue-700">{{ $hasActive ? $activeLoan->contract_number : 'New' }}</span>
                    </div>
                    <div>
                        @php
                            $statusLabel = null; $statusClasses = '';
                            if (isset($isCreate) && $isCreate) {
                                $statusLabel = 'CREATE NEW LOAN';
                                $statusClasses = 'bg-blue-100 text-blue-700 border-blue-300';
                            } elseif ($hasActive && isset($activeLoan->status) && $activeLoan->status === 'open') {
                                $statusLabel = 'OPEN LOAN';
                                $statusClasses = 'bg-green-600 text-white border-green-700';
                            } elseif ($hasActive) {
                                $statusLabel = strtoupper($activeLoan->status ?? 'STATUS');
                                $statusClasses = 'bg-red-600 text-white border-red-700';
                            }
                        @endphp
                        @if($statusLabel)
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border whitespace-nowrap {{ $statusClasses }}">
                                {{ $statusLabel }}
                            </span>
                        @endif
                    </div>
                </div>

                <form id="loanForm" method="POST" action="{{ $hasActive ? route('loans.update', $activeLoan) : route('loans.store') }}">
                    @csrf
                    @if($hasActive)
                        @method('PUT')
                    @endif
                    <input type="hidden" name="api_token" value="{{ request('api_token') }}">
                    <input id="hidden-client-id" type="hidden" name="client_id" value="{{ $selectedClient?->client_id ?? request('client_id') }}">

                    <!-- Loan Terms -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <label for="loan-amount" class="block text-xs font-semibold text-gray-600 mb-1">Loan Amount</label>
                            <input name="principal_amount" type="number" step="0.01" id="loan-amount" value="{{ $principal }}" class="w-full p-2 border border-gray-300 rounded-md text-sm" required>
                        </div>
                        <div>
                            <label for="interest-rate" class="block text-xs font-semibold text-gray-600 mb-1">Interest Rate (%)</label>
                            <input name="interest_rate" type="number" step="0.01" id="interest-rate" value="{{ $rate }}" class="w-full p-2 border border-gray-300 rounded-md text-sm" required>
                        </div>
                        <div>
                            <label for="installments" class="block text-xs font-semibold text-gray-600 mb-1">No. of Installments</label>
                            <input name="num_installments" type="number" id="installments" value="{{ $installments }}" class="w-full p-2 border border-gray-300 rounded-md text-sm" min="1" required>
                        </div>
                        <div>
                            <label for="installment-type" class="block text-xs font-semibold text-gray-600 mb-1">Installment Type</label>
                            <select name="installment_type" id="installment-type" class="w-full p-2 border border-gray-300 rounded-md text-sm" required>
                                <option value="weekly" {{ $installType === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                <option value="biweekly" {{ $installType === 'biweekly' ? 'selected' : '' }}>Bi-Weekly</option>
                                <option value="monthly" {{ $installType === 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="daily" {{ $installType === 'daily' ? 'selected' : '' }}>Daily</option>
                            </select>
                        </div>
                    </div>

                    <!-- Payment Dates/Amounts -->
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 pt-4 border-t border-dashed border-gray-300">
                        <div>
                            <label for="disbursement-date" class="block text-xs font-semibold text-gray-600 mb-1">Disbursement Date</label>
                            <input name="disbursement_date" type="date" id="disbursement-date" value="{{ $disbursed }}" class="w-full p-2 border border-gray-300 rounded-md text-sm" required>
                        </div>
                        <div>
                            <label for="first-payment-due" class="block text-xs font-semibold text-gray-600 mb-1">1st Payment Due on</label>
                            <div class="flex items-center gap-2">
                                <input name="first_payment_due_on" type="date" id="first-payment-due" value="{{ $firstDue }}" class="p-2 border border-gray-300 rounded-md text-sm">
                                <label class="inline-flex items-center text-sm text-gray-600">
                                    <input id="auto-first-due" type="checkbox" class="ml-2 mr-1" {{ (isset($first_due_auto) && $first_due_auto) ? 'checked' : '' }}>
                                    <span>Auto-set</span>
                                </label>
                                <button type="button" id="reset-first-due" class="text-sm bg-gray-200 px-2 py-1 rounded border border-gray-300">Reset</button>
                            </div>
                        </div>
                        <div>
                            <label for="weekly-payment" class="block text-xs font-semibold text-gray-600 mb-1">Installment Amount</label>
                            <input type="number" step="0.01" id="weekly-payment" value="{{ number_format($installAmt, 2, '.', '') }}" class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100" readonly>
                        </div>
                    </div>

                    <!-- (Preview removed) -->

                    

                    <!-- Summary Calculation Area -->
                    <div class="bg-gray-100 p-4 rounded-lg border border-gray-300 mt-6">
                        <div class="grid grid-cols-3 gap-4 font-bold text-white text-center rounded-t-lg overflow-hidden">
                            <div class="bg-gray-700 p-2 text-sm">Principal</div>
                            <div class="bg-gray-700 p-2 text-sm">Interest</div>
                            <div class="bg-gray-700 p-2 text-sm">Total</div>
                        </div>
                        <div class="grid grid-cols-3 gap-4 text-center p-2 border-b border-gray-300 bg-white">
                            <div id="summary-principal" class="p-2 text-lg font-semibold text-gray-800">${{ $principal !== '' ? number_format((float)$principal, 2) : '0.00' }}</div>
                            <div id="summary-interest" class="p-2 text-lg font-semibold text-gray-800">${{ number_format($interest, 2) }}</div>
                            <div id="summary-total" class="p-2 text-lg font-semibold text-blue-600">${{ number_format($total, 2) }}</div>
                        </div>
                        
                        <!-- Penalty and Grand Total Row -->
                        <div class="flex justify-end items-center gap-4 mt-4 flex-wrap">
                            <span class="text-sm font-semibold text-gray-700">Total Penalty</span>
                            <input id="total-penalty" type="text" value="${{ number_format($penalty, 2) }}" readonly class="w-24 p-2 border border-gray-300 rounded-md text-sm text-center bg-white font-medium">
                            <span class="text-sm font-semibold text-gray-700">Grand Total</span>
                            <input id="grand-total" type="text" value="${{ number_format($total + $penalty, 2) }}" readonly class="w-24 p-2 border border-gray-300 rounded-md text-sm text-center bg-blue-100 font-bold text-blue-800">
                            <span class="text-sm font-semibold text-gray-700">Amount Remaining</span>
                            @php
                                $remaining = $hasActive ? (float)($activeLoan->balance_amount ?? ($activeLoan->status === 'closed' ? 0 : ($total + $penalty))) : ($total + $penalty);
                            @endphp
                            <input id="amount-remaining" type="text" value="${{ number_format($remaining, 2) }}" readonly class="w-28 p-2 border border-gray-300 rounded-md text-sm text-center bg-green-100 font-bold text-green-800">
                        </div>
                    </div>

                    <!-- Common Action Buttons -->
                    <div class="flex justify-center gap-6 mt-8 p-4 border-t border-gray-200">
                        @php $hasClientCtx = ($selectedClient || request('client_id')); @endphp
                        @if($isCreate)
                            <button type="submit" class="bg-cyan-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-cyan-600 transition duration-150 {{ $hasClientCtx ? '' : 'opacity-60 cursor-not-allowed' }}" {{ $hasClientCtx ? '' : 'disabled' }}>Create Loan</button>
                        @elseif($hasActive && isset($activeLoan->status) && $activeLoan->status === 'open')
                            <button type="submit" class="bg-orange-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-orange-600 transition duration-150">Update</button>
                        @else
                            <a href="{{ route('loan.details', ['client_id' => $selectedClient?->client_id, 'new' => 1, 'api_token' => request('api_token')]) }}" data-create-new onclick="return navigateWithToken(event, this);" class="bg-cyan-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-cyan-600 transition duration-150">Create Loan</a>
                        @endif
                        <a href="{{ route('loan.details', ['client_id' => $selectedClient?->client_id, 'api_token' => request('api_token')]) }}" onclick="return navigateWithToken(event, this);" class="bg-gray-400 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-gray-500 transition duration-150">Cancel</a>
                        @if($hasActive)
                            <a href="{{ route('loans.contract', ['loan' => $activeLoan->id, 'api_token' => request('api_token')]) }}" target="_blank" class="bg-blue-600 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-blue-700 transition duration-150">Print Contract</a>
                        @else
                            <button type="button" class="bg-blue-600 text-white font-bold px-8 py-3 rounded-xl shadow-lg opacity-60 cursor-not-allowed" title="Create and save the loan first" disabled>Print Contract</button>
                        @endif
                    </div>
                    <script>
                    // Submission hardening: ensure client_id is present by copying from visible field if needed
                    document.addEventListener('DOMContentLoaded', function() {
                        var form = document.getElementById('loanForm');
                        if (!form) return;
                        form.addEventListener('submit', function() {
                            try {
                                var hiddenId = document.getElementById('hidden-client-id');
                                var displayId = document.getElementById('client-id');
                                if (hiddenId && displayId && (!hiddenId.value || hiddenId.value.trim().length === 0)) {
                                    hiddenId.value = displayId.value || '';
                                }
                            } catch (_) {}
                        });
                    });
                    </script>
                </form>

                <!-- Destructive actions (separate forms, not nested) -->
                @if($hasActive)
                    <div class="flex justify-between flex-wrap gap-3 pt-2">
                        <!-- Delete Loan: admin only -->
                        @if(Auth::check() && Auth::user()->isAdmin())
                            <form method="POST" action="{{ route('loans.destroy', $activeLoan) }}" onsubmit="return confirm('Delete this loan? This cannot be undone.');">
                                @csrf
                                <input type="hidden" name="api_token" value="{{ request('api_token') }}">
                                @method('DELETE')
                                <button type="submit" class="bg-red-600 text-white font-semibold px-6 py-2 rounded-md hover:bg-red-700 transition duration-150 shadow-md">
                                    Delete Loan
                                </button>
                            </form>
                        @endif

                        @if($activeLoan->status === 'open')
                            <form method="POST" action="{{ route('loans.close', $activeLoan) }}" id="closeLoanForm">
                                @csrf
                                <input type="hidden" name="api_token" value="{{ request('api_token') }}">
                                <button type="button" id="openCloseModalBtn" class="bg-orange-600 text-white font-semibold px-6 py-2 rounded-md hover:bg-orange-700 transition duration-150 shadow-md">
                                    Close Loan
                                </button>
                            </form>

                            <!-- Confirmation Modal -->
                            <div id="closeLoanModal" class="fixed inset-0 z-50 hidden items-center justify-center px-4 py-6">
                                <div class="fixed inset-0 bg-black opacity-40" id="closeLoanModalBackdrop"></div>
                                <div class="bg-white rounded-lg shadow-lg max-w-lg w-full z-10 p-6 relative">
                                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Confirm Close Contract</h3>
                                    @php $balance = number_format((float)($activeLoan->balance_amount ?? 0), 2); @endphp
                                    <p id="closeLoanModalMessage" class="text-sm text-gray-700 mb-4">This contract has a balance of ${{ $balance }}, are you sure you would like to close it?</p>
                                    <div class="flex justify-end gap-3">
                                        <button type="button" id="closeLoanModalNo" class="bg-gray-300 text-gray-800 px-4 py-2 rounded hover:bg-gray-400">No</button>
                                        <button type="button" id="closeLoanModalYes" class="bg-orange-600 text-white px-4 py-2 rounded hover:bg-orange-700">Yes, close</button>
                                    </div>
                                </div>
                            </div>

                            <script>
                                document.addEventListener('DOMContentLoaded', function() {
                                    var openBtn = document.getElementById('openCloseModalBtn');
                                    var modal = document.getElementById('closeLoanModal');
                                    var backdrop = document.getElementById('closeLoanModalBackdrop');
                                    var noBtn = document.getElementById('closeLoanModalNo');
                                    var yesBtn = document.getElementById('closeLoanModalYes');
                                    var form = document.getElementById('closeLoanForm');
                                    var balance = parseFloat({!! json_encode((float)($activeLoan->balance_amount ?? 0)) !!});

                                    if (!openBtn || !modal || !noBtn || !yesBtn || !form) return;

                                    function showModal(){
                                        modal.classList.remove('hidden');
                                        modal.classList.add('flex');
                                        // trap focus to yes button
                                        try { yesBtn.focus(); } catch(e){}
                                    }
                                    function hideModal(){
                                        modal.classList.add('hidden');
                                        modal.classList.remove('flex');
                                        try { openBtn.focus(); } catch(e){}
                                    }

                                    openBtn.addEventListener('click', function(e){
                                        if (balance && Number(balance) > 0) {
                                            showModal();
                                        } else {
                                            // No balance, submit immediately
                                            form.submit();
                                        }
                                    });

                                    noBtn.addEventListener('click', function(e){
                                        hideModal();
                                    });

                                    backdrop.addEventListener('click', function(e){
                                        hideModal();
                                    });

                                    yesBtn.addEventListener('click', function(e){
                                        // Submit the existing close form to preserve server behavior
                                        form.submit();
                                    });

                                    // ESC to close
                                    document.addEventListener('keydown', function(e){
                                        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
                                            hideModal();
                                        }
                                    });
                                });
                            </script>
                        @endif
    
                    </div>
                @endif

                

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
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Disbursement Date</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200 text-sm">
                            @forelse(($loans ?? collect()) as $loan)
                                <tr class="{{ $loan->status === 'open' ? 'bg-green-50' : '' }}">
                                    <td class="px-4 py-2 whitespace-nowrap font-semibold">{{ $loan->contract_number }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">
                                        <span class="font-medium {{ $loan->status === 'open' ? 'text-green-700' : 'text-red-600' }}">{{ strtoupper($loan->status) }}</span>
                                    </td>
                                    <td class="px-4 py-2 whitespace-nowrap">${{ number_format((float)$loan->principal_amount, 2) }}</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ number_format((float)$loan->interest_rate, 2) }}%</td>
                                    <td class="px-4 py-2 whitespace-nowrap">{{ optional($loan->disbursement_date)->format('M d Y') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-4 text-center text-gray-500">No loans yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- 3. Payment Content (Placeholder for future development) -->
            <div id="content-payment" class="hidden p-8 text-center text-gray-500">
                <p>Payment transaction details will appear here.</p>
            </div>


            
        </div>

    </main>
    
    <script>
        // Clear only the General Search field and submit the loan search form
        const clearBtn = document.getElementById('clearLoanSearchBtn');
        if (clearBtn) {
            clearBtn.addEventListener('click', function(e){
                e.preventDefault();
                const search = document.getElementById('search');
                if (search) search.value = '';
                const form = document.getElementById('loanSearchForm');
                if (form) form.submit();
            });
        }

        // Dynamic loan calculations
        function toNumber(el) { const v = parseFloat(el?.value); return isNaN(v) ? 0 : v; }
        function currency(n) { return '$' + (Number(n || 0).toFixed(2)); }

        const principalEl = document.getElementById('loan-amount');
        const rateEl = document.getElementById('interest-rate');
        const installmentsEl = document.getElementById('installments');
        const typeEl = document.getElementById('installment-type');
        const disbursedEl = document.getElementById('disbursement-date');
        const firstDueEl = document.getElementById('first-payment-due');
        const installmentAmtEl = document.getElementById('weekly-payment');
        const penaltyEl = document.getElementById('total-penalty');
        const sumPrincipalEl = document.getElementById('summary-principal');
        const sumInterestEl = document.getElementById('summary-interest');
        const sumTotalEl = document.getElementById('summary-total');
        const grandTotalEl = document.getElementById('grand-total');
    const remainingEl = document.getElementById('amount-remaining');

        function recalcSummary() {
            const principal = toNumber(principalEl);
            const rate = toNumber(rateEl);
            const installments = Math.max(1, parseInt(installmentsEl?.value || '1', 10));
            const interest = +(principal * (rate / 100)).toFixed(2);
            const total = +(principal + interest).toFixed(2);
            const installmentAmount = +(total / installments).toFixed(2);

            if (sumPrincipalEl) sumPrincipalEl.textContent = currency(principal);
            if (sumInterestEl) sumInterestEl.textContent = currency(interest);
            if (sumTotalEl) sumTotalEl.textContent = currency(total);
            if (installmentAmtEl) installmentAmtEl.value = installmentAmount.toFixed(2);

            const penalty = (() => {
                if (!penaltyEl) return 0; // value like "$0.00"
                const raw = (penaltyEl.value || '').replace(/[^0-9.\-]/g, '');
                const p = parseFloat(raw);
                return isNaN(p) ? 0 : p;
            })();
            const grand = total + penalty;
            if (grandTotalEl) grandTotalEl.value = currency(grand);
            // Do NOT override server-provided remaining when editing an existing loan
            if (!HAS_ACTIVE && remainingEl) remainingEl.value = currency(grand);
        }

        function addDays(date, days) { const d = new Date(date); d.setDate(d.getDate() + days); return d; }
        function addMonths(date, months) { const d = new Date(date); d.setMonth(d.getMonth() + months); return d; }
        function toYMD(date) {
            if (!(date instanceof Date) || isNaN(date)) return '';
            const y = date.getFullYear();
            const m = ('0' + (date.getMonth()+1)).slice(-2);
            const day = ('0' + date.getDate()).slice(-2);
            return `${y}-${m}-${day}`;
        }
        
        function maybeSetFirstDue(force = false) {
            if (!disbursedEl || !firstDueEl) return;
            const base = disbursedEl.value ? new Date(disbursedEl.value) : null;
            if (!base) return;
            // Only auto-set when the auto checkbox is checked, unless forced
            const auto = document.getElementById('auto-first-due');
            if (!force && auto && !auto.checked) return;
            // Always set/overwrite the first due when disbursement or type changes and auto is enabled
            const type = (typeEl?.value || 'weekly').toLowerCase();
            let next;
            // Respect the convention that counting starts the day after disbursement.
            // Extend each installment period by one extra day.
            const start = addDays(base, 1);
            if (type === 'weekly') next = addDays(start, 7);
            else if (type === 'biweekly') next = addDays(start, 14);
            else if (type === 'monthly') next = addMonths(start, 1); // include the extra day by not subtracting 1
            else next = addDays(start, 1); // daily: extend by one day
            firstDueEl.value = toYMD(next);
        }

        [principalEl, rateEl, installmentsEl, typeEl].forEach(el => {
            if (el) el.addEventListener('input', recalcSummary);
            if (el) el.addEventListener('change', recalcSummary);
        });
        if (disbursedEl) disbursedEl.addEventListener('change', () => maybeSetFirstDue(false));
        if (typeEl) typeEl.addEventListener('change', () => maybeSetFirstDue(false));

        // Wire up auto checkbox and reset button
        (function(){
            const autoFirstDueEl = document.getElementById('auto-first-due');
            const resetFirstDueBtn = document.getElementById('reset-first-due');
            if (autoFirstDueEl) {
                autoFirstDueEl.addEventListener('change', function() {
                    if (this.checked) {
                        // Immediately set to computed default when enabling
                        maybeSetFirstDue(true);
                    }
                });
            }
            if (resetFirstDueBtn) {
                resetFirstDueBtn.addEventListener('click', function() {
                    // Force reset to computed fixed duration regardless of auto checkbox
                    maybeSetFirstDue(true);
                });
            }
        })();

        // Ensure create-mode fields are editable (defensive in case of residual attributes)
        const HAS_ACTIVE = {{ $hasActive ? 'true' : 'false' }};
        function ensureEditable() {
            if (HAS_ACTIVE) return; // Only enforce in create mode
            const form = document.getElementById('loanForm');
            if (!form) return;
            const fields = form.querySelectorAll('input, select, textarea');
            let firstEditable = null;
            fields.forEach(el => {
                if (el.id === 'weekly-payment') return; // keep computed field readonly
                el.readOnly = false;
                el.disabled = false;
                el.removeAttribute('readonly');
                el.removeAttribute('disabled');
                el.removeAttribute('aria-disabled');
                el.style.pointerEvents = '';
                el.classList.remove('cursor-not-allowed');
                if (!firstEditable && el.type !== 'hidden' && !el.readOnly && !el.disabled && el.offsetParent !== null) {
                    firstEditable = el;
                }
            });
            // Extra fix: forcibly re-enable all fields after a short delay (handles bfcache quirks)
            setTimeout(() => {
                fields.forEach(el => {
                    if (el.id === 'weekly-payment') return;
                    el.readOnly = false;
                    el.disabled = false;
                    el.removeAttribute('readonly');
                    el.removeAttribute('disabled');
                    el.removeAttribute('aria-disabled');
                    el.style.pointerEvents = '';
                    el.classList.remove('cursor-not-allowed');
                });
                // Focus the first editable field after enabling
                if (firstEditable) {
                    firstEditable.focus();
                }
            }, 300);
        }

        // Avoid bfcache issues when navigating to create mode repeatedly
        document.querySelectorAll('a[data-create-new]').forEach(a => {
            a.addEventListener('click', function(e){
                e.preventDefault();
                try {
                    const url = new URL(this.href, window.location.origin);
                    // Ensure api_token travels even if DOMContentLoaded augmentation hasn't run yet
                    try {
                        const token = localStorage.getItem('api_token');
                        if (token && !url.searchParams.has('api_token')) {
                            url.searchParams.set('api_token', token);
                        }
                    } catch (_) {}
                    url.searchParams.set('ts', Date.now().toString()); // cache-bust
                    url.searchParams.set('fresh', '1');
                    // Use replace() to avoid BFCache history quirks
                    window.location.replace(url.toString());
                } catch (err) {
                    // Fallback string manipulation
                    let href = this.href;
                    const sep = href.includes('?') ? '&' : '?';
                    href = href + sep + 'ts=' + Date.now() + '&fresh=1';
                    try {
                        const token = localStorage.getItem('api_token');
                        if (token && !href.includes('api_token=')) {
                            href += '&api_token=' + encodeURIComponent(token);
                        }
                    } catch (_) {}
                    window.location.href = href;
                }
            });
        });

        // Initial compute on load
        function runInitializers(){
            ensureEditable();
            maybeSetFirstDue();
            recalcSummary();
        }
        window.addEventListener('DOMContentLoaded', runInitializers);
        window.addEventListener('pageshow', (e) => {
            // If page was restored from bfcache, force a hard reload once
            if (e.persisted) {
                if (!sessionStorage.getItem('loanCreateHardReloaded')) {
                    sessionStorage.setItem('loanCreateHardReloaded', '1');
                    window.location.reload();
                    return;
                }
            }
            runInitializers();
            // Focus the first editable field after reload
            setTimeout(() => {
                const form = document.getElementById('loanForm');
                if (form) {
                    const fields = form.querySelectorAll('input, select, textarea');
                    for (let el of fields) {
                        if (el.type !== 'hidden' && !el.readOnly && !el.disabled && el.offsetParent !== null) {
                            el.focus();
                            break;
                        }
                    }
                }
            }, 350);
        });
        // Additional small delay to catch late attribute toggles
        setTimeout(runInitializers, 150);
        // And a short interval to aggressively clear any lingering disabled state
        let tries = 0;
        const iv = setInterval(() => {
            runInitializers();
            tries++;
            if (tries > 10) clearInterval(iv);
        }, 100);
    </script>
    <!-- Focus rescue: mitigate Native webview losing focus after navigation (e.g., Close Loan) -->
    <script>
        (function(){
            function focusTarget(){
                try { window.focus(); } catch(e){}
                try {
                    const probe = document.getElementById('focusProbe');
                    if (probe) { probe.focus(); probe.blur(); }
                } catch(e){}
                // Try to focus first editable field
                const sel = 'input:not([type="hidden"]):not([disabled]):not([readonly]), textarea:not([disabled]):not([readonly]), select:not([disabled]):not([readonly])';
                const el = document.querySelector(sel);
                if (el && typeof el.focus === 'function') {
                    try { el.focus({ preventScroll: true }); } catch(e) { try { el.focus(); } catch(_){} }
                }
                // Synthesize a click burst to break focus stalls in some Electron builds
                try {
                    document.body.dispatchEvent(new MouseEvent('mousedown', {bubbles:true}));
                    document.body.dispatchEvent(new MouseEvent('mouseup', {bubbles:true}));
                    document.body.dispatchEvent(new MouseEvent('click', {bubbles:true}));
                } catch(e){}
            }
            function scheduleRescue(){ [30,80,160,320,640].forEach(ms => setTimeout(focusTarget, ms)); }
            document.addEventListener('DOMContentLoaded', scheduleRescue);
            window.addEventListener('load', scheduleRescue);
            window.addEventListener('pageshow', function(){ scheduleRescue(); });
            document.addEventListener('visibilitychange', function(){ if (!document.hidden) scheduleRescue(); });
        })();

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
    <!-- Hidden focus probe element -->
    <input id="focusProbe" type="text" tabindex="-1" aria-hidden="true" style="position:fixed;left:-9999px;top:-9999px;opacity:0;width:1px;height:1px;border:0;padding:0;" />
    </body>
    </html>
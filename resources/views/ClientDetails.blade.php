<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans Management System</title>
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
        .selected-client {
            background-color: #dbeafe !important;
            border-left: 4px solid #3b82f6 !important;
            font-weight: 600;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    <script>
        // --- API TOKEN PERSISTENCE (robust) ---
        // 1) Immediately capture api_token from URL and store it
        (function immediateCaptureToken() {
            try {
                const params = new URLSearchParams(window.location.search);
                const tokenFromUrl = params.get('api_token');
                if (tokenFromUrl && tokenFromUrl.length > 0) {
                    localStorage.setItem('api_token', tokenFromUrl);
                    console.log('✅ Stored api_token from URL into localStorage.');
                }
            } catch (e) {
                console.warn('Failed to parse api_token from URL:', e);
            }
        })();

        // 2) After DOM is ready, append token to ALL internal links and forms
        document.addEventListener('DOMContentLoaded', function onReadyAttachToken() {
            const token = localStorage.getItem('api_token');
            if (!token) {
                console.warn('⚠️ No api_token in localStorage; subsequent clicks may be unauthorized.');
                return;
            }

            // Helper to decide if href is internal
            function isInternalHref(href) {
                if (!href) return false;
                if (href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) return false;
                // Treat relative links as internal
                if (href.startsWith('/') || !href.startsWith('http')) return true;
                try {
                    const u = new URL(href);
                    return u.origin === window.location.origin;
                } catch {
                    return false;
                }
            }

            // Update all anchor tags
            document.querySelectorAll('a[href]')?.forEach(a => {
                const href = a.getAttribute('href');
                if (!isInternalHref(href)) return;
                try {
                    const url = new URL(href, window.location.origin);
                    if (!url.searchParams.has('api_token')) {
                        url.searchParams.set('api_token', token);
                        a.setAttribute('href', url.pathname + url.search + url.hash);
                    }
                } catch (e) {
                    // ignore malformed hrefs
                }
            });

            // Update all forms
            document.querySelectorAll('form')?.forEach(form => {
                // Ensure hidden input with api_token exists for POST/PUT/DELETE
                if (!form.querySelector('input[name="api_token"]')) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'api_token';
                    hidden.value = token;
                    form.appendChild(hidden);
                } else {
                    form.querySelector('input[name="api_token"]').value = token;
                }

                // Also add token to form action URL for GET forms
                try {
                    const method = (form.getAttribute('method') || 'GET').toUpperCase();
                    const action = form.getAttribute('action') || window.location.pathname;
                    if (isInternalHref(action)) {
                        const url = new URL(action, window.location.origin);
                        if (method === 'GET' && !url.searchParams.has('api_token')) {
                            url.searchParams.set('api_token', token);
                            form.setAttribute('action', url.pathname + url.search + url.hash);
                        }
                    }
                } catch (e) {
                    // ignore
                }
            });

            console.log('✅ Applied api_token to internal links and forms.');
        });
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
    <!-- Search Bar (Top Panel) -->
    <section class="bg-gray-100 p-4 border-b border-gray-200 shadow-sm">
        <div class="container mx-auto">
            @include('partials.flash_toast')
            <!-- Success/Error Messages -->
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                    {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <form id="searchForm" method="GET" action="/client-details" class="flex flex-wrap items-end gap-4">
                <div class="flex-1 min-w-[120px]">
                    <label for="client-id" class="block text-xs font-semibold text-gray-600 mb-1">Client #</label>
                    <input type="text" name="client_id" id="client-id" 
                           value="{{ $selectedClient ? $selectedClient->client_id : (request('client_id') ?? '') }}" 
                           readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label for="title" class="block text-xs font-semibold text-gray-600 mb-1">Title</label>
                    @php
                        $searchTitle = $selectedClient ? $selectedClient->title : request('title');
                    @endphp
                    <input id="title" name="title" type="text" value="{{ $searchTitle }}" readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label for="first-name-search" class="block text-xs font-semibold text-gray-600 mb-1">First Name</label>
                    <input type="text" name="first_name" id="first-name-search" 
                           value="{{ $selectedClient ? $selectedClient->first_name : (request('first_name') ?? '') }}" 
                           readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label for="last-name-search" class="block text-xs font-semibold text-gray-600 mb-1">Last Name</label>
                    <input type="text" name="last_name" id="last-name-search" 
                           value="{{ $selectedClient ? $selectedClient->last_name : (request('last_name') ?? '') }}" 
                           readonly
                           class="w-full p-2 border border-gray-300 rounded-md text-sm bg-gray-100 text-gray-600 cursor-not-allowed">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label for="search" class="block text-xs font-semibold text-gray-600 mb-1">General Search</label>
                    <input type="text" name="search" id="search" 
                           value="{{ request('search') }}" 
                           placeholder="Search by name, client ID, or email"
                           class="w-full p-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500 text-sm bg-yellow-100">
                </div>
                <button type="submit" class="bg-blue-600 text-white font-medium px-4 py-2 rounded-md hover:bg-blue-700 transition duration-150 shadow-md self-end">
                    Search
                </button>
                <button type="button" id="clearSearchBtn" class="bg-gray-500 text-white font-medium px-4 py-2 rounded-md hover:bg-gray-600 transition duration-150 shadow-md self-end">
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
                <div class="flex items-center gap-2">
                    <span class="text-sm font-normal">({{ $clients->count() }} found)</span>
                    @if($selectedClient)
                    <a href="/client-details?@if(request('api_token'))api_token={{ urlencode(request('api_token')) }}@endif" class="bg-green-500 text-white text-xs font-medium px-3 py-1 rounded hover:bg-green-600 transition">
                        View All
                    </a>
                    @endif
                </div>
            </div>
            <div class="client-list h-[calc(100%-48px)] overflow-y-auto" id="clientListContainer" tabindex="0">
                @if($clients->isEmpty())
                    <div class="p-4 text-gray-500 text-center">No Client Found</div>
                @else
                    @foreach($clients as $client)
                        <div class="client-item block p-2 hover:bg-gray-100 cursor-pointer text-sm text-gray-700 {{ $selectedClient && $selectedClient->id == $client->id ? 'selected-client bg-blue-100 border-l-4 border-blue-500' : '' }}"
                             data-client-id="{{ $client->client_id }}"
                             data-title="{{ $client->title }}"
                             data-first-name="{{ $client->first_name }}"
                             data-last-name="{{ $client->last_name }}"
                             data-url="/client-details?client_id={{ $client->client_id }}@if(request('api_token'))&api_token={{ urlencode(request('api_token')) }}@endif">
                            {{ $client->list_display }}
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
        <!-- Right Content: Form Details -->
        <div class="lg:w-3/4 w-full bg-white rounded-lg shadow-2xl p-6">
            <!-- Tab Navigation -->
            <div class="flex items-center border-b border-gray-300 mb-6 gap-2 flex-wrap">
                <span class="px-6 py-2 text-sm font-semibold text-blue-700 border-b-2 border-blue-700">
                    Client Detail
                </span>
                <a href="{{ route('loan.details', ['client_id' => $selectedClient ? $selectedClient->client_id : null, 'lock' => request('lock'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">
                    Loan Detail
                </a>
                <a href="{{ route('payment.details', ['client_id' => $selectedClient ? $selectedClient->client_id : null, 'lock' => request('lock'), 'api_token' => request('api_token')]) }}" class="px-6 py-2 text-sm font-semibold text-blue-600 hover:text-blue-800 hover:border-b-2 hover:border-blue-600">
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

                <div class="ml-auto flex items-center gap-2">
                    @if(isset($hasOpenLoan) && $hasOpenLoan)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap bg-green-600 text-white border-green-700">
                            OPEN LOAN
                        </span>
                    @endif

                    @if(isset($selectedClient) && $currentStatus === 'unclassified')
                        <a href="{{ route('clients.notepad', ['client' => $selectedClient->id, 'api_token' => request('api_token')]) }}" class="bg-gray-500 text-white text-sm px-3 py-1 rounded hover:bg-gray-600 transition">See notes</a>
                    @elseif($currentStatus !== 'unclassified')
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {{ $cfg['classes'] }}">
                            {{ $cfg['label'] }}
                        </span>
                    @endif
                </div>
            </div>
            <!-- Client Detail Form -->
            @php
                // Determine if we should show form fields - either we have a selected client OR we have old input data
                $showFormFields = $selectedClient || old('client_id') || $errors->any();
                $isFormSubmission = old('client_id') || $errors->any();
            @endphp
            
            
            
            <form id="clientForm" method="POST" action="{{ $selectedClient ? route('clients.update') : route('clients.store') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                <input type="hidden" name="api_token" value="{{ request('api_token') }}">
                @if($selectedClient)
                    @method('PUT')
                    <input type="hidden" name="client_id" value="{{ $selectedClient->client_id }}">
                    <!-- Preserve existing image path for persistence -->
                    <input type="hidden" name="current_image_path" value="{{ $selectedClient->image_path ?: '' }}">
                    @if($selectedClient->image_path)
                        <input type="hidden" name="existing_image_path" value="{{ $selectedClient->image_path }}">
                    @endif
                    <!-- Hidden flag to request image removal when needed (no nested forms) -->
                    <input type="hidden" name="remove_image" id="remove_image" value="0">
                @endif
                <!-- Client Photo and Basic Info -->
                <div class="flex flex-col sm:flex-row gap-6 items-start">
                    <!-- Client Photo -->
                    <div class="flex flex-col items-center">
                        <div class="relative group">
                            @php
                                $imageSrc = $selectedClient ? $selectedClient->image_url : 'https://placehold.co/150x180/1d4ed8/ffffff?text=Photo';
                                $isBase64 = is_string($imageSrc) && str_starts_with($imageSrc, 'data:');
                            @endphp
                            <img id="clientPhoto" 
                                 src="{{ $imageSrc }}" 
                                 alt="Client Photo" 
                                 class="w-36 h-44 object-cover rounded-lg border-2 border-gray-300 shadow-lg mb-3 group-hover:opacity-75 transition-opacity duration-200"
                                 onerror="console.log('Image load error for: {{ $selectedClient ? $selectedClient->client_id : 'unknown' }}'); this.src='https://placehold.co/150x180/1d4ed8/ffffff?text=No+Photo'"
                                 title="Client ID: {{ $selectedClient ? $selectedClient->client_id : 'unknown' }} | Path: {{ $selectedClient ? $selectedClient->image_path : 'none' }} | Type: {{ $isBase64 ? 'Base64 Data URL' : 'Storage URL' }}">
                            <!-- Overlay for better UX -->
                            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-20 rounded-lg transition-all duration-200 flex items-center justify-center">
                                <span class="text-white text-sm opacity-0 group-hover:opacity-100 transition-opacity duration-200">Click to change</span>
                            </div>
                        </div>
                        <!-- Image Upload Form -->
                        <div class="text-center w-36">
                            <!-- Make image input visible like other working inputs -->
                            <label for="imageUpload" class="block text-xs font-semibold text-gray-600 mb-1">Client Photo</label>
                            <input type="file" id="imageUpload" name="image" accept="image/*" 
                                   class="w-full p-1 border border-gray-300 rounded-md text-xs mb-2">
                            <button type="button" id="uploadImageBtn" class="w-full bg-blue-500 text-white text-xs px-2 py-1 rounded hover:bg-blue-600 transition mb-1">
                                Upload Image
                            </button>
                            <div id="uploadMessage" class="text-xs text-gray-500 mb-1">
                                {{ $selectedClient && $selectedClient->image_path ? 'Change Photo' : 'Add Photo' }}
                            </div>
                            
                            <!-- Remove Photo Button - positioned close to image -->
                            @if($selectedClient && $selectedClient->image_path)
                                <button type="button" id="removePhotoBtn" class="w-full bg-red-500 text-white text-xs px-2 py-1 rounded hover:bg-red-600 transition">
                                    Remove Photo
                                </button>
                            @endif
                        </div>
                    </div>
                    <!-- Name Fields -->
                    <div class="grow grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 w-full">
                        <div>
                            <label for="detail-title" class="block text-xs font-semibold text-gray-600 mb-1">Title *</label>
                            <select id="detail-title" name="title" required class="w-full p-2 border border-gray-300 rounded-md text-sm">
                                @php
                                    $currentTitle = old('title', $selectedClient ? $selectedClient->title : '');
                                @endphp
                                <option value="MR" {{ $currentTitle == 'MR' ? 'selected' : '' }}>MR</option>
                                <option value="MS" {{ $currentTitle == 'MS' ? 'selected' : '' }}>MS</option>
                                <option value="MRS" {{ $currentTitle == 'MRS' ? 'selected' : '' }}>MRS</option>
                                <option value="DR" {{ $currentTitle == 'DR' ? 'selected' : '' }}>DR</option>
                                <option value="MISS" {{ $currentTitle == 'MISS' ? 'selected' : '' }}>MISS</option>
                            </select>
                        </div>
               <div>
                            <label for="detail-last-name" class="block text-xs font-semibold text-gray-600 mb-1">Last Name *</label>
                <input type="text" id="detail-last-name" name="last_name" required autocomplete="family-name"
                    value="{{ old('last_name', $selectedClient ? $selectedClient->last_name : '') }}" 
                    class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                        </div>
                        <div>
                            <label for="detail-first-name" class="block text-xs font-semibold text-gray-600 mb-1">First Name *</label>
                <input type="text" id="detail-first-name" name="first_name" required autocomplete="given-name"
                    value="{{ old('first_name', $selectedClient ? $selectedClient->first_name : '') }}" 
                    class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                        </div>
                        <div>
                            <label for="middle-name" class="block text-xs font-semibold text-gray-600 mb-1">Middle Name</label>
                <input type="text" id="middle-name" name="middle_name" autocomplete="additional-name"
                    value="{{ old('middle_name', $selectedClient ? $selectedClient->middle_name : '') }}" 
                    class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                        </div>
                        <div>
                            <label for="phone-1" class="block text-xs font-semibold text-gray-600 mb-1">Phone 1</label>
                <input type="tel" id="phone-1" name="phone_1" autocomplete="tel"
                    value="{{ old('phone_1', $selectedClient ? $selectedClient->phone_1 : '') }}" 
                    class="w-full p-2 border border-gray-300 rounded-md text-sm" data-phone inputmode="numeric" maxlength="12" pattern="^\(\d{3}\)\d{7}$" placeholder="(123)4567890" title="Enter 10 digits: (123)4567890">
                        </div>
                        <div>
                            <label for="phone-2" class="block text-xs font-semibold text-gray-600 mb-1">Phone 2</label>
                <input type="tel" id="phone-2" name="phone_2" autocomplete="tel-national"
                    value="{{ old('phone_2', $selectedClient ? $selectedClient->phone_2 : '') }}" 
                    class="w-full p-2 border border-gray-300 rounded-md text-sm" data-phone inputmode="numeric" maxlength="12" pattern="^\(\d{3}\)\d{7}$" placeholder="(123)4567890" title="Enter 10 digits: (123)4567890">
                        </div>
                    </div>
                </div>
                <!-- Address and Email -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <div>
                        <label for="address-1" class="block text-xs font-semibold text-gray-600 mb-1">Address 1</label>
               <input type="text" id="address-1" name="address_1" autocomplete="address-line1"
                   value="{{ old('address_1', $selectedClient ? $selectedClient->address_1 : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="address-2" class="block text-xs font-semibold text-gray-600 mb-1">Address 2</label>
               <input type="text" id="address-2" name="address_2" autocomplete="address-line2"
                   value="{{ old('address_2', $selectedClient ? $selectedClient->address_2 : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="email" class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
                        <input type="email" id="email" name="email" autocomplete="email"
                               value="{{ old('email', $selectedClient ? $selectedClient->email : '') }}" 
                               class="w-full p-2 border border-gray-300 rounded-md text-sm">
                    </div>
                </div>
                <!-- Employment Details -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 pt-2 border-t border-dashed border-gray-300">
                    <div>
                        <label for="place-of-employment" class="block text-xs font-semibold text-gray-600 mb-1">Place of Employment</label>
                        <input type="text" id="place-of-employment" name="place_of_employment" autocomplete="organization"
                               value="{{ old('place_of_employment', $selectedClient ? $selectedClient->place_of_employment : '') }}"
                               class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="place-of-employment-address" class="block text-xs font-semibold text-gray-600 mb-1">Employer's Address</label>
                        <input type="text" id="place-of-employment-address" name="place_of_employment_address" autocomplete="off"
                               value="{{ old('place_of_employment_address', $selectedClient ? $selectedClient->place_of_employment_address : '') }}"
                               class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    
                    <div>
                        <label for="work-telephone" class="block text-xs font-semibold text-gray-600 mb-1">Work Telephone</label>
               <input type="tel" id="work-telephone" name="work_telephone" autocomplete="work tel"
                   value="{{ old('work_telephone', $selectedClient ? $selectedClient->work_telephone : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm" data-phone inputmode="numeric" maxlength="12" pattern="^\(\d{3}\)\d{7}$" placeholder="(123)4567890" title="Enter 10 digits: (123)4567890">
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="grow">
                            <label for="exp-date-work-permit" class="block text-xs font-semibold text-gray-600 mb-1">Exp. date of Work Permit</label>
                            <input type="date" id="exp-date-work-permit" name="work_permit_exp_date" 
                                   value="{{ old('work_permit_exp_date', $selectedClient && $selectedClient->work_permit_exp_date ? $selectedClient->work_permit_exp_date->format('Y-m-d') : '') }}" 
                                   class="w-full p-2 border border-gray-300 rounded-md text-sm">
                        </div>

                        @php
                            $wpNa = old('work_permit_na', $selectedClient && $selectedClient->work_permit_na);
                            $wpDateStr = old('work_permit_exp_date', $selectedClient && $selectedClient->work_permit_exp_date ? $selectedClient->work_permit_exp_date->format('Y-m-d') : null);
                            $wpExpired = false; $wpDueSoon = false; $wpValid = false;
                            if ($wpDateStr && !$wpNa) {
                                try {
                                    $date = \Carbon\Carbon::createFromFormat('Y-m-d', $wpDateStr)->startOfDay();
                                    $today = \Carbon\Carbon::today();
                                    if ($date->lt($today)) {
                                        $wpExpired = true;
                                    } elseif ($date->lte($today->copy()->addMonth())) {
                                        $wpDueSoon = true;
                                    } else {
                                        $wpValid = true;
                                    }
                                } catch (\Exception $e) {
                                    $wpExpired = $wpDueSoon = $wpValid = false;
                                }
                            }
                        @endphp
                <span id="wpTagExpired"
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border mb-1 whitespace-nowrap bg-red-600 text-white border-red-700 {{ $wpExpired ? '' : 'hidden' }}"
                    title="Work permit is expired">
                            Expired
                        </span>
                <span id="wpTagValid"
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border mb-1 whitespace-nowrap bg-green-600 text-white border-green-700 {{ $wpValid ? '' : 'hidden' }}"
                    title="Work permit is valid">
                            Valid
                        </span>

                        <div class="flex items-center space-x-1 mb-1">
                            <input type="checkbox" id="work-permit-na" name="work_permit_na" value="1" 
                                   {{ old('work_permit_na', $selectedClient && $selectedClient->work_permit_na) ? 'checked' : '' }}
                                   class="h-4 w-4 text-blue-600 rounded">
                            <label for="work-permit-na" class="text-xs font-medium text-gray-600">N/A</label>
                        </div>
                <span id="wpTagDueSoon"
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border mb-1 whitespace-nowrap bg-yellow-100 text-yellow-700 border-yellow-300 {{ $wpDueSoon ? '' : 'hidden' }}"
                              title="Work permit expiring soon">
                            Due soon
                        </span>
                    </div>
                </div>
                <!-- Guarantor/Reference Details -->
                <h4 class="text-lg font-semibold text-gray-700 pt-4 border-t border-dashed border-gray-300">Reference Details</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <label for="ref-title" class="block text-xs font-semibold text-gray-600 mb-1">Title</label>
                        <select id="ref-title" name="ref_title" autocomplete="honorific-prefix" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                            @php
                                $currentRefTitle = old('ref_title', $selectedClient ? $selectedClient->ref_title : '');
                            @endphp
                            <option value="">Select</option>
                            <option value="MR" {{ $currentRefTitle == 'MR' ? 'selected' : '' }}>MR</option>
                            <option value="MS" {{ $currentRefTitle == 'MS' ? 'selected' : '' }}>MS</option>
                            <option value="MRS" {{ $currentRefTitle == 'MRS' ? 'selected' : '' }}>MRS</option>
                            <option value="DR" {{ $currentRefTitle == 'DR' ? 'selected' : '' }}>DR</option>
                            <option value="MISS" {{ $currentRefTitle == 'MISS' ? 'selected' : '' }}>MISS</option>
                        </select>
                    </div>
              <div>
                        <label for="ref-last-name" class="block text-xs font-semibold text-gray-600 mb-1">Reference Last Name</label>
               <input type="text" id="ref-last-name" name="ref_last_name" autocomplete="off"
                   value="{{ old('ref_last_name', $selectedClient ? $selectedClient->ref_last_name : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="ref-first-name" class="block text-xs font-semibold text-gray-600 mb-1">Reference First Name</label>
               <input type="text" id="ref-first-name" name="ref_first_name" autocomplete="off"
                   value="{{ old('ref_first_name', $selectedClient ? $selectedClient->ref_first_name : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="ref-phone" class="block text-xs font-semibold text-gray-600 mb-1">Phone</label>
               <input type="tel" id="ref-phone" name="ref_phone" autocomplete="off"
                   value="{{ old('ref_phone', $selectedClient ? $selectedClient->ref_phone : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm" data-phone inputmode="numeric" maxlength="12" pattern="^\(\d{3}\)\d{7}$" placeholder="(123)4567890" title="Enter 10 digits: (123)4567890">
                    </div>
                </div>
                <h4 class="text-lg font-semibold text-gray-700 pt-4 border-t border-dashed border-gray-300">Guarantor Details</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <label for="guarantor-title" class="block text-xs font-semibold text-gray-600 mb-1">Title</label>
                        <select id="guarantor-title" name="guarantor_title" autocomplete="honorific-prefix" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                            @php
                                $currentGuarantorTitle = old('guarantor_title', $selectedClient ? $selectedClient->guarantor_title : '');
                            @endphp
                            <option value="">Select</option>
                            <option value="MR" {{ $currentGuarantorTitle == 'MR' ? 'selected' : '' }}>MR</option>
                            <option value="MS" {{ $currentGuarantorTitle == 'MS' ? 'selected' : '' }}>MS</option>
                            <option value="MRS" {{ $currentGuarantorTitle == 'MRS' ? 'selected' : '' }}>MRS</option>
                            <option value="DR" {{ $currentGuarantorTitle == 'DR' ? 'selected' : '' }}>DR</option>
                            <option value="MISS" {{ $currentGuarantorTitle == 'MISS' ? 'selected' : '' }}>MISS</option>
                        </select>
                    </div>
              <div>
                        <label for="guarantor-last-name" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Last Name</label>
               <input type="text" id="guarantor-last-name" name="guarantor_last_name" autocomplete="off"
                   value="{{ old('guarantor_last_name', $selectedClient ? $selectedClient->guarantor_last_name : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="guarantor-first-name" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor First Name</label>
               <input type="text" id="guarantor-first-name" name="guarantor_first_name" autocomplete="off"
                   value="{{ old('guarantor_first_name', $selectedClient ? $selectedClient->guarantor_first_name : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="guarantor-phone" class="block text-xs font-semibold text-gray-600 mb-1">Phone</label>
               <input type="tel" id="guarantor-phone" name="guarantor_phone" autocomplete="off"
                   value="{{ old('guarantor_phone', $selectedClient ? $selectedClient->guarantor_phone : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm" data-phone inputmode="numeric" maxlength="12" pattern="^\(\d{3}\)\d{7}$" placeholder="(123)4567890" title="Enter 10 digits: (123)4567890">
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="guarantor-address-1" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Address 1</label>
               <input type="text" id="guarantor-address-1" name="guarantor_address_1" autocomplete="off"
                   value="{{ old('guarantor_address_1', $selectedClient ? $selectedClient->guarantor_address_1 : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="guarantor-address-2" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Address 2</label>
               <input type="text" id="guarantor-address-2" name="guarantor_address_2" autocomplete="off"
                   value="{{ old('guarantor_address_2', $selectedClient ? $selectedClient->guarantor_address_2 : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                    <div>
                        <label for="guarantor-place-of-employment" class="block text-xs font-semibold text-gray-600 mb-1">Guarantor Place of Employment</label>
               <input type="text" id="guarantor-place-of-employment" name="guarantor_place_of_employment" autocomplete="off"
                   value="{{ old('guarantor_place_of_employment', $selectedClient ? $selectedClient->guarantor_place_of_employment : '') }}" 
                   class="w-full p-2 border border-gray-300 rounded-md text-sm uppercase" data-uppercase>
                    </div>
                </div>
            </form>

            <!-- Notes moved to dedicated Notepad page -->
            
            <!-- Action Buttons -->
            <div class="flex justify-center gap-6 mt-8 p-4 border-t border-gray-200">
                <button type="button" onclick="clearForm()" class="bg-cyan-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-cyan-600 transition duration-150 transform hover:scale-105">
                    New
                </button>
                <button type="submit" form="clientForm" class="bg-orange-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-orange-600 transition duration-150 transform hover:scale-105">
                    {{ $selectedClient ? 'Update' : 'Save' }}
                </button>
                @if($selectedClient)
                    <a href="{{ route('clients.notepad', ['client' => $selectedClient->id, 'api_token' => request('api_token')]) }}" class="bg-blue-600 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-blue-700 transition duration-150 transform hover:scale-105">
                        Notepad
                    </a>
                @endif
                <button type="button" onclick="cancelEdits()" class="bg-gray-400 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-gray-500 transition duration-150 transform hover:scale-105">
                    Cancel
                </button>
                @if($selectedClient && Auth::check() && Auth::user()->isAdmin())
                    <button type="button" onclick="deleteClient('{{ $selectedClient->id }}')" class="bg-red-500 text-white font-bold px-8 py-3 rounded-xl shadow-lg hover:bg-red-600 transition duration-150 transform hover:scale-105">
                        Delete
                    </button>
                @endif
            </div>
    </main>
    <!-- JavaScript for NativePHP file upload -->
    <script>
        // Global error handler for debugging
        window.addEventListener('error', function(e) {
            console.error('=== GLOBAL JAVASCRIPT ERROR ===');
            console.error('Error message:', e.message);
            console.error('File:', e.filename);
            console.error('Line:', e.lineno);
            console.error('Column:', e.colno);
            console.error('Stack:', e.error?.stack);
        });

        // Debug page load information
        console.log('=== CLIENT DETAILS PAGE LOADED ===');
        console.log('Client ID:', '{{ $selectedClient ? $selectedClient->client_id : "NONE" }}');
        console.log('Old first_name:', '{{ old("first_name") }}');
        console.log('Old last_name:', '{{ old("last_name") }}');
        console.log('Old client_id:', '{{ old("client_id") }}');
        console.log('Form has old data:', {{ old() ? 'true' : 'false' }});
        console.log('Show form fields:', {{ $showFormFields ? 'true' : 'false' }});
        
        // Show debug info if there are issues
        @if($isFormSubmission && !$selectedClient)
            console.warn('⚠️ FORM SUBMISSION WITHOUT SELECTED CLIENT - This may cause fields to disappear');
            const debugInfo = document.getElementById('debugInfo');
            if (debugInfo) {
                debugInfo.style.display = 'block';
            }
        @endif
        
        // Check if there are any validation errors
        @if($errors->any())
            console.log('=== VALIDATION ERRORS PRESENT ===');
            console.log('Errors:', @json($errors->all()));
        @endif
        
        // Check for success/error messages
        @if(session('success'))
            console.log('=== SUCCESS MESSAGE ===', '{{ session("success") }}');
        @endif
        
        @if(session('error'))
            console.log('=== ERROR MESSAGE ===', '{{ session("error") }}');
        @endif

        // Minimal client-side functions for web browser compatibility
        function getApiToken() {
            try {
                const urlToken = new URLSearchParams(window.location.search).get('api_token');
                if (urlToken) return urlToken;
            } catch (e) {}
            try {
                const lsToken = localStorage.getItem('api_token');
                if (lsToken) return lsToken;
            } catch (e) {}
            return null;
        }

        function navigateWithToken(baseUrl) {
            const token = getApiToken();
            try {
                const url = new URL(baseUrl, window.location.origin);
                if (token) url.searchParams.set('api_token', token);
                window.location.href = url.pathname + url.search + url.hash;
            } catch (e) {
                // If baseUrl already includes query like '?new=1'
                let finalUrl = baseUrl;
                if (token && finalUrl.indexOf('api_token=') === -1) {
                    finalUrl += (finalUrl.indexOf('?') === -1 ? '?' : '&') + 'api_token=' + encodeURIComponent(token);
                }
                window.location.href = finalUrl;
            }
        }

        function clearForm() {
            // Navigate to create mode to show a blank form, preserving token
            navigateWithToken('/client-details?new=1');
        }

        // Clear only the General Search field and submit the search form
        function clearGeneralSearch() {
            const generalSearch = document.getElementById('search');
            if (generalSearch) generalSearch.value = '';
            const searchForm = document.getElementById('searchForm');
            if (searchForm) searchForm.submit();
        }

        // Add form submission debugging (simplified: do NOT hijack normal submission)
        document.addEventListener('DOMContentLoaded', function() {
            // === Uppercase and Phone Formatting Standards ===
            // Helper: force uppercase visually and in value
            const toUpper = (el) => { if (!el || typeof el.value !== 'string') return; el.value = el.value.toUpperCase(); };
            document.querySelectorAll('[data-uppercase]')?.forEach(el => {
                // On load
                toUpper(el);
                // As user types/pastes
                el.addEventListener('input', () => toUpper(el));
                el.addEventListener('blur', () => toUpper(el));
            });

            // Helper: format phone as (XXX)XXXXXXX using only digits, max 10
            const formatPhone = (val) => {
                const digits = (val || '').replace(/\D+/g, '').slice(0, 10);
                if (digits.length === 0) return '';
                const a = digits.slice(0, 3);
                const b = digits.slice(3);
                if (digits.length <= 3) return `(${a}`;
                return `(${a})${b}`;
            };
            const finalizePhone = (el) => {
                const digits = (el.value || '').replace(/\D+/g, '');
                if (digits.length === 0) { el.value = ''; return; }
                if (digits.length !== 10) {
                    // Keep best-effort formatting for visibility but don't block typing; browser pattern will enforce on submit
                    el.value = formatPhone(digits);
                } else {
                    el.value = `(${digits.slice(0,3)})${digits.slice(3)}`;
                }
            };
            document.querySelectorAll('[data-phone]')?.forEach(el => {
                // Initialize existing values to standard
                finalizePhone(el);
                // On input
                el.addEventListener('input', (e) => {
                    const pos = el.selectionStart;
                    const beforeLen = (el.value || '').length;
                    el.value = formatPhone(el.value);
                    // Try to keep caret position stable
                    const afterLen = el.value.length;
                    const delta = afterLen - beforeLen;
                    try { el.setSelectionRange(Math.max(0, (pos || 0) + delta), Math.max(0, (pos || 0) + delta)); } catch(e){}
                });
                el.addEventListener('blur', () => finalizePhone(el));
                el.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const text = (e.clipboardData || window.clipboardData).getData('text');
                    el.value = formatPhone(text);
                    finalizePhone(el);
                });
            });

            const clientForm = document.getElementById('clientForm');
            if (clientForm) {
                console.log('=== FORM SUBMISSION DEBUGGING ENABLED ===');
                
                // Let the browser handle multipart form submission normally for maximum reliability
                clientForm.addEventListener('submit', function() {
                    // Finalize standards before submit to ensure server receives normalized values
                    document.querySelectorAll('[data-uppercase]')?.forEach(el => { toUpper(el); });
                    document.querySelectorAll('[data-phone]')?.forEach(el => { finalizePhone(el); });
                    console.log('=== FORM SUBMIT EVENT TRIGGERED (native submission) ===');
                    console.log('Form action:', clientForm.action);
                    console.log('Form method:', clientForm.method);
                });
                
                // Debug: Check form state after any potential page reload
                window.addEventListener('pageshow', function(event) {
                    console.log('=== PAGE SHOW EVENT ===');
                    console.log('Was page restored from cache?', event.persisted);
                    
                    // Log current form field values
                    const formElements = clientForm.elements;
                    console.log('Current form field values:');
                    for (let i = 0; i < formElements.length; i++) {
                        const element = formElements[i];
                        if (element.name && element.type !== 'hidden') {
                            console.log(`  ${element.name}:`, element.value);
                        }
                    }
                });
            }
        });
        
        function deleteClient(clientId) {
            if (confirm('Are you sure you want to delete this client?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/clients/${clientId}`;
                
                const methodInput = document.createElement('input');
                methodInput.type = 'hidden';
                methodInput.name = '_method';
                methodInput.value = 'DELETE';
                
                const tokenInput = document.createElement('input');
                tokenInput.type = 'hidden';
                tokenInput.name = '_token';
                tokenInput.value = '{{ csrf_token() }}';
                
                const apiTokenInput = document.createElement('input');
                apiTokenInput.type = 'hidden';
                apiTokenInput.name = 'api_token';
                apiTokenInput.value = getApiToken() || '';

                form.appendChild(methodInput);
                form.appendChild(tokenInput);
                form.appendChild(apiTokenInput);
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Embed original client values for Cancel behavior (revert form edits without leaving page)
        @if($selectedClient)
        window.__originalClient = {
            client_id: @json($selectedClient->client_id),
            title: @json($selectedClient->title),
            last_name: @json($selectedClient->last_name),
            first_name: @json($selectedClient->first_name),
            middle_name: @json($selectedClient->middle_name),
            phone_1: @json($selectedClient->phone_1),
            phone_2: @json($selectedClient->phone_2),
            email: @json($selectedClient->email),
            address_1: @json($selectedClient->address_1),
            address_2: @json($selectedClient->address_2),
            place_of_employment: @json($selectedClient->place_of_employment),
            work_telephone: @json($selectedClient->work_telephone),
            work_permit_exp_date: @json(optional($selectedClient->work_permit_exp_date)->format('Y-m-d')),
            work_permit_na: @json((bool)$selectedClient->work_permit_na),
            ref_title: @json($selectedClient->ref_title),
            ref_first_name: @json($selectedClient->ref_first_name),
            ref_last_name: @json($selectedClient->ref_last_name),
            ref_phone: @json($selectedClient->ref_phone),
            guarantor_title: @json($selectedClient->guarantor_title),
            guarantor_first_name: @json($selectedClient->guarantor_first_name),
            guarantor_last_name: @json($selectedClient->guarantor_last_name),
            guarantor_phone: @json($selectedClient->guarantor_phone),
            guarantor_address_1: @json($selectedClient->guarantor_address_1),
            guarantor_address_2: @json($selectedClient->guarantor_address_2),
            guarantor_place_of_employment: @json($selectedClient->guarantor_place_of_employment),
            image_path: @json($selectedClient->image_path),
            image_url: @json($selectedClient->image_url),
        };
        @endif

        function cancelEdits(){
            const token = getApiToken();
            // If there is a selected client, revert inputs to original values without leaving page
            if (window.__originalClient) {
                const form = document.getElementById('clientForm');
                if (!form) return;

                // Map of field names to original values
                const o = window.__originalClient;
                const setVal = (name, val) => {
                    const el = form.querySelector(`[name="${name}"]`);
                    if (!el) return;
                    if (el.tagName === 'SELECT' || el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
                        if (el.type === 'checkbox') {
                            el.checked = !!val;
                        } else {
                            el.value = val ?? '';
                        }
                    }
                };

                setVal('title', o.title);
                setVal('last_name', o.last_name);
                setVal('first_name', o.first_name);
                setVal('middle_name', o.middle_name);
                setVal('phone_1', o.phone_1);
                setVal('phone_2', o.phone_2);
                setVal('email', o.email);
                setVal('address_1', o.address_1);
                setVal('address_2', o.address_2);
                setVal('place_of_employment', o.place_of_employment);
                setVal('work_telephone', o.work_telephone);
                setVal('work_permit_exp_date', o.work_permit_exp_date);
                const wpNa = form.querySelector('[name="work_permit_na"]');
                if (wpNa) { wpNa.checked = !!o.work_permit_na; }
                setVal('ref_title', o.ref_title);
                setVal('ref_first_name', o.ref_first_name);
                setVal('ref_last_name', o.ref_last_name);
                setVal('ref_phone', o.ref_phone);
                setVal('guarantor_title', o.guarantor_title);
                setVal('guarantor_first_name', o.guarantor_first_name);
                setVal('guarantor_last_name', o.guarantor_last_name);
                setVal('guarantor_phone', o.guarantor_phone);
                setVal('guarantor_address_1', o.guarantor_address_1);
                setVal('guarantor_address_2', o.guarantor_address_2);
                setVal('guarantor_place_of_employment', o.guarantor_place_of_employment);

                // Reset remove_image flag and file input
                const removeImageInput = document.getElementById('remove_image');
                if (removeImageInput) removeImageInput.value = '0';
                const fileInput = document.getElementById('imageUpload');
                if (fileInput) fileInput.value = '';
                const msg = document.getElementById('uploadMessage');
                if (msg) msg.textContent = (o.image_path ? 'Change Photo' : 'Add Photo');

                // Restore client photo
                const photo = document.getElementById('clientPhoto');
                if (photo && o.image_url) photo.src = o.image_url;

                // Update dynamic UI (work permit tags)
                try { if (typeof updateWorkPermitTagUI === 'function') updateWorkPermitTagUI(); } catch(e){}

                // Scroll to top of form for clarity
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
                return; // Stay on page
            }
            // If no selected client (create mode), navigate back to base page preserving token
            navigateWithToken('/client-details');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const uploadBtn = document.getElementById('uploadImageBtn');
            const fileInput = document.getElementById('imageUpload');
            const messageDiv = document.getElementById('uploadMessage');
            const clientPhoto = document.getElementById('clientPhoto');
            const removePhotoBtn = document.getElementById('removePhotoBtn');
            const removeImageInput = document.getElementById('remove_image');
            const clearSearchBtn = document.getElementById('clearSearchBtn');
            if (clearSearchBtn) {
                clearSearchBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    clearGeneralSearch();
                });
            }

            // === Work Permit Expiry Tag (dynamic) ===
            const expInput = document.getElementById('exp-date-work-permit');
            const naCheckbox = document.getElementById('work-permit-na');
            const wpTagExpired = document.getElementById('wpTagExpired');
            const wpTagDueSoon = document.getElementById('wpTagDueSoon');
            const wpTagValid = document.getElementById('wpTagValid');

            function updateWorkPermitTagUI() {
                if (!expInput || !naCheckbox) return;
                const hideAll = () => {
                    if (wpTagExpired) wpTagExpired.classList.add('hidden');
                    if (wpTagDueSoon) wpTagDueSoon.classList.add('hidden');
                    if (wpTagValid) wpTagValid.classList.add('hidden');
                };
                const val = expInput.value;
                const na = naCheckbox.checked;
                if (!val || na) { hideAll(); return; }
                const today = new Date();
                const todayMid = new Date(today.getFullYear(), today.getMonth(), today.getDate());
                const d = new Date(val + 'T00:00:00');
                // One calendar month threshold
                const dueSoonCutoff = new Date(todayMid);
                dueSoonCutoff.setMonth(dueSoonCutoff.getMonth() + 1);
                hideAll();
                if (d < todayMid) {
                    if (wpTagExpired) wpTagExpired.classList.remove('hidden');
                } else if (d <= dueSoonCutoff) {
                    if (wpTagDueSoon) wpTagDueSoon.classList.remove('hidden');
                } else {
                    if (wpTagValid) wpTagValid.classList.remove('hidden');
                }
            }

            if (expInput) expInput.addEventListener('change', updateWorkPermitTagUI);
            if (naCheckbox) naCheckbox.addEventListener('change', updateWorkPermitTagUI);
            updateWorkPermitTagUI();

            // Debug: Log initial state
            console.log('=== PAGE LOADED - UPLOAD SYSTEM INITIALIZED ===');
            console.log('Upload button found:', !!uploadBtn);
            console.log('File input found:', !!fileInput);
            console.log('Message div found:', !!messageDiv);
            console.log('Client photo found:', !!clientPhoto);
            console.log('CSRF token available:', !!document.querySelector('meta[name="csrf-token"]'));
            console.log('Current CSRF token:', document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')?.substring(0, 10) + '...');

            // Log current image state on page load for debugging persistence
            console.log('=== PAGE LOAD IMAGE STATE ===');
            console.log('Client Photo src:', clientPhoto.src);
            console.log('Is Base64:', clientPhoto.src.startsWith('data:'));
            console.log('Image title:', clientPhoto.title);
            
            // Verify persistent image loads correctly
            if (clientPhoto.src && !clientPhoto.src.includes('placehold.co')) {
                clientPhoto.onload = function() {
                    console.log('✅ PERSISTENT IMAGE LOADED SUCCESSFULLY');
                };
                clientPhoto.onerror = function() {
                    console.log('❌ PERSISTENT IMAGE FAILED TO LOAD');
                };
            }

            uploadBtn.addEventListener('click', function(event) {
                // ⭐️ CRITICAL FIX: Ensure this is the very first line
                event.preventDefault();
                
                // Check if the form has already been submitted or is currently submitting
                if (this.classList.contains('is-submitting')) {
                    console.warn('Upload already in progress, ignoring click.');
                    return;
                }
                this.classList.add('is-submitting');
                
                // Simple validation
                const clientIdInput = document.querySelector('input[name="client_id"]');
                if (!clientIdInput || !clientIdInput.value) {
                    messageDiv.textContent = 'Please save client first.';
                    messageDiv.className = 'text-xs text-red-500';
                    this.classList.remove('is-submitting');
                    return;
                }

                if (fileInput.files.length === 0) {
                    messageDiv.textContent = 'Please select an image.';
                    messageDiv.className = 'text-xs text-red-500';
                    this.classList.remove('is-submitting');
                    return;
                }

                const file = fileInput.files[0];
                const clientId = clientIdInput.value;

                // Validate file type
                if (!file.type.startsWith('image/')) {
                    messageDiv.textContent = 'Please select a valid image file.';
                    messageDiv.className = 'text-xs text-red-500';
                    this.classList.remove('is-submitting');
                    return;
                }

                // Proactive size check to avoid PHP HTML errors on large files
                const maxBytes = 100 * 1024 * 1024; // 100MB (matches updated server validation)
                if (file.size > maxBytes) {
                    const mb = Math.round((file.size / (1024*1024)) * 100) / 100;
                    messageDiv.textContent = `Selected file is ${mb} MB, which exceeds the 100 MB limit. Please choose a smaller file or increase server limits.`;
                    messageDiv.className = 'text-xs text-red-500';
                    this.classList.remove('is-submitting');
                    return;
                }

                // Create FormData for upload
                const formData = new FormData();
                formData.append('image', file);
                formData.append('client_id', clientId);

                // Get current CSRF token
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (csrfToken) {
                    formData.append('_token', csrfToken);
                }

                messageDiv.textContent = 'Uploading...';
                messageDiv.className = 'text-xs text-blue-500';
                uploadBtn.disabled = true;

                // Use the working URL pattern we discovered
                const uploadUrl = window.location.origin + '/api/upload';
                console.log('Uploading to:', uploadUrl);
                console.log('CSRF token being sent:', csrfToken ? 'Present' : 'Missing');

                fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(response => {
                    console.log('=== FETCH RESPONSE ===');
                    console.log('Response status:', response.status);
                    console.log('Response ok:', response.ok);
                    const headersObj = Object.fromEntries(response.headers.entries());
                    console.log('Response headers:', headersObj);
                    const contentType = response.headers.get('content-type') || '';
                    console.log('Response content-type:', contentType);
                    
                    if (!response.ok) {
                        // Try to get error details from response
                        return response.text().then(text => {
                            console.error('Response text:', text);
                            throw new Error(`Upload failed: ${response.status} - ${text}`);
                        });
                    }
                    // Ensure we only parse JSON when server returns JSON
                    if (contentType.includes('application/json')) {
                        return response.json();
                    } else {
                        return response.text().then(text => {
                            const snippet = (text || '').slice(0, 200);
                            throw new Error(`Upload failed: server returned non-JSON (${contentType || 'unknown'}) - ${snippet}`);
                        });
                    }
                })
                .then(data => {
                    console.log('=== UPLOAD RESPONSE ===');
                    console.log('Full response:', data);
                    console.log('Storage URL:', data.url);
                    console.log('Direct URL:', data.direct_url);
                    console.log('Data URL available:', !!data.data_url);
                    console.log('Data URL length:', data.data_url ? data.data_url.length : 0);
                    console.log('New CSRF token:', data.new_csrf_token ? 'Received' : 'Missing');
                    
                    if (data.success) {
                        messageDiv.textContent = 'Image uploaded and saved successfully!';
                        messageDiv.className = 'text-xs text-green-500';
                        
                        // ⭐️ Update CSRF token for subsequent requests
                        if (data.new_csrf_token) {
                            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                            if (csrfMeta) {
                                csrfMeta.setAttribute('content', data.new_csrf_token);
                                console.log('✅ CSRF meta token updated for next request');
                            }
                            
                            // ⭐️ CRITICAL TEST: DON'T update the form's CSRF token input
                            // The form CSRF token should stay the same as when the form was loaded
                            // Only update the meta CSRF token for future AJAX requests
                            const formCsrfInput = document.querySelector('input[name="_token"]');
                            if (formCsrfInput) {
                                const oldToken = formCsrfInput.value;
                                // 🔍 THEORY TEST: Don't update form CSRF token - keep original
                                // formCsrfInput.value = data.new_csrf_token;
                                console.log('🔍 THEORY TEST: NOT updating form CSRF token (keeping original)');
                                console.log('Form token remains:', oldToken.substring(0, 10) + '...');
                                console.log('Meta token updated to:', data.new_csrf_token.substring(0, 10) + '...');
                                
                                // Mark that we DIDN'T update the form CSRF token
                                formCsrfInput.setAttribute('data-kept-original-token', 'true');
                                console.log('🔍 MARKED: Form CSRF token kept original (not updated after image)');
                            } else {
                                console.warn('⚠️ Form CSRF input not found - this may cause form submission issues');
                            }
                        }
                        
                        // Try URLs in this order: storage URL, direct serving, then Base64 data URL
                        const urlsToTry = [
                            { url: data.url, type: 'storage' },
                            { url: data.direct_url, type: 'direct' },
                            { url: data.data_url, type: 'base64' }
                        ].filter(item => item.url);
                        
                        console.log('URLs to try:', urlsToTry.map(item => `${item.type}: ${item.url ? 'Available' : 'Missing'}`));
                        
                        let currentUrlIndex = 0;
                        
                        function tryNextUrl() {
                            if (currentUrlIndex >= urlsToTry.length) {
                                console.error('ALL URL FORMATS FAILED - This indicates a fundamental NativePHP display issue');
                                messageDiv.textContent = 'Upload successful, but image display failed. Please try again.';
                                messageDiv.className = 'text-xs text-red-500';
                                return;
                            }
                            
                            const currentItem = urlsToTry[currentUrlIndex];
                            console.log(`Trying ${currentItem.type} URL:`, currentItem.url);
                            console.log(`Frontend attempting to load: ${currentItem.url}`);
                            
                            clientPhoto.onload = function() {
                                console.log(`✅ SUCCESS: Image loaded with ${currentItem.type} URL`);
                                messageDiv.textContent = 'Image uploaded and saved successfully!';
                                messageDiv.className = 'text-xs text-green-500';
                            };
                            
                            clientPhoto.onerror = function() {
                                console.log(`❌ FAILED: ${currentItem.type} URL failed to load image`);
                                currentUrlIndex++;
                                tryNextUrl();
                            };
                            
                            clientPhoto.src = currentItem.url;
                            clientPhoto.style.display = 'block';
                        }
                        
                        tryNextUrl();
                        
                        // ⭐️ Reset the file input after successful upload
                        fileInput.value = '';
                        console.log('✅ File input cleared for next upload');
                        
                        // ⭐️ Update the hidden current_image_path field with the new path
                        const currentImagePathInput = document.querySelector('input[name="current_image_path"]');
                        if (currentImagePathInput && data.storage_path) {
                            currentImagePathInput.value = data.storage_path;
                            console.log('✅ Hidden current_image_path updated to:', data.storage_path);
                        }
                        
                        // ⭐️ CRITICAL FIX: Ensure form remains functional after image upload
                        // Remove any event handlers that might interfere with form submission
                        const mainForm = document.getElementById('clientForm');
                        if (mainForm) {
                            // Clear any submit event flags that might prevent subsequent submissions
                            mainForm.classList.remove('is-submitting', 'submitted');
                            console.log('✅ Main form state reset after image upload');
                            
                            // Ensure form action and method are still correct
                            console.log('Form action after upload:', mainForm.action);
                            console.log('Form method after upload:', mainForm.method);
                            
                            // ⭐️ Verify critical form inputs are still present
                            const clientIdInput = mainForm.querySelector('input[name="client_id"]');
                            const csrfInput = mainForm.querySelector('input[name="_token"]');
                            const methodInput = mainForm.querySelector('input[name="_method"]');
                            
                            console.log('Client ID input after upload:', clientIdInput ? clientIdInput.value : 'MISSING');
                            console.log('CSRF input after upload:', csrfInput ? 'Present' : 'MISSING');
                            console.log('Method input after upload:', methodInput ? methodInput.value : 'MISSING');
                            
                            if (!clientIdInput || !clientIdInput.value) {
                                console.error('❌ CRITICAL: Client ID input missing after image upload!');
                            }
                            if (!csrfInput) {
                                console.error('❌ CRITICAL: CSRF input missing after image upload!');
                            }
                        }
                        
                    } else {
                        throw new Error(data.message || 'Upload failed');
                    }
                })
                .catch(error => {
                    console.error('=== UPLOAD ERROR DETAILS ===');
                    console.error('Error type:', typeof error);
                    console.error('Error message:', error.message);
                    console.error('Error stack:', error.stack);
                    console.error('Full error object:', error);
                    
                    messageDiv.textContent = 'Upload failed: ' + error.message;
                    messageDiv.className = 'text-xs text-red-500';
                    console.error('Upload error:', error);
                })
                .finally(() => {
                    // ⭐️ Always remove submitting class and re-enable button
                    uploadBtn.disabled = false;
                    uploadBtn.classList.remove('is-submitting');
                    console.log('✅ Upload process completed, form ready for next submission');
                });
            });            // File selection feedback (without temporary preview)
            fileInput.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const file = this.files[0];
                    messageDiv.textContent = `Selected: ${file.name} (${Math.round(file.size/1024)}KB)`;
                    messageDiv.className = 'text-xs text-blue-500';
                    
                    // Don't show temporary preview - wait for permanent URL from server
                    console.log('File selected:', file.name, 'Size:', file.size);
                } else {
                    messageDiv.textContent = 'No file selected';
                    messageDiv.className = 'text-xs text-gray-500';
                }
            });

            // Handle "Remove Photo" using the main form (avoid nested forms)
            if (removePhotoBtn && removeImageInput && clientForm) {
                removePhotoBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    // Set the hidden flag and submit the main form
                    removeImageInput.value = '1';
                    console.log('🗑️ Remove Photo requested via main form');
                    clientForm.submit();
                });
            }
        });
    </script>
    <!-- Global busy overlay to indicate in-flight requests and prevent interactions -->
    <div id="globalBusyOverlay" style="position:fixed;inset:0;background:rgba(255,255,255,0.6);backdrop-filter:blur(1px);display:none;z-index:9999;align-items:center;justify-content:center;">
        <div class="flex flex-col items-center gap-3">
            <svg xmlns="http://www.w3.org/2000/svg" class="animate-spin h-8 w-8 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
            <div class="text-sm font-semibold text-gray-700">Working...</div>
        </div>
    </div>
    <script>
        (function(){
            const overlay = document.getElementById('globalBusyOverlay');
            function showBusy(){ if (overlay) { overlay.style.display = 'flex'; } }
            function hideBusy(){ if (overlay) { overlay.style.display = 'none'; } }
            function focusTarget(){
                try { window.focus(); } catch(e){}
                try { const probe = document.getElementById('focusProbe'); if (probe) { probe.focus(); probe.blur(); } } catch(e){}
                const params = new URLSearchParams(window.location.search);
                const targetId = params.get('focus');
                if (targetId) {
                    const el = document.getElementById(targetId);
                    if (el && typeof el.focus === 'function') { el.focus({ preventScroll: true }); return; }
                }
                const sel = 'input:not([type="hidden"]):not([disabled]):not([readonly]), textarea:not([disabled]):not([readonly]), select:not([disabled]):not([readonly])';
                const el = document.querySelector(sel);
                if (el && typeof el.focus === 'function') {
                    el.focus({ preventScroll: true });
                    try { document.body.dispatchEvent(new MouseEvent('mousedown', {bubbles:true})); document.body.dispatchEvent(new MouseEvent('mouseup', {bubbles:true})); document.body.dispatchEvent(new MouseEvent('click', {bubbles:true})); } catch(e){}
                }
            }
            document.addEventListener('DOMContentLoaded', function(){
                document.querySelectorAll('form').forEach(f => {
                    f.addEventListener('submit', function(){ showBusy(); });
                });
                hideBusy();
                [30,80,160,320,640].forEach(ms => setTimeout(focusTarget, ms));
            });
            window.addEventListener('load', function(){ try { window.focus(); } catch(e){} hideBusy(); });
            window.addEventListener('pageshow', function(){ try { window.focus(); } catch(e){} hideBusy(); [30,80,160,320,640].forEach(ms => setTimeout(focusTarget, ms)); });
            document.addEventListener('visibilitychange', function(){ if (!document.hidden) { try { window.focus(); } catch(e){} hideBusy(); [30,80,160,320,640].forEach(ms => setTimeout(focusTarget, ms)); } });
            setTimeout(hideBusy, 5000);
        })();

        // Client selection: single-click preview, double-click persist, arrow key navigation
        document.addEventListener('DOMContentLoaded', function() {
            const clientItems = document.querySelectorAll('.client-item');
            const container = document.getElementById('clientListContainer');
            let selectedIndex = -1;
            let singleClickTimer = null;

            // Find currently selected client
            clientItems.forEach((item, index) => {
                if (item.classList.contains('selected-client')) {
                    selectedIndex = index;
                }
            });

            function selectClient(index, persist = false) {
                if (index < 0 || index >= clientItems.length) return;
                
                const item = clientItems[index];
                const url = item.dataset.url;

                // Update visual selection
                clientItems.forEach(i => {
                    i.classList.remove('selected-client', 'bg-blue-100', 'border-l-4', 'border-blue-500');
                });
                item.classList.add('selected-client', 'bg-blue-100', 'border-l-4', 'border-blue-500');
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
    
    <!-- Hidden focus probe to break Native webview focus stalls -->
    <input id="focusProbe" type="text" tabindex="-1" aria-hidden="true" style="position:fixed;left:-9999px;top:-9999px;opacity:0;width:1px;height:1px;border:0;padding:0;" />
</body>
</html>

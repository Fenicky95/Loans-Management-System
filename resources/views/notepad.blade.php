<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Loans Management System - Notepad</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f0f4f8; }
        .rm-logo { font-family: serif; font-style: italic; font-weight: 700; line-height: 1; }
    </style>
</head>
<body class="min-h-screen flex flex-col">
    @include('partials.api_token')
    <!-- Header -->
    <header class="bg-white shadow-lg p-4 border-b-4 border-blue-600">
        <div class="container mx-auto flex justify-between items-center">
            @include('partials.brand')
            <div class="flex items-center gap-3">
                <span class="text-sm text-gray-700">Welcome,
                    <strong>{{ optional(Auth::user())->name ?? optional(Auth::user())->email ?? 'User' }}</strong>
                </span>
                @if(Auth::check() && Auth::user()->isAdmin())
                    @php
                        $dbToken = request('api_token') ?: session('api_token');
                    @endphp
                    <a href="/database?db={{ session('user_database', 'sqlite') }}@if($dbToken)&api_token={{ urlencode($dbToken) }}@endif"
                       class="text-sm bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700 transition">Database</a>
                @endif
                <form method="POST" action="/logout" class="inline">
                    @csrf
                    <button type="submit" class="text-sm bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition">Logout</button>
                </form>
            </div>
        </div>
    </header>

    <main class="grow container mx-auto p-4">
        <!-- Breadcrumb / Title Row -->
        <div class="flex items-center justify-between mb-4">
            <div>
                <div class="text-sm text-gray-600">Notepad</div>
                <h2 class="text-2xl font-semibold text-gray-800">
                    {{ $client->full_name }}
                    <span class="text-gray-500 text-base">({{ $client->client_id }})</span>
                </h2>
            </div>
            <div class="flex items-center gap-2">
                @php
                    $statusConfig = [
                        'good' => ['label' => 'Good standing', 'classes' => 'bg-green-600 text-white border-green-700'],
                        'delinquent' => ['label' => 'Delinquent', 'classes' => 'bg-red-600 text-white border-red-700'],
                        'unclassified' => ['label' => 'Unclassified', 'classes' => 'bg-gray-200 text-gray-700 border-gray-300'],
                        'pending' => ['label' => 'Pending', 'classes' => 'bg-yellow-100 text-yellow-700 border-yellow-300'],
                    ];
                    $cfg = $statusConfig[$borrowerStatus] ?? $statusConfig['unclassified'];
                @endphp
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {{ $cfg['classes'] }}">
                    {{ $cfg['label'] }}
                </span>
                <a href="{{ route('client.details', ['client_id' => $client->client_id, 'api_token' => request('api_token')]) }}" class="ml-2 bg-gray-500 text-white text-sm px-3 py-2 rounded hover:bg-gray-600 transition">Back to Client Detail</a>
            </div>
        </div>

        <!-- Client Summary Card -->
        <div class="bg-white rounded-lg shadow p-4 border border-gray-200 mb-6 flex items-center gap-4">
            <img src="{{ $client->image_url }}" alt="Client Photo" class="w-20 h-24 object-cover rounded border" onerror="this.src='https://placehold.co/80x96/1d4ed8/ffffff?text=No+Photo'" />
            <div class="text-sm text-gray-700">
                <div><span class="font-semibold">Name:</span> {{ $client->full_name }}</div>
                <div><span class="font-semibold">Client #:</span> {{ $client->client_id }}</div>
                @if($client->email)
                    <div><span class="font-semibold">Email:</span> {{ $client->email }}</div>
                @endif
                @if($client->phone_1)
                    <div><span class="font-semibold">Phone:</span> {{ $client->phone_1 }}</div>
                @endif
            </div>
        </div>

        <!-- Add new note -->
        <div class="bg-white rounded-lg shadow p-4 border border-gray-200 mb-6">
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-2 rounded mb-3 text-sm">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-2 rounded mb-3 text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('clients.notes.add', ['client' => $client->id]) }}">
                @csrf
                <input type="hidden" name="api_token" value="{{ request('api_token') }}" />
                <div class="grid grid-cols-1 md:grid-cols-6 gap-3 items-start">
                    <div class="md:col-span-4">
                        <label for="new-note-body" class="block text-xs font-semibold text-gray-600 mb-1">New Note</label>
                        <textarea id="new-note-body" name="body" rows="4" required autofocus class="w-full p-2 border border-gray-300 rounded-md text-sm focus:ring-blue-500 focus:border-blue-500 resize-y min-h-24" placeholder="Add a note about this client..." style="pointer-events:auto;"></textarea>
                    </div>
                    <div>
                        <label for="new-note-status" class="block text-xs font-semibold text-gray-600 mb-1">Status</label>
                        <select id="new-note-status" name="status" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                            <option value="pending">Pending</option>
                            <option value="good">Good</option>
                            <option value="delinquent">Delinquent</option>
                        </select>
                    </div>
                    <div class="md:col-span-1 flex items-end">
                        <button type="submit" class="w-full bg-blue-600 text-white font-medium px-4 py-2 rounded-md hover:bg-blue-700 transition duration-150 shadow-md">Add Note</button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Notes list -->
        <div class="space-y-3">
            @forelse($notes as $note)
                @php $noteCfg = $statusConfig[$note->status] ?? $statusConfig['unclassified']; @endphp
                <div class="bg-white rounded-lg shadow p-3 border border-gray-200 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold border whitespace-nowrap {{ $noteCfg['classes'] }}">{{ ucfirst($note->status ?? 'pending') }}</span>
                            <span class="text-xs text-gray-500">{{ optional($note->created_at)->format('Y-m-d H:i') }}</span>
                        </div>
                        <div class="text-sm text-gray-800 whitespace-pre-line">{{ $note->body }}</div>
                    </div>
                    <div class="md:w-64">
                        <form method="POST" action="{{ route('clients.notes.updateStatus', ['client' => $client->id, 'note' => $note->id]) }}" class="flex items-end gap-2">
                            @csrf
                            <input type="hidden" name="api_token" value="{{ request('api_token') }}" />
                            <div class="grow">
                                <label class="block text-xs font-semibold text-gray-600 mb-1">Update Status</label>
                                <select name="status" class="w-full p-2 border border-gray-300 rounded-md text-sm">
                                    <option value="pending" {{ $note->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="good" {{ $note->status === 'good' ? 'selected' : '' }}>Good</option>
                                    <option value="delinquent" {{ $note->status === 'delinquent' ? 'selected' : '' }}>Delinquent</option>
                                </select>
                            </div>
                            <button type="submit" class="bg-gray-600 text-white text-sm px-3 py-2 rounded hover:bg-gray-700 transition">Save</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="text-sm text-gray-500">No notes yet. Add the first note above.</div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="mt-4">
            {{ $notes->links() }}
        </div>
    </main>
    <script>
        // Ensure textarea is focusable and focused on load
        document.addEventListener('DOMContentLoaded', function() {
            const ta = document.getElementById('new-note-body');
            if (ta) {
                try { ta.focus(); } catch (e) {}
                ta.style.pointerEvents = 'auto';
            }
        });
    </script>
</body>
</html>

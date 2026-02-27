<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Loan;
use App\Models\ClientNote;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ClientController extends Controller
{
    /**
     * Normalize phone fields to (XXX)XXXXXXX format and validate 10 digits.
     * Adds validation errors if any provided phone isn't exactly 10 digits after stripping non-digits.
     */
    private function normalizeAndValidatePhones(Request $request, \Illuminate\Validation\Validator $validator, array $fields)
    {
        $validator->after(function($v) use ($request, $fields) {
            foreach ($fields as $field) {
                $raw = $request->input($field);
                if ($raw === null || $raw === '') { continue; }
                $digits = preg_replace('/\D+/', '', (string)$raw);
                if (strlen($digits) !== 10) {
                    $v->errors()->add($field, 'Phone must contain exactly 10 digits in the format (123)4567890.');
                    // Best-effort normalize for UX even on error
                    if ($digits !== '') {
                        $request->merge([$field => '(' . substr($digits, 0, min(3, strlen($digits))) . ')' . substr($digits, 3)]);
                    }
                } else {
                    $request->merge([$field => '(' . substr($digits, 0, 3) . ')' . substr($digits, 3)]);
                }
            }
        });
    }

    /**
     * Uppercase specific text fields (letters only transformed; digits/punctuation preserved).
     */
    private function uppercaseFields(Request $request, array $fields)
    {
        foreach ($fields as $field) {
            $val = $request->input($field);
            if ($val === null || $val === '') { continue; }
            // Use mb_strtoupper if available
            $upper = function_exists('mb_strtoupper') ? mb_strtoupper($val, 'UTF-8') : strtoupper($val);
            $request->merge([$field => $upper]);
        }
    }

    /**
     * Get the appropriate database connection
     */
    private function getDatabaseConnection()
    {
        // Force NativePHP database when in NativePHP context
        if ($this->isNativePHPContext()) {
            $database = 'nativephp';
            session(['user_database' => $database]);
            \Log::info('Forced NativePHP database connection', [
                'context' => 'NativePHP detected',
                'database' => $database
            ]);
            return $database;
        }

        // Check session first for web context, and re-set if missing
        $database = session('user_database');
        if (!$database) {
            $database = 'sqlite';
            session(['user_database' => $database]);
            \Log::warning('Session user_database missing, resetting to sqlite');
        }
        \Log::info('Using database connection', [
            'database' => $database,
            'context' => 'Web',
            'session_user_database' => session('user_database')
        ]);
        return $database;
    }

    /**
     * Check if running in NativePHP context
     */
    private function isNativePHPContext()
    {
        return function_exists('Native\\Desktop\\app') || 
               env('APP_ENV') === 'nativephp' || 
               php_sapi_name() === 'cli' ||
               request()->server('HTTP_USER_AGENT') === 'NativePHP';
    }

    /**
     * Store image file with NativePHP compatibility
     */
    private function storeImageFile($file, $oldImagePath = null)
    {
        \Log::info('=== STORE IMAGE FILE DEBUG ===', [
            'context' => $this->isNativePHPContext() ? 'NATIVEPHP' : 'WEB',
            'file_name' => $file->getClientOriginalName(),
            'file_size' => $file->getSize(),
            'temp_path' => $file->getPathname(),
            'temp_exists' => file_exists($file->getPathname()),
            'temp_size' => file_exists($file->getPathname()) ? filesize($file->getPathname()) : 0
        ]);
        
        try {
            // Delete old image if exists
            if ($oldImagePath && Storage::disk('public')->exists($oldImagePath)) {
                Storage::disk('public')->delete($oldImagePath);
                \Log::info('Deleted old image', ['path' => $oldImagePath]);
            }

            // Try Laravel's standard storage method first
            try {
                $imagePath = $file->store('client-images', 'public');
                \Log::info('Laravel store() attempt', [
                    'returned_path' => $imagePath,
                    'full_path' => Storage::disk('public')->path($imagePath),
                    'file_exists_after_store' => Storage::disk('public')->exists($imagePath)
                ]);
                
                if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                    \Log::info('=== SUCCESS: Laravel store() worked ===');
                    return $imagePath;
                }
            } catch (\Exception $e) {
                \Log::warning('Laravel store() failed', ['error' => $e->getMessage()]);
            }
            
            // If Laravel store() failed, try manual file operations
            \Log::info('Trying manual file operations...');
            
            $fileName = 'client_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $imagePath = 'client-images/' . $fileName;
            $fullPath = Storage::disk('public')->path($imagePath);
            $fullDir = dirname($fullPath);
            
            // Ensure directory exists
            if (!is_dir($fullDir)) {
                mkdir($fullDir, 0755, true);
                \Log::info('Created directory', ['path' => $fullDir]);
            }
            
            \Log::info('Manual file operation attempt', [
                'source' => $file->getPathname(),
                'destination' => $fullPath,
                'dir_exists' => is_dir($fullDir),
                'dir_writable' => is_writable($fullDir)
            ]);
            
            // Try copy method
            $success = copy($file->getPathname(), $fullPath);
            
            \Log::info('Manual copy result', [
                'success' => $success,
                'file_exists' => file_exists($fullPath),
                'file_size' => file_exists($fullPath) ? filesize($fullPath) : 0
            ]);
            
            if ($success && file_exists($fullPath)) {
                \Log::info('=== SUCCESS: Manual copy worked ===');
                return $imagePath;
            }
            
            // If all else fails, throw an error
            throw new \Exception('All file storage methods failed');
            
        } catch (\Exception $e) {
            \Log::error('=== COMPLETE IMAGE STORAGE FAILURE ===', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            
            // Return null instead of throwing to prevent the entire form from failing
            return null;
        }
    }
    /**
     * Display the client details page with client list
     */
    public function index(Request $request)
    {
        $query = $request->get('search');
        $selectedClientId = $request->get('client_id');
        $isCreateMode = $request->boolean('new');
        $isLocked = $request->boolean('lock'); // New parameter to control sidebar filtering
        
        $database = $this->getDatabaseConnection();
        
        // Debug logging for index method
        \Log::info('=== INDEX METHOD CALLED ===', [
            'timestamp' => now()->toDateTimeString(),
            'search_query' => $query,
            'selected_client_id' => $selectedClientId,
            'is_locked' => $isLocked,
            'database' => $database,
            'has_success_message' => session()->has('success'),
            'session_data' => session()->all()
        ]);
        
        // Get clients for the sidebar list
        // If locked and a specific client is selected, show only that client in the list
        // Otherwise show search results or all clients
        $clients = collect();
        if ($isLocked && $selectedClientId && !$query) {
            // Show only the selected client in the sidebar (locked mode)
            $client = Client::on($database)->where('client_id', $selectedClientId)->first();
            if ($client) {
                $clients = collect([$client]);
            }
        } elseif ($query) {
            // Show search results
            $clients = Client::on($database)->search($query)->get();
        } else {
            // Show all clients (View All mode or unlocked browsing)
            $clients = Client::on($database)->orderBy('last_name')->orderBy('first_name')->limit(50)->get();
        }
        if ($clients->isEmpty()) {
            \Log::warning('Client list is empty', [
                'database' => $database,
                'session_user_database' => session('user_database'),
                'search_query' => $query,
                'selected_client_id' => $selectedClientId,
                'is_locked' => $isLocked
            ]);
        }
        
        // Get selected client if provided
    $selectedClient = null;
    $clientNotes = collect();
    $borrowerStatus = 'unclassified';
    $hasOpenLoan = false;
        if ($isCreateMode) {
            // Explicitly create mode: show blank form (no selected client)
            \Log::info('Create mode requested - showing blank form');
            $selectedClient = null;
        } elseif ($selectedClientId) {
            $selectedClient = Client::on($database)->where('client_id', $selectedClientId)->first();
            
            \Log::info('Selected client loaded', [
                'client_id' => $selectedClientId,
                'found' => $selectedClient ? 'YES' : 'NO',
                'client_data' => $selectedClient ? [
                    'email' => $selectedClient->email,
                    'address_1' => $selectedClient->address_1,
                    'place_of_employment' => $selectedClient->place_of_employment,
                    'ref_first_name' => $selectedClient->ref_first_name,
                    'guarantor_first_name' => $selectedClient->guarantor_first_name,
                ] : null
            ]);
        } elseif ($clients->isNotEmpty()) {
            // If no specific client selected, use first one from list
            $selectedClient = $clients->first();
        }
        
        // Load notes and compute borrower status if a client is selected
        if ($selectedClient) {
            $clientNotes = ClientNote::on($database)
                ->where('client_id', $selectedClient->id)
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();

            $borrowerStatus = $this->computeBorrowerStatus($clientNotes);

            // Compute open loan flag for UI badges
            try {
                $hasOpenLoan = Loan::on($database)
                    ->where('client_id', $selectedClient->id)
                    ->where('status', 'open')
                    ->exists();
            } catch (\Throwable $e) {
                $hasOpenLoan = false;
            }
        }
        
        return view('ClientDetails', [
            'user' => auth()->user(),
            'clients' => $clients,
            'selectedClient' => $selectedClient,
            'searchQuery' => $query,
            'clientNotes' => $clientNotes,
            'borrowerStatus' => $borrowerStatus,
            'hasOpenLoan' => $hasOpenLoan,
        ]);
    }

    /**
     * Loan page: reuse the client search/list logic and render LoanDetails view.
     */
    public function loanPage(Request $request)
    {
        $query = $request->get('search');
        $selectedClientId = $request->get('client_id');
        // Capture explicit request for create mode, but we'll only honor it when no open loan exists
        $isCreateRequested = $request->boolean('new');
        $isCreateMode = false; // will compute after loading loans
        $isLocked = $request->boolean('lock'); // New parameter to control sidebar filtering

        $database = $this->getDatabaseConnection();

        // Get clients for the sidebar list
        // If locked and a specific client is selected, show only that client in the list
        // Otherwise show search results or all clients
        $clients = collect();
        if ($isLocked && $selectedClientId && !$query) {
            // Show only the selected client in the sidebar (locked mode)
            $client = Client::on($database)->where('client_id', $selectedClientId)->first();
            if ($client) {
                $clients = collect([$client]);
            }
        } elseif ($query) {
            // Show search results
            $clients = Client::on($database)->search($query)->get();
        } else {
            // Show all clients (View All mode or unlocked browsing)
            $clients = Client::on($database)->orderBy('last_name')->orderBy('first_name')->limit(50)->get();
        }

        $selectedClient = null;
        $loans = collect();
        $activeLoan = null;
        $payments = collect();
        $clientNotes = collect();
        $borrowerStatus = 'unclassified';
        if ($selectedClientId) {
            $selectedClient = Client::on($database)->where('client_id', $selectedClientId)->first();
        } elseif ($clients->isNotEmpty()) {
            $selectedClient = $clients->first();
        }

        if ($selectedClient) {
            // Load recent notes and compute borrower status for UI
            $clientNotes = ClientNote::on($database)
                ->where('client_id', $selectedClient->id)
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();
            $borrowerStatus = $this->computeBorrowerStatus($clientNotes);

            $loans = Loan::on($database)
                ->where('client_id', $selectedClient->id)
                ->orderByDesc('created_at')
                ->get();

            // Business rule: If an open loan exists, always show it; don't allow create mode until closed
            $openLoan = $loans->firstWhere('status', 'open');
            $hasOpen = (bool) $openLoan;
            $isCreateMode = $isCreateRequested && !$hasOpen;

            if (!$isCreateMode && $loans->isNotEmpty()) {
                $activeLoan = $openLoan ?: $loans->first();
                if ($activeLoan) {
                    $payments = Payment::on($database)
                        ->where('loan_id', $activeLoan->id)
                        ->orderByDesc('paid_on')
                        ->orderByDesc('created_at')
                        ->get();
                }
            }
        }

        // Compute whether the loan's first_payment_due_on looks like the auto/computed default
        $first_due_auto = true;
        if (isset($activeLoan) && $activeLoan) {
            try {
                $computedFirstDue = null;
                if (!empty($activeLoan->disbursement_date)) {
                    $d = \Carbon\Carbon::parse($activeLoan->disbursement_date);
                    $start = $d->copy()->addDay();
                    $type = strtolower((string)($activeLoan->installment_type ?? 'weekly'));
                    if ($type === 'weekly') {
                        $computed = $start->copy()->addDays(7);
                    } elseif ($type === 'biweekly') {
                        $computed = $start->copy()->addDays(14);
                    } elseif ($type === 'monthly') {
                        $computed = $start->copy()->addMonth();
                    } else {
                        $computed = $start->copy()->addDay();
                    }
                    $computedFirstDue = $computed->format('Y-m-d');
                }
                $savedFirstDue = $activeLoan->first_payment_due_on ? (\Carbon\Carbon::parse($activeLoan->first_payment_due_on)->format('Y-m-d')) : null;
                // Consider auto if saved value is empty or equals the computed default
                $first_due_auto = ($savedFirstDue === null) || ($computedFirstDue !== null && $savedFirstDue === $computedFirstDue);
            } catch (\Throwable $e) {
                // On any error, default to auto true to preserve prior behavior
                $first_due_auto = true;
            }
        }

        return view('LoanDetails', [
            'user' => auth()->user(),
            'clients' => $clients,
            'selectedClient' => $selectedClient,
            'searchQuery' => $query,
            'loans' => $loans,
            'activeLoan' => $activeLoan,
            'payments' => $payments,
            'clientNotes' => $clientNotes,
            'borrowerStatus' => $borrowerStatus,
            'isCreateMode' => $isCreateMode,
            'first_due_auto' => $first_due_auto,
        ]);
    }

    /**
     * Payment page: reuse the client search/list logic and render PaymentDetails view.
     */
    public function paymentPage(Request $request)
    {
        $query = $request->get('search');
        $selectedClientId = $request->get('client_id');
        $isLocked = $request->boolean('lock'); // New parameter to control sidebar filtering

        $database = $this->getDatabaseConnection();

        // Get clients for the sidebar list
        // If locked and a specific client is selected, show only that client in the list
        // Otherwise show search results or all clients
        $clients = collect();
        if ($isLocked && $selectedClientId && !$query) {
            // Show only the selected client in the sidebar (locked mode)
            $client = Client::on($database)->where('client_id', $selectedClientId)->first();
            if ($client) {
                $clients = collect([$client]);
            }
        } elseif ($query) {
            // Show search results
            $clients = Client::on($database)->search($query)->get();
        } else {
            // Show all clients (View All mode or unlocked browsing)
            $clients = Client::on($database)->orderBy('last_name')->orderBy('first_name')->limit(50)->get();
        }

        $selectedClient = null;
        $clientNotes = collect();
        $borrowerStatus = 'unclassified';
        if ($selectedClientId) {
            $selectedClient = Client::on($database)->where('client_id', $selectedClientId)->first();
        } elseif ($clients->isNotEmpty()) {
            $selectedClient = $clients->first();
        }

        // Load loans and determine active (open) loan for the selected client
        $loans = collect();
        $activeLoan = null;
        $payments = collect();
        if ($selectedClient) {
            $loans = Loan::on($database)
                ->where('client_id', $selectedClient->id)
                ->orderByDesc('created_at')
                ->get();
            // Load recent notes and compute borrower status for UI
            $clientNotes = ClientNote::on($database)
                ->where('client_id', $selectedClient->id)
                ->orderByDesc('created_at')
                ->limit(50)
                ->get();
            $borrowerStatus = $this->computeBorrowerStatus($clientNotes);
            $activeLoan = $loans->firstWhere('status', 'open') ?: $loans->first();
            if ($activeLoan) {
                $payments = Payment::on($database)
                    ->where('loan_id', $activeLoan->id)
                    ->orderByDesc('paid_on')
                    ->orderByDesc('created_at')
                    ->get();
            }
        }

        return view('PaymentDetails', [
            'user' => auth()->user(),
            'clients' => $clients,
            'selectedClient' => $selectedClient,
            'searchQuery' => $query,
            'loans' => $loans,
            'activeLoan' => $activeLoan,
            'payments' => $payments,
            'clientNotes' => $clientNotes,
            'borrowerStatus' => $borrowerStatus,
        ]);
    }

    /**
     * Derive borrower status from notes.
     * Rule: the most recent classified note wins (delinquent > good). If none, unclassified.
     */
    private function computeBorrowerStatus($notes)
    {
        $mostRecent = $notes->first(function ($note) {
            return in_array($note->status, ['delinquent', 'good']);
        });
        if (!$mostRecent) return 'unclassified';
        return $mostRecent->status === 'delinquent' ? 'delinquent' : 'good';
    }

    /**
     * Dedicated Notepad page for a client's notes
     */
    public function notepad(Request $request, Client $client)
    {
        $database = $this->getDatabaseConnection();

        // Ensure we load client and notes from the active database connection
        $client = Client::on($database)->findOrFail($client->id);

        $notes = ClientNote::on($database)
            ->where('client_id', $client->id)
            ->orderByDesc('created_at')
            ->paginate(20)
            ->appends([
                'page' => $request->get('page'),
                'api_token' => $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken(),
            ]);

        // Compute status based on the most recent classified note across all notes
        $latestClassified = ClientNote::on($database)
            ->where('client_id', $client->id)
            ->whereIn('status', ['good', 'delinquent'])
            ->orderByDesc('created_at')
            ->first();
        $borrowerStatus = $latestClassified ? ($latestClassified->status === 'delinquent' ? 'delinquent' : 'good') : 'unclassified';

        return view('notepad', [
            'user' => auth()->user(),
            'client' => $client,
            'notes' => $notes,
            'borrowerStatus' => $borrowerStatus,
        ]);
    }

    /**
     * Add a new note to a client.
     */
    public function addNote(Request $request, Client $client)
    {
        $database = $this->getDatabaseConnection();
        $client = Client::on($database)->findOrFail($client->id);

        $data = $request->validate([
            'body' => 'required|string|min:3',
            'status' => 'nullable|in:pending,good,delinquent',
        ]);
        
        $note = new ClientNote();
        $note->setConnection($database);
        $note->client_id = $client->id;
        $note->body = $data['body'];
        $note->status = $data['status'] ?? 'pending';
        $note->created_by = auth()->id();
        $note->save();

        $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
        $redirectParams = ['client' => $client->id];
        if ($token) { $redirectParams['api_token'] = $token; }
        return redirect()->route('clients.notepad', $redirectParams)
            ->with('success', 'Note added successfully.');
    }

    /**
     * Update classification (status) of a note.
     */
    public function updateNoteStatus(Request $request, Client $client, ClientNote $note)
    {
        $database = $this->getDatabaseConnection();
        $client = Client::on($database)->findOrFail($client->id);
        $note = ClientNote::on($database)->findOrFail($note->id);

        if ($note->client_id !== $client->id) {
            abort(404);
        }

        $request->validate([
            'status' => 'required|in:pending,good,delinquent',
        ]);

        $note->status = $request->status;
        $note->save();

        $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
        $redirectParams = ['client' => $client->id];
        if ($token) { $redirectParams['api_token'] = $token; }
        return redirect()->route('clients.notepad', $redirectParams)
            ->with('success', 'Note status updated.');
    }

    /**
     * Store a new client
     */
    public function store(Request $request)
    {
        // Enforce standards before validation
        $this->uppercaseFields($request, [
            'first_name','last_name','middle_name',
            'address_1','address_2',
            'place_of_employment','place_of_employment_address',
            'ref_first_name','ref_last_name',
            'guarantor_first_name','guarantor_last_name',
            'guarantor_address_1','guarantor_address_2',
            'guarantor_place_of_employment',
        ]);

        $validator = Validator::make($request->all(), [
            'title' => 'required|in:MR,MS,MRS,DR,MISS',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'phone_1' => 'nullable|string|max:20',
            'phone_2' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address_1' => 'nullable|string|max:255',
            'address_2' => 'nullable|string|max:255',
            'place_of_employment' => 'nullable|string|max:255',
            'place_of_employment_address' => 'nullable|string|max:255',
            'work_telephone' => 'nullable|string|max:20',
            'work_permit_exp_date' => 'nullable|date',
            'work_permit_na' => 'boolean',
            'ref_title' => 'nullable|in:MR,MS,MRS,DR,MISS',
            'ref_first_name' => 'nullable|string|max:255',
            'ref_last_name' => 'nullable|string|max:255',
            'ref_phone' => 'nullable|string|max:20',
            'guarantor_title' => 'nullable|in:MR,MS,MRS,DR,MISS',
            'guarantor_first_name' => 'nullable|string|max:255',
            'guarantor_last_name' => 'nullable|string|max:255',
            'guarantor_phone' => 'nullable|string|max:20',
            'guarantor_address_1' => 'nullable|string|max:255',
            'guarantor_address_2' => 'nullable|string|max:255',
            'guarantor_place_of_employment' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:102400', // 100MB max
        ]);

        // Normalize and validate phones to 10 digits -> (XXX)XXXXXXX
        $this->normalizeAndValidatePhones($request, $validator, [
            'phone_1','phone_2','work_telephone','ref_phone','guarantor_phone'
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Get the database connection
        $database = $this->getDatabaseConnection();
        
        // Force database configuration in NativePHP context
        if ($this->isNativePHPContext()) {
            config(['database.default' => 'nativephp']);
            DB::purge('nativephp');
            DB::reconnect('nativephp');
        }
        
        $client = new Client();
        $client->setConnection($database);
        
        // Prepare client data
        $clientData = $request->except(['image']);
        
        // Handle image upload if present
        if ($request->hasFile('image')) {
            $imagePath = $this->storeImageFile($request->file('image'));
            $clientData['image_path'] = $imagePath;
        }
        
        $client->fill($clientData);
        $client->save();

    $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
    $redirectUrl = '/client-details?client_id=' . $client->client_id;
    if ($token) { $redirectUrl .= '&api_token=' . urlencode($token); }
    return redirect($redirectUrl)
                        ->with('success', 'Client created successfully!');
    }

    /**
     * Show a specific client
     */
    public function show(Client $client)
    {
        // Get the database connection
        $database = $this->getDatabaseConnection();
        $client = Client::on($database)->findOrFail($client->id);
        
        return response()->json($client);
    }

    /**
     * Update the specified client in storage.
     */
    public function update(Request $request)
    {
        // Very first thing - write to a simple file to confirm controller is called
        file_put_contents(storage_path('logs/debug_controller.log'), 
            date('Y-m-d H:i:s') . " - UPDATE METHOD CALLED\n", 
            FILE_APPEND | LOCK_EX
        );
        
        $database = $this->getDatabaseConnection();
        config(['database.default' => $database]);

        // Capture client_id early for consistent redirects
        $clientId = $request->input('client_id');

        // Add comprehensive debug logging
        \Log::info('=== UPDATE METHOD CALLED ===', [
            'timestamp' => now()->toDateTimeString(),
            'client_id' => $request->input('client_id'),
            'has_image_file' => $request->hasFile('image'),
            'all_input' => $request->all(),
            'files' => $request->allFiles(),
            'method' => $request->method(),
            'url' => $request->url(),
            'database' => $database,
            'context' => $this->isNativePHPContext() ? 'NativePHP' : 'Web'
        ]);

        // Enforce standards before validation
        $this->uppercaseFields($request, [
            'first_name','last_name','middle_name',
            'address_1','address_2',
            'place_of_employment','place_of_employment_address',
            'ref_first_name','ref_last_name',
            'guarantor_first_name','guarantor_last_name',
            'guarantor_address_1','guarantor_address_2',
            'guarantor_place_of_employment',
        ]);

        // Add form validation to prevent data loss
        $validator = \Validator::make($request->all(), [
            'client_id' => 'required|string',
            'title' => 'required|in:MR,MS,MRS,DR,MISS',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'phone_1' => 'nullable|string|max:20',
            'phone_2' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address_1' => 'nullable|string|max:255',
            'address_2' => 'nullable|string|max:255',
            'place_of_employment' => 'nullable|string|max:255',
            'place_of_employment_address' => 'nullable|string|max:255',
            'work_telephone' => 'nullable|string|max:20',
            'work_permit_exp_date' => 'nullable|date',
            'work_permit_na' => 'nullable|boolean',
            'ref_title' => 'nullable|in:MR,MS,MRS,DR,MISS',
            'ref_first_name' => 'nullable|string|max:255',
            'ref_last_name' => 'nullable|string|max:255',
            'ref_phone' => 'nullable|string|max:20',
            'guarantor_title' => 'nullable|in:MR,MS,MRS,DR,MISS',
            'guarantor_first_name' => 'nullable|string|max:255',
            'guarantor_last_name' => 'nullable|string|max:255',
            'guarantor_phone' => 'nullable|string|max:20',
            'guarantor_address_1' => 'nullable|string|max:255',
            'guarantor_address_2' => 'nullable|string|max:255',
            'guarantor_place_of_employment' => 'nullable|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:102400',
        ]);

        // Normalize and validate phones to 10 digits -> (XXX)XXXXXXX
        $this->normalizeAndValidatePhones($request, $validator, [
            'phone_1','phone_2','work_telephone','ref_phone','guarantor_phone'
        ]);

        if ($validator->fails()) {
            \Log::error('Validation failed during update', [
                'errors' => $validator->errors()->toArray(),
                'client_id' => $request->input('client_id')
            ]);
            
            $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
            $params = ['client_id' => $clientId];
            if ($token) { $params['api_token'] = $token; }
            return redirect()->route('client.details', $params)
                ->withErrors($validator)
                ->withInput() // ⭐️ This preserves form data on validation failure
                ->with('error', 'Please correct the highlighted fields and try again.');
        }
        
        
        // Find the client in the appropriate database
        $client = Client::on($database)->where('client_id', $clientId)->first();
        
        if (!$client) {
            \Log::error('Update failed: Client not found', ['client_id' => $clientId, 'database' => $database]);
            $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
            $params = [];
            if ($token) { $params['api_token'] = $token; }
            return redirect()->route('client.details', $params)
                ->withErrors(['error' => "Client with ID {$clientId} not found."])
                ->withInput(); // ⭐️ Preserve form data on error
        }

        \Log::info('Client found for update', [
            'client_id' => $clientId,
            'client_name' => $client->first_name . ' ' . $client->last_name,
            'current_image' => $client->image_path
        ]);

        // === IMAGE PERSISTENCE LOGIC ===
        \Log::info('=== IMAGE HANDLING START ===', [
            'has_new_file' => $request->hasFile('image'),
            'has_current_path' => $request->filled('current_image_path'),
            'current_path_value' => $request->input('current_image_path'),
            'remove_image_requested' => $request->boolean('remove_image'),
            'client_current_path' => $client->image_path
        ]);

        if ($request->hasFile('image')) {
            // Case 1: NEW IMAGE UPLOADED
            \Log::info('📁 Case 1: New image uploaded');
            
            $file = $request->file('image');
            
            // Delete old image if exists
            if ($client->image_path) {
                $oldPath = $client->image_path;
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                    \Log::info('🗑️ Deleted old image', ['path' => $oldPath]);
                }
            }
            
            // Store the new image
            $imagePath = $this->storeImageFile($file, null);
            
            if ($imagePath) {
                $client->image_path = $imagePath;
                \Log::info('✅ New image stored successfully', ['path' => $imagePath]);
            } else {
                \Log::error('❌ Failed to store new image');
            }
            
        } elseif ($request->boolean('remove_image')) {
            // Case 2: IMAGE REMOVAL REQUESTED
            \Log::info('🗑️ Case 2: Image removal requested');
            
            if ($client->image_path) {
                if (Storage::disk('public')->exists($client->image_path)) {
                    Storage::disk('public')->delete($client->image_path);
                    \Log::info('🗑️ Image deleted from storage', ['path' => $client->image_path]);
                }
                $client->image_path = null;
                \Log::info('✅ Image path cleared from database');
            }
            
        } elseif ($request->filled('current_image_path')) {
            // Case 3: NO NEW IMAGE, BUT PRESERVE EXISTING PATH
            \Log::info('💾 Case 3: Preserving existing image path');
            
            $preservedPath = $request->input('current_image_path');
            $client->image_path = $preservedPath;
            
            \Log::info('✅ Image path preserved', [
                'preserved_path' => $preservedPath,
                'was_in_db' => $client->getOriginal('image_path'),
                'now_set_to' => $client->image_path
            ]);
            
        } else {
            // Case 4: NO IMAGE DATA PROVIDED
            \Log::info('❓ Case 4: No image data provided - keeping current state');
            // Don't change the image_path - keep whatever is currently in the database
        }

        \Log::info('=== IMAGE HANDLING COMPLETE ===', [
            'final_image_path' => $client->image_path
        ]);

        // Update other client fields (preserve image_path if not being changed)
        $originalData = [
            'title' => $client->title,
            'last_name' => $client->last_name,
            'first_name' => $client->first_name,
            'middle_name' => $client->middle_name,
            'phone_1' => $client->phone_1,
            'phone_2' => $client->phone_2
        ];

        // Preserve the current image_path before updating other fields
        $currentImagePath = $client->image_path;
        
        \Log::info('Image path preservation check', [
            'client_id' => $clientId,
            'current_image_path' => $currentImagePath,
            'has_remove_image_request' => $request->boolean('remove_image'),
            'has_new_image_file' => $request->hasFile('image'),
            'should_preserve' => !$request->boolean('remove_image') && !$request->hasFile('image') && $currentImagePath
        ]);

        // Basic fields (always update)
        $client->title = $request->input('title');
        $client->last_name = $request->input('last_name');
        $client->first_name = $request->input('first_name');
        $client->middle_name = $request->input('middle_name');
        $client->phone_1 = $request->input('phone_1');
        $client->phone_2 = $request->input('phone_2');
        
        // Optional fields - only update if not null/empty to preserve existing data
        // Update optional fields: if present, set to value or null
        $optionalFields = [
            'email', 'address_1', 'address_2', 'place_of_employment', 'place_of_employment_address', 'work_telephone', 'work_permit_exp_date'
        ];
        foreach ($optionalFields as $field) {
            if ($request->has($field)) {
                $client->$field = $request->input($field) !== '' ? $request->input($field) : null;
            }
        }
        
        // Work permit N/A checkbox (always update this one)
        $client->work_permit_na = $request->boolean('work_permit_na');
        
        // Reference fields - only update if provided
        $referenceFields = ['ref_title', 'ref_first_name', 'ref_last_name', 'ref_phone'];
        foreach ($referenceFields as $field) {
            if ($request->has($field)) {
                $client->$field = $request->input($field) !== '' ? $request->input($field) : null;
            }
        }
        
        // Guarantor fields - only update if provided  
        $guarantorFields = [
            'guarantor_title', 'guarantor_first_name', 'guarantor_last_name', 'guarantor_phone',
            'guarantor_address_1', 'guarantor_address_2', 'guarantor_place_of_employment'
        ];
        foreach ($guarantorFields as $field) {
            if ($request->has($field)) {
                $client->$field = $request->input($field) !== '' ? $request->input($field) : null;
            }
        }

        $newData = [
            'title' => $client->title,
            'last_name' => $client->last_name,
            'first_name' => $client->first_name,
            'middle_name' => $client->middle_name,
            'phone_1' => $client->phone_1,
            'phone_2' => $client->phone_2
        ];

        \Log::info('Client data comparison', [
            'original' => $originalData,
            'new' => $newData,
            'changes_detected' => $originalData !== $newData
        ]);

        try {
            $saved = $client->save();
            
            \Log::info('Client save result', [
                'success' => $saved,
                'client_id' => $clientId,
                'has_image' => !empty($client->image_path),
                'image_path' => $client->image_path,
                'database' => $database
            ]);

            if ($saved) {
                // Clear any potential caching issues
                DB::purge($database);
                DB::reconnect($database);
                
                $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
                $params = ['client_id' => $clientId];
                if ($token) { $params['api_token'] = $token; }
                return redirect()->route('client.details', $params)
                    ->with('success', 'Client updated successfully!');
                    // ⭐️ REMOVED ->withInput() - let form load fresh data from database
            } else {
                \Log::error('Client save returned false');
                $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
                $params = ['client_id' => $clientId];
                if ($token) { $params['api_token'] = $token; }
                return redirect()->route('client.details', $params)
                    ->withErrors(['error' => 'Failed to save client data.'])
                    ->withInput(); // ⭐️ Keep withInput() only for errors
            }
            
        } catch (Exception $e) {
            \Log::error('Client save exception', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
            $params = ['client_id' => $clientId];
            if ($token) { $params['api_token'] = $token; }
            return redirect()->route('client.details', $params)
                ->withErrors(['error' => 'Database error: ' . $e->getMessage()])
                ->withInput(); // ⭐️ Keep withInput() only for exceptions/errors
        }
    }    /**
     * Remove a client
     */
    public function destroy(Client $client)
    {
        if (!Auth::check() || !Auth::user()->isAdmin()) {
            abort(403, 'Administrator privileges required.');
        }

        $database = $this->getDatabaseConnection();
        $client = Client::on($database)->findOrFail($client->id);
        
        // Delete associated image if exists
        if ($client->image_path && Storage::disk('public')->exists($client->image_path)) {
            Storage::disk('public')->delete($client->image_path);
        }
        
        $client->delete();

                $token = request()->input('api_token') ?: request()->query('api_token') ?: request()->bearerToken();
                $redirectUrl = '/client-details';
                if ($token) { $redirectUrl .= '?api_token=' . urlencode($token); }
                return redirect($redirectUrl)->with('success', 'Client deleted successfully!');
    }

    // (removed) testUpload debug method

    /**
     * Search for clients
     */
    public function search(Request $request)
    {
        $query = $request->get('q');
        
        if (!$query) {
            return response()->json([]);
        }

        $database = $this->getDatabaseConnection();
        
        $clients = Client::on($database)->search($query)->limit(20)->get();

        return response()->json($clients->map(function ($client) {
            return [
                'id' => $client->id,
                'client_id' => $client->client_id,
                'display_name' => $client->display_name,
                'list_display' => $client->list_display,
                'full_name' => $client->full_name,
                'place_of_employment' => $client->place_of_employment,
                'place_of_employment_address' => $client->place_of_employment_address ?? null,
            ];
        }));
    }

    /**
     * Upload client image
     */
    public function uploadImage(Request $request, Client $client)
    {
        // Handle image removal
        if ($request->has('remove_image')) {
            $database = $this->getDatabaseConnection();
            $client = Client::on($database)->findOrFail($client->id);
            
            // Delete image file if exists
            if ($client->image_path && Storage::disk('public')->exists($client->image_path)) {
                Storage::disk('public')->delete($client->image_path);
            }
            
            // Remove image path from database
            $client->update(['image_path' => null]);
            
            return back()->with('success', 'Image removed successfully!');
        }

        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg,gif|max:102400', // 100MB max
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $database = $this->getDatabaseConnection();
        $client = Client::on($database)->findOrFail($client->id);

        // Delete old image if exists
        if ($client->image_path && Storage::disk('public')->exists($client->image_path)) {
            Storage::disk('public')->delete($client->image_path);
        }

    // Store new image on public disk only (original behavior)
    $imageFile = $request->file('image');
    $imagePath = $imageFile->store('client-images', 'public');
    $client->update(['image_path' => $imagePath]);
    // Force reload of the latest client record after upload
    $token = $request->input('api_token') ?: $request->query('api_token') ?: $request->bearerToken();
    $params = ['client_id' => $client->client_id];
    if ($token) { $params['api_token'] = $token; }
    return redirect()->route('client.details', $params)
        ->with('success', 'Image uploaded successfully!');
    }
}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Manager - NativePHP App</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: center;
        }

        .card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #555;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e5e9;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
        }

        .btn-warning {
            background: #f59e0b;
            color: white;
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }

        .btn-warning:hover {
            background: #d97706;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 15% auto;
            padding: 20px;
            border-radius: 10px;
            width: 80%;
            max-width: 500px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.3);
        }

        .close {
            color: #aaa;
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: black;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th,
        td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #555;
        }

        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }

        .stat-label {
            color: #666;
            margin-top: 0.5rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    @php
        // Use the actual database connection path based on which database is being used
        $mainDatabasePath = config("database.connections.{$database}.database");
        $mainDatabaseSizeKb = file_exists($mainDatabasePath)
            ? number_format(filesize($mainDatabasePath) / 1024, 1)
            : '0';
        $apiToken = request('api_token') ?? session('api_token');
    @endphp

    @include('partials.api_token')

    <div class="container">
        <div class="header">
            <h1>Database Manager</h1>
            <p>Manage the packaged runtime database used by the NativePHP desktop application.</p>
            <p>Currently viewing: <strong>Main</strong> database (packaged runtime)</p>
            <div style="margin-top: 0.5rem;">
                <a href="/client-details{{ $apiToken ? '?api_token=' . urlencode($apiToken) : '' }}" class="btn btn-secondary" style="font-size: 0.8rem; padding: 0.5rem 1rem;">
                    ← Back to Client Details
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif

        <div class="stats">
            <div class="stat-card">
                <div class="stat-number">{{ $users->total() }}</div>
                <div class="stat-label">Total Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $mainDatabaseSizeKb }}</div>
                <div class="stat-label">Main Database Size (KB)</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">Main</div>
                <div class="stat-label">Active Database</div>
            </div>
        </div>

        <div class="card">
            <h2>➕ Add New User</h2>
            <form method="POST" action="/database/user">
                @csrf
                <input type="hidden" name="db" value="{{ $database }}">
                @if($apiToken)
                    <input type="hidden" name="api_token" value="{{ $apiToken }}">
                @endif
                <div class="form-row">
                    <div class="form-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required minlength="8">
                </div>
                <button type="submit" class="btn btn-primary">Create User in Main Database</button>
            </form>
        </div>

        <div class="card">
            <h2>👥 Users in Database</h2>

            <div style="margin-bottom: 1rem; padding: 1rem; background: #f8f9fa; border-radius: 5px;">
                <h4 style="margin: 0 0 0.5rem 0; font-size: 1rem;">Bulk Actions:</h4>
                <button onclick="openBulkPasswordModal()" class="btn btn-warning" style="margin-right: 0.5rem;">
                    Change Multiple Passwords
                </button>
                <button onclick="toggleSelectAll()" class="btn btn-secondary" id="selectAllBtn">
                    Select All
                </button>
                <span id="selectedCount" style="margin-left: 1rem; font-size: 0.9rem; color: #666;">
                    0 users selected
                </span>
            </div>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="masterCheckbox" onchange="toggleAll()"></th>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $user)
                            <tr>
                                <td><input type="checkbox" name="user_ids[]" value="{{ $user->id }}" onchange="updateSelectedCount()"></td>
                                <td>{{ $user->id }}</td>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->created_at->format('M j, Y H:i') }}</td>
                                <td>
                                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                                        <button onclick="openPasswordModal({{ $user->id }}, '{{ $user->name }}', '{{ $user->email }}')"
                                                class="btn btn-warning">
                                            Change Password
                                        </button>
                                        <form method="POST" action="/database/user/{{ $user->id }}" onsubmit="return confirmDelete('{{ addslashes($user->name) }}');" style="margin: 0;">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="db" value="{{ $database }}">
                                            @if($apiToken)
                                                <input type="hidden" name="api_token" value="{{ $apiToken }}">
                                            @endif
                                            <button type="submit" class="btn btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div style="margin-top: 1rem;">
                    {{ $users->links() }}
                </div>
            @endif
        </div>

        <div class="card">
            <h2>📊 Database Information</h2>
            <ul style="list-style: none;">
                <li><strong>Currently Active:</strong> Main Database</li>
                <li><strong>Database Path:</strong> {{ $mainDatabasePath }}</li>
                <li><strong>Database Type:</strong> {{ config('database.default') }}</li>
                <li><strong>Laravel Version:</strong> {{ app()->version() }}</li>
                <li><strong>Users in Main DB:</strong> {{ DB::connection($database)->table('users')->count() }}</li>
            </ul>
        </div>
    </div>

    <div id="passwordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closePasswordModal()">&times;</span>
            <h2>🔐 Change Password</h2>
            <p>Changing password for: <strong id="modalUserName"></strong> (<span id="modalUserEmail"></span>)</p>
            
            <form id="passwordForm" method="POST">
                @csrf
                <input type="hidden" name="db" value="{{ $database }}">
                @if($apiToken)
                    <input type="hidden" name="api_token" value="{{ $apiToken }}">
                @endif
                
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" required minlength="8" 
                           class="w-full p-2 border border-gray-300 rounded-md">
                </div>
                
                <div class="form-group">
                    <label for="new_password_confirmation">Confirm New Password</label>
                    <input type="password" id="new_password_confirmation" name="new_password_confirmation" required minlength="8" 
                           class="w-full p-2 border border-gray-300 rounded-md">
                </div>
                
                <div style="margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary">Change Password</button>
                    <button type="button" onclick="closePasswordModal()" class="btn btn-secondary" style="margin-left: 0.5rem;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bulk Password Change Modal -->
    <div id="bulkPasswordModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeBulkPasswordModal()">&times;</span>
            <h2>🔐 Bulk Password Change</h2>
            <p>Change password for <strong id="bulkSelectedCount">0</strong> selected users</p>
            
            <form id="bulkPasswordForm" method="POST" action="/database/bulk-password-change">
                @csrf
                <input type="hidden" name="db" value="{{ $database }}">
                @if($apiToken)
                    <input type="hidden" name="api_token" value="{{ $apiToken }}">
                @endif
                <div id="bulkUserIds"></div>
                
                <div class="form-group">
                    <label for="bulk_password">New Password for Selected Users</label>
                    <input type="password" id="bulk_password" name="bulk_password" required minlength="8" 
                           class="w-full p-2 border border-gray-300 rounded-md"
                           placeholder="Enter new password for all selected users">
                </div>
                
                <div class="form-group">
                    <label for="bulk_password_confirmation">Confirm New Password</label>
                    <input type="password" id="bulk_password_confirmation" required minlength="8" 
                           class="w-full p-2 border border-gray-300 rounded-md"
                           placeholder="Confirm the new password">
                </div>
                
                <div style="margin-top: 1rem;">
                    <button type="submit" class="btn btn-primary" onclick="return confirmBulkChange()">Change Passwords</button>
                    <button type="button" onclick="closeBulkPasswordModal()" class="btn btn-secondary" style="margin-left: 0.5rem;">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Password modal functions
        function openPasswordModal(userId, userName, userEmail) {
            document.getElementById('modalUserName').textContent = userName;
            document.getElementById('modalUserEmail').textContent = userEmail;
            document.getElementById('passwordForm').action = `/database/user/${userId}/change-password`;
            document.getElementById('passwordModal').style.display = 'block';
        }

        function closePasswordModal() {
            document.getElementById('passwordModal').style.display = 'none';
            document.getElementById('passwordForm').reset();
        }

        // Bulk selection functions
        function toggleAll() {
            const masterCheckbox = document.getElementById('masterCheckbox');
            const checkboxes = document.querySelectorAll('input[name="user_ids[]"]');
            
            checkboxes.forEach(checkbox => {
                checkbox.checked = masterCheckbox.checked;
            });
            
            updateSelectedCount();
        }

        function toggleSelectAll() {
            const masterCheckbox = document.getElementById('masterCheckbox');
            masterCheckbox.checked = !masterCheckbox.checked;
            toggleAll();
        }

        function updateSelectedCount() {
            const checkedBoxes = document.querySelectorAll('input[name="user_ids[]"]:checked');
            const count = checkedBoxes.length;
            document.getElementById('selectedCount').textContent = `${count} users selected`;
            
            // Update master checkbox state
            const totalBoxes = document.querySelectorAll('input[name="user_ids[]"]');
            const masterCheckbox = document.getElementById('masterCheckbox');
            
            if (count === 0) {
                masterCheckbox.indeterminate = false;
                masterCheckbox.checked = false;
            } else if (count === totalBoxes.length) {
                masterCheckbox.indeterminate = false;
                masterCheckbox.checked = true;
            } else {
                masterCheckbox.indeterminate = true;
            }
        }

        // Bulk password modal functions
        function openBulkPasswordModal() {
            const checkedBoxes = document.querySelectorAll('input[name="user_ids[]"]:checked');
            
            if (checkedBoxes.length === 0) {
                alert('Please select at least one user to change passwords for.');
                return;
            }
            
            document.getElementById('bulkSelectedCount').textContent = checkedBoxes.length;
            
            // Add hidden inputs for selected user IDs
            const bulkUserIds = document.getElementById('bulkUserIds');
            bulkUserIds.innerHTML = '';
            
            checkedBoxes.forEach(checkbox => {
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'user_ids[]';
                hiddenInput.value = checkbox.value;
                bulkUserIds.appendChild(hiddenInput);
            });
            
            document.getElementById('bulkPasswordModal').style.display = 'block';
        }

        function closeBulkPasswordModal() {
            document.getElementById('bulkPasswordModal').style.display = 'none';
            document.getElementById('bulkPasswordForm').reset();
        }

        function confirmBulkChange() {
            const bulkPassword = document.getElementById('bulk_password').value;
            const bulkPasswordConfirmation = document.getElementById('bulk_password_confirmation').value;
            
            if (bulkPassword !== bulkPasswordConfirmation) {
                alert('Passwords do not match!');
                return false;
            }
            
            const selectedCount = document.getElementById('bulkSelectedCount').textContent;
            return confirm(`Are you sure you want to change the password for ${selectedCount} users?`);
        }

        // Auto-hide success messages after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Close modals when clicking outside
        window.onclick = function(event) {
            const passwordModal = document.getElementById('passwordModal');
            const bulkPasswordModal = document.getElementById('bulkPasswordModal');
            
            if (event.target === passwordModal) {
                closePasswordModal();
            }
            if (event.target === bulkPasswordModal) {
                closeBulkPasswordModal();
            }
        }

        // Initialize
        updateSelectedCount();

        function confirmDelete(userName) {
            return confirm(`Delete ${userName}? This action cannot be undone.`);
        }
    </script>
</body>
</html>
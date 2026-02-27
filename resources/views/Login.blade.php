<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loans Management System - Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f4f8; /* Light blue-gray background */
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        /* Custom font style matching the logo */
        .rm-logo {
            font-family: serif; /* A classic serif font for the elegant look */
            font-style: italic;
            font-weight: 700;
            line-height: 1;
        }
    </style>
</head>
<body class="bg-gray-100">

    <div class="bg-white rounded-lg shadow-xl p-8 max-w-md w-full border border-gray-200 relative">
        <!-- Loans Management System Branding --><div class="text-center mb-8">
            <h1 class="rm-logo text-6xl mb-2">
                <span class="text-blue-600">Loans Management System</span>
            </h1>
            <p class="text-gray-600 text-lg">Management System</p>
        </div>

        <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">Login to your account</h2>

        <!-- Error Messages -->
        @if(session('error'))
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                {{ session('error') }}
            </div>
        @endif

        @if(session('success'))
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if(session('info'))
            <div class="bg-blue-100 border border-blue-400 text-blue-700 px-4 py-3 rounded mb-4">
                {{ session('info') }}
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        

        <!-- FORM UPDATED FOR LARAVEL -->
        <form class="space-y-6" method="POST" action="/login">
            @csrf
            
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700">Email Address</label>
                <!-- Input name must be 'email' for Laravel Auth -->
                <input type="email" id="email" name="email" placeholder="john.doe@example.com" value="{{ old('email') ?? '' }}"
                       class="mt-1 block w-full px-4 py-2 border rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm {{ isset($errors) && $errors->has('email') ? 'border-red-500' : 'border-gray-300' }}"
                       required>
                @if(isset($errors) && $errors->has('email'))
                    <p class="mt-1 text-sm text-red-600">{{ $errors->first('email') }}</p>
                @endif
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <div class="relative">
                    <!-- Input name must be 'password' for Laravel Auth -->
                    <input type="password" id="password" name="password" placeholder="••••••••"
                           class="mt-1 block w-full px-4 py-2 border rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 sm:text-sm {{ isset($errors) && $errors->has('password') ? 'border-red-500' : 'border-gray-300' }}"
                           required>
                    <button type="button" id="togglePassword" class="absolute inset-y-0 right-0 pr-3 flex items-center text-sm leading-5" title="Show password" aria-label="Show password">
                        <svg class="h-5 w-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </button>
                </div>
                @if(isset($errors) && $errors->has('password'))
                    <p class="mt-1 text-sm text-red-600">{{ $errors->first('password') }}</p>
                @endif
            </div>

            <div class="flex items-center">
                <!-- Input name must be 'remember' for Laravel Auth (changed from 'remember-me') -->
                <input id="remember-me" name="remember" type="checkbox"
                       class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                <label for="remember-me" class="ml-2 block text-sm text-gray-900">
                    Remember me
                </label>
            </div>
            <div>
                <button type="submit"
                        class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    Login
                </button>
            </div>
        </form>
        <!-- END FORM UPDATED FOR LARAVEL -->

        <!-- Removed Terms of Use / Privacy footer -->
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('password');
            const toggleButton = document.getElementById('togglePassword');
            if (!passwordInput || !toggleButton) {
                return;
            }

            const eyeOpenIcon = '<svg class="h-5 w-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>';
                const eyeClosedIcon = '<svg class="h-5 w-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.971 9.971 0 012.317-4.132m3.02-2.497A9.956 9.956 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.973 9.973 0 01-4.043 5.197M15 12a3 3 0 00-3-3m0 0a3 3 0 013 3m-3-3a3 3 0 00-3 3m3-3L3 3m9 9l9 9" /></svg>';

            toggleButton.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                toggleButton.innerHTML = isHidden ? eyeClosedIcon : eyeOpenIcon;
                const label = isHidden ? 'Hide password' : 'Show password';
                toggleButton.setAttribute('aria-label', label);
                toggleButton.title = label;
            });
        });
    </script>
</body>
</html>

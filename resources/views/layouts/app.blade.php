<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'CargoTrace') }} - @yield('title', 'Platform')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    <!-- Main Top Navigation -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <!-- Brand / Logo -->
                <div class="flex items-center space-x-3">
                    <a href="{{ url('/') }}" class="flex items-center space-x-2">
                        <span class="p-2 bg-indigo-600 text-white rounded-lg font-bold text-lg leading-none shadow-sm">CT</span>
                        <div class="flex flex-col">
                            <span class="text-lg font-bold tracking-tight text-slate-900 leading-tight">CargoTrace</span>
                            <span class="text-[10px] text-slate-500 font-medium tracking-wide uppercase">Global Visibility</span>
                        </div>
                    </a>

                    @auth
                        <div class="hidden md:flex ml-8 space-x-1">
                            @if(Auth::user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:text-indigo-600 hover:bg-slate-50">Admin Dashboard</a>
                            @elseif(Auth::user()->isOperator())
                                <a href="{{ route('operator.dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:text-indigo-600 hover:bg-slate-50">Operator Dashboard</a>
                            @elseif(Auth::user()->isCustomer())
                                <a href="{{ route('customer.dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium text-slate-700 hover:text-indigo-600 hover:bg-slate-50">My Shipments</a>
                            @endif
                        </div>
                    @endauth
                </div>

                <!-- User Controls -->
                <div class="flex items-center space-x-4">
                    @auth
                        <div class="flex items-center space-x-3 border-l border-slate-200 pl-4">
                            <div class="text-right hidden sm:block">
                                <p class="text-sm font-semibold text-slate-900 leading-tight">{{ Auth::user()->name }}</p>
                                <p class="text-xs text-slate-500">{{ Auth::user()->email }}</p>
                            </div>
                            <!-- Role Badge -->
                            @php
                                $roleClasses = match(Auth::user()->role->value) {
                                    'ADMIN' => 'bg-purple-100 text-purple-700 border-purple-300',
                                    'OPERATOR' => 'bg-blue-100 text-blue-700 border-blue-300',
                                    'CUSTOMER' => 'bg-emerald-100 text-emerald-700 border-emerald-300',
                                    default => 'bg-slate-100 text-slate-700 border-slate-300',
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full border {{ $roleClasses }}">
                                {{ Auth::user()->role->label() }}
                            </span>

                            <!-- Logout Form (functional with CSRF) -->
                            <form action="{{ route('logout') }}" method="POST" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-md text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition focus:outline-none focus:ring-2 focus:ring-rose-500">
                                    Logout
                                </button>
                            </form>
                        </div>
                    @else
                        <div class="flex items-center space-x-3">
                            <a href="{{ route('login') }}" class="text-sm font-medium text-slate-700 hover:text-indigo-600">Log In</a>
                            <a href="{{ route('register') }}" class="inline-flex items-center px-3.5 py-1.5 text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition">Register</a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full mt-4">
        @if(session('success'))
            <div class="mb-4 p-4 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center justify-between">
                <span>{{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold ml-4">&times;</button>
            </div>
        @endif

        @if(session('status'))
            <div class="mb-4 p-4 rounded-md bg-blue-50 border border-blue-200 text-blue-800 text-sm flex items-center justify-between">
                <span>{{ session('status') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-blue-600 hover:text-blue-900 font-bold ml-4">&times;</button>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-4 p-4 rounded-md bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center justify-between">
                <span>{{ session('error') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 font-bold ml-4">&times;</button>
            </div>
        @endif
    </div>

    <!-- Main Content Area -->
    <main class="flex-grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex flex-col sm:flex-row justify-between items-center text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} CargoTrace Global Platform. All rights reserved.</p>
            <p class="mt-2 sm:mt-0 font-medium">Phase 2: Authentication, RBAC, &amp; Isolation</p>
        </div>
    </footer>
</body>
</html>

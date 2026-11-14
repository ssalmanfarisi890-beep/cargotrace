@extends('layouts.app')

@section('title', 'Log In')

@section('content')
<div class="max-w-md mx-auto my-8">
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-8">
            <div class="text-center mb-6">
                <div class="inline-flex p-3 bg-indigo-50 text-indigo-600 rounded-xl mb-3">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </div>
                <h2 class="text-2xl font-bold text-slate-900">Sign In to CargoTrace</h2>
                <p class="text-sm text-slate-500 mt-1">Access shipment tracking, operator logs, or system controls</p>
            </div>

            <!-- Validation Errors -->
            @if ($errors->any())
                <div class="mb-5 p-3.5 bg-rose-50 border border-rose-200 rounded-lg text-sm text-rose-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('login') }}" method="POST" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Email Address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm text-slate-900 bg-white placeholder-slate-400"
                        placeholder="you@domain.com">
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">Password</label>
                    <input type="password" id="password" name="password" required
                        class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm text-slate-900 bg-white placeholder-slate-400"
                        placeholder="••••••••">
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center space-x-2 text-sm text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Remember me</span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-lg shadow-sm transition duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Sign In
                </button>
            </form>

            <div class="mt-6 text-center text-xs text-slate-500">
                Are you a new customer? 
                <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-500 ml-1">Create Customer Account</a>
            </div>
        </div>

        <!-- Demo Accounts Box (Phase 1 Seeder) -->
        <div class="bg-slate-50 border-t border-slate-200 px-6 py-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-600">Demo Accounts (Seeder)</span>
                <span class="text-[11px] text-slate-500">Password: <code class="bg-slate-200 px-1 py-0.5 rounded text-slate-800">password</code></span>
            </div>
            <div class="grid grid-cols-1 gap-2 text-xs">
                <div class="flex items-center justify-between p-2 rounded bg-white border border-slate-200">
                    <div>
                        <span class="font-medium text-slate-900">admin@cargotrace.com</span>
                        <span class="text-slate-400 block text-[10px]">System Administrator</span>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-purple-100 text-purple-700 text-[10px] font-semibold">ADMIN</span>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-white border border-slate-200">
                    <div>
                        <span class="font-medium text-slate-900">operator@cargotrace.com</span>
                        <span class="text-slate-400 block text-[10px]">Logistics Dispatcher</span>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-700 text-[10px] font-semibold">OPERATOR</span>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-white border border-slate-200">
                    <div>
                        <span class="font-medium text-slate-900">customer1@majujaya.com</span>
                        <span class="text-slate-400 block text-[10px]">PT Maju Jaya (3 Shipments)</span>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold">CUSTOMER 1</span>
                </div>
                <div class="flex items-center justify-between p-2 rounded bg-white border border-slate-200">
                    <div>
                        <span class="font-medium text-slate-900">customer2@globaltech.com</span>
                        <span class="text-slate-400 block text-[10px]">Global Tech (3 Shipments)</span>
                    </div>
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold">CUSTOMER 2</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

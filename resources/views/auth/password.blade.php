@extends('layouts.app')

@section('content')
    <div class="max-w-lg mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-4">
            <h1 class="text-lg font-semibold text-slate-900">Change Password</h1>
            <a href="{{ route(auth()->user()->role->homeRoute()) }}"
               class="text-sm font-medium text-teal-700 hover:text-teal-800">
                Back to Home
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-rose-300 bg-rose-50 px-4 py-3 text-sm text-rose-900">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('profile.password.update') }}" class="space-y-4">
            @csrf

            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">Current Password</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20">
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20">
                <p class="mt-1 text-xs text-slate-500">Minimum 8 characters.</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm New Password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="w-full rounded-lg border border-slate-300 px-3.5 py-2 text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20">
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 cursor-pointer">
                    Update Password
                </button>
            </div>
        </form>
    </div>
@endsection

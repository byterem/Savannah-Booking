@extends('layouts.owner')

@section('title', 'Change password')

@section('content')
    <div class="mx-auto max-w-md py-4">
        <h1 class="font-serif text-[34px] font-bold leading-tight text-ink">Change password</h1>
        @if ($mustChange)
            <p class="mt-2 rounded-xl bg-warn-bg px-3.5 py-3 text-sm text-warn-ink">
                Your account is using a temporary password. Please set a new password before continuing.
            </p>
        @else
            <p class="mt-1 text-sm text-muted">Choose a strong password of at least 8 characters.</p>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="mt-5 space-y-4 rounded-card border border-line bg-card p-5">
            @csrf
            @method('PUT')

            <x-field label="Current password" for="current_password" :error="$errors->first('current_password')">
                <x-input id="current_password" type="password" name="current_password" required autocomplete="current-password" />
            </x-field>

            <x-field label="New password" for="password" :error="$errors->first('password')">
                <x-input id="password" type="password" name="password" required autocomplete="new-password" />
            </x-field>

            <x-field label="Confirm new password" for="password_confirmation">
                <x-input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" />
            </x-field>

            <x-button class="w-full">Update password</x-button>
        </form>
    </div>
@endsection

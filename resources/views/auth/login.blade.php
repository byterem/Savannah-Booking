<x-layouts.guest title="Staff login">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-page py-10">
        <div class="mb-7 text-center font-serif text-2xl font-bold text-brand">Savannah Grill</div>

        <div class="rounded-card border border-line bg-card p-6 desk:p-8">
            <h1 class="mb-5 font-serif text-3xl font-bold text-ink">Staff login</h1>

            <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
                @csrf

                <x-field label="Email" for="email" :error="$errors->first('email')">
                    <x-input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" />
                </x-field>

                <x-field label="Password" for="password" :error="$errors->first('password')">
                    <x-input id="password" type="password" name="password" required autocomplete="current-password" />
                </x-field>

                <x-button class="w-full">Log in</x-button>
            </form>
        </div>
    </main>
</x-layouts.guest>

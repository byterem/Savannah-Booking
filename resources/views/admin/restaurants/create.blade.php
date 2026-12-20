@extends('layouts.owner')

@section('title', 'Add restaurant')

@section('content')
    <div class="mb-5 mt-2">
        <a href="{{ route('admin.restaurants.index') }}" class="text-sm font-semibold text-brand hover:underline">← Back to restaurants</a>
        <h1 class="mt-2 font-serif text-[34px] font-bold leading-tight desk:text-[38px]">Add restaurant</h1>
    </div>

    <form method="POST" action="{{ route('admin.restaurants.store') }}" enctype="multipart/form-data" class="max-w-2xl space-y-6 rounded-card border border-line bg-card p-5 desk:p-6">
        @csrf

        <fieldset class="space-y-4">
            <legend class="font-serif text-xl font-bold text-ink">Restaurant details</legend>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-field label="Name" for="name" :error="$errors->first('name')">
                    <x-input id="name" name="name" value="{{ old('name') }}" maxlength="120" required />
                </x-field>

                <x-field label="Slug (URL)" for="slug" :error="$errors->first('slug')" hint="Lowercase letters, numbers and hyphens.">
                    <x-input id="slug" name="slug" value="{{ old('slug') }}" maxlength="80" placeholder="savannah-bistro" required />
                </x-field>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-field label="Cuisine" for="cuisine" :error="$errors->first('cuisine')">
                    <x-input id="cuisine" name="cuisine" value="{{ old('cuisine') }}" maxlength="80" placeholder="Grill" required />
                </x-field>

                <x-field label="Area" for="area" :error="$errors->first('area')">
                    <x-input id="area" name="area" value="{{ old('area') }}" maxlength="80" placeholder="Westlands" required />
                </x-field>

                <x-field label="Price range" for="price_range" :error="$errors->first('price_range')">
                    <select id="price_range" name="price_range" required class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                        @foreach ([1 => '$ (Budget)', 2 => '$$ (Moderate)', 3 => '$$$ (Upscale)', 4 => '$$$$ (Fine dining)'] as $val => $label)
                            <option value="{{ $val }}" @selected((int) old('price_range', 2) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </x-field>
            </div>

            <x-field label="Address (optional)" for="address" :error="$errors->first('address')">
                <x-input id="address" name="address" value="{{ old('address') }}" maxlength="200" />
            </x-field>

            <x-field label="About (optional)" for="about" :error="$errors->first('about')">
                <textarea id="about" name="about" maxlength="1000" rows="3" class="block min-h-24 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">{{ old('about') }}</textarea>
            </x-field>

            <x-field label="Owner WhatsApp number (optional)" for="owner_whatsapp" :error="$errors->first('owner_whatsapp')" hint="Stored encrypted. e.g. 0712 345 678">
                <x-input id="owner_whatsapp" name="owner_whatsapp" value="{{ old('owner_whatsapp') }}" maxlength="30" class="w-full sm:w-64" />
            </x-field>

            <x-field label="Cover photo (optional)" for="cover_image" :error="$errors->first('cover_image')" hint="JPG, PNG, or WebP. Max 2 MB.">
                <input id="cover_image" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink file:mr-3 file:rounded-field file:border file:border-line file:bg-cream file:px-4 file:py-2 file:text-sm file:font-semibold file:text-ink hover:file:border-field">
            </x-field>

            <label class="flex cursor-pointer items-center gap-3 text-[15px] text-ink">
                <input type="hidden" name="is_published" value="0">
                <input type="checkbox" name="is_published" value="1" class="h-5 w-5 accent-brand" @checked(old('is_published'))>
                <span>Publish on the directory straight away</span>
            </label>
        </fieldset>

        <fieldset class="space-y-4 border-t border-line pt-5">
            <legend class="font-serif text-xl font-bold text-ink">Owner login</legend>
            <p class="text-sm text-muted">The owner will be asked to change this temporary password on first login.</p>

            <x-field label="Owner name" for="owner_name" :error="$errors->first('owner_name')">
                <x-input id="owner_name" name="owner_name" value="{{ old('owner_name') }}" maxlength="80" required />
            </x-field>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-field label="Owner email" for="owner_email" :error="$errors->first('owner_email')">
                    <x-input id="owner_email" type="email" name="owner_email" value="{{ old('owner_email') }}" maxlength="120" required />
                </x-field>

                <x-field label="Temporary password" for="owner_password" :error="$errors->first('owner_password')" hint="At least 8 characters.">
                    <x-input id="owner_password" type="password" name="owner_password" required />
                </x-field>
            </div>
        </fieldset>

        <x-button class="w-full desk:w-auto">Create restaurant</x-button>
    </form>
@endsection

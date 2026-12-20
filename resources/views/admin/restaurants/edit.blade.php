@extends('layouts.owner')

@section('title', 'Edit '.$restaurant->name)

@section('content')
    <div class="mb-5 mt-2">
        <a href="{{ route('admin.restaurants.index') }}" class="text-sm font-semibold text-brand hover:underline">← Back to restaurants</a>
        <h1 class="mt-2 font-serif text-[34px] font-bold leading-tight desk:text-[38px]">Edit {{ $restaurant->name }}</h1>
    </div>

    <form method="POST" action="{{ route('admin.restaurants.update', $restaurant) }}" enctype="multipart/form-data" class="max-w-2xl space-y-5 rounded-card border border-line bg-card p-5 desk:p-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-field label="Name" for="name" :error="$errors->first('name')">
                <x-input id="name" name="name" value="{{ old('name', $restaurant->name) }}" maxlength="120" required />
            </x-field>

            <x-field label="Slug (URL)" for="slug" :error="$errors->first('slug')">
                <x-input id="slug" name="slug" value="{{ old('slug', $restaurant->slug) }}" maxlength="80" required />
            </x-field>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <x-field label="Cuisine" for="cuisine" :error="$errors->first('cuisine')">
                <x-input id="cuisine" name="cuisine" value="{{ old('cuisine', $restaurant->cuisine) }}" maxlength="80" required />
            </x-field>

            <x-field label="Area" for="area" :error="$errors->first('area')">
                <x-input id="area" name="area" value="{{ old('area', $restaurant->area) }}" maxlength="80" required />
            </x-field>

            <x-field label="Price range" for="price_range" :error="$errors->first('price_range')">
                <select id="price_range" name="price_range" required class="block min-h-12 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">
                    @foreach ([1 => '$ (Budget)', 2 => '$$ (Moderate)', 3 => '$$$ (Upscale)', 4 => '$$$$ (Fine dining)'] as $val => $label)
                        <option value="{{ $val }}" @selected((int) old('price_range', $restaurant->price_range) === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </x-field>
        </div>

        <x-field label="Address (optional)" for="address" :error="$errors->first('address')">
            <x-input id="address" name="address" value="{{ old('address', $restaurant->address) }}" maxlength="200" />
        </x-field>

        <x-field label="About (optional)" for="about" :error="$errors->first('about')">
            <textarea id="about" name="about" maxlength="1000" rows="3" class="block min-h-24 w-full rounded-field border border-field bg-card px-3 py-3 text-base text-ink focus:border-brand focus:outline-none focus:ring-2 focus:ring-brand/40">{{ old('about', $restaurant->about) }}</textarea>
        </x-field>

        <x-field label="Owner WhatsApp number (optional)" for="owner_whatsapp" :error="$errors->first('owner_whatsapp')" hint="Stored encrypted.">
            <x-input id="owner_whatsapp" name="owner_whatsapp" value="{{ old('owner_whatsapp', $restaurant->owner_whatsapp) }}" maxlength="30" class="w-full sm:w-64" />
        </x-field>

        <x-field label="Replace cover photo (optional)" for="cover_image" :error="$errors->first('cover_image')" hint="JPG, PNG, or WebP. Max 2 MB.">
            @if ($restaurant->coverUrl())
                <img src="{{ $restaurant->coverUrl() }}" alt="{{ $restaurant->name }}" class="mb-2 h-24 w-36 rounded-field border border-line object-cover">
            @endif
            <input id="cover_image" type="file" name="cover_image" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-ink file:mr-3 file:rounded-field file:border file:border-line file:bg-cream file:px-4 file:py-2 file:text-sm file:font-semibold file:text-ink hover:file:border-field">
        </x-field>

        <label class="flex cursor-pointer items-center gap-3 text-[15px] text-ink">
            <input type="hidden" name="is_published" value="0">
            <input type="checkbox" name="is_published" value="1" class="h-5 w-5 accent-brand" @checked(old('is_published', $restaurant->is_published))>
            <span>Published on the directory</span>
        </label>

        <x-button class="w-full desk:w-auto">Save changes</x-button>
    </form>
@endsection

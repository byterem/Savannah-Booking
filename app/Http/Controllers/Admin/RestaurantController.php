<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class RestaurantController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin($request);

        try {
            $restaurants = Restaurant::query()
                ->withCount(['users', 'bookings'])
                ->orderBy('name')
                ->get();

            return view('admin.restaurants.index', [
                'active' => 'admin-restaurants',
                'restaurants' => $restaurants,
            ]);
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Admin restaurants index failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not load restaurants. Please try again.');
        }
    }

    public function create(Request $request)
    {
        $this->authorizeAdmin($request);

        return view('admin.restaurants.create', [
            'active' => 'admin-restaurants',
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'slug' => [
                    'required',
                    'string',
                    'max:80',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::notIn(Restaurant::RESERVED_SLUGS),
                    Rule::unique('restaurants', 'slug'),
                ],
                'cuisine' => ['required', 'string', 'max:80'],
                'area' => ['required', 'string', 'max:80'],
                'address' => ['nullable', 'string', 'max:200'],
                'price_range' => ['required', 'integer', 'between:1,4'],
                'about' => ['nullable', 'string', 'max:1000'],
                'owner_whatsapp' => ['nullable', 'string', 'max:30'],
                'is_published' => ['nullable', 'boolean'],
                'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
                'owner_name' => ['required', 'string', 'max:80'],
                'owner_email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')],
                'owner_password' => ['required', 'string', Password::min(8)],
            ]);

            $coverPath = null;
            if ($request->hasFile('cover_image')) {
                try {
                    $coverPath = $this->storeCoverImage($request->file('cover_image'));
                } catch (Throwable $e) {
                    Log::warning('Admin store restaurant cover image upload failed', [
                        'user_id' => auth()->id(),
                        'error' => $e->getMessage(),
                    ]);

                    return back()->withInput()->with('error', 'Restaurant created but the cover image could not be uploaded.');
                }
            }

            $restaurant = Restaurant::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'cuisine' => $data['cuisine'],
                'area' => $data['area'],
                'address' => $data['address'] ?? null,
                'price_range' => (int) $data['price_range'],
                'about' => $data['about'] ?? null,
                'owner_whatsapp' => $data['owner_whatsapp'] ?? null,
                'cover_image' => $coverPath,
                'is_published' => (bool) ($data['is_published'] ?? false),
            ]);

            User::create([
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'role' => 'owner',
                'restaurant_id' => $restaurant->id,
                'password' => Hash::make($data['owner_password']),
                'must_change_password' => true,
            ]);

            return redirect()->route('admin.restaurants.index')
                ->with('success', $restaurant->name.' created with owner login.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Admin store restaurant failed', [
                'user_id' => auth()->id(),
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Could not create the restaurant. Please try again.');
        }
    }

    public function edit(Request $request, Restaurant $restaurant)
    {
        $this->authorizeAdmin($request);

        return view('admin.restaurants.edit', [
            'active' => 'admin-restaurants',
            'restaurant' => $restaurant,
        ]);
    }

    public function update(Request $request, Restaurant $restaurant)
    {
        $this->authorizeAdmin($request);

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'slug' => [
                    'required',
                    'string',
                    'max:80',
                    'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                    Rule::notIn(Restaurant::RESERVED_SLUGS),
                    Rule::unique('restaurants', 'slug')->ignore($restaurant->id),
                ],
                'cuisine' => ['required', 'string', 'max:80'],
                'area' => ['required', 'string', 'max:80'],
                'address' => ['nullable', 'string', 'max:200'],
                'price_range' => ['required', 'integer', 'between:1,4'],
                'about' => ['nullable', 'string', 'max:1000'],
                'owner_whatsapp' => ['nullable', 'string', 'max:30'],
                'is_published' => ['nullable', 'boolean'],
                'cover_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            ]);

            $coverPath = $restaurant->cover_image;
            if ($request->hasFile('cover_image')) {
                try {
                    if ($coverPath) {
                        Storage::disk('public')->delete($coverPath);
                    }
                    $coverPath = $this->storeCoverImage($request->file('cover_image'));
                } catch (Throwable $e) {
                    Log::warning('Admin update restaurant cover image upload failed', [
                        'user_id' => auth()->id(),
                        'restaurant_id' => $restaurant->id,
                        'error' => $e->getMessage(),
                    ]);

                    return back()->withInput()->with('error', 'Restaurant updated but the cover image could not be uploaded.');
                }
            }

            $restaurant->update([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'cuisine' => $data['cuisine'],
                'area' => $data['area'],
                'address' => $data['address'] ?? null,
                'price_range' => (int) $data['price_range'],
                'about' => $data['about'] ?? null,
                'owner_whatsapp' => $data['owner_whatsapp'] ?? null,
                'cover_image' => $coverPath,
                'is_published' => (bool) ($data['is_published'] ?? false),
            ]);

            return redirect()->route('admin.restaurants.index')
                ->with('success', $restaurant->name.' updated.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Admin update restaurant failed', [
                'user_id' => auth()->id(),
                'restaurant_id' => $restaurant->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with('error', 'Could not update the restaurant. Please try again.');
        }
    }

    public function togglePublish(Request $request, Restaurant $restaurant)
    {
        $this->authorizeAdmin($request);

        try {
            $restaurant->update(['is_published' => ! $restaurant->is_published]);

            $status = $restaurant->is_published ? 'published' : 'hidden';

            return redirect()->route('admin.restaurants.index')
                ->with('success', $restaurant->name.' is now '.$status.'.');
        } catch (Throwable $e) {
            if ($e instanceof ValidationException || $e instanceof HttpException) {
                throw $e;
            }

            Log::error('Admin toggle publish failed', [
                'user_id' => auth()->id(),
                'restaurant_id' => $restaurant->id,
                'error' => $e->getMessage(),
            ]);

            return back()->with('error', 'Could not change the publish status. Please try again.');
        }
    }

    private function storeCoverImage(UploadedFile $file): string
    {
        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => $file->guessExtension() ?: 'jpg',
        };

        $filename = Str::random(32).'.'.$extension;

        return $file->storeAs('covers', $filename, 'public');
    }

    private function authorizeAdmin(Request $request): void
    {
        if (! $request->user()->isPlatformAdmin()) {
            abort(403);
        }
    }
}

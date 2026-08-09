<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ImageCompressor;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request)
{
    $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        'password' => ['required', 'confirmed', Rules\Password::defaults()],
        'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
    ]);

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),
    ]);

    // Upload photo — passe par ImageCompressor : ré-encodage GD obligatoire
    // (supprime EXIF/GPS + neutralise les fichiers polyglotes). Le `->store()`
    // brut d'avant conservait les métadonnées de la photo d'origine.
    if ($request->hasFile('photo')) {
        $disk = config('filesystems.default') === 's3' ? 's3' : 'public';
        $user->photo = app(ImageCompressor::class)->storeProfilePhoto($request->file('photo'), $disk);
        $user->save();
    }

    // login user
    Auth::login($user);

    // redirect to profile creation
    return redirect()->route('profile.create');
}
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Facades\Hash;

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
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:users,email'
            ],

            'telephone' => [
                'required',
                'string',
                'max:20',
                'regex:/^\+[1-9]\d{7,14}$/',
                'unique:users,telephone'
            ],

            'canal_notification' => [
                'required',
                'in:whatsapp,email'
            ],

            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults()
            ],
        ], [
            'telephone.required' => 'Le numéro WhatsApp est obligatoire.',
            'telephone.regex' => 'Veuillez saisir un numéro international valide, par exemple +226XXXXXXXX.',
            'telephone.unique' => 'Ce numéro de téléphone est déjà utilisé.',
            'canal_notification.required' => 'Veuillez choisir un canal de notification.',
            'canal_notification.in' => 'Le canal choisi est invalide.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'telephone' => $request->telephone,
            'canal_notification' => $request->canal_notification,
            'password' => Hash::make($request->password),
            'role' => 'utilisateur',
            'active' => false,
        ]);

        event(new Registered($user));

        // Le compte attend l'activation de l'administrateur.
        // Pas de connexion automatique.

        return redirect()->route('account.pending');
    }
}

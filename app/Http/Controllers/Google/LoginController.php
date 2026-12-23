<?php

namespace App\Http\Controllers\Google;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailDomainGuard;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class LoginController extends Controller
{
    public function callback()
    {
        try {
            $user_google = Socialite::driver('google')->user();

            if (EmailDomainGuard::isBlocked((string) $user_google->email)) {
                return redirect('login')->withErrors(['email' => EmailDomainGuard::validationMessage()]);
            }

            // La cuenta se reconoce por el identificador de Google: el email se puede cambiar desde el perfil.
            $existingUser = User::where('google_id', (string) $user_google->id)->first();

            if ($existingUser) {
                Auth::login($existingUser);

                return redirect()->intended(route('home'));
            } elseif (User::where('email', $user_google->email)->exists()) {
                return redirect('login')->withErrors(['email' => 'El correo electrónico ya está en uso.']);
            } else {
                $password = Str::random(12);
                $user = new User;
                $user->google_id = $user_google->id;
                $user->name = $user_google->name;
                $user->email = $user_google->email;
                $user->email_verified_at = Carbon::now();
                // Crear la cuenta con Google implica aceptar los términos, como indica la pantalla de registro.
                $user->terminos_aceptados_at = Carbon::now();
                $user->google_avatar = $user_google->avatar;
                $user->password = Hash::make($password); // Opcional

                $user->save();
                Auth::login($user);

                return redirect()->intended(route('home'));
            }
        } catch (\Exception $e) {
            return Redirect::route('login')->with('error', 'Autenticación fallida.');
        }
    }

    public function redirect()
    {
        // La sesión no se comparte entre "www" y el dominio solo: el ingreso tiene que empezar en el dominio al que vuelve Google.
        $regreso = (string) config('services.google.redirect');
        $dominio = parse_url($regreso, PHP_URL_HOST);
        if ($dominio && $dominio !== request()->getHost()) {
            return redirect()->away(Str::before($regreso, '/auth/google/callback').'/auth/redirect');
        }

        return Socialite::driver('google')->redirect();
    }
}

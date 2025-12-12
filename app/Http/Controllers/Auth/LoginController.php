<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Validation\ValidationException;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    /**
     * Sobrescribe el método username para usar 'ci' en lugar de 'email'
     *
     * @return string
     */
    public function username()
    {
        return 'ci';
    }

    protected function authenticated($request, $user)
    {
        // Verifica si la contraseña es igual a la cédula
        if (Hash::check($user->ci, $user->password)) {
            // Guarda una bandera en la sesión para mostrar el modal
            session(['force_password_change' => true]);
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login'); // Puedes cambiar esto si deseas
    }

    protected function credentials(Request $request)
    {
        return [
            $this->username() => $request->{$this->username()},
            'password' => $request->password,
            'estado' => 1, // solo usuarios activos
        ];
    }

    protected function attemptLogin(Request $request)
    {
        $user = \App\Models\User::where($this->username(), $request->{$this->username()})->first();

        if ($user) {
            if ($user->estado != 1) {
                throw ValidationException::withMessages([
                    $this->username() => ['Su cuenta está inactiva. Contacte al administrador.'],
                ]);
            }
        }

        return $this->guard()->attempt(
            $this->credentials($request),
            $request->filled('remember')
        );
    }
}

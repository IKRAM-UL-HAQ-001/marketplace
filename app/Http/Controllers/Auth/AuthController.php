<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Catalog;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        $this->rememberNext($request);

        return view('auth.login');
    }

    /** ?next=/az/listings/12-title sends the visitor back there after login/register. Same-site paths only. */
    private function rememberNext(Request $request): void
    {
        $next = (string) $request->query('next', '');
        $path = parse_url($next, PHP_URL_PATH) ?: '';
        if ($next !== '' && str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! str_contains($next, '\\')) {
            redirect()->setIntendedUrl(url($path));
        }
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:190'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $login = trim($data['login']);
        $query = User::query();
        if (PhoneNumber::looksLikePhone($login)) {
            $query->where('phone', PhoneNumber::normalize($login) ?? '-');
        } else {
            $query->where('email', mb_strtolower($login));
        }
        $user = $query->first();

        // Always run one hash check so response time does not reveal whether the account exists.
        $hash = $user?->password ?? '$2y$12$usesomesillystringforsalt.uJAmmvlZ3VZqHq6yLxk3gKfcQ6vXi';
        $passwordOk = Hash::check($data['password'], $hash);

        if (! $user || ! $passwordOk) {
            Log::notice('auth.failed', ['ip' => substr(hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')), 0, 12)]);
            throw ValidationException::withMessages(['login' => __('auth.failed')]);
        }

        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['login' => __('auth.suspended')]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->intended($user->isSeller() ? route('dashboard') : route('home'));
    }

    public function showRegister(Request $request)
    {
        $this->rememberNext($request);

        return view('auth.register', [
            'cities' => Catalog::cities(),
            'role' => $request->query('as') === 'seller' ? 'seller' : 'buyer',
        ]);
    }

    public function register(Request $request)
    {
        $role = $request->input('role') === 'seller' ? 'seller' : 'buyer';

        $request->merge(['phone' => $request->filled('phone') ? PhoneNumber::normalize($request->input('phone')) ?? $request->input('phone') : null]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'phone' => [$role === 'seller' ? 'required' : 'nullable', 'regex:/^\+994[1-9][0-9]{8}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'city_id' => ['nullable', 'integer', Rule::in(Catalog::cities()->keys())],
            'terms' => ['accepted'],
        ], [
            'phone.regex' => __('validation.msg.phone'),
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => $role,
            'city_id' => $data['city_id'] ?? null,
            'locale' => app()->getLocale(),
            'last_login_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($role === 'seller' ? route('seller.listings.create') : route('home'))
            ->with('status', 'welcome');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Support\Catalog;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user(), 'cities' => Catalog::cities()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['phone' => $request->filled('phone') ? PhoneNumber::normalize($request->input('phone')) ?? $request->input('phone') : null]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => [$user->isSeller() ? 'required' : 'nullable', 'regex:/^\+994[1-9][0-9]{8}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'city_id' => ['nullable', 'integer', Rule::in(Catalog::cities()->keys())],
            'district' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
        ], ['phone.regex' => __('validation.msg.phone')]);

        $data['email'] = mb_strtolower($data['email']);
        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return back()->with('status', 'profile_saved');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('auth.wrong_password')]);
        }

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'password_saved');
    }

    public function becomeSeller(Request $request)
    {
        $user = $request->user();

        if (! $user->phone) {
            return redirect()->route('account.edit')->with('notice', 'phone_needed_for_selling');
        }

        $user->update(['role' => 'seller']);

        return redirect()->route('seller.listings.create')->with('status', 'seller_enabled');
    }

    /**
     * Account deletion. Personal data is erased (name, e-mail, phone, address
     * on the account and on its listings); the listings and analytics rows
     * stay, anonymised, so aggregate history is not distorted.
     */
    public function destroy(Request $request)
    {
        $user = $request->user();

        $request->validate(['password' => ['required', 'string']]);
        if (! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages(['password' => __('auth.wrong_password')]);
        }
        abort_if($user->is_admin, 403);

        DB::transaction(function () use ($user) {
            Listing::query()->where('seller_id', $user->id)->get()->each(function (Listing $listing) {
                $listing->forceFill([
                    'status' => 'removed',
                    'contact_name' => '—', 'contact_phone' => '', 'contact_email' => null, 'address' => null,
                ])->save();
                $listing->delete();
            });

            DB::table('favorites')->where('user_id', $user->id)->delete();
            DB::table('interest_scores')->where('subject', 'u:'.$user->id)->delete();

            $user->forceFill([
                'name' => 'Deleted user',
                'email' => 'deleted+'.$user->id.'@invalid.invalid',
                'phone' => null, 'address' => null, 'district' => null,
                'status' => 'suspended',
                'remember_token' => null,
            ])->save();
            $user->delete();
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'account_deleted');
    }
}

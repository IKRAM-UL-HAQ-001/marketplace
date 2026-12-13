<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Listing;
use App\Support\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContactController extends Controller
{
    public const COMPLAINT_REASONS = ['scam', 'prohibited', 'wrong_info', 'sold', 'abuse', 'privacy', 'other'];

    public function show(Request $request, string $type)
    {
        $listing = null;
        if ($request->filled('listing')) {
            $listing = Listing::query()->find((int) $request->query('listing'));
        }

        return view('pages.contact', [
            'type' => $type,
            'listing' => $listing,
            'reasons' => self::COMPLAINT_REASONS,
        ]);
    }

    public function store(Request $request, string $type)
    {
        // Honeypot: humans never see this field. Pretend success to bots.
        if (filled($request->input('website'))) {
            return redirect()->route($type)->with('status', 'message_sent');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => [$type === 'complaint' ? 'required' : 'nullable', 'string', 'max:160',
                $type === 'complaint' ? Rule::in(self::COMPLAINT_REASONS) : 'string'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'listing' => ['nullable', 'integer', 'min:1'],
        ]);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = PhoneNumber::normalize($data['phone']);
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => __('validation.msg.phone')]);
            }
        }

        $listingId = null;
        if (! empty($data['listing']) && Listing::withTrashed()->whereKey($data['listing'])->exists()) {
            $listingId = (int) $data['listing'];
        }

        ContactMessage::query()->create([
            // A complaint that names a listing is a listing report.
            'type' => $type === 'complaint' && $listingId ? 'report' : $type,
            'status' => 'new',
            'user_id' => $request->user()?->id,
            'listing_id' => $listingId,
            'name' => $data['name'],
            'email' => mb_strtolower($data['email']),
            'phone' => $phone,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'locale' => app()->getLocale(),
            'ip_hash' => substr(hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')), 0, 16),
        ]);

        return redirect()->route($type)->with('status', 'message_sent');
    }
}

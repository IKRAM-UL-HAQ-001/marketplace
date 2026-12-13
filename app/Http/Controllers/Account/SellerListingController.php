<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListingRequest;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\User;
use App\Services\ImageProcessor;
use App\Support\Catalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SellerListingController extends Controller
{
    public function __construct(private ImageProcessor $images) {}

    public function create(Request $request)
    {
        return view('listings.form', [
            'listing' => new Listing([
                'contact_name' => $request->user()->name,
                'contact_phone' => $request->user()->phone,
                'contact_email' => $request->user()->email,
                'city_id' => $request->user()->city_id,
                'district' => $request->user()->district,
                'address' => $request->user()->address,
                'has_whatsapp' => true,
                'condition' => 'good',
            ]),
            'categories' => Catalog::categories(),
            'cities' => Catalog::cities(),
        ]);
    }

    public function store(ListingRequest $request)
    {
        $data = $request->validated();
        $uploads = $request->file('images', []);

        $stored = $this->processUploads($uploads);

        $listing = DB::transaction(function () use ($request, $data, $stored) {
            $requiresApproval = config('marketplace.require_approval');

            $listing = Listing::query()->create([
                ...collect($data)->only([
                    'title', 'category_id', 'city_id', 'price', 'is_negotiable', 'condition', 'description',
                    'district', 'contact_name', 'contact_phone', 'contact_email', 'has_whatsapp', 'address',
                ])->all(),
                'seller_id' => $request->user()->id,
                'currency' => config('marketplace.currency'),
                'status' => $requiresApproval ? 'pending' : 'active',
                'published_at' => $requiresApproval ? null : now(),
                'expires_at' => $requiresApproval ? null : now()->addDays(config('marketplace.listing_lifetime_days')),
            ]);

            $this->attachImages($listing, $stored);

            return $listing;
        });

        $this->rememberProfileDefaults($request, $data);

        return redirect()->route('dashboard')->with('status', $listing->status === 'pending' ? 'listing_pending' : 'listing_published');
    }

    public function edit(Request $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);

        return view('listings.form', [
            'listing' => $listing,
            'categories' => Catalog::categories(),
            'cities' => Catalog::cities(),
        ]);
    }

    public function update(ListingRequest $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);
        abort_if(in_array($listing->status, ['sold', 'removed'], true), 403);

        $data = $request->validated();
        $remove = collect($data['remove_images'] ?? [])->map(fn ($id) => (int) $id);
        $keep = $listing->images->reject(fn (ListingImage $img) => $remove->contains($img->id));
        $uploads = $request->file('images', []);

        if ($keep->count() + count($uploads) < 1) {
            throw ValidationException::withMessages(['images' => __('validation.msg.images_required')]);
        }
        if ($keep->count() + count($uploads) > config('marketplace.max_images')) {
            throw ValidationException::withMessages(['images' => __('validation.max.array', ['attribute' => __('validation.attributes.images'), 'max' => config('marketplace.max_images')])]);
        }

        $stored = $this->processUploads($uploads);
        $removedImages = $listing->images->filter(fn (ListingImage $img) => $remove->contains($img->id));

        DB::transaction(function () use ($listing, $data, $stored, $removedImages) {
            $listing->fill(collect($data)->only([
                'title', 'category_id', 'city_id', 'price', 'is_negotiable', 'condition', 'description',
                'district', 'contact_name', 'contact_phone', 'contact_email', 'has_whatsapp', 'address',
            ])->all());

            // With approval switched on, an edit sends a live listing back to the queue.
            if (config('marketplace.require_approval') && in_array($listing->status, ['active', 'rejected'], true)) {
                $listing->status = 'pending';
            } elseif ($listing->status === 'rejected') {
                $listing->status = 'active';
                $listing->rejection_reason = null;
                $listing->published_at ??= now();
                $listing->expires_at ??= now()->addDays(config('marketplace.listing_lifetime_days'));
            }
            $listing->save();

            ListingImage::query()->whereIn('id', $removedImages->pluck('id'))->delete();
            $this->attachImages($listing, $stored, (int) ($data['cover_id'] ?? 0));
        });

        $this->images->delete(...$removedImages->flatMap(fn ($img) => [$img->path, $img->thumb_path])->all());

        return redirect()->route('dashboard')->with('status', 'listing_updated');
    }

    public function sold(Request $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);
        abort_unless($listing->status === 'active', 422);

        $listing->update(['status' => 'sold', 'sold_at' => now()]);

        return back()->with('status', 'listing_sold');
    }

    public function renew(Request $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);
        abort_unless(in_array($listing->status, ['active', 'expired'], true), 422);

        $listing->update([
            'status' => 'active',
            'published_at' => now(), // bumps it back to the top
            'expires_at' => now()->addDays(config('marketplace.listing_lifetime_days')),
            'renew_count' => $listing->renew_count + 1,
        ]);

        return back()->with('status', 'listing_renewed');
    }

    /** Soft delete: the row, its images and its analytics stay for history. */
    public function destroy(Request $request, Listing $listing)
    {
        $this->authorizeOwner($request, $listing);

        $listing->update(['status' => 'removed']);
        $listing->delete();

        return redirect()->route('dashboard')->with('status', 'listing_removed');
    }

    private function authorizeOwner(Request $request, Listing $listing): void
    {
        abort_unless($listing->isOwnedBy($request->user()), 404);
    }

    /** @return list<array{path: string, thumb_path: string, width: int, height: int}> */
    private function processUploads(array $uploads): array
    {
        $stored = [];

        try {
            foreach ($uploads as $file) {
                $stored[] = $this->images->store($file);
            }
        } catch (RuntimeException $e) {
            foreach ($stored as $done) {
                $this->images->delete($done['path'], $done['thumb_path']);
            }

            throw ValidationException::withMessages(['images' => __('validation.msg.image_unreadable')]);
        }

        return $stored;
    }

    private function attachImages(Listing $listing, array $stored, int $coverId = 0): void
    {
        $order = (int) $listing->images()->max('sort_order');
        foreach ($stored as $info) {
            ListingImage::query()->create([...$info, 'listing_id' => $listing->id, 'sort_order' => ++$order]);
        }

        $images = $listing->images()->get();
        if ($coverId && $images->contains('id', $coverId)) {
            $images = $images->sortBy(fn ($img) => $img->id === $coverId ? -1 : $img->sort_order)->values();
        }
        foreach ($images as $i => $img) {
            if ($img->sort_order !== $i) {
                $img->update(['sort_order' => $i]);
            }
        }

        $cover = $images->first();
        $listing->forceFill([
            'cover_path' => $cover?->path,
            'cover_thumb_path' => $cover?->thumb_path,
            'cover_width' => $cover?->width,
            'cover_height' => $cover?->height,
            'images_count' => $images->count(),
        ])->saveQuietly();
    }

    /** Remember the contact details so the next listing is pre-filled. */
    private function rememberProfileDefaults(Request $request, array $data): void
    {
        $user = $request->user();
        $phoneFree = ! $user->phone && ! User::query()->where('phone', $data['contact_phone'])->exists();

        $user->fill(array_filter([
            'phone' => $phoneFree ? $data['contact_phone'] : null,
            'city_id' => $user->city_id ?: $data['city_id'],
            'district' => $user->district ?: ($data['district'] ?? null),
            'address' => $user->address ?: ($data['address'] ?? null),
        ]))->save();
    }
}

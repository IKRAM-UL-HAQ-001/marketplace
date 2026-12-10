<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Support\MarketplaceImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    private const CONDITIONS = ['new', 'like_new', 'good', 'fair', 'for_parts'];

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'categoryId' => ['nullable', 'string', 'max:120'],
            'subcategoryId' => ['nullable', 'string', 'max:120'],
            'minPrice' => ['nullable', 'numeric', 'min:0'],
            'maxPrice' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($request->filled('minPrice'), ['gte:minPrice']),
            ],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'city' => ['nullable', 'string', 'max:120'],
            'area' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radiusKm' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'sortBy' => ['nullable', Rule::in(['recent', 'price_asc', 'price_desc', 'distance'])],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = $this->publicProducts();
        $this->applyFilters($query, $validated);

        return ProductResource::collection(
            $query->paginate($validated['perPage'] ?? 20)->withQueryString(),
        );
    }

    public function search(Request $request): AnonymousResourceCollection
    {
        return $this->index($request);
    }

    public function nearby(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radiusKm' => ['nullable', 'numeric', 'min:1', 'max:500'],
        ]);

        return $this->index($request);
    }

    public function categoryProducts(Request $request, string $category): AnonymousResourceCollection
    {
        $categoryModel = Category::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->where('id', $category)
                ->orWhere('slug', $category))
            ->firstOrFail();

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'minPrice' => ['nullable', 'numeric', 'min:0'],
            'maxPrice' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::when($request->filled('minPrice'), ['gte:minPrice']),
            ],
            'condition' => ['nullable', Rule::in(self::CONDITIONS)],
            'sortBy' => ['nullable', Rule::in(['recent', 'price_asc', 'price_desc'])],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = $this->publicProducts()
            ->where(function (Builder $query) use ($categoryModel): void {
                $query->where('category_id', $categoryModel->id);

                if ($categoryModel->parent_id === null) {
                    $query->orWhereIn(
                        'subcategory_id',
                        $categoryModel->children()->select('id'),
                    );
                }
            });
        $this->applyFilters($query, $validated);

        return ProductResource::collection(
            $query->paginate($validated['perPage'] ?? 20)->withQueryString(),
        );
    }

    public function myProducts(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['draft', 'pending', 'active', 'sold', 'rejected'])],
            'perPage' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Product::query()
            ->with(['seller', 'category'])
            ->where('seller_id', $request->user()->id)
            ->latest();

        if (isset($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return ProductResource::collection(
            $query->paginate($validated['perPage'] ?? 20)->withQueryString(),
        );
    }

    public function store(Request $request): JsonResponse
    {
        $this->normalizeProductInput($request);
        $validated = $request->validate($this->productRules());
        $this->validateOwnedImages($validated['images'] ?? [], (int) $request->user()->id);
        $this->validateSubcategory($validated);
        $this->validatePrices($validated);

        $product = Product::query()->create([
            ...$validated,
            'seller_id' => $request->user()->id,
            'images' => $validated['images'] ?? [],
            'status' => ($validated['status'] ?? 'active') === 'draft'
                ? 'draft'
                : 'pending',
        ]);

        return (new ProductResource($product->load(['seller', 'category'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Product $product): ProductResource
    {
        abort_unless(
            $product->status === 'active' || $product->seller_id === $request->user()?->id,
            404,
        );

        if ($product->seller_id !== $request->user()?->id) {
            $product->increment('views');
        }

        return new ProductResource($product->load(['seller', 'category']));
    }

    public function update(Request $request, Product $product): ProductResource
    {
        abort_unless($product->seller_id === $request->user()->id, 403);

        $this->normalizeProductInput($request);
        $validated = $request->validate($this->productRules(true));
        $this->validateOwnedImages($validated['images'] ?? [], (int) $request->user()->id);
        $this->validateSubcategory($validated, $product);
        $this->validatePrices($validated, $product);
        $product->update([
            ...$validated,
            'status' => $product->status === 'active' ? 'pending' : $product->status,
        ]);

        return new ProductResource($product->refresh()->load(['seller', 'category']));
    }

    public function publish(Request $request, Product $product): ProductResource
    {
        abort_unless($product->seller_id === $request->user()->id, 403);
        abort_unless(
            in_array($product->status, ['draft', 'rejected'], true),
            422,
            'Only draft or rejected listings can be submitted for review.',
        );
        $product->update(['status' => 'pending']);

        return new ProductResource($product->refresh()->load(['seller', 'category']));
    }

    public function approve(Request $request, Product $product): ProductResource
    {
        abort_unless($request->user()->is_admin, 403);
        abort_unless($product->status === 'pending', 422, 'Only pending listings can be approved.');
        $product->update(['status' => 'active']);

        return new ProductResource($product->refresh()->load(['seller', 'category']));
    }

    public function reject(Request $request, Product $product): ProductResource
    {
        abort_unless($request->user()->is_admin, 403);
        abort_unless($product->status === 'pending', 422, 'Only pending listings can be rejected.');
        $product->update(['status' => 'rejected']);

        return new ProductResource($product->refresh()->load(['seller', 'category']));
    }

    public function markSold(Request $request, Product $product): ProductResource
    {
        abort_unless($product->seller_id === $request->user()->id, 403);
        abort_if($product->status !== 'active', 422, 'Only active listings can be marked sold.');
        $product->update(['status' => 'sold']);

        return new ProductResource($product->refresh()->load(['seller', 'category']));
    }

    public function destroy(Request $request, Product $product): Response
    {
        abort_unless($product->seller_id === $request->user()->id, 403);
        $product->favorites()->delete();
        $product->delete();

        return response()->noContent();
    }

    private function publicProducts(): Builder
    {
        return Product::query()
            ->with(['seller', 'category'])
            ->where('status', 'active');
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $builder) => $builder
                ->where('title', 'like', $term)
                ->orWhere('description', 'like', $term));
        }

        foreach (['categoryId' => 'category_id', 'subcategoryId' => 'subcategory_id'] as $filter => $column) {
            if (isset($filters[$filter])) {
                $query->where(function (Builder $builder) use ($column, $filters, $filter): void {
                    $builder->where($column, $filters[$filter]);
                    if ($column === 'category_id') {
                        $builder->orWhereHas('category', fn (Builder $category) => $category
                            ->where('slug', $filters[$filter]));
                    }
                });
            }
        }

        if (isset($filters['minPrice'])) {
            $query->where('price', '>=', $filters['minPrice']);
        }
        if (isset($filters['maxPrice'])) {
            $query->where('price', '<=', $filters['maxPrice']);
        }
        if (isset($filters['condition'])) {
            $query->where('condition', $filters['condition']);
        }
        foreach (['city', 'area'] as $location) {
            if (isset($filters[$location])) {
                $query->where($location, $filters[$location]);
            }
        }

        $hasCoordinates = isset($filters['latitude'], $filters['longitude']);
        if ($hasCoordinates && isset($filters['radiusKm'])) {
            $distance = 'ST_Distance_Sphere(POINT(longitude, latitude), POINT(?, ?))';
            $bindings = [$filters['longitude'], $filters['latitude']];
            $query->whereRaw($distance.' <= ?', [...$bindings, $filters['radiusKm'] * 1000]);
        }

        match ($filters['sortBy'] ?? 'recent') {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'distance' => $hasCoordinates
                ? $query->orderByRaw(
                    'ST_Distance_Sphere(POINT(longitude, latitude), POINT(?, ?))',
                    [$filters['longitude'], $filters['latitude']],
                )
                : $query->latest(),
            default => $query->latest(),
        };
    }

    private function productRules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'category_id' => [$required, 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => [$required, 'string', 'max:160'],
            'description' => [$required, 'string', 'max:10000'],
            'price' => [$required, 'numeric', 'min:0', 'max:9999999999.99'],
            'original_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'is_negotiable' => ['sometimes', 'boolean'],
            'condition' => [$required, Rule::in(self::CONDITIONS)],
            'images' => [$required, 'array', 'min:1', 'max:10'],
            'images.*' => ['required', 'string', 'max:255'],
            'city' => [$required, 'string', 'max:120'],
            'area' => [$required, 'string', 'max:120'],
            'latitude' => [$required, 'numeric', 'between:-90,90'],
            'longitude' => [$required, 'numeric', 'between:-180,180'],
            'status' => $partial
                ? ['prohibited']
                : ['sometimes', Rule::in(['draft', 'active'])],
        ];
    }

    private function normalizeProductInput(Request $request): void
    {
        foreach ([
            'categoryId' => 'category_id',
            'subcategoryId' => 'subcategory_id',
            'originalPrice' => 'original_price',
            'isNegotiable' => 'is_negotiable',
        ] as $camelCase => $snakeCase) {
            if ($request->exists($camelCase) && ! $request->exists($snakeCase)) {
                $request->merge([$snakeCase => $request->input($camelCase)]);
            }
        }
    }

    private function validateOwnedImages(array $images, int $userId): void
    {
        foreach ($images as $index => $path) {
            if (! MarketplaceImage::isOwnedUpload($path, $userId, 'products')) {
                throw ValidationException::withMessages([
                    "images.$index" => 'Choose an image uploaded through this account.',
                ]);
            }
        }
    }

    private function validateSubcategory(array $validated, ?Product $product = null): void
    {
        $categoryId = array_key_exists('category_id', $validated)
            ? $validated['category_id']
            : $product?->category_id;
        $subcategoryId = array_key_exists('subcategory_id', $validated)
            ? $validated['subcategory_id']
            : $product?->subcategory_id;

        if ($subcategoryId !== null && ! Category::query()
            ->whereKey($subcategoryId)
            ->where('parent_id', $categoryId)
            ->exists()) {
            throw ValidationException::withMessages([
                'subcategory_id' => 'The subcategory must belong to the selected category.',
            ]);
        }
    }

    private function validatePrices(array $validated, ?Product $product = null): void
    {
        $price = (float) (array_key_exists('price', $validated)
            ? $validated['price']
            : $product?->price);
        $originalPrice = array_key_exists('original_price', $validated)
            ? $validated['original_price']
            : $product?->original_price;

        if ($originalPrice !== null && (float) $originalPrice < $price) {
            throw ValidationException::withMessages([
                'original_price' => 'The original price must be greater than or equal to the price.',
            ]);
        }
    }
}

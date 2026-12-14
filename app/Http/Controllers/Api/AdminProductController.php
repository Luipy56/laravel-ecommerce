<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminProductResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\CaseInsensitiveLike;
use App\Support\CatalogLocale;
use App\Support\CatalogTranslationSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $perPage = max(1, min(100, (int) $request->get('per_page', 20)));
        $query = Product::query()->with(['category.translations', 'brand.translations', 'translations'])->orderByTranslatedName();

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->get('category_id'));
        }
        if ($request->filled('search')) {
            $term = CaseInsensitiveLike::containsPattern((string) $request->get('search'));
            $op = CaseInsensitiveLike::operator();
            $locales = CatalogLocale::searchMatchLocales();
            $query->where(function ($q) use ($term, $locales, $op) {
                $q->where('code', $op, $term)
                    ->orWhereHas('translations', fn ($t) => $t->whereIn('locale', $locales)->where('name', $op, $term));
            });
        }
        if ($request->has('is_active')) {
            $query->where('is_active', (bool) $request->boolean('is_active'));
        }

        $products = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => AdminProductResource::collection($products),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->input('competitor_url') === '') {
            $request->merge(['competitor_url' => null]);
        }
        if ($request->input('security_level') === '') {
            $request->merge(['security_level' => null]);
        }
        if ($request->input('discount_percent') === '' || $request->input('discount_percent') === null) {
            $request->merge(['discount_percent' => null]);
        }
        if ($request->input('brand_id') === '' || $request->input('brand_id') === null) {
            $request->merge(['brand_id' => null]);
        }
        if ($request->input('model') === '') {
            $request->merge(['model' => null]);
        }

        $validated = $request->validate([
            'category_id' => ['required', 'exists:product_categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'model' => ['nullable', 'string', 'max:255'],
            'variant_group_id' => ['nullable', 'exists:product_variant_groups,id'],
            'code' => ['nullable', 'string', 'max:50', 'unique:products,code'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'translations' => ['nullable', 'array'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'is_double_clutch' => ['boolean'],
            'has_card' => ['boolean'],
            'security_level' => ['nullable', 'string', 'in:standard,high,very_high'],
            'competitor_url' => ['nullable', 'string', 'max:2048', 'url'],
            'contains_keys' => ['boolean'],
            'included_keys_count' => [
                Rule::requiredIf(fn () => $request->boolean('contains_keys')),
                'nullable',
                'integer',
                'min:1',
                'max:65535',
            ],
            'is_extra_keys_available' => ['boolean'],
            'extra_key_unit_price' => ['nullable', 'numeric', 'min:0'],
            'requires_door_hand' => ['boolean'],
            'door_hand_admin_label' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'feature_ids' => ['nullable', 'array'],
            'feature_ids.*' => ['integer', 'exists:features,id'],
            'key_color_ids' => ['nullable', 'array'],
            'key_color_ids.*' => ['integer', 'exists:key_colors,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'image', 'max:10240'],
        ]);

        $validated = $this->normalizeIncludedKeysCount($validated);

        $defaults = [
            'is_double_clutch' => false,
            'has_card' => false,
            'contains_keys' => false,
            'included_keys_count' => null,
            'is_extra_keys_available' => false,
            'requires_door_hand' => false,
            'is_featured' => false,
            'is_trending' => false,
            'is_active' => true,
            'discount_percent' => null,
        ];
        $row = array_merge($defaults, collect($validated)->except(['feature_ids', 'key_color_ids', 'images', 'name', 'description', 'translations'])->all());
        if (! array_key_exists('discount_percent', $row) || $row['discount_percent'] === '' || $row['discount_percent'] === null) {
            $row['discount_percent'] = null;
        }
        $product = Product::create($row);
        $byLocale = ['ca' => ['name' => $validated['name'], 'description' => $validated['description'] ?? null]];
        if (is_array($request->input('translations'))) {
            foreach ($request->input('translations') as $loc => $payload) {
                if (in_array((string) $loc, CatalogLocale::SUPPORTED, true) && is_array($payload)) {
                    $byLocale[(string) $loc] = array_merge($byLocale[(string) $loc] ?? [], $payload);
                }
            }
        }
        CatalogTranslationSync::syncProductTranslations($product, $byLocale);
        $product->features()->sync($validated['feature_ids'] ?? []);
        $this->syncKeyColorIds($product, $validated['key_color_ids'] ?? []);

        if ($request->hasFile('images')) {
            $this->storeProductImages($product, $request->file('images'));
        }

        return response()->json([
            'success' => true,
            'data' => new AdminProductResource($product->load(['category.translations', 'brand.translations', 'features.featureName.translations', 'keyColors.translations', 'translations', 'images'])),
        ], 201);
    }

    public function storeImages(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['required', 'file', 'image', 'max:10240'],
        ]);

        $this->storeProductImages($product, $validated['images']);

        return response()->json([
            'success' => true,
            'data' => new AdminProductResource($product->load(['category.translations', 'brand.translations', 'features.featureName.translations', 'keyColors.translations', 'translations', 'images'])),
        ]);
    }

    public function destroyImage(Product $product, ProductImage $productImage): JsonResponse
    {
        if ($productImage->product_id !== $product->id) {
            abort(404);
        }
        $productImage->update(['is_active' => false]);

        return response()->json(['success' => true]);
    }

    /**
     * Persist gallery order. First id becomes sort_order 1 (primary / storefront first).
     */
    public function reorderImages(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'image_ids' => ['required', 'array', 'min:1'],
            'image_ids.*' => ['integer', 'distinct'],
        ]);

        $activeIds = ProductImage::query()
            ->where('product_id', $product->id)
            ->where('is_active', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $requested = collect($validated['image_ids'])->map(fn ($id) => (int) $id)->values()->all();
        $sortedRequested = collect($requested)->sort()->values()->all();

        if ($sortedRequested !== $activeIds) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid image_ids for this product.',
                'errors' => [
                    'image_ids' => ['Must list every active image for this product exactly once.'],
                ],
            ], 422);
        }

        foreach ($requested as $index => $imageId) {
            ProductImage::query()
                ->where('id', $imageId)
                ->where('product_id', $product->id)
                ->update(['sort_order' => $index + 1]);
        }

        return response()->json([
            'success' => true,
            'data' => new AdminProductResource($product->load(['category.translations', 'brand.translations', 'features.featureName.translations', 'keyColors.translations', 'translations', 'images'])),
        ]);
    }

    private function storeProductImages(Product $product, array $files): void
    {
        $maxSort = (int) ProductImage::where('product_id', $product->id)->max('sort_order');
        foreach ($files as $file) {
            $maxSort++;
            $path = $file->store('products/'.$product->id, 'uploads');
            ProductImage::create([
                'product_id' => $product->id,
                'storage_path' => $path,
                'filename' => $file->getClientOriginalName(),
                'size_bytes' => $file->getSize(),
                'checksum' => null,
                'content_type' => $file->getMimeType(),
                'sort_order' => $maxSort,
                'is_active' => true,
            ]);
        }
    }

    /**
     * When contains_keys is off, force included_keys_count to null.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeIncludedKeysCount(array $validated): array
    {
        if (! ($validated['contains_keys'] ?? false)) {
            $validated['included_keys_count'] = null;
        } elseif (array_key_exists('included_keys_count', $validated) && $validated['included_keys_count'] !== null) {
            $validated['included_keys_count'] = (int) $validated['included_keys_count'];
        }

        return $validated;
    }

    /** @param  list<int|string>  $ids */
    private function syncKeyColorIds(Product $product, array $ids): void
    {
        $sync = [];
        foreach (array_values(array_unique(array_map('intval', $ids))) as $i => $id) {
            if ($id > 0) {
                $sync[$id] = ['sort_order' => $i];
            }
        }
        $product->keyColors()->sync($sync);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['category.translations', 'brand.translations', 'features.featureName.translations', 'keyColors.translations', 'translations', 'images']);

        return response()->json([
            'success' => true,
            'data' => new AdminProductResource($product),
        ]);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        if ($request->input('competitor_url') === '') {
            $request->merge(['competitor_url' => null]);
        }
        if ($request->input('security_level') === '') {
            $request->merge(['security_level' => null]);
        }
        if ($request->input('discount_percent') === '' || $request->input('discount_percent') === null) {
            $request->merge(['discount_percent' => null]);
        }
        if ($request->input('brand_id') === '' || $request->input('brand_id') === null) {
            $request->merge(['brand_id' => null]);
        }
        if ($request->input('model') === '') {
            $request->merge(['model' => null]);
        }

        $validated = $request->validate([
            'category_id' => ['required', 'exists:product_categories,id'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'model' => ['nullable', 'string', 'max:255'],
            'variant_group_id' => ['nullable', 'exists:product_variant_groups,id'],
            'code' => ['nullable', 'string', 'max:50', 'unique:products,code,'.$product->id],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'translations' => ['nullable', 'array'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'is_double_clutch' => ['boolean'],
            'has_card' => ['boolean'],
            'security_level' => ['nullable', 'string', 'in:standard,high,very_high'],
            'competitor_url' => ['nullable', 'string', 'max:2048', 'url'],
            'contains_keys' => ['boolean'],
            'included_keys_count' => [
                Rule::requiredIf(fn () => $request->boolean('contains_keys')),
                'nullable',
                'integer',
                'min:1',
                'max:65535',
            ],
            'is_extra_keys_available' => ['boolean'],
            'extra_key_unit_price' => ['nullable', 'numeric', 'min:0'],
            'requires_door_hand' => ['boolean'],
            'door_hand_admin_label' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
            'feature_ids' => ['nullable', 'array'],
            'feature_ids.*' => ['integer', 'exists:features,id'],
            'key_color_ids' => ['nullable', 'array'],
            'key_color_ids.*' => ['integer', 'exists:key_colors,id'],
        ]);

        $validated = $this->normalizeIncludedKeysCount($validated);

        $product->update(collect($validated)->except(['feature_ids', 'key_color_ids', 'name', 'description', 'translations'])->all());
        $byLocale = ['ca' => ['name' => $validated['name'], 'description' => $validated['description'] ?? null]];
        if (is_array($request->input('translations'))) {
            foreach ($request->input('translations') as $loc => $payload) {
                if (in_array((string) $loc, CatalogLocale::SUPPORTED, true) && is_array($payload)) {
                    $byLocale[(string) $loc] = array_merge($byLocale[(string) $loc] ?? [], $payload);
                }
            }
        }
        CatalogTranslationSync::syncProductTranslations($product, $byLocale);
        $product->features()->sync($validated['feature_ids'] ?? []);
        $this->syncKeyColorIds($product, $validated['key_color_ids'] ?? []);

        return response()->json([
            'success' => true,
            'data' => new AdminProductResource($product->fresh()->load(['category.translations', 'brand.translations', 'features.featureName.translations', 'keyColors.translations', 'translations', 'images'])),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->update(['is_active' => false]);

        return response()->json(['success' => true]);
    }
}

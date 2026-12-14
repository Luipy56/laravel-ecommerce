<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdminPackResource;
use App\Models\Pack;
use App\Models\PackImage;
use App\Models\PackItem;
use App\Support\CaseInsensitiveLike;
use App\Support\CatalogLocale;
use App\Support\CatalogTranslationSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPackController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Pack::query()->withCount('packItems')->with('translations')->orderByTranslatedName();

        if ($request->filled('search')) {
            $term = CaseInsensitiveLike::containsPattern($request->string('search')->trim()->toString());
            $op = CaseInsensitiveLike::operator();
            $locales = CatalogLocale::searchMatchLocales();
            $query->where(function ($q) use ($term, $locales, $op) {
                $q->whereHas('translations', fn ($t) => $t->whereIn('locale', $locales)->where(function ($x) use ($term, $op) {
                    $x->where('name', $op, $term)->orWhere('description', $op, $term);
                }));
            });
        }
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
        if ($request->has('is_trending')) {
            $query->where('is_trending', $request->boolean('is_trending'));
        }

        $perPage = max(1, min(100, (int) $request->get('per_page', 20)));
        $packs = $query->paginate($perPage);

        $data = $packs->getCollection()->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'description' => $p->description,
            'price' => (float) $p->price,
            'is_trending' => (bool) $p->is_trending,
            'is_active' => (bool) $p->is_active,
            'pack_items_count' => $p->pack_items_count ?? 0,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $packs->currentPage(),
                'last_page' => $packs->lastPage(),
                'per_page' => $packs->perPage(),
                'total' => $packs->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if ($request->input('discount_percent') === '' || $request->input('discount_percent') === null) {
            $request->merge(['discount_percent' => null]);
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'translations' => ['nullable', 'array'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_trending' => ['boolean'],
            'is_active' => ['boolean'],
            'contains_keys' => ['boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'key_color_ids' => ['nullable', 'array'],
            'key_color_ids.*' => ['integer', 'exists:key_colors,id'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'image', 'max:10240'],
        ]);
        if (! array_key_exists('discount_percent', $validated) || $validated['discount_percent'] === '' || $validated['discount_percent'] === null) {
            $validated['discount_percent'] = null;
        }

        $defaults = ['is_trending' => false, 'is_active' => true, 'contains_keys' => false];
        $pack = Pack::create(array_merge($defaults, collect($validated)->except(['product_ids', 'key_color_ids', 'images', 'name', 'description', 'translations'])->all()));

        $by = ['ca' => ['name' => $validated['name'], 'description' => $validated['description'] ?? null]];
        if (is_array($request->input('translations'))) {
            foreach ($request->input('translations') as $loc => $payload) {
                if (in_array((string) $loc, CatalogLocale::SUPPORTED, true) && is_array($payload)) {
                    $by[(string) $loc] = array_merge($by[(string) $loc] ?? [], $payload);
                }
            }
        }
        CatalogTranslationSync::syncPackTranslations($pack, $by);

        $this->syncPackItems($pack, $validated['product_ids'] ?? []);
        $this->syncKeyColorIds($pack, $validated['key_color_ids'] ?? []);

        if ($request->hasFile('images')) {
            $this->storePackImages($pack, $request->file('images'));
        }

        return response()->json([
            'success' => true,
            'data' => new AdminPackResource($pack->load(['packItems.product.category.translations', 'packItems.product.translations', 'keyColors.translations', 'images', 'translations'])),
        ], 201);
    }

    public function show(Pack $pack): JsonResponse
    {
        $pack->load(['packItems.product.category.translations', 'packItems.product.translations', 'packItems.product.images', 'keyColors.translations', 'images', 'translations']);

        return response()->json([
            'success' => true,
            'data' => new AdminPackResource($pack),
        ]);
    }

    public function update(Request $request, Pack $pack): JsonResponse
    {
        if ($request->input('discount_percent') === '' || $request->input('discount_percent') === null) {
            $request->merge(['discount_percent' => null]);
        }
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'translations' => ['nullable', 'array'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_trending' => ['boolean'],
            'is_active' => ['boolean'],
            'contains_keys' => ['boolean'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'key_color_ids' => ['nullable', 'array'],
            'key_color_ids.*' => ['integer', 'exists:key_colors,id'],
        ]);
        if (! array_key_exists('discount_percent', $validated) || $validated['discount_percent'] === '' || $validated['discount_percent'] === null) {
            $validated['discount_percent'] = null;
        }

        $pack->update(collect($validated)->except(['product_ids', 'key_color_ids', 'name', 'description', 'translations'])->all());
        $by = ['ca' => ['name' => $validated['name'], 'description' => $validated['description'] ?? null]];
        if (is_array($request->input('translations'))) {
            foreach ($request->input('translations') as $loc => $payload) {
                if (in_array((string) $loc, CatalogLocale::SUPPORTED, true) && is_array($payload)) {
                    $by[(string) $loc] = array_merge($by[(string) $loc] ?? [], $payload);
                }
            }
        }
        CatalogTranslationSync::syncPackTranslations($pack, $by);
        $this->syncPackItems($pack, $validated['product_ids'] ?? []);
        $this->syncKeyColorIds($pack, $validated['key_color_ids'] ?? []);

        return response()->json([
            'success' => true,
            'data' => new AdminPackResource($pack->fresh()->load(['packItems.product.category.translations', 'packItems.product.translations', 'keyColors.translations', 'images', 'translations'])),
        ]);
    }

    public function storeImages(Request $request, Pack $pack): JsonResponse
    {
        $validated = $request->validate([
            'images' => ['required', 'array'],
            'images.*' => ['required', 'file', 'image', 'max:10240'],
        ]);

        $this->storePackImages($pack, $validated['images']);

        return response()->json([
            'success' => true,
            'data' => new AdminPackResource($pack->load(['packItems.product', 'keyColors.translations', 'images', 'translations'])),
        ]);
    }

    public function destroyImage(Pack $pack, PackImage $packImage): JsonResponse
    {
        if ($packImage->pack_id !== $pack->id) {
            abort(404);
        }
        $packImage->update(['is_active' => false]);

        return response()->json(['success' => true]);
    }

    /**
     * Persist gallery order. First id becomes sort_order 1 (primary / storefront first).
     */
    public function reorderImages(Request $request, Pack $pack): JsonResponse
    {
        $validated = $request->validate([
            'image_ids' => ['required', 'array', 'min:1'],
            'image_ids.*' => ['integer', 'distinct'],
        ]);

        $activeIds = PackImage::query()
            ->where('pack_id', $pack->id)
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
                'message' => 'Invalid image_ids for this pack.',
                'errors' => [
                    'image_ids' => ['Must list every active image for this pack exactly once.'],
                ],
            ], 422);
        }

        foreach ($requested as $index => $imageId) {
            PackImage::query()
                ->where('id', $imageId)
                ->where('pack_id', $pack->id)
                ->update(['sort_order' => $index + 1]);
        }

        return response()->json([
            'success' => true,
            'data' => new AdminPackResource($pack->load(['packItems.product', 'keyColors.translations', 'images', 'translations'])),
        ]);
    }

    private function storePackImages(Pack $pack, array $files): void
    {
        $maxSort = (int) PackImage::where('pack_id', $pack->id)->max('sort_order');
        foreach ($files as $file) {
            $maxSort++;
            $path = $file->store('packs/'.$pack->id, 'uploads');
            PackImage::create([
                'pack_id' => $pack->id,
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

    public function destroy(Pack $pack): JsonResponse
    {
        $pack->update(['is_active' => false]);

        return response()->json(['success' => true]);
    }

    private function syncPackItems(Pack $pack, array $productIds): void
    {
        $pack->packItems()->delete();
        foreach (array_unique($productIds) as $productId) {
            PackItem::create([
                'pack_id' => $pack->id,
                'product_id' => $productId,
                'is_active' => true,
            ]);
        }
    }

    /** @param  list<int|string>  $ids */
    private function syncKeyColorIds(Pack $pack, array $ids): void
    {
        $sync = [];
        foreach (array_values(array_unique(array_map('intval', $ids))) as $i => $id) {
            if ($id > 0) {
                $sync[$id] = ['sort_order' => $i];
            }
        }
        $pack->keyColors()->sync($sync);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Support\CaseInsensitiveLike;
use App\Support\CatalogLocale;
use App\Support\CatalogTranslationSync;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminBrandController extends Controller
{
    /**
     * List brands for admin. Query params: search (optional), is_active (optional).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Brand::query()->with('translations')->orderByTranslatedName();

        if ($request->filled('search')) {
            $term = CaseInsensitiveLike::containsPattern($request->string('search')->trim()->toString());
            $op = CaseInsensitiveLike::operator();
            $locales = CatalogLocale::searchMatchLocales();
            $query->where(function ($q) use ($term, $locales, $op) {
                $q->where('code', $op, $term)
                    ->orWhereHas('translations', fn ($t) => $t->whereIn('locale', $locales)->where('name', $op, $term));
            });
        }
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $perPage = max(1, min(100, (int) $request->get('per_page', 20)));
        $brands = $query->paginate($perPage);
        $data = $brands->getCollection()->map(fn (Brand $b) => [
            'id' => $b->id,
            'code' => $b->code,
            'name' => $b->name,
            'is_active' => (bool) $b->is_active,
        ])->values()->all();

        return response()->json([
            'success' => true,
            'data' => $data,
            'meta' => [
                'current_page' => $brands->currentPage(),
                'last_page' => $brands->lastPage(),
                'per_page' => $brands->perPage(),
                'total' => $brands->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:brands,code'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'translations' => ['nullable', 'array'],
        ]);
        $validated['is_active'] = $validated['is_active'] ?? true;
        $brand = Brand::create([
            'code' => $validated['code'] ?? null,
            'is_active' => $validated['is_active'],
        ]);
        $by = ['ca' => ['name' => $validated['name']]];
        if (is_array($request->input('translations'))) {
            foreach ($request->input('translations') as $loc => $payload) {
                if (in_array((string) $loc, CatalogLocale::SUPPORTED, true) && is_array($payload)) {
                    $by[(string) $loc] = array_merge($by[(string) $loc] ?? [], $payload);
                }
            }
        }
        CatalogTranslationSync::syncBrandTranslations($brand, $by);

        return response()->json(['success' => true, 'data' => $this->brandToArray($brand->fresh()->load('translations'))], 201);
    }

    public function show(Brand $brand): JsonResponse
    {
        $brand->load('translations');

        return response()->json([
            'success' => true,
            'data' => $this->brandToArray($brand),
        ]);
    }

    public function update(Request $request, Brand $brand): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50', 'unique:brands,code,'.$brand->id],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'translations' => ['nullable', 'array'],
        ]);
        $brand->update([
            'code' => array_key_exists('code', $validated) ? ($validated['code'] ?: null) : $brand->code,
            'is_active' => $validated['is_active'] ?? $brand->is_active,
        ]);
        $by = ['ca' => ['name' => $validated['name']]];
        if (is_array($request->input('translations'))) {
            foreach ($request->input('translations') as $loc => $payload) {
                if (in_array((string) $loc, CatalogLocale::SUPPORTED, true) && is_array($payload)) {
                    $by[(string) $loc] = array_merge($by[(string) $loc] ?? [], $payload);
                }
            }
        }
        CatalogTranslationSync::syncBrandTranslations($brand, $by);

        return response()->json(['success' => true, 'data' => $this->brandToArray($brand->fresh()->load('translations'))]);
    }

    public function destroy(Brand $brand): JsonResponse
    {
        $brand->update(['is_active' => false]);

        return response()->json(['success' => true]);
    }

    private function brandToArray(Brand $b): array
    {
        return [
            'id' => $b->id,
            'code' => $b->code,
            'name' => $b->name,
            'is_active' => (bool) $b->is_active,
            'translations' => $b->relationLoaded('translations')
                ? $b->translations->keyBy('locale')->map(fn ($t) => ['name' => $t->name])->all()
                : [],
        ];
    }
}

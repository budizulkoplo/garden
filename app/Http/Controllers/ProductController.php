<?php

namespace App\Http\Controllers;

use App\Models\InventoryMovement;
use App\Models\Ingredient;
use App\Models\PosPreOrderItem;
use App\Models\PosSaleItem;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('modules.products', [
            'pageTitle' => 'Produk & Stok',
            'products' => Product::query()->with(['category', 'ingredients'])->latest()->get(),
            'categories' => ProductCategory::query()->orderBy('name')->get(),
            'ingredients' => Ingredient::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $skuRules = ['nullable', 'string', 'max:80'];
        if (filled($request->input('sku'))) {
            $skuRules[] = Rule::unique('products', 'sku')
                ->where('company_unit_id', session('company_unit_id'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => $skuRules,
            'category_name' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'unit' => ['required', 'string', 'max:30'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'opening_stock' => ['nullable', 'numeric', 'decimal:0,3', 'min:0'],
            'minimum_stock' => ['nullable', 'numeric', 'decimal:0,3', 'min:0'],
            'track_stock' => ['nullable', 'boolean'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.ingredient_id' => [
                'required',
                'integer',
                Rule::exists('ingredients', 'id')->where('company_unit_id', session('company_unit_id')),
            ],
            'ingredients.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:99999999999.999'],
        ]);

        $this->ensureUniqueIngredients($validated['ingredients'] ?? []);
        $imagePath = $request->file('image')?->store('products', 'public');
        $isRecipe = ! empty($validated['ingredients']);
        if ($isRecipe && ! (bool) ($validated['track_stock'] ?? true)) {
            throw ValidationException::withMessages([
                'track_stock' => 'Pelacakan stok wajib aktif untuk produk dengan resep bahan baku.',
            ]);
        }
        if ($isRecipe && (float) ($validated['opening_stock'] ?? 0) > 0) {
            throw ValidationException::withMessages([
                'opening_stock' => 'Produk resep mengambil bahan baku saat terjual. Stok awal produk tidak perlu diisi.',
            ]);
        }

        DB::transaction(function () use ($validated, $isRecipe, $imagePath) {
            $category = filled($validated['category_name'] ?? null)
                ? ProductCategory::query()->firstOrCreate(['name' => trim($validated['category_name'])])
                : null;
            $openingStock = $isRecipe ? 0 : (float) ($validated['opening_stock'] ?? 0);
            $sku = trim($validated['sku'] ?? '');
            $recipeCost = $this->calculateRecipeCost($validated['ingredients'] ?? []);

            if ($sku === '') {
                do {
                    $sku = 'SKU-' . session('company_unit_id') . '-' . Str::upper(Str::random(8));
                } while (Product::query()->where('sku', $sku)->exists());
            }

            $product = Product::query()->create([
                'product_category_id' => $category?->id,
                'sku' => $sku,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'image_path' => $imagePath,
                'unit' => $validated['unit'],
                'cost_price' => $isRecipe ? $recipeCost : ($validated['cost_price'] ?? 0),
                'selling_price' => $validated['selling_price'],
                'stock' => $openingStock,
                'minimum_stock' => $validated['minimum_stock'] ?? 0,
                'track_stock' => (bool) ($validated['track_stock'] ?? true),
                'is_active' => true,
            ]);

            $this->syncRecipe($product, $validated['ingredients'] ?? []);

            if ($openingStock > 0) {
                InventoryMovement::query()->create([
                    'product_id' => $product->id,
                    'user_id' => session('user_id'),
                    'type' => 'opening',
                    'quantity' => $openingStock,
                    'notes' => 'Stok awal produk',
                ]);
            }
        });

        return back()->with('success', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_name' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'unit' => ['required', 'string', 'max:30'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'minimum_stock' => ['nullable', 'numeric', 'decimal:0,3', 'min:0'],
            'is_active' => ['required', 'boolean'],
            'track_stock' => ['required', 'boolean'],
            'ingredients' => ['nullable', 'array'],
            'ingredients.*.ingredient_id' => [
                'required',
                'integer',
                Rule::exists('ingredients', 'id')->where('company_unit_id', session('company_unit_id')),
            ],
            'ingredients.*.quantity' => ['required', 'numeric', 'decimal:0,3', 'gt:0', 'max:99999999999.999'],
        ]);

        $this->ensureUniqueIngredients($validated['ingredients'] ?? []);
        $oldImagePath = $product->image_path;
        $newImagePath = $request->file('image')?->store('products', 'public');
        $isRecipe = ! empty($validated['ingredients']);
        if ($isRecipe && ! (bool) $validated['track_stock']) {
            throw ValidationException::withMessages([
                'track_stock' => 'Pelacakan stok wajib aktif untuk produk dengan resep bahan baku.',
            ]);
        }
        if ($isRecipe && (float) $product->stock > 0) {
            throw ValidationException::withMessages([
                'ingredients' => 'Stok langsung produk masih tersedia. Habiskan atau sesuaikan stok sebelum mengubahnya menjadi produk resep.',
            ]);
        }

        DB::transaction(function () use ($validated, $product, $isRecipe, $newImagePath) {
            $category = filled($validated['category_name'] ?? null)
                ? ProductCategory::query()->firstOrCreate(['name' => trim($validated['category_name'])])
                : null;
            $recipeCost = $this->calculateRecipeCost($validated['ingredients'] ?? []);

            $product->update([
                'product_category_id' => $category?->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'image_path' => $newImagePath ?: $product->image_path,
                'unit' => $validated['unit'],
                'cost_price' => $isRecipe ? $recipeCost : ($validated['cost_price'] ?? 0),
                'selling_price' => $validated['selling_price'],
                'minimum_stock' => $validated['minimum_stock'] ?? 0,
                'track_stock' => (bool) $validated['track_stock'],
                'is_active' => (bool) $validated['is_active'],
            ]);

            $this->syncRecipe($product, $validated['ingredients'] ?? []);
        });

        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return back()->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (
            (float) $product->stock > 0
            || $product->movements()->exists()
            || PosSaleItem::query()->where('product_id', $product->id)->exists()
            || PosPreOrderItem::query()->where('product_id', $product->id)->exists()
        ) {
            return back()->with('error', 'Produk yang memiliki stok atau riwayat transaksi tidak dapat dihapus. Nonaktifkan produk sebagai gantinya.');
        }

        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    public function adjustStock(Request $request, Product $product): RedirectResponse
    {
        abort_if($product->ingredients()->exists(), 422, 'Stok produk resep dihitung dari ketersediaan bahan baku.');
        abort_unless($product->track_stock, 422, 'Produk ini tidak menggunakan pelacakan stok.');

        $validated = $request->validate([
            'stock' => ['required', 'numeric', 'decimal:0,3', 'min:0'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $product) {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $difference = (float) $validated['stock'] - (float) $lockedProduct->stock;

            if ($difference === 0.0) {
                return;
            }

            $lockedProduct->update(['stock' => $validated['stock']]);
            InventoryMovement::query()->create([
                'product_id' => $lockedProduct->id,
                'user_id' => session('user_id'),
                'type' => 'adjustment',
                'quantity' => $difference,
                'notes' => $validated['notes'],
            ]);
        });

        return back()->with('success', 'Stok produk berhasil diperbarui.');
    }

    private function ensureUniqueIngredients(array $recipe): void
    {
        $ids = array_map(fn (array $row) => (int) $row['ingredient_id'], $recipe);
        if (count($ids) !== count(array_unique($ids))) {
            throw ValidationException::withMessages([
                'ingredients' => 'Bahan baku yang sama hanya boleh ditambahkan satu kali dalam resep.',
            ]);
        }
    }

    private function calculateRecipeCost(array $recipe): float
    {
        if ($recipe === []) {
            return 0.0;
        }

        $ingredients = Ingredient::query()
            ->whereIn('id', array_map(fn (array $row) => (int) $row['ingredient_id'], $recipe))
            ->get()
            ->keyBy('id');
        if ($ingredients->count() !== count($recipe)) {
            throw ValidationException::withMessages([
                'ingredients' => 'Satu atau beberapa bahan baku tidak tersedia pada unit toko ini.',
            ]);
        }

        return collect($recipe)->sum(
            fn (array $row) => (float) $ingredients->get((int) $row['ingredient_id'])->unit_cost * (float) $row['quantity']
        );
    }

    private function syncRecipe(Product $product, array $recipe): void
    {
        $ingredients = Ingredient::query()
            ->whereIn('id', array_map(fn (array $row) => (int) $row['ingredient_id'], $recipe))
            ->get()
            ->keyBy('id');
        if ($ingredients->count() !== count($recipe)) {
            throw ValidationException::withMessages([
                'ingredients' => 'Satu atau beberapa bahan baku tidak tersedia pada unit toko ini.',
            ]);
        }
        $pivotData = [];

        foreach ($recipe as $row) {
            $ingredient = $ingredients->get((int) $row['ingredient_id']);
            $pivotData[$ingredient->id] = [
                'company_unit_id' => (int) session('company_unit_id'),
                'quantity' => $row['quantity'],
                'unit' => $ingredient->unit,
            ];
        }

        $product->ingredients()->sync($pivotData);
    }
}

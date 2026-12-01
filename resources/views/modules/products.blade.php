@extends('layouts.app')

@section('title', $pageTitle)

@section('content')
    <div class="wrapper wrapper-content animated fadeInRight">
        <div class="row">
            <div class="col-lg-12">
                <div class="ibox">
                    <div class="ibox-title product-list-heading">
                        <div>
                            <h5>Produk Unit Ini</h5>
                            <small class="text-muted">Kelola harga, stok langsung, dan resep bahan baku.</small>
                        </div>
                        <div class="product-list-actions">
                            <a class="btn btn-default btn-sm" href="{{ route('inventory.movements') }}"><i class="fa fa-exchange"></i> Mutasi stok</a>
                            <button class="btn btn-primary btn-sm" type="button" data-open-modal="productFormPanel" data-mode="create">
                                <i class="fa fa-plus"></i> Produk baru
                            </button>
                        </div>
                    </div>
                    <div class="ibox-content table-responsive">
                        <table class="table table-hover js-datatable">
                            <thead>
                                <tr><th>SKU</th><th>Produk</th><th>HPP / modal</th><th>Harga jual</th><th>Stok tersedia</th><th>Status</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                            @forelse ($products as $product)
                                <tr>
                                    <td>{{ $product->sku }}</td>
                                    <td>
                                        @if ($product->image_path)<img src="{{ asset('storage/' . $product->image_path) }}" alt="" class="product-thumb">@endif
                                        <strong>{{ $product->name }}</strong>
                                        @if ($product->has_recipe)
                                            <small class="product-recipe-summary">
                                                Resep:
                                                @foreach ($product->ingredients as $ingredient)
                                                    {{ $ingredient->name }} × {{ format_qty($ingredient->pivot->quantity) }}{{ ! $loop->last ? ', ' : '' }}
                                                @endforeach
                                            </small>
                                        @else
                                            <small class="product-recipe-summary">{{ $product->category?->name ?? 'Produk stok langsung' }}</small>
                                        @endif
                                    </td>
                                    <td>Rp {{ number_format($product->recipe_cost, 0, ',', '.') }}</td>
                                    <td>Rp {{ number_format((float) $product->selling_price, 0, ',', '.') }}</td>
                                    <td>
                                        @if ($product->track_stock)
                                            <span class="label label-{{ $product->available_quantity <= (float) $product->minimum_stock ? 'warning' : 'primary' }}">
                                                {{ format_qty($product->available_quantity) }} {{ $product->unit }}
                                            </span>
                                            @if ($product->has_recipe)
                                                <small class="product-recipe-summary">berdasarkan stok resep</small>
                                            @endif
                                        @else
                                            <span class="text-muted">Tidak dilacak</span>
                                        @endif
                                    </td>
                                    <td><span class="label label-{{ $product->is_active ? 'success' : 'default' }}">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                    <td class="product-actions">
                                        <button
                                            class="btn btn-xs btn-default js-edit-product"
                                            type="button"
                                            data-open-modal="productFormPanel"
                                            data-mode="edit"
                                            data-product-id="{{ $product->id }}"
                                        >Ubah</button>
                                        <form method="POST" action="{{ route('products.destroy', $product) }}" class="js-confirm-delete">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-xs btn-danger" type="submit">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">Belum ada produk pada unit ini.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="productFormPanel" class="simple-modal-overlay" aria-hidden="true">
        <div class="simple-modal" role="dialog" aria-modal="true" aria-labelledby="productModalTitle">
                <form id="productForm" method="POST" enctype="multipart/form-data" action="{{ route('products.store') }}" data-create-action="{{ route('products.store') }}" data-update-base="{{ url('/produk') }}">
                    @csrf
                    <div class="simple-modal-head">
                        <div><h4 id="productModalTitle">Produk baru</h4><p class="text-muted">Isi informasi produk dan stok unit aktif.</p></div>
                        <button type="button" class="simple-modal-close" data-close-modal="productFormPanel" aria-label="Tutup">&times;</button>
                    </div>
                    <div class="simple-modal-body">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label for="productName">Nama produk</label>
                                <input id="productName" name="name" class="form-control" maxlength="255" required>
                            </div>
                            <div class="col-md-3 form-group" id="productSkuGroup">
                                <label for="productSku">SKU (opsional)</label>
                                <input id="productSku" name="sku" class="form-control" maxlength="80">
                            </div>
                            <div class="col-md-3 form-group">
                                <label for="productCategory">Kategori</label>
                                <input id="productCategory" name="category_name" class="form-control" list="productCategories">
                                <datalist id="productCategories">@foreach ($categories as $category)<option value="{{ $category->name }}">@endforeach</datalist>
                            </div>
                            <div class="col-md-3 form-group">
                                <label for="productUnit">Satuan produk</label>
                                <input id="productUnit" name="unit" class="form-control" value="pcs" maxlength="30" required>
                            </div>
                            <div class="col-md-3 form-group">
                                <label for="productSellingPrice">Harga jual</label>
                                <input id="productSellingPrice" name="selling_price" type="number" min="0" step="0.01" class="form-control" required>
                            </div>
                            <div class="col-md-3 form-group">
                                <label for="productCostPrice">HPP / biaya modal</label>
                                <input id="productCostPrice" name="cost_price" type="number" min="0" step="0.01" class="form-control" value="0">
                                <small id="productCostHint" class="text-muted">Diisi manual untuk produk stok langsung.</small>
                            </div>
                            <div class="col-md-3 form-group" id="openingStockGroup">
                                <label for="productOpeningStock">Stok awal</label>
                                <input id="productOpeningStock" name="opening_stock" type="number" min="0" step="0.001" class="form-control" value="0">
                            </div>
                            <div class="col-md-3 form-group">
                                <label for="productMinimumStock">Batas stok minimum</label>
                                <input id="productMinimumStock" name="minimum_stock" type="number" min="0" step="0.001" class="form-control" value="0">
                            </div>
                            <div class="col-md-3 form-group">
                                <label for="productTrackStock">Pelacakan stok</label>
                                <select id="productTrackStock" name="track_stock" class="form-control">
                                    <option value="1" selected>Aktif</option>
                                    <option value="0">Tidak dilacak</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group" id="productStatusGroup" hidden>
                                <label for="productIsActive">Status produk</label>
                                <select id="productIsActive" name="is_active" class="form-control">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <div class="recipe-editor-heading">
                                    <div>
                                        <strong>Resep bahan baku (opsional)</strong>
                                        <p class="text-muted">HPP dihitung dari biaya bahan × jumlah per produk. Saat terjual, jumlah bahan baku dikurangi otomatis.</p>
                                    </div>
                                    <button type="button" class="btn btn-default btn-sm" id="addRecipeIngredient"><i class="fa fa-plus"></i> Tambah bahan</button>
                                </div>
                                <div id="productRecipeRows"></div>
                                <div id="recipeCostSummary" class="recipe-cost-summary" hidden></div>
                            </div>
                            <div class="col-md-12 form-group">
                                <label for="productDescription">Deskripsi</label>
                                <textarea id="productDescription" name="description" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="col-md-12 form-group">
                                <label for="productImage">Foto produk</label>
                                <input id="productImage" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="form-control">
                                <small class="text-muted">JPG, PNG, atau WebP; maksimal 4 MB.</small>
                            </div>
                        </div>
                    </div>
                    <div class="simple-modal-footer">
                        <button type="button" class="btn btn-default" data-close-modal="productFormPanel">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan produk</button>
                    </div>
                </form>
        </div>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .product-list-heading,.product-list-actions,.recipe-editor-heading { display:flex; align-items:center; justify-content:space-between; gap:12px; }
        .product-list-heading > div { display:flex; flex-direction:column; align-items:flex-start; gap:4px; }
        .product-list-heading h5 { display:block; float:none; margin:0; }
        .product-list-heading > div > small { display:block; }
        .product-list-actions { flex-wrap:wrap; }
        .product-recipe-summary { display:block; margin-top:4px; color:#71827a; white-space:normal; }
        .product-thumb { width:42px; height:42px; margin-right:8px; border-radius:7px; object-fit:cover; vertical-align:middle; }
        .product-actions { display:flex; align-items:center; gap:5px; }
        .product-actions form { margin:0; }
        .recipe-editor-heading { padding:10px 0; border-top:1px solid #e8f0ec; }
        .recipe-editor-heading p { margin:4px 0 0; }
        .recipe-cost-summary { padding:10px 12px; margin:8px 0 14px; color:#065f46; background:#ecfdf5; border-radius:6px; font-weight:600; }
        .recipe-row { display:grid; grid-template-columns:minmax(0,1fr) 150px 40px; align-items:end; gap:8px; margin-bottom:8px; }
        .recipe-row .form-group { margin:0; }
        @media (max-width:600px) {
            .product-list-heading,.recipe-editor-heading { align-items:flex-start; flex-direction:column; }
            .recipe-row { grid-template-columns:minmax(0,1fr) 95px 36px; gap:5px; }
            .product-actions { flex-wrap:wrap; }
        }
    </style>
    <script>
        (function () {
            const products = {{ \Illuminate\Support\Js::from($products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'category_name' => $product->category?->name ?? '',
                'unit' => $product->unit,
                'selling_price' => (float) $product->selling_price,
                'cost_price' => (float) $product->recipe_cost,
                'stock' => (float) $product->stock,
                'minimum_stock' => (float) $product->minimum_stock,
                'track_stock' => $product->track_stock,
                'is_active' => $product->is_active,
                'description' => $product->description,
                'ingredients' => $product->ingredients->map(fn ($ingredient) => [
                    'ingredient_id' => $ingredient->id,
                    'quantity' => (float) $ingredient->pivot->quantity,
                ])->values(),
            ])->values()) }};
            const ingredients = {{ \Illuminate\Support\Js::from($ingredients->map(fn ($ingredient) => [
                'id' => $ingredient->id,
                'name' => $ingredient->name,
                'unit' => $ingredient->unit,
                'unit_cost' => (float) $ingredient->unit_cost,
            ])->values()) }};
            const form = document.getElementById('productForm');
            const recipeRows = document.getElementById('productRecipeRows');
            const costInput = document.getElementById('productCostPrice');
            const costHint = document.getElementById('productCostHint');
            const costSummary = document.getElementById('recipeCostSummary');
            const createAction = form.dataset.createAction;
            const updateBase = form.dataset.updateBase;

            function updateRecipeNames() {
                recipeRows.querySelectorAll('.recipe-row').forEach((row, index) => {
                    row.querySelector('.recipe-ingredient').name = `ingredients[${index}][ingredient_id]`;
                    row.querySelector('.recipe-quantity').name = `ingredients[${index}][quantity]`;
                });
            }

            function updateRecipeCost() {
                const rows = [...recipeRows.querySelectorAll('.recipe-row')];
                const selectedRows = rows.map((row) => {
                    const ingredient = ingredients.find((item) => item.id === Number(row.querySelector('.recipe-ingredient').value));
                    const quantity = Number(row.querySelector('.recipe-quantity').value || 0);
                    return ingredient && quantity > 0 ? { ingredient, quantity } : null;
                }).filter(Boolean);

                if (selectedRows.length) {
                    const cost = selectedRows.reduce((total, row) => total + row.ingredient.unit_cost * row.quantity, 0);
                    costInput.value = cost.toFixed(2);
                    costInput.readOnly = true;
                    costHint.textContent = 'Dihitung otomatis dari resep bahan baku.';
                    costSummary.hidden = false;
                    costSummary.textContent = `HPP per ${document.getElementById('productUnit').value || 'produk'}: Rp ${new Intl.NumberFormat('id-ID').format(cost)}`;
                } else {
                    costInput.readOnly = false;
                    costHint.textContent = 'Diisi manual untuk produk stok langsung.';
                    costSummary.hidden = true;
                }
            }

            function addRecipeRow(values) {
                const row = document.createElement('div');
                row.className = 'recipe-row';
                const ingredientGroup = document.createElement('div');
                ingredientGroup.className = 'form-group';
                const label = document.createElement('label');
                label.textContent = 'Bahan baku';
                const select = document.createElement('select');
                select.className = 'form-control recipe-ingredient';
                select.required = true;
                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Pilih bahan';
                select.appendChild(placeholder);
                ingredients.forEach((ingredient) => {
                    const option = document.createElement('option');
                    option.value = String(ingredient.id);
                    option.textContent = `${ingredient.name} (${ingredient.unit})`;
                    select.appendChild(option);
                });
                if (values && values.ingredient_id) select.value = String(values.ingredient_id);
                ingredientGroup.append(label, select);

                const quantityGroup = document.createElement('div');
                quantityGroup.className = 'form-group';
                const quantityLabel = document.createElement('label');
                quantityLabel.textContent = 'Jumlah / produk';
                const quantity = document.createElement('input');
                quantity.type = 'number';
                quantity.min = '0.001';
                quantity.max = '99999999999.999';
                quantity.step = '0.001';
                quantity.required = true;
                quantity.value = values && values.quantity !== undefined ? values.quantity : '1';
                quantity.className = 'form-control recipe-quantity';
                quantityGroup.append(quantityLabel, quantity);

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'btn btn-default btn-sm';
                remove.setAttribute('aria-label', 'Hapus bahan baku dari resep');
                remove.textContent = '×';
                remove.addEventListener('click', () => {
                    row.remove();
                    updateRecipeNames();
                    updateRecipeCost();
                });

                select.addEventListener('change', updateRecipeCost);
                quantity.addEventListener('input', updateRecipeCost);
                row.append(ingredientGroup, quantityGroup, remove);
                recipeRows.appendChild(row);
                updateRecipeNames();
                updateRecipeCost();
            }

            function resetForm() {
                form.reset();
                form.action = createAction;
                document.getElementById('productModalTitle').textContent = 'Produk baru';
                document.getElementById('productSkuGroup').hidden = false;
                document.getElementById('productSku').disabled = false;
                document.getElementById('openingStockGroup').hidden = false;
                document.getElementById('productOpeningStock').disabled = false;
                document.getElementById('productStatusGroup').hidden = true;
                document.getElementById('productUnit').value = 'pcs';
                document.getElementById('productCostPrice').value = '0';
                costInput.readOnly = false;
                costHint.textContent = 'Diisi manual untuk produk stok langsung.';
                document.getElementById('productTrackStock').value = '1';
                recipeRows.replaceChildren();
                costSummary.hidden = true;
            }

            document.querySelectorAll('[data-open-modal="productFormPanel"]').forEach((button) => {
                button.addEventListener('click', function () {
                    resetForm();
                    if (button.dataset.mode !== 'edit') return;

                    const product = products.find((item) => item.id === Number(button.dataset.productId));
                    if (!product) return;
                    form.action = `${updateBase}/${product.id}/update`;
                    document.getElementById('productModalTitle').textContent = 'Ubah produk';
                    document.getElementById('productName').value = product.name;
                    document.getElementById('productSkuGroup').hidden = true;
                    document.getElementById('productSku').disabled = true;
                    document.getElementById('productCategory').value = product.category_name;
                    document.getElementById('productUnit').value = product.unit;
                    document.getElementById('productSellingPrice').value = product.selling_price;
                    document.getElementById('productCostPrice').value = product.cost_price.toFixed(2);
                    document.getElementById('productMinimumStock').value = product.minimum_stock;
                    document.getElementById('productTrackStock').value = product.track_stock ? '1' : '0';
                    document.getElementById('productIsActive').value = product.is_active ? '1' : '0';
                    document.getElementById('productStatusGroup').hidden = false;
                    document.getElementById('productDescription').value = product.description || '';
                    document.getElementById('openingStockGroup').hidden = true;
                    document.getElementById('productOpeningStock').disabled = true;
                    product.ingredients.forEach((ingredient) => addRecipeRow(ingredient));
                    if (product.ingredients.length === 0) {
                        document.getElementById('productCostPrice').value = product.cost_price.toFixed(2);
                    }
                });
            });

            document.getElementById('addRecipeIngredient').addEventListener('click', () => addRecipeRow());
            document.getElementById('productUnit').addEventListener('input', updateRecipeCost);
        }());
    </script>
@endsection

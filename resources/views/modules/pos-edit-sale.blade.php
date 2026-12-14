@extends('layouts.app')

@section('title', 'Ubah Transaksi')

@section('content')
    @php
        $initialItems = old('items');
        if (!is_array($initialItems)) {
            $initialItems = $sale->items->map(function ($item) {
                if ($item->item_type === 'product') return ['type'=>'product','product_id'=>(string)$item->product_id,'quantity'=>(float)$item->quantity,'unit_price'=>(float)$item->unit_price];
                if ($item->item_type === 'ingredient') return ['type'=>'ingredient','ingredient_id'=>(string)$item->ingredient_id,'quantity'=>(float)$item->quantity,'unit_price'=>(float)$item->unit_price];
                return ['type'=>'custom','custom_title'=>$item->product_name,'custom_description'=>$item->item_description,'quantity'=>(float)$item->quantity,'unit_price'=>(float)$item->unit_price];
            })->values()->all();
        }
    @endphp
    <div class="wrapper wrapper-content animated fadeInRight">
        <form method="POST" action="{{ route('pos.history.update', $sale) }}" id="editSaleForm">
            @csrf @method('PUT')
            <div class="row pos-edit-layout">
                <div class="col-lg-8">
                    <div class="ibox">
                        <div class="ibox-title"><h5>Kasir <small>Ubah {{ $sale->invoice_number }}</small></h5></div>
                        <div class="ibox-content">
                            @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                            <div class="pos-mode-panel">
                                <div class="pos-panel-heading"><strong>Tambah item</strong><small>Pilih tab lalu ketuk item untuk memasukkannya ke rincian pembelian.</small></div>
                                <div class="sale-mode-switch" role="tablist" aria-label="Jenis item"><button type="button" class="sale-mode-option is-active" data-edit-mode="product" role="tab"><i class="fa fa-shopping-basket"></i> Produk</button><button type="button" class="sale-mode-option" data-edit-mode="ingredient" role="tab"><i class="fa fa-leaf"></i> Bahan baku</button><button type="button" class="sale-mode-option" data-edit-mode="custom" role="tab"><i class="fa fa-plus"></i> Item custom</button></div>
                                <div class="edit-item-panel" id="editProductsPanel"><div id="editProductPicker"></div></div>
                                <div class="edit-item-panel" id="editIngredientsPanel" hidden><input id="editIngredientSearch" type="search" class="form-control ingredient-search" placeholder="Cari bahan baku..." aria-label="Cari bahan baku"><div class="ingredient-order-controls"><label for="editIngredientQuantity">Jumlah per ketukan</label><input id="editIngredientQuantity" type="number" class="form-control" min="0.001" step="0.001" value="1"></div><div id="editIngredientPicker" class="pos-product-grid ingredient-product-grid"></div></div>
                                <div class="edit-item-panel" id="editCustomPanel" hidden><div class="row m-t-sm"><div class="col-sm-5 form-group"><label for="customTitle">Nama item</label><input id="customTitle" class="form-control" maxlength="255" disabled></div><div class="col-sm-3 form-group"><label for="customDescription">Keterangan</label><input id="customDescription" class="form-control" maxlength="5000" disabled></div><div class="col-sm-2 col-xs-6 form-group"><label for="customQuantity">Jumlah</label><input id="customQuantity" type="number" class="form-control" min="0.001" step="0.001" value="1" disabled></div><div class="col-sm-2 col-xs-6 form-group"><label for="customPrice">Harga satuan (Rp)</label><input id="customPrice" type="number" class="form-control" min="0.01" step="0.01" value="0" disabled></div><div class="col-xs-12"><button type="button" class="btn btn-primary" id="addCustomItem"><i class="fa fa-plus"></i> Tambah item custom</button></div></div></div>
                            </div>
                            <div class="pos-mode-panel">
                                <div class="pos-panel-heading"><strong>Rincian pembelian</strong><small>{{ $sale->sale_date->format('d/m/Y H:i') }} · <span id="cartItemCount">0 item</span></small></div>
                                <div id="cartEmpty" class="text-muted">Belum ada item. Tambahkan produk atau bahan baku di atas.</div>
                                <div id="cartRows"></div>
                                <div class="pos-subtotal-row"><span>Subtotal</span><strong id="saleSubtotal">Rp 0</strong></div>
                            </div>
                            <div class="row pos-edit-checkout">
                                <div class="col-md-12 form-group"><label for="saleCustomer">Customer</label><select name="customer_id" id="saleCustomer" class="form-control"><option value="">Customer umum</option>@foreach ($customers as $customer)<option value="{{ $customer->id }}" @selected((string) old('customer_id', $sale->customer_id) === (string) $customer->id)>{{ $customer->name }}</option>@endforeach</select></div>
                                <div class="col-md-6 form-group"><label for="saleDiscountType">Jenis diskon</label><select name="discount_type" id="saleDiscountType" class="form-control"><option value="amount" @selected(old('discount_type', $sale->discount_type ?? 'amount') === 'amount')>Nominal (Rp)</option><option value="percent" @selected(old('discount_type', $sale->discount_type ?? 'amount') === 'percent')>Persentase (%)</option></select><label for="saleDiscount" id="saleDiscountLabel" class="m-t-xs">Diskon (Rp)</label><input type="number" name="discount" id="saleDiscount" class="form-control" min="0" step="0.01" value="{{ old('discount', $sale->discount_type === 'percent' ? $sale->discount_value : $sale->discount) }}"></div>
                                <div class="col-md-6 form-group"><label for="saleMaterialTalangan">Material talangan (Rp)</label><input type="number" name="material_talangan" id="saleMaterialTalangan" class="form-control" min="0" step="0.01" value="{{ old('material_talangan', $sale->material_talangan) }}"></div>
                                <div class="col-md-6 form-group"><label for="salePaymentMethod">Metode pembayaran</label><select name="payment_method" id="salePaymentMethod" class="form-control">@foreach (['cash' => 'Tunai', 'transfer' => 'Transfer', 'card' => 'Kartu', 'qris' => 'QRIS', 'ewallet' => 'E-wallet'] as $value => $label)<option value="{{ $value }}" @selected(old('payment_method', $sale->payment_method) === $value)>{{ $label }}</option>@endforeach</select></div>
                                <div class="col-md-6 form-group" id="saleReceivedGroup"><label for="saleAmountReceived">Uang diterima (Rp)</label><input type="number" name="amount_received" id="saleAmountReceived" class="form-control" min="0" step="0.01" value="{{ old('amount_received', $sale->amount_received) }}"></div>
                                <div class="col-md-6 form-group"><label>Waktu transaksi</label><p class="form-control-static">{{ $sale->sale_date->format('d/m/Y H:i') }}</p></div>
                                <div class="col-md-12 form-group"><label for="saleNotes">Catatan</label><textarea name="notes" id="saleNotes" class="form-control" rows="2" maxlength="1000">{{ old('notes', $sale->notes) }}</textarea></div>
                            </div>
                            <div class="pos-total-row"><span>Total nota</span><strong id="saleTotalAmount">Rp 0</strong></div>
                            <button class="btn btn-primary btn-block btn-lg" type="submit">Simpan perubahan</button>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="ibox"><div class="ibox-title"><h5>Nota</h5></div><div class="ibox-content"><p>{{ $sale->invoice_number }}</p><a class="btn btn-success btn-block" href="{{ route('pos.receipt.pdf', $sale) }}"><i class="fa fa-file-pdf-o"></i> Cetak ulang / Download PDF</a><a class="btn btn-default btn-block" href="{{ route('pos.receipt', $sale) }}">Lihat nota</a><a class="btn btn-default btn-block" href="{{ route('pos.history') }}">Kembali ke riwayat</a></div></div>
                    <div class="ibox"><div class="ibox-title"><h5>Log perubahan</h5></div><div class="ibox-content sale-audit-list">@forelse ($sale->audits as $audit)<article class="sale-audit-entry"><div class="sale-audit-meta"><strong>{{ $audit->user?->name ?? 'Pengguna' }}</strong><time>{{ $audit->created_at->format('d/m/Y H:i:s') }}</time></div>@foreach ($audit->changes as $change)<div class="sale-audit-change"><strong>{{ $change['label'] }}</strong><span>{{ $change['from'] }} <i class="fa fa-long-arrow-right"></i> {{ $change['to'] }}</span></div>@endforeach</article>@empty<p class="text-muted m-b-none">Belum ada perubahan yang dicatat.</p>@endforelse</div></div>
                </div>
            </div>
        </form>
    </div>
@endsection

@section('scripts')
    @parent
    <style>
        .pos-edit-layout .pos-mode-panel{min-width:0;padding:14px;margin-bottom:18px;border:1px solid #e5eee9;border-radius:12px;background:#fbfdfc}.pos-edit-layout .pos-panel-heading{display:flex;flex-direction:column;gap:4px;margin-bottom:12px}.pos-edit-layout .pos-panel-heading strong{color:#263b31;font-size:15px}.pos-edit-layout .pos-panel-heading small{color:#71827a}.pos-edit-layout .sale-mode-switch{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-bottom:12px}.pos-edit-layout .sale-mode-option{display:flex;min-height:50px;align-items:center;justify-content:center;gap:7px;padding:9px;border:1px solid #dce9e2;border-radius:10px;background:#fff;color:#40534a;font-weight:600}.pos-edit-layout .sale-mode-option.is-active{border-color:#07845f;background:#eaf8f1;color:#066c4e;box-shadow:inset 0 0 0 1px #07845f}.pos-edit-layout .sale-mode-option i{color:#07845f}.pos-edit-layout .pos-category-tabs{display:flex;gap:7px;margin:8px 0;overflow-x:auto;padding:2px 1px 8px;white-space:nowrap}.pos-edit-layout .pos-category-tabs>li{float:none;flex:0 0 auto}.pos-edit-layout .pos-category-tabs>li>a{padding:9px 14px;border:1px solid #e1ebe5;border-radius:999px;background:#fff;color:#4e6258}.pos-edit-layout .pos-category-tabs>li.active>a,.pos-edit-layout .pos-category-tabs>li.active>a:hover{border-color:#07845f;background:#07845f;color:#fff}.pos-edit-layout .pos-product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(125px,1fr));gap:9px;padding:8px 0 14px}.pos-edit-layout .pos-product-card{display:flex;min-width:0;flex-direction:column;gap:6px;padding:8px;border:1px solid #e5eee9;border-radius:12px;background:#fff;color:#34443d;text-align:left}.pos-edit-layout .pos-product-card:hover:not(:disabled){border-color:#10a878;box-shadow:0 6px 16px rgba(5,150,105,.13)}.pos-edit-layout .pos-product-card:disabled{opacity:.55}.pos-edit-layout .pos-product-card img,.pos-edit-layout .pos-product-placeholder{width:100%;height:95px;object-fit:cover;border-radius:8px}.pos-edit-layout .pos-product-placeholder{display:grid;place-items:center;background:#eff8f3;color:#5aa888;font-size:26px}.pos-edit-layout .pos-product-name{min-height:32px;font-weight:600}.pos-edit-layout .pos-product-card strong{color:#087f5b}.pos-edit-layout .pos-product-card small{color:#71827a}.pos-edit-layout .ingredient-order-controls{display:flex;align-items:center;gap:10px;margin:10px 0}.pos-edit-layout .ingredient-order-controls input{max-width:140px}.pos-edit-layout .ingredient-search{margin-bottom:8px}.pos-cart-row{display:grid;grid-template-columns:minmax(130px,1fr) 125px 145px 40px;gap:10px;align-items:end;padding:12px 0;border-top:1px solid #e8f0ec}.pos-cart-row label{font-size:11px;color:#71827a}.pos-cart-row .cart-item-name{align-self:center;color:#263b31;font-weight:600}.pos-cart-row .cart-item-name small{display:block;color:#71827a;font-weight:400}.pos-cart-row input{height:34px}.pos-cart-remove{margin-bottom:1px}.pos-subtotal-row{display:flex;justify-content:space-between;padding:12px 0 0;border-top:1px solid #dce9e2}.pos-subtotal-row strong,.pos-edit-layout .pos-total-row strong{color:#047857}.pos-edit-layout .pos-total-row{display:flex;justify-content:space-between;align-items:center;padding:16px 0;margin-bottom:12px;border-top:1px solid #e8f0ec;font-size:16px}.pos-edit-layout .pos-total-row strong{font-size:22px}.pos-edit-checkout{margin-top:8px}.sale-audit-list{display:grid;gap:12px}.sale-audit-entry{padding:12px;border:1px solid #e5eee9;border-radius:9px;background:#fbfdfc}.sale-audit-meta{display:flex;justify-content:space-between;gap:8px;margin-bottom:8px;color:#315b4a}.sale-audit-meta time{color:#71827a;font-size:11px}.sale-audit-change{display:grid;gap:2px;padding:6px 0;border-top:1px solid #e8f0ec}.sale-audit-change span{color:#586b61;overflow-wrap:anywhere;white-space:pre-line}.sale-audit-change i{margin:0 5px;color:#0b8a63}@media(max-width:767px){.pos-edit-layout .sale-mode-option{min-height:54px;padding:6px 3px;font-size:12px}.pos-cart-row{grid-template-columns:minmax(0,1fr) 1fr 1fr 36px}.pos-cart-row .cart-item-name{grid-column:1/-1}.pos-edit-layout .pos-total-row{position:sticky;bottom:0;z-index:2;padding:12px 10px;border:1px solid #dce9e2;border-radius:9px;background:rgba(255,255,255,.97)}}
    </style>
    <script>
        (function(){
            const productData={{ \Illuminate\Support\Js::from($products->map(fn ($p) => ['id'=>(string)$p->id,'name'=>$p->name,'category'=>$p->category?->name ?? 'Lainnya','image'=>$p->image_path ? asset('storage/'.$p->image_path) : null,'price'=>(float)$p->selling_price,'unit'=>$p->unit,'available'=>(float)$p->available_quantity,'track_stock'=>(bool)$p->track_stock])->values()) }};
            const ingredientData={{ \Illuminate\Support\Js::from($ingredients->map(fn ($i) => ['id'=>(string)$i->id,'name'=>$i->name,'price'=>(float)$i->selling_price,'unit'=>$i->unit,'available'=>(float)$i->stock])->values()) }};
            const cart={{ \Illuminate\Support\Js::from(array_values($initialItems)) }};
            const rows=document.getElementById('cartRows'), form=document.getElementById('editSaleForm');
            const discountType=document.getElementById('saleDiscountType'), discountInput=document.getElementById('saleDiscount'), materialInput=document.getElementById('saleMaterialTalangan'), amountInput=document.getElementById('saleAmountReceived'), paymentMethod=document.getElementById('salePaymentMethod');
            const money=n=>'Rp '+new Intl.NumberFormat('id-ID',{maximumFractionDigits:0}).format(n||0);
            let subtotal=0,total=0;
            function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
            function catalog(type,id){return (type==='product'?productData:ingredientData).find(x=>x.id===String(id));}
            function addLine(type,obj,quantity=1){const key=type==='product'?'product_id':'ingredient_id';const existing=cart.find(x=>x.type===type&&String(x[key])===String(obj.id));if(existing)existing.quantity=Number(existing.quantity)+Number(quantity);else cart.push({type,[key]:String(obj.id),quantity,unit_price:obj.price});render();}
            function renderPickers(){
                const escape=s=>esc(s);const groups=new Map();productData.forEach(p=>{const c=p.category||'Lainnya';if(!groups.has(c))groups.set(c,[]);groups.get(c).push(p);});
                const categories=[...groups.keys()];document.getElementById('editProductPicker').innerHTML=categories.length?`<ul class="nav nav-tabs pos-category-tabs">${categories.map((c,i)=>`<li class="${i===0?'active':''}"><a href="#edit-pos-category-${i}" data-toggle="tab">${escape(c)}</a></li>`).join('')}</ul><div class="tab-content">${categories.map((c,i)=>`<div class="tab-pane ${i===0?'active':''}" id="edit-pos-category-${i}"><div class="pos-product-grid">${groups.get(c).map(p=>`<button type="button" class="pos-product-card" data-add-product="${p.id}" ${p.track_stock&&p.available<=0?'disabled':''}>${p.image?`<img src="${escape(p.image)}" alt="">`:'<span class="pos-product-placeholder"><i class="fa fa-leaf"></i></span>'}<span class="pos-product-name">${escape(p.name)}</span><strong>${money(p.price)}</strong><small>${p.track_stock?`Stok ${escape(p.available)} ${escape(p.unit)}`:'Stok tidak dilacak'}</small></button>`).join('')}</div></div>`).join('')}</div>`:'<p class="text-muted">Belum ada produk aktif.</p>';
                document.getElementById('editIngredientPicker').innerHTML=ingredientData.map(i=>`<button type="button" class="pos-product-card" data-add-ingredient="${i.id}" data-search="${escape(i.name.toLowerCase())}" ${i.available<=0||i.price<=0?'disabled':''}><span class="pos-product-placeholder"><i class="fa fa-leaf"></i></span><span class="pos-product-name">${escape(i.name)}</span><strong>${money(i.price)} / ${escape(i.unit)}</strong><small>${i.price>0?`Stok ${escape(i.available)} ${escape(i.unit)}`:'Harga jual belum diatur'}</small></button>`).join('');
            }
            function setEditMode(mode){document.getElementById('editProductsPanel').hidden=mode!=='product';document.getElementById('editIngredientsPanel').hidden=mode!=='ingredient';document.getElementById('editCustomPanel').hidden=mode!=='custom';document.querySelectorAll('#editCustomPanel input').forEach(input=>{input.disabled=mode!=='custom';});document.querySelectorAll('[data-edit-mode]').forEach(b=>b.classList.toggle('is-active',b.dataset.editMode===mode));}
            function render(){
                subtotal=0;
                rows.innerHTML=cart.map((item,index)=>{
                    const type=item.type||'custom', obj=type==='custom'?null:catalog(type,type==='product'?item.product_id:item.ingredient_id);
                    const name=type==='custom'?(item.custom_title||'Item custom'):(obj?.name||item.name||'Item tidak tersedia');
                    const qty=Number(item.quantity||0), price=Number(item.unit_price||0), line=qty*price; subtotal+=line;
                    const hidden=`<input type="hidden" name="items[${index}][type]" value="${esc(type)}">${type==='product'?`<input type="hidden" name="items[${index}][product_id]" value="${esc(item.product_id)}">`:''}${type==='ingredient'?`<input type="hidden" name="items[${index}][ingredient_id]" value="${esc(item.ingredient_id)}">`:''}${type==='custom'?`<input type="hidden" name="items[${index}][custom_title]" value="${esc(item.custom_title)}"><input type="hidden" name="items[${index}][custom_description]" value="${esc(item.custom_description)}">`:''}`;
                    return `<div class="pos-cart-row" data-row="${index}">${hidden}<div class="cart-item-name">${esc(name)}<small>${type==='custom'?'Item custom':type==='product'?'Produk':'Bahan baku'} · ${money(line)}</small></div><div><label>Jumlah</label><input class="form-control cart-qty" name="items[${index}][quantity]" type="number" min="0.001" step="0.001" required value="${esc(qty)}" data-index="${index}"></div><div><label>Harga satuan (Rp)</label><input class="form-control cart-price" name="items[${index}][unit_price]" type="number" min="0.01" step="0.01" required value="${esc(price)}" data-index="${index}"></div><button type="button" class="btn btn-default pos-cart-remove" title="Hapus item" data-remove="${index}"><i class="fa fa-trash"></i></button></div>`;
                }).join('');
                document.getElementById('cartEmpty').hidden=cart.length>0; document.getElementById('cartItemCount').textContent=cart.length+' item';
                updateSummary();
            }
            function updateSummary(){
                subtotal=cart.reduce((sum,item)=>sum+(Number(item.quantity||0)*Number(item.unit_price||0)),0);
                cart.forEach((item,index)=>{const detail=rows.querySelector(`.pos-cart-row[data-row="${index}"] .cart-item-name small`);if(detail)detail.textContent=`${item.type==='custom'?'Item custom':item.type==='product'?'Produk':'Bahan baku'} · ${money(Number(item.quantity||0)*Number(item.unit_price||0))}`;});
                document.getElementById('saleSubtotal').textContent=money(subtotal);
                const pct=discountType.value==='percent', d=Number(discountInput.value||0), discount=pct?subtotal*d/100:d;
                document.getElementById('saleDiscountLabel').textContent=pct?'Diskon (%)':'Diskon (Rp)'; discountInput.max=pct?'100':subtotal.toFixed(2);
                total=Math.max(Math.round((subtotal-discount)*100)/100,0);
                const materialTalangan=Math.max(Number(materialInput.value||0),0), payableTotal=total;
                document.getElementById('saleTotalAmount').textContent=money(total);
                amountInput.min=payableTotal.toFixed(2); if(paymentMethod.value!=='cash')amountInput.value=payableTotal.toFixed(2);
                document.getElementById('saleReceivedGroup').hidden=paymentMethod.value!=='cash'; amountInput.disabled=paymentMethod.value!=='cash'; amountInput.required=paymentMethod.value==='cash';
                amountInput.setCustomValidity(paymentMethod.value==='cash'&&Number(amountInput.value||0)<payableTotal?`Uang diterima harus minimal ${money(payableTotal)}.`:'');
                materialInput.setCustomValidity(materialTalangan>total?'Material talangan tidak boleh melebihi total transaksi.':'');
                discountInput.setCustomValidity((pct&&d>100)||discount>subtotal?'Diskon tidak boleh melebihi subtotal.':'');
            }
            rows.addEventListener('input',e=>{const i=Number(e.target.dataset.index);if(!Number.isInteger(i)||!cart[i])return;if(e.target.classList.contains('cart-qty'))cart[i].quantity=e.target.value;else if(e.target.classList.contains('cart-price'))cart[i].unit_price=e.target.value;else return;updateSummary();});
            rows.addEventListener('click',e=>{const b=e.target.closest('[data-remove]');if(b){cart.splice(Number(b.dataset.remove),1);render();}});
            document.querySelectorAll('[data-edit-mode]').forEach(b=>b.addEventListener('click',()=>setEditMode(b.dataset.editMode)));
            document.getElementById('editProductPicker').addEventListener('click',e=>{const b=e.target.closest('[data-add-product]');if(b){const item=catalog('product',b.dataset.addProduct);if(item)addLine('product',item);}});
            document.getElementById('editIngredientPicker').addEventListener('click',e=>{const b=e.target.closest('[data-add-ingredient]');if(b){const item=catalog('ingredient',b.dataset.addIngredient);if(item)addLine('ingredient',item,Number(document.getElementById('editIngredientQuantity').value)||1);}});
            document.getElementById('editIngredientSearch').addEventListener('input',e=>{const q=e.target.value.toLowerCase();document.querySelectorAll('#editIngredientPicker [data-search]').forEach(b=>b.hidden=!b.dataset.search.includes(q));});
            document.getElementById('addCustomItem').addEventListener('click',()=>{const title=document.getElementById('customTitle').value.trim(),quantity=Number(document.getElementById('customQuantity').value),price=Number(document.getElementById('customPrice').value);if(!title||quantity<=0||price<=0){alert('Nama item, jumlah, dan harga harus diisi.');return;}cart.push({type:'custom',custom_title:title,custom_description:document.getElementById('customDescription').value,quantity,unit_price:price});document.getElementById('customTitle').value='';document.getElementById('customDescription').value='';render();});
            discountType.addEventListener('change',updateSummary);discountInput.addEventListener('input',updateSummary);materialInput.addEventListener('input',updateSummary);amountInput.addEventListener('input',updateSummary);paymentMethod.addEventListener('change',updateSummary);
            document.querySelectorAll('input[type=number]').forEach(input=>input.addEventListener('focus',()=>input.select()));
            form.addEventListener('submit',e=>{updateSummary();if(!cart.length){e.preventDefault();alert('Tambahkan minimal satu item transaksi.');return;}if(!form.reportValidity()){e.preventDefault();}});
            renderPickers();render();
        }());
    </script>
@endsection

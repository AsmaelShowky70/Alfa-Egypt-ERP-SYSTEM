@extends('layouts.app')

@section('title', 'ملف العميل: ' . $customer->name)

@section('content')
<div class="space-y-6">

    <!-- Customer Header Profile -->
    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/90 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-6">
        <div class="flex flex-col sm:flex-row items-center gap-6 text-center sm:text-right">
            <img src="{{ $customer->logo_url }}" alt="{{ $customer->name }}" class="w-24 h-24 rounded-2xl object-contain bg-slate-50 p-2 border border-slate-200 shadow-md">
            <div class="space-y-1">
                <div class="flex items-center justify-center sm:justify-start gap-3">
                    <h1 class="text-2xl font-black text-slate-900">{{ $customer->name }}</h1>
                    <span class="text-xs bg-brand-100 text-brand-800 font-bold px-2.5 py-0.5 rounded-full">{{ $customer->code }}</span>
                </div>
                <p class="text-xs text-slate-500">{{ $customer->contact_person }} | {{ $customer->phone }} | {{ $customer->email }}</p>
                <p class="text-xs text-slate-600"><i class="fa-solid fa-location-dot text-slate-400"></i> {{ $customer->address ?? 'العنوان غير مسجل' }}</p>
                <div class="text-[11px] text-slate-400 pt-1">شروط الدفع: <b class="text-slate-700">{{ $customer->payment_terms }}</b></div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('sales.orders.create') }}?customer_id={{ $customer->id }}" class="px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-xs font-bold shadow-md hover:shadow-lg transition flex items-center gap-2">
                <i class="fa-solid fa-cart-plus"></i>
                <span>تسجيل طلبية للعميل</span>
            </a>
            <a href="{{ route('sales.customers.edit', $customer->id) }}" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs rounded-xl transition flex items-center gap-1.5">
                <i class="fa-solid fa-pen-to-square"></i>
                <span>تعديل البيانات</span>
            </a>
        </div>
    </div>

    <!-- Custom Products & Recipes (BOM) Section -->
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-utensils text-brand-600"></i>
                    <span>المنتجات المخصصة للعميل (تركيبات الكوڤير والأكياس)</span>
                </h2>
                <p class="text-xs text-slate-500">مكونات كل طقم كوڤير (معلقة، منديل، خلة، وايبس) والتكلفة المحسوبة وسعر البيع التعاقدي</p>
            </div>
            <button onclick="openCreateBomModal()" class="px-4 py-2 bg-emerald-50 hover:bg-emerald-100 text-brand-700 font-bold text-xs rounded-xl transition border border-emerald-200 flex items-center gap-1.5">
                <i class="fa-solid fa-plus-circle"></i>
                <span>إضافة تركيبة كوڤير مخصصة</span>
            </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($customer->products as $prod)
                <div class="bg-white rounded-2xl p-5 border border-slate-200/90 shadow-sm space-y-4 flex flex-col justify-between">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <img src="{{ $prod->image_url }}" alt="{{ $prod->name }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200 bg-slate-50 shrink-0">
                                <div class="min-w-0">
                                    <span class="font-mono text-[11px] font-bold text-slate-400">{{ $prod->code }}</span>
                                    <h3 class="font-extrabold text-sm text-slate-900 truncate">{{ $prod->name }}</h3>
                                </div>
                            </div>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-full shrink-0 {{ $prod->has_negative_margin ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $prod->has_negative_margin ? 'خسارة' : 'هامش: ' . $prod->margin_percentage . '%' }}
                            </span>
                        </div>

                        <!-- BOM Ingredients List -->
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100 text-xs space-y-1.5">
                            <span class="text-[10px] font-bold text-slate-400 block mb-1">المكونات والخامات في الطقم (BOM):</span>
                            @forelse($prod->boms as $bom)
                                <div class="flex items-center justify-between gap-2 py-1 border-b border-slate-200/50 last:border-0">
                                    <div class="flex items-center gap-2 min-w-0">
                                        @if($bom->rawMaterial)
                                            <img src="{{ $bom->rawMaterial->image_url }}" alt="{{ $bom->rawMaterial->name }}" class="w-6 h-6 rounded-lg object-cover border border-slate-200 bg-white shrink-0">
                                        @endif
                                        <span class="text-slate-700 font-medium truncate">{{ $bom->rawMaterial->name ?? 'مكون' }} <span class="text-[10px] text-slate-400">({{ rtrim(rtrim(number_format($bom->quantity_per_unit, 2), '0'), '.') }})</span></span>
                                    </div>
                                    <span class="text-slate-500 font-mono font-bold shrink-0">{{ number_format($bom->total_cost_per_unit, 2) }} ج.م</span>
                                </div>
                            @empty
                                <div class="text-[11px] text-amber-700 font-bold py-1">لم تُحدّد مكونات BOM بعد — اضغط «تعديل التركيبة» لإضافتها.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 space-y-2.5">
                        <div class="grid grid-cols-2 gap-2 text-center text-xs">
                            <div class="bg-slate-100/70 p-2 rounded-xl">
                                <span class="text-[10px] text-slate-400 block font-medium">التكلفة المباشرة</span>
                                <span class="font-black text-slate-800">{{ number_format($prod->cost_price, 2) }} ج.م</span>
                            </div>
                            <div class="bg-emerald-50 p-2 rounded-xl">
                                <span class="text-[10px] text-emerald-700 block font-medium">سعر البيع التعاقدي</span>
                                <span class="font-black text-emerald-900">{{ number_format($prod->selling_price, 2) }} ج.م</span>
                            </div>
                        </div>
                        @php
                            $prodPayload = [
                                'id' => $prod->id,
                                'name' => $prod->name,
                                'code' => $prod->code,
                                'category' => $prod->category,
                                'selling_price' => (float) $prod->selling_price,
                                'boms' => $prod->boms->map(fn ($b) => ['raw_material_id' => $b->raw_material_id, 'qty' => (float) $b->quantity_per_unit])->values(),
                            ];
                        @endphp
                        <button type="button"
                            data-product="{{ json_encode($prodPayload, JSON_UNESCAPED_UNICODE) }}"
                            onclick="openEditBomModal(this)"
                            class="w-full py-2 bg-slate-100 hover:bg-brand-50 text-slate-700 hover:text-brand-700 border border-slate-200 hover:border-brand-200 rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>تعديل التركيبة والمكونات</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-3 bg-white p-8 rounded-3xl border border-slate-200 text-center text-slate-400 text-xs">
                    لم يتم تخصيص منتجات بعد لهذا العميل. اضغط على زر (إضافة تركيبة كوڤير مخصصة) بالأعلى لتحديد المكونات والتسعير.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Modal to Add / Edit Custom Product (BOM Builder) -->
    <div id="customProductModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full p-6 sm:p-8 max-h-[90vh] overflow-y-auto space-y-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-lg font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-layer-group text-brand-600"></i>
                    <span id="bomModalTitle">تخصيص تركيبة كوڤير جديدة للعميل (BOM Builder)</span>
                </h3>
                <button type="button" onclick="closeBomModal()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="bomBuilderForm" action="{{ route('sales.customers.custom_product', $customer->id) }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="_method" id="bomFormMethod" value="POST">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">اسم المنتج المخصص *</label>
                        <input type="text" id="bomProdName" name="name" placeholder="مثال: كوڤير 4*1 أزرق - كشري أبو طارق" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-1 focus:ring-brand-600 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">كود المنتج الفريد *</label>
                        <input type="text" id="bomProdCode" name="code" value="PROD-CUST-{{ $customer->id }}-{{ time() % 1000 }}" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold focus:bg-white focus:ring-1 focus:ring-brand-600 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">التصنيف</label>
                        <select id="bomProdCategory" name="category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-1 focus:ring-brand-600 outline-none">
                            <option value="couvert">كوڤير معالق وأدوات مائدة</option>
                            <option value="wipes">مناديل معطرة ووايبس</option>
                            <option value="gloves">جوانتيات طعام واستخدام مطاعم</option>
                            <option value="packaging_roll">رولات وأكياس تعبئة</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">سعر البيع التعاقدي للعميل (ج.م) *</label>
                        <input type="number" step="0.01" id="bomProdPrice" name="selling_price" placeholder="مثال: 2.15" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-brand-700 focus:bg-white focus:ring-1 focus:ring-brand-600 outline-none">
                    </div>
                </div>

                <!-- Select Ingredients with real-time costs & photos -->
                <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/60 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <span class="text-xs font-extrabold text-slate-800 block">حدد الخامات والمكونات المكونة لهذا الكوڤير (تجميع المقادير والتكلفة):</span>
                        <div class="relative w-full sm:w-56">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 absolute right-3 top-1/2 -translate-y-1/2 text-[11px]"></i>
                            <input type="text" id="bomMaterialSearch" oninput="filterBomMaterials(this.value)" placeholder="بحث سريع في الخامات..." class="w-full pr-8 pl-3 py-1.5 bg-white border border-slate-200 rounded-xl text-[11px] font-bold text-slate-700 focus:ring-1 focus:ring-brand-600 outline-none">
                        </div>
                    </div>
                    <div id="bomMaterialsList" class="space-y-2 max-h-64 overflow-y-auto pr-1">
                        @foreach($rawMaterials as $idx => $rm)
                            <div class="bom-material-row flex items-center justify-between gap-3 p-2.5 rounded-xl bg-white border border-slate-200/80 hover:border-brand-300 transition text-xs" data-name="{{ mb_strtolower($rm->name . ' ' . $rm->code) }}">
                                <label class="flex items-center gap-3 cursor-pointer font-bold text-slate-800 min-w-0 flex-1">
                                    <input type="checkbox" name="materials[{{ $idx }}][id]" value="{{ $rm->id }}" data-rm-id="{{ $rm->id }}" data-unit-cost="{{ (float) $rm->unit_cost }}" onchange="toggleBomMaterialRow(this)" class="bom-mat-checkbox rounded text-brand-600 shrink-0">
                                    <img src="{{ $rm->image_url }}" alt="{{ $rm->name }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200 bg-slate-50 shrink-0 shadow-xs">
                                    <div class="min-w-0">
                                        <span class="block truncate font-extrabold text-slate-900">{{ $rm->name }}</span>
                                        <span class="text-[10px] font-normal text-slate-400 font-mono">{{ $rm->code }} • {{ $rm->unit ?? 'وحدة' }}</span>
                                    </div>
                                </label>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="text-slate-500 text-[11px]">التكلفة: <b class="text-slate-800">{{ number_format($rm->unit_cost, 2) }} ج.م</b></span>
                                    <div class="flex items-center gap-1">
                                        <span class="text-[10px] text-slate-400">الكمية:</span>
                                        <input type="number" name="materials[{{ $idx }}][qty]" value="1" min="0.01" step="0.01" oninput="updateBomEstimatedCost()" disabled class="bom-mat-qty w-16 px-2 py-1 border border-slate-200 rounded-lg text-center text-xs font-bold disabled:bg-slate-100 disabled:text-slate-400">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-slate-200 text-xs font-extrabold">
                        <span class="text-slate-600">التكلفة المحسوبة للمكونات المختارة:</span>
                        <span id="bomEstimatedCost" class="text-brand-700 font-mono">0.00 ج.م</span>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="closeBomModal()" class="px-4 py-2 border border-slate-200 text-slate-600 font-bold text-xs rounded-xl">إلغاء</button>
                    <button type="submit" id="bomSubmitBtn" class="px-5 py-2 bg-brand-600 hover:bg-brand-700 text-white font-bold text-xs rounded-xl shadow">
                        حفظ واحتساب التكلفة التلقائية
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const bomStoreAction = @json(route('sales.customers.custom_product', $customer->id));
        const bomUpdateBaseUrl = @json(url('/sales/customers/' . $customer->id . '/custom-product'));
        const bomDefaultCode = @json('PROD-CUST-' . $customer->id . '-' . (time() % 1000));

        function filterBomMaterials(q) {
            const term = (q || '').trim().toLowerCase();
            document.querySelectorAll('#bomMaterialsList .bom-material-row').forEach(function (row) {
                const name = row.getAttribute('data-name') || '';
                row.style.display = (!term || name.includes(term)) ? '' : 'none';
            });
        }

        function toggleBomMaterialRow(checkbox) {
            const row = checkbox.closest('.bom-material-row');
            const qtyInput = row ? row.querySelector('.bom-mat-qty') : null;
            if (qtyInput) {
                qtyInput.disabled = !checkbox.checked;
            }
            updateBomEstimatedCost();
        }

        function updateBomEstimatedCost() {
            let total = 0;
            document.querySelectorAll('#bomMaterialsList .bom-mat-checkbox:checked').forEach(function (cb) {
                const row = cb.closest('.bom-material-row');
                const qtyInput = row ? row.querySelector('.bom-mat-qty') : null;
                const unitCost = parseFloat(cb.getAttribute('data-unit-cost')) || 0;
                const qty = qtyInput ? (parseFloat(qtyInput.value) || 0) : 0;
                total += unitCost * qty;
            });
            const lbl = document.getElementById('bomEstimatedCost');
            if (lbl) lbl.textContent = total.toFixed(2) + ' ج.م';
        }

        function resetBomCheckboxes() {
            document.querySelectorAll('#bomMaterialsList .bom-mat-checkbox').forEach(function (cb) {
                cb.checked = false;
                const row = cb.closest('.bom-material-row');
                const qtyInput = row ? row.querySelector('.bom-mat-qty') : null;
                if (qtyInput) {
                    qtyInput.value = '1';
                    qtyInput.disabled = true;
                }
            });
            const search = document.getElementById('bomMaterialSearch');
            if (search) {
                search.value = '';
                filterBomMaterials('');
            }
            updateBomEstimatedCost();
        }

        function openCreateBomModal() {
            resetBomCheckboxes();
            document.getElementById('bomBuilderForm').action = bomStoreAction;
            document.getElementById('bomFormMethod').value = 'POST';
            document.getElementById('bomModalTitle').textContent = 'تخصيص تركيبة كوڤير جديدة للعميل (BOM Builder)';
            document.getElementById('bomSubmitBtn').textContent = 'حفظ واحتساب التكلفة التلقائية';
            document.getElementById('bomProdName').value = '';
            document.getElementById('bomProdCode').value = bomDefaultCode;
            document.getElementById('bomProdCategory').value = 'couvert';
            document.getElementById('bomProdPrice').value = '';
            document.getElementById('customProductModal').classList.remove('hidden');
        }

        function openEditBomModal(btn) {
            const prod = JSON.parse(btn.getAttribute('data-product') || '{}');
            resetBomCheckboxes();
            document.getElementById('bomBuilderForm').action = bomUpdateBaseUrl + '/' + prod.id;
            document.getElementById('bomFormMethod').value = 'PUT';
            document.getElementById('bomModalTitle').textContent = 'تعديل تركيبة الكوڤير: ' + prod.name;
            document.getElementById('bomSubmitBtn').textContent = 'حفظ التعديلات وإعادة احتساب التكلفة';
            document.getElementById('bomProdName').value = prod.name || '';
            document.getElementById('bomProdCode').value = prod.code || '';
            document.getElementById('bomProdCategory').value = prod.category || 'couvert';
            document.getElementById('bomProdPrice').value = prod.selling_price ?? '';

            const bomMap = {};
            (prod.boms || []).forEach(function (b) {
                bomMap[String(b.raw_material_id)] = b.qty;
            });

            document.querySelectorAll('#bomMaterialsList .bom-mat-checkbox').forEach(function (cb) {
                const rmId = String(cb.getAttribute('data-rm-id'));
                if (Object.prototype.hasOwnProperty.call(bomMap, rmId)) {
                    cb.checked = true;
                    const row = cb.closest('.bom-material-row');
                    const qtyInput = row ? row.querySelector('.bom-mat-qty') : null;
                    if (qtyInput) {
                        qtyInput.disabled = false;
                        qtyInput.value = bomMap[rmId];
                    }
                }
            });

            updateBomEstimatedCost();
            document.getElementById('customProductModal').classList.remove('hidden');
        }

        function closeBomModal() {
            document.getElementById('customProductModal').classList.add('hidden');
        }
    </script>

    <!-- Orders History for this customer -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200/90 shadow-sm space-y-4">
        <h2 class="text-base font-extrabold text-slate-900 flex items-center gap-2 border-b border-slate-100 pb-3">
            <i class="fa-solid fa-clock-rotate-left text-brand-600"></i>
            <span>سجل طلبيات العميل السابقة والجارية</span>
        </h2>

        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200">
                        <th class="py-3 px-4">رقم الطلب</th>
                        <th class="py-3 px-4">تاريخ الطلب</th>
                        <th class="py-3 px-4">المنتج والكمية</th>
                        <th class="py-3 px-4">المبلغ</th>
                        <th class="py-3 px-4">حالة الدورة</th>
                        <th class="py-3 px-4">موعد التسليم</th>
                        <th class="py-3 px-4 text-center">تفاصيل</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customer->salesOrders as $so)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 font-mono font-bold">{{ $so->order_number }}</td>
                            <td class="py-3 px-4">{{ $so->order_date->format('Y-m-d') }}</td>
                            <td class="py-3 px-4">{{ $so->items->first()?->product->name ?? 'طلب متعدد' }}</td>
                            <td class="py-3 px-4 font-black">{{ number_format($so->total_amount, 2) }} ج.م</td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $so->status_badge['color'] }}">
                                    {{ $so->status_badge['label'] }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-medium">{{ $so->confirmed_delivery_date ? $so->confirmed_delivery_date->format('Y-m-d') : 'قيد المراجعة' }}</td>
                            <td class="py-3 px-4 text-center">
                                <a href="{{ route('sales.orders.show', $so->id) }}" class="px-3 py-1 bg-brand-50 text-brand-700 hover:bg-brand-100 rounded-lg font-bold text-xs">عرض</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-6 text-slate-400">لا توجد طلبات سابقة لهذا العميل.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

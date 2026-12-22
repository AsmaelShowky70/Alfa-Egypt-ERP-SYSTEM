@extends('layouts.app')

@section('title', 'مركز تسعير الخامات والكوڤير وحساب الربحية')

@section('content')
<div class="space-y-6">

    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-amber-900 via-amber-800 to-slate-900 text-white rounded-3xl p-6 sm:p-8 shadow-xl flex flex-col md:flex-row items-start md:items-center justify-between gap-4 border border-amber-500/40">
        <div class="space-y-1.5">
            <span class="px-3 py-1 rounded-full text-[11px] font-black bg-amber-400 text-slate-950 inline-flex items-center gap-1.5">
                <i class="fa-solid fa-crown"></i>
                <span>صلاحية حصرية — د. عزت الفيل & م. بولا الفيل</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-black">مركز تسعير المواد الخام والكوڤير وحساب الربحية (+14%)</h1>
            <p class="text-xs sm:text-sm text-amber-100/90 max-w-2xl">
                أضف الأسعار الحقيقية للمواد الخام هنا، وسيقوم النظام تلقائياً بحساب تكلفة الكوڤير + 14% مصنعية، وإظهار صافي المكسب أو الخسارة لكل صنف قبل اعتماده.
            </p>
        </div>

        <a href="{{ route('dashboard') }}" class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white border border-white/20 rounded-xl text-xs font-bold transition">
            ← لوحة الإدارة العليا
        </a>
    </div>

    <!-- Summary KPIs -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center text-lg">
                <i class="fa-solid fa-cubes-stacked"></i>
            </div>
            <div>
                <span class="text-[11px] text-slate-400 font-bold block">إجمالي المواد الخام</span>
                <span class="text-xl font-black text-slate-900">{{ $rawMaterials->count() }}</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border {{ $unpricedRawCount > 0 ? 'border-amber-300 bg-amber-50/30' : 'border-slate-200' }} shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center text-lg">
                <i class="fa-solid fa-tag"></i>
            </div>
            <div>
                <span class="text-[11px] text-slate-400 font-bold block">خامات تحتاج تسعير (0 ج.م)</span>
                <span class="text-xl font-black text-amber-800">{{ $unpricedRawCount }}</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg">
                <i class="fa-solid fa-box-open"></i>
            </div>
            <div>
                <span class="text-[11px] text-slate-400 font-bold block">أصناف الكوڤير والمنتج التام</span>
                <span class="text-xl font-black text-slate-900">{{ $products->count() }}</span>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border {{ $lossProductsCount > 0 ? 'border-rose-300 bg-rose-50/30' : 'border-emerald-200' }} shadow-sm flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl {{ $lossProductsCount > 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center text-lg">
                <i class="fa-solid {{ $lossProductsCount > 0 ? 'fa-triangle-exclamation' : 'fa-circle-check' }}"></i>
            </div>
            <div>
                <span class="text-[11px] text-slate-400 font-bold block">منتجات أقل من حد الـ 14%</span>
                <span class="text-xl font-black {{ $lossProductsCount > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $lossProductsCount }}</span>
            </div>
        </div>
    </div>

    <!-- Tabs & Search Toolbar -->
    <div class="bg-white rounded-3xl p-4 border border-slate-200 shadow-sm flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <button type="button" onclick="switchPricingTab('raw')" id="tabBtn_raw" class="px-4 py-2.5 rounded-xl text-xs font-black transition cursor-pointer flex items-center gap-2 {{ $tab === 'raw' ? 'bg-amber-600 text-white shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fa-solid fa-cubes-stacked"></i>
                <span>1. تسعير المواد الخام ({{ $rawMaterials->count() }})</span>
            </button>
            <button type="button" onclick="switchPricingTab('couvert')" id="tabBtn_couvert" class="px-4 py-2.5 rounded-xl text-xs font-black transition cursor-pointer flex items-center gap-2 {{ $tab === 'couvert' ? 'bg-emerald-600 text-white shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                <i class="fa-solid fa-calculator"></i>
                <span>2. تسعير الكوڤير والربحية (+14%) ({{ $products->count() }})</span>
            </button>
        </div>

        <form method="GET" action="{{ route('executive.pricing') }}" class="flex items-center gap-2">
            <input type="hidden" name="tab" id="searchTabInput" value="{{ $tab }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="بحث باسم أو كود الصنف..." class="px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:ring-1 focus:ring-amber-600 outline-none w-56">
            <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-black text-white rounded-xl text-xs font-bold cursor-pointer">بحث</button>
            @if($search !== '')
                <a href="{{ route('executive.pricing', ['tab' => $tab]) }}" class="px-3 py-2 bg-slate-100 text-slate-600 rounded-xl text-xs font-bold">إلغاء</a>
            @endif
        </form>
    </div>

    <!-- TAB 1: RAW MATERIALS PRICING -->
    <div id="tabPanel_raw" class="{{ $tab === 'raw' ? '' : 'hidden' }} bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-black text-slate-900">تحديد أسعار تكلفة المواد الخام (ج.م)</h2>
                <p class="text-xs text-slate-500">عند حفظ سعر أي خامة، يتم تحديث تكلفة أي كوڤير مرتبط بها في الـ BOM تلقائياً.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <th class="py-3 px-3">الصنف</th>
                        <th class="py-3 px-3">الكود</th>
                        <th class="py-3 px-3">التصنيف</th>
                        <th class="py-3 px-3 text-center">الرصيد</th>
                        <th class="py-3 px-3 text-center">الوحدة</th>
                        <th class="py-3 px-3">سعر التكلفة للوحدة (ج.م)</th>
                        <th class="py-3 px-3 text-center">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rawMaterials as $rm)
                        <tr class="hover:bg-slate-50/70 transition {{ $rm->unit_cost <= 0 ? 'bg-amber-50/30' : '' }}">
                            <td class="py-2.5 px-3">
                                <div class="flex items-center gap-2.5">
                                    <img src="{{ $rm->image_url }}" alt="{{ $rm->name }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 bg-white flex-shrink-0">
                                    <span class="font-bold text-slate-900">{{ $rm->name }}</span>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ $rm->code }}</td>
                            <td class="py-2.5 px-3 text-slate-600">{{ $rm->category }}</td>
                            <td class="py-2.5 px-3 text-center font-mono font-bold">{{ number_format($rm->current_stock, 2) }}</td>
                            <td class="py-2.5 px-3 text-center font-bold text-slate-600">{{ $rm->unit }}</td>
                            <td class="py-2.5 px-3" colspan="2">
                                <form method="POST" action="{{ route('executive.pricing.raw', $rm->id) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="number" step="0.001" min="0" name="unit_cost" value="{{ (float) $rm->unit_cost }}" required class="w-32 px-3 py-1.5 bg-amber-50/60 border border-amber-300 rounded-xl font-mono font-black text-slate-900 focus:bg-white focus:ring-2 focus:ring-amber-500 outline-none">
                                    <button type="submit" class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold transition cursor-pointer shadow-sm">
                                        اعتماد السعر
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400">لا توجد خامات مطابقة للبحث.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: COUVERT & FINISHED GOODS PRICING + 14% PROFITABILITY -->
    <div id="tabPanel_couvert" class="{{ $tab === 'couvert' ? '' : 'hidden' }} bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-black text-slate-900">تسعير الكوڤير والمنتج التام وحساب الربحية (+14% مصنعية)</h2>
                <p class="text-xs text-slate-500">يحسب النظام الحد الأدنى (+14% مصنعية) ويوضح لك فوراً هل السعر المحدد يحقق ربحاً أم خسارة.</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right text-xs">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                        <th class="py-3 px-3">المنتج / الكوڤير</th>
                        <th class="py-3 px-3">تكلفة الخامات (BOM)</th>
                        <th class="py-3 px-3">الحد الأدنى (+14%)</th>
                        <th class="py-3 px-3">سعر البيع الثابت (ج.م)</th>
                        <th class="py-3 px-3 text-center">موقف الربحية</th>
                        <th class="py-3 px-3 text-center">حفظ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($products as $prod)
                        @php
                            $cost = (float) $prod->cost_price;
                            $sell = (float) $prod->selling_price;
                            $min14 = round($cost * 1.14, 2);
                            $profit = round($sell - $cost, 2);
                            $isAbove14 = $sell >= $min14;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition {{ !$isAbove14 ? 'bg-rose-50/30' : '' }}">
                            <td class="py-3 px-3">
                                <div class="flex items-center gap-2.5">
                                    <img src="{{ $prod->image_url }}" alt="{{ $prod->name }}" class="w-10 h-10 rounded-xl object-cover border border-slate-200 bg-white flex-shrink-0">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $prod->name }}</div>
                                        <div class="text-[10px] text-slate-400 font-mono">{{ $prod->code }} {{ $prod->customer ? '• ' . $prod->customer->name : '' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td colspan="5" class="py-3 px-3">
                                <form method="POST" action="{{ route('executive.pricing.product', $prod->id) }}" class="grid grid-cols-1 sm:grid-cols-5 gap-2 items-center">
                                    @csrf
                                    @method('PUT')
                                    <div>
                                        <input type="number" step="0.01" min="0" name="cost_price" value="{{ $cost }}" required oninput="recalcRowProfit({{ $prod->id }}, this.form)" class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-xl font-mono font-bold text-slate-800">
                                    </div>
                                    <div class="font-mono font-black text-emerald-700" id="min14_{{ $prod->id }}">
                                        {{ number_format($min14, 2) }} ج.م
                                    </div>
                                    <div>
                                        <input type="number" step="0.01" min="0" name="selling_price" value="{{ $sell }}" required oninput="recalcRowProfit({{ $prod->id }}, this.form)" class="w-full px-2.5 py-1.5 bg-emerald-50/60 border border-emerald-300 rounded-xl font-mono font-black text-slate-900">
                                    </div>
                                    <div class="text-center" id="status_{{ $prod->id }}">
                                        @if($isAbove14)
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-black bg-emerald-100 text-emerald-800">
                                                كسبان (+{{ number_format($profit, 2) }} ج.م)
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 rounded-full text-[11px] font-black bg-rose-100 text-rose-700">
                                                أقل من 14% ({{ number_format($profit, 2) }} ج.م)
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-center">
                                        <button type="submit" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold transition cursor-pointer shadow-sm">
                                            اعتماد السعر
                                        </button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">لا توجد منتجات مطابقة للبحث.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
function switchPricingTab(tab) {
    document.getElementById('tabPanel_raw').classList.toggle('hidden', tab !== 'raw');
    document.getElementById('tabPanel_couvert').classList.toggle('hidden', tab !== 'couvert');
    document.getElementById('searchTabInput').value = tab;

    const btnRaw = document.getElementById('tabBtn_raw');
    const btnCvr = document.getElementById('tabBtn_couvert');
    if (tab === 'raw') {
        btnRaw.className = 'px-4 py-2.5 rounded-xl text-xs font-black transition cursor-pointer flex items-center gap-2 bg-amber-600 text-white shadow';
        btnCvr.className = 'px-4 py-2.5 rounded-xl text-xs font-black transition cursor-pointer flex items-center gap-2 bg-slate-100 text-slate-700 hover:bg-slate-200';
    } else {
        btnCvr.className = 'px-4 py-2.5 rounded-xl text-xs font-black transition cursor-pointer flex items-center gap-2 bg-emerald-600 text-white shadow';
        btnRaw.className = 'px-4 py-2.5 rounded-xl text-xs font-black transition cursor-pointer flex items-center gap-2 bg-slate-100 text-slate-700 hover:bg-slate-200';
    }
}

function recalcRowProfit(id, form) {
    const cost = parseFloat(form.cost_price.value) || 0;
    const sell = parseFloat(form.selling_price.value) || 0;
    const min14 = (cost * 1.14);
    const profit = (sell - cost);

    document.getElementById('min14_' + id).textContent = min14.toFixed(2) + ' ج.م';
    const statusEl = document.getElementById('status_' + id);
    if (sell >= min14) {
        statusEl.innerHTML = `<span class="px-2.5 py-1 rounded-full text-[11px] font-black bg-emerald-100 text-emerald-800">كسبان (+${profit.toFixed(2)} ج.م)</span>`;
    } else {
        statusEl.innerHTML = `<span class="px-2.5 py-1 rounded-full text-[11px] font-black bg-rose-100 text-rose-700">أقل من 14% (${profit.toFixed(2)} ج.م)</span>`;
    }
}
</script>
@endsection

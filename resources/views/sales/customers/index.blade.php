@extends('layouts.app')

@section('title', 'قائمة العملاء ومطاعم مصر')

@section('content')
<div class="space-y-6">

    <!-- Top Action Bar -->
    <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-users text-emerald-600"></i>
                <span>قائمة العملاء والشركات ({{ $customers->count() }})</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">إدارة عملاء شركة ألفا إيجبت، رفع وتعديل لوجوهات الشركات بسهولة، وتخصيص تركيبات الكوڤير لكل عميل</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="text" id="customerSearchInput" oninput="filterCustomersGrid(this.value)" placeholder="ابحث باسم العميل أو الكود..." class="px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold focus:bg-white focus:ring-1 focus:ring-emerald-600 outline-none w-52">
            <a href="{{ route('sales.customers.create') }}" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center gap-2">
                <i class="fa-solid fa-user-plus"></i>
                <span>إضافة عميل جديد</span>
            </a>
        </div>
    </div>

    <!-- Customers Grid Cards with Quick Logo Upload -->
    <div id="customersGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($customers as $c)
            <div class="customer-card bg-white rounded-3xl p-5 border border-slate-200/90 shadow-sm hover:shadow-md transition space-y-4 flex flex-col justify-between" data-search="{{ mb_strtolower($c->name . ' ' . $c->code) }}">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="relative group cursor-pointer flex-shrink-0" onclick="openCustomerLogoModal({{ $c->id }}, @js($c->name), @js($c->logo_url))" title="اضغط لتغيير اللوجو">
                                <img src="{{ $c->logo_url }}" alt="{{ $c->name }}" class="w-16 h-16 rounded-2xl object-contain bg-slate-50 p-1 border border-slate-200 shadow-sm group-hover:opacity-80 transition">
                                <span class="absolute -bottom-1 -left-1 w-6 h-6 rounded-full bg-slate-900 text-white flex items-center justify-center text-[10px] shadow group-hover:bg-emerald-600 transition">
                                    <i class="fa-solid fa-camera"></i>
                                </span>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-extrabold text-base text-slate-900 leading-tight truncate" title="{{ $c->name }}">{{ $c->name }}</h3>
                                <span class="font-mono text-xs text-slate-400 font-bold">{{ $c->code }}</span>
                            </div>
                        </div>
                        <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full flex-shrink-0 {{ $c->status ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                            {{ $c->status ? 'نشط' : 'متوقف' }}
                        </span>
                    </div>

                    <div class="text-xs text-slate-600 space-y-1.5 pt-2 border-t border-slate-100">
                        @if($c->contact_person)
                            <div class="flex items-center gap-2"><i class="fa-solid fa-user text-slate-400 text-xs w-4"></i> <span>المسؤول: <b>{{ $c->contact_person }}</b></span></div>
                        @endif
                        @if($c->phone)
                            <div class="flex items-center gap-2"><i class="fa-solid fa-phone text-slate-400 text-xs w-4"></i> <span dir="ltr">{{ $c->phone }}</span></div>
                        @endif
                        @if($c->address)
                            <div class="flex items-center gap-2 truncate"><i class="fa-solid fa-location-dot text-slate-400 text-xs w-4"></i> <span>{{ $c->address }}</span></div>
                        @endif
                        <div class="flex items-center gap-2"><i class="fa-solid fa-handshake text-slate-400 text-xs w-4"></i> <span>شروط السداد: <b>{{ $c->payment_terms }}</b></span></div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs gap-2">
                    <span class="text-slate-500">
                        الطلبات: <b class="text-emerald-700">{{ $c->sales_orders_count }}</b> | المنتجات: <b class="text-emerald-700">{{ $c->products_count }}</b>
                    </span>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="openCustomerLogoModal({{ $c->id }}, @js($c->name), @js($c->logo_url))" class="px-2.5 py-1.5 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 font-bold rounded-xl transition cursor-pointer" title="رفع / تغيير اللوجو">
                            <i class="fa-solid fa-image"></i>
                            <span>لوجو</span>
                        </button>
                        <a href="{{ route('sales.customers.show', $c->id) }}" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold rounded-xl transition">
                            المنتجات
                        </a>
                        <a href="{{ route('sales.customers.edit', $c->id) }}" class="p-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl transition" title="تعديل بيانات العميل">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

</div>

<!-- Quick Logo Upload Modal -->
<div id="customerLogoModal" onclick="if(event.target === this) closeCustomerLogoModal()" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" style="display: none;">
    <div onclick="event.stopPropagation()" class="bg-white rounded-3xl shadow-2xl max-w-md w-full p-6 space-y-4 border border-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-image text-emerald-600"></i>
                <span>تحديث لوجو: <span id="logoCustName" class="text-emerald-700"></span></span>
            </h3>
            <button type="button" onclick="closeCustomerLogoModal()" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">✕</button>
        </div>

        <form id="customerLogoForm" method="POST" action="" enctype="multipart/form-data" class="space-y-4 text-xs">
            @csrf
            <div class="flex items-center justify-center bg-slate-50 p-4 rounded-2xl border border-slate-200">
                <img id="logoCustPreview" src="" alt="" class="w-24 h-24 rounded-2xl object-contain bg-white p-1 border border-slate-200 shadow-sm">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">اختر صورة اللوجو من جهازك *</label>
                <input type="file" name="logo" accept="image/*" onchange="previewLogoFile(this)" class="w-full text-xs rounded-xl border border-slate-200 p-1.5 file:ml-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1">أو أدخل رابط صورة (URL) اختياري</label>
                <input type="url" name="logo_url" placeholder="https://..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeCustomerLogoModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold cursor-pointer">إلغاء</button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow cursor-pointer">حفظ اللوجو</button>
            </div>
        </form>
    </div>
</div>

<script>
function filterCustomersGrid(q) {
    const term = (q || '').trim().toLowerCase();
    document.querySelectorAll('.customer-card').forEach(card => {
        const hay = card.dataset.search || '';
        card.style.display = (!term || hay.includes(term)) ? '' : 'none';
    });
}

function openCustomerLogoModal(id, name, currentUrl) {
    const modal = document.getElementById('customerLogoModal');
    const form = document.getElementById('customerLogoForm');
    form.action = "{{ url('sales/customers') }}/" + id + "/logo";
    document.getElementById('logoCustName').textContent = name;
    document.getElementById('logoCustPreview').src = currentUrl;
    modal.style.display = 'flex';
    modal.classList.remove('hidden');
}

function closeCustomerLogoModal() {
    const modal = document.getElementById('customerLogoModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

function previewLogoFile(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { document.getElementById('logoCustPreview').src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
    }
}

window.addEventListener('keydown', e => {
    if (e.key === 'Escape') closeCustomerLogoModal();
});
</script>
@endsection

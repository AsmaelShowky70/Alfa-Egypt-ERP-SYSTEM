@extends('layouts.app')

@section('title', 'تقارير تسليم الأقسام اليومية للإدارة العليا')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-envelope-open-text text-red-600"></i>
                <span>سجل تقارير تسليم الأقسام اليومية</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">التقارير المرسلة مباشرة من رؤساء الأقسام والمشرفين عند إنهاء عمل اليوم</p>
        </div>

        <form method="GET" action="{{ route('departmentReports.index') }}" class="flex items-center gap-2 text-xs">
            <input type="date" name="date" value="{{ $date === 'all' ? '' : $date }}" class="px-3 py-2 bg-white border border-slate-200 rounded-xl font-bold">
            <button type="submit" class="px-4 py-2 bg-slate-900 text-white rounded-xl font-bold">تصفية</button>
            <a href="{{ route('departmentReports.index', ['date' => 'all']) }}" class="px-3 py-2 bg-slate-100 text-slate-700 rounded-xl font-bold">الكل</a>
        </form>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($reports as $rep)
            <div class="bg-white rounded-3xl p-5 border {{ $rep->is_reviewed ? 'border-emerald-200' : 'border-amber-300' }} shadow-sm space-y-3">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $rep->is_reviewed ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $rep->is_reviewed ? 'تمت المراجعة والاعتماد ✓' : 'تقرير جديد بانتظار المراجعة' }}
                        </span>
                        <h3 class="text-base font-black text-slate-900 mt-1.5">{{ $rep->department_name }}</h3>
                        <p class="text-[11px] text-slate-500 font-medium">
                            مرسل من: <b>{{ $rep->user?->name }}</b> — {{ $rep->submitted_at?->format('Y-m-d H:i') }}
                        </p>
                    </div>
                    @if(!$rep->is_reviewed)
                        <form method="POST" action="{{ route('departmentReports.review', $rep->id) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm transition">
                                اعتماد المراجعة ✓
                            </button>
                        </form>
                    @endif
                </div>

                <div class="bg-slate-50 rounded-2xl p-3.5 text-xs text-slate-800 leading-relaxed">
                    <span class="font-bold text-slate-500 block mb-1">ملخص إنجاز اليوم:</span>
                    {{ $rep->summary }}
                </div>

                @if($rep->issues)
                    <div class="bg-rose-50/70 border border-rose-100 rounded-2xl p-3 text-xs text-rose-900">
                        <span class="font-bold block mb-0.5">معوقات أو ملاحظات تحتاج تدخل الإدارة:</span>
                        {{ $rep->issues }}
                    </div>
                @endif
            </div>
        @empty
            <div class="md:col-span-2 bg-white rounded-3xl p-12 text-center border border-slate-200 text-slate-400 space-y-2">
                <i class="fa-solid fa-inbox text-4xl text-slate-300"></i>
                <p class="text-sm font-bold text-slate-600">لا توجد تقارير مسجلة لهذا التاريخ حتى الآن.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $reports->links() }}</div>
</div>
@endsection

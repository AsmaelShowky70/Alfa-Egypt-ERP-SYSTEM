<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'الرئيسية') - الفا ايجبت ERP للتعبئة والتغليف</title>

    <!-- Google Fonts: Cairo & Tajawal -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN with plugins -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#fef2f2',
                            100: '#fee2e2',
                            200: '#fecaca',
                            300: '#fca5a5',
                            400: '#f87171',
                            500: '#ef4444',
                            600: '#dc2626',
                            700: '#b91c1c',
                            800: '#991b1b',
                            900: '#7f1d1d',
                            950: '#450a0a',
                        },
                        dark: {
                            800: '#18181b',
                            900: '#0f172a',
                            950: '#000000',
                        }
                    },
                    fontFamily: {
                        sans: ['Cairo', 'Tajawal', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Alpine.js 3.x CDN for reactive modals, tabs, and lightboxes -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }

        body {
            font-family: 'Cairo', sans-serif;
            background-color: #f8fafc;
        }
        @media print {
            .no-print {
                display: none !important;
            }
            .print-only {
                display: block !important;
            }
            body, .app-shell, main {
                background: #ffffff !important;
                color: #000000 !important;
                height: auto !important;
                overflow: visible !important;
            }
        }
        .print-only {
            display: none;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen text-slate-800 antialiased flex flex-col bg-slate-50">

    <!-- TOP HEADER -->
    <header class="bg-black text-white shadow-xl sticky top-0 z-40 border-b-2 border-red-600 no-print">
        <div class="px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
            <!-- Brand & Toggle -->
            <div class="flex items-center gap-4">
                <button id="sidebarToggle" class="text-slate-300 hover:text-white lg:hidden p-2 rounded-lg hover:bg-neutral-800">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/alpha_symbol_nav.png') }}" alt="الفا ايجبت" class="h-11 w-auto drop-shadow-[0_2px_8px_rgba(220,38,38,0.5)] group-hover:scale-105 transition">
                    <div>
                        <div class="font-black text-lg leading-tight tracking-wide flex items-center gap-2">
                            <span class="text-white">الفا ايجبت</span>
                            <span class="text-[10px] bg-red-600/30 text-red-400 border border-red-500/50 px-2 py-0.5 rounded-full font-bold">ERP 2.0</span>
                        </div>
                        <div class="text-[11px] text-slate-400 font-medium">لصناعة مواد التغليف الحديث والكوڤير المتكامل</div>
                    </div>
                </a>
            </div>

            <!-- Role Badge, Fast Switcher & User Profile -->
            <div class="flex items-center gap-3 sm:gap-4">
                <!-- Loss Alarm Quick Counter if any -->
                @php
                    $headerLossAlarms = \App\Models\SalesOrder::where('has_loss_alarm', true)->whereNotIn('status', ['completed', 'cancelled'])->count();
                @endphp
                @if($headerLossAlarms > 0)
                    <a href="{{ route('finance.lossAlarms') }}" class="flex items-center gap-1.5 bg-red-600 text-white text-xs font-bold px-3 py-1.5 rounded-lg shadow animate-pulse hover:bg-red-700 transition" title="إنذار: توجد عقود/طلبات تباع بسعر أقل من التكلفة!">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>{{ $headerLossAlarms }} إنذار خسارة</span>
                    </a>
                @endif

                <!-- Top Management Daily Delivery Notifications Bell -->
                @if(Auth::user()->isTopManagement())
                <div class="relative" id="execNotifDropdown">
                    <button id="execNotifBtn" type="button" class="relative flex items-center gap-2 bg-neutral-900 hover:bg-neutral-800 text-xs px-3 py-1.5 rounded-lg border border-neutral-700 text-slate-200 transition cursor-pointer select-none" title="إشعارات تسليم التقارير والمهام اليومية">
                        <i class="fa-solid fa-bell {{ ($execPendingCount ?? 0) > 0 ? 'text-amber-400 animate-pulse' : 'text-emerald-400' }}"></i>
                        <span class="hidden sm:inline font-bold">إشعارات التسليم</span>
                        @if(($execPendingCount ?? 0) > 0)
                            <span class="bg-amber-500 text-slate-950 font-black text-[10px] px-1.5 py-0.5 rounded-full leading-none">{{ $execPendingCount }}</span>
                        @else
                            <span class="bg-emerald-500 text-slate-950 font-black text-[10px] px-1.5 py-0.5 rounded-full leading-none">✓</span>
                        @endif
                    </button>
                    <div id="execNotifMenu" class="dropdown-menu-custom absolute left-0 top-full pt-1.5 w-80 sm:w-96 hidden z-50 text-slate-800">
                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden">
                            <div class="px-4 py-3 bg-slate-900 text-white flex items-center justify-between">
                                <div>
                                    <div class="text-xs font-black">إشعارات تسليم الأقسام اليوم</div>
                                    <div class="text-[10px] text-slate-300">متابعة تسليم المهام والتقارير اليومية ({{ date('Y-m-d') }})</div>
                                </div>
                                <div class="flex items-center gap-1.5 text-[10px] font-bold">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300">تم: {{ $execDeliveredCount ?? 0 }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300">متبقي: {{ $execPendingCount ?? 0 }}</span>
                                </div>
                            </div>
                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                @foreach($execNotifications ?? [] as $notif)
                                    <a href="{{ $notif['route'] }}" class="flex items-start gap-3 px-4 py-2.5 hover:bg-slate-50 transition">
                                        <div class="w-8 h-8 rounded-xl flex items-center justify-center flex-shrink-0 text-xs {{ $notif['delivered'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                            <i class="fa-solid {{ $notif['icon'] }}"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-black text-slate-900 truncate">{{ $notif['dept'] }}</span>
                                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full flex-shrink-0 {{ $notif['delivered'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                                    {{ $notif['delivered'] ? 'تم التسليم ✓' : 'لم يُسلم' }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] text-slate-500 mt-0.5 truncate">{{ $notif['title'] }}</p>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                            <a href="{{ route('departmentReports.index') }}" class="block text-center py-2.5 bg-slate-50 hover:bg-slate-100 text-xs font-black text-red-700 border-t border-slate-200">
                                عرض سجل تقارير الأقسام التفصيلي ←
                            </a>
                        </div>
                    </div>
                </div>
                @else
                <!-- Department Daily Report Submit Button (لجميع الأقسام لتسليم تقرير اليوم للإدارة العليا) -->
                <button type="button" onclick="openDeptReportModal()" class="flex items-center gap-2 text-xs px-3 py-1.5 rounded-lg border transition cursor-pointer select-none {{ ($myTodayDeptReport ?? null) ? 'bg-emerald-950/70 border-emerald-500/50 text-emerald-300 hover:bg-emerald-900' : 'bg-amber-500 hover:bg-amber-400 border-amber-400 text-slate-950 font-black shadow' }}">
                    <i class="fa-solid {{ ($myTodayDeptReport ?? null) ? 'fa-circle-check' : 'fa-paper-plane' }}"></i>
                    <span>{{ ($myTodayDeptReport ?? null) ? 'تم تسليم تقرير اليوم ✓' : 'تسليم تقرير اليوم للإدارة' }}</span>
                </button>
                @endif

                <!-- Role Badge (Production Mode - Role Switching Disabled) -->
                <div class="hidden md:flex items-center gap-2 bg-neutral-900 text-xs px-3 py-1.5 rounded-lg border border-neutral-800 text-slate-200">
                    <i class="fa-solid fa-user-shield text-red-500"></i>
                    <span class="font-bold text-white">{{ Auth::user()->role_arabic_name }}</span>
                </div>

                <!-- User Dropdown -->
                <div class="relative" id="userProfileDropdown">
                    <button id="userProfileBtn" type="button" class="flex items-center gap-2 text-right p-1.5 rounded-xl hover:bg-neutral-800 transition cursor-pointer select-none">
                        <img src="{{ Auth::user()->avatar_url }}" alt="{{ Auth::user()->name }}" class="w-9 h-9 rounded-full object-cover border-2 border-red-600 shadow">
                        <div class="hidden sm:block text-right">
                            <div class="text-xs font-bold text-white leading-tight">{{ Auth::user()->name }}</div>
                            <div class="text-[10px] text-red-400 font-medium">{{ Auth::user()->job_title }}</div>
                        </div>
                        <i class="fa-solid fa-ellipsis-vertical text-slate-400 text-sm hidden sm:block"></i>
                    </button>
                    <div id="userProfileMenu" class="dropdown-menu-custom absolute left-0 top-full pt-1.5 w-52 hidden z-50 text-slate-700">
                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 py-2">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="text-xs text-slate-400">مسجل كـ</p>
                                <p class="text-sm font-bold text-slate-800 truncate">{{ Auth::user()->name }}</p>
                                <span class="inline-block mt-1 text-[10px] bg-red-100 text-red-800 px-2 py-0.5 rounded-full font-semibold">{{ Auth::user()->role_arabic_name }}</span>
                            </div>
                            <a href="{{ route('profile') }}" class="block px-4 py-2 text-xs hover:bg-slate-50 transition flex items-center gap-2">
                                <i class="fa-solid fa-id-card text-red-600"></i>
                                <span>الملف الشخصي وكلمة المرور</span>
                            </a>
                            @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->email === 'fadi@alphaegypt.com' || Auth::user()->isWipesSupervisor())
                            <a href="{{ route('tasks.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50 transition flex items-center gap-2">
                                <i class="fa-solid fa-list-check text-purple-600"></i>
                                <span>المهام والتكليفات</span>
                            </a>
                            @endif
                            @if(Auth::user()->isOwner() || Auth::user()->isGM())
                            <a href="{{ route('users.index') }}" class="block px-4 py-2 text-xs hover:bg-slate-50 transition flex items-center gap-2">
                                <i class="fa-solid fa-users-gear text-slate-700"></i>
                                <span>إدارة المستخدمين والصلاحيات</span>
                            </a>
                            @endif
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-slate-100 mt-1">
                                @csrf
                                <button type="submit" class="w-full text-right px-4 py-2 text-xs text-rose-600 hover:bg-rose-50 transition flex items-center gap-2 cursor-pointer">
                                    <i class="fa-solid fa-right-from-bracket"></i>
                                    <span>تسجيل الخروج</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="app-shell flex-1 flex flex-row lg:h-[calc(100vh-4rem)] lg:overflow-hidden">
        <!-- SIDEBAR -->
        <aside id="sidebar" class="w-64 bg-white border-l border-slate-200 flex-shrink-0 flex flex-col justify-between hidden lg:flex lg:h-full no-print">
            <div class="p-4 space-y-6 overflow-y-auto flex-1">

                <!-- Department Navigation Groups -->
                <div class="space-y-1">
                    <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">لوحة التحكم</p>
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('dashboard') || request()->routeIs('home') ? 'bg-brand-50 text-brand-700 border border-brand-200/60 shadow-sm' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                        <i class="fa-solid fa-gauge-high text-brand-600 text-base"></i>
                        <span>داشبورد {{ Auth::user()->role_arabic_name }}</span>
                    </a>
                </div>

                @if(Auth::user()->isWipesSupervisor())
                <!-- قسم مخصص لمشرف ماكينة الوايبس فقط (جرجس غطاس) -->
                <div class="space-y-1">
                    <div class="flex items-center justify-between px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">
                        <span>إشراف ماكينة الوايبس</span>
                        <i class="fa-solid fa-soap text-emerald-500"></i>
                    </div>
                    <a href="{{ route('operations.hourlyReports') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('operations.hourlyReports*') ? 'bg-emerald-50 text-emerald-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-clock-rotate-left text-emerald-600"></i>
                        <span>تقارير ساعات الماكينة</span>
                    </a>
                    <a href="{{ route('departmentReports.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('departmentReports*') ? 'bg-red-50 text-red-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-envelope-open-text text-red-600"></i>
                        <span>تقارير تسليم الأقسام اليومية</span>
                    </a>
                    <a href="{{ route('tasks.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('tasks*') ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-list-check text-purple-600"></i>
                        <span>تكليفات ماكينة الوايبس</span>
                    </a>
                </div>
                @endif

                @php
                    $isExecNav = Auth::user()->isOwner() || Auth::user()->isGM();
                    $salesOpen = !$isExecNav || request()->routeIs('sales*');
                    $opsOpen = !$isExecNav || request()->routeIs('operations*');
                    $whOpen = !$isExecNav || request()->routeIs('warehouse*');
                    $purchOpen = !$isExecNav || request()->routeIs('purchasing*');
                    $finOpen = !$isExecNav || request()->routeIs('finance*');
                    $facOpen = !$isExecNav || request()->routeIs('factories*');
                    $maintOpen = !$isExecNav || request()->routeIs('maintenance*');
                    $adminOpen = !$isExecNav || request()->routeIs('tasks*') || request()->routeIs('users*') || request()->routeIs('executive.pricing*') || request()->routeIs('departmentReports*');
                @endphp

                <!-- 1. المبيعات والعملاء -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->isSales())
                <div class="border border-slate-100 rounded-2xl bg-slate-50/40 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_sales')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100/80 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-bag-shopping text-emerald-600"></i>
                            <span>المبيعات والعملاء</span>
                        </span>
                        <i id="icon_nav_sales" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $salesOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_sales" class="px-2 pb-2 space-y-1 {{ $salesOpen ? '' : 'hidden' }}">
                    <a href="{{ route('sales.customers') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('sales.customers*') ? 'bg-emerald-50 text-brand-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-users text-emerald-600"></i>
                        <span>قائمة العملاء واللوجوهات</span>
                    </a>
                    <a href="{{ route('sales.orders') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('sales.orders*') ? 'bg-emerald-50 text-brand-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-file-invoice text-emerald-600"></i>
                            <span>طلبات المبيعات</span>
                        </div>
                        <span class="text-xs bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-full">
                            {{ \App\Models\SalesOrder::count() }}
                        </span>
                    </a>
                    <a href="{{ route('sales.orders.create') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold text-brand-700 bg-brand-50 hover:bg-brand-100/80 transition">
                        <i class="fa-solid fa-plus-circle"></i>
                        <span>تسجيل طلب جديد لعميل</span>
                    </a>
                    </div>
                </div>
                @endif

                <!-- 2. التشغيل والإنتاج -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->isOperations())
                <div class="border border-slate-100 rounded-2xl bg-slate-50/40 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_operations')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100/80 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-industry text-blue-600"></i>
                            <span>إدارة التشغيل والإنتاج</span>
                        </span>
                        <i id="icon_nav_operations" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $opsOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_operations" class="px-2 pb-2 space-y-1 {{ $opsOpen ? '' : 'hidden' }}">
                    <a href="{{ route('operations.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('operations.index') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-sliders text-blue-600"></i>
                        <span>تخطيط أوامر التشغيل</span>
                    </a>
                    <a href="{{ route('operations.workOrders') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('operations.workOrders*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-gears text-blue-600"></i>
                            <span>أوامر الشغل للخطوط</span>
                        </div>
                        <span class="text-xs bg-blue-100 text-blue-800 font-bold px-2 py-0.5 rounded-full">
                            {{ \App\Models\ProductionOrder::whereIn('status', ['ready', 'in_progress'])->count() }}
                        </span>
                    </a>
                    <a href="{{ route('operations.requisitions') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('operations.requisitions*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-boxes-stacked text-blue-600"></i>
                            <span>طلبات واستلام الخامات</span>
                        </div>
                        @php
                            $inTransit = \App\Models\MaterialRequisition::where('status', 'issued')->count();
                        @endphp
                        @if($inTransit > 0)
                            <span class="text-[11px] bg-emerald-100 text-emerald-800 font-bold px-2 py-0.5 rounded-full animate-pulse">
                                {{ $inTransit }} جاهز للاستلام
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('operations.hourlyReports') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('operations.hourlyReports*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-clock-rotate-left text-blue-600"></i>
                        <span>تقارير الماكينات كل ساعة</span>
                    </a>
                    <a href="{{ route('operations.warehouseStock') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('operations.warehouseStock*') ? 'bg-blue-50 text-blue-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-boxes-stacked text-blue-600"></i>
                        <span>أرصدة المخازن (عرض لحظي)</span>
                    </a>
                    </div>
                </div>
                @endif

                <!-- 3. المخازن المركزية -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->isWarehouse())
                <div class="border border-slate-100 rounded-2xl bg-slate-50/40 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_warehouse')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100/80 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-warehouse text-amber-600"></i>
                            <span>المخازن المركزية</span>
                        </span>
                        <i id="icon_nav_warehouse" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $whOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_warehouse" class="px-2 pb-2 space-y-1 {{ $whOpen ? '' : 'hidden' }}">
                    <a href="{{ route('warehouse.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.index') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
                        <span>نظرة عامة على المخزن</span>
                    </a>
                    <a href="{{ route('warehouse.rawMaterials') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.rawMaterials') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-cubes-stacked text-amber-600"></i>
                        <span>المواد الخام ومستلزمات الكوڤير</span>
                    </a>
                    <a href="{{ route('warehouse.finishedGoods') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.finishedGoods') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-box-open text-amber-600"></i>
                        <span>المنتج التام (الكوڤير والأكياس)</span>
                    </a>
                    <a href="{{ route('warehouse.spareParts') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.spareParts') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-wrench text-amber-600"></i>
                        <span>قطع غيار الماكينات</span>
                    </a>
                    <a href="{{ route('warehouse.materialRequisitions') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.materialRequisitions*') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-clipboard-check text-amber-600"></i>
                            <span>طلبات صرف التشغيل</span>
                        </div>
                        <span class="text-xs bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded-full">
                            {{ \App\Models\MaterialRequisition::where('status', 'requested')->count() }}
                        </span>
                    </a>
                    <a href="{{ route('warehouse.vouchers') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.vouchers*') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-receipt text-amber-600"></i>
                        <span>سندات الاستلام والصرف (طباعة)</span>
                    </a>
                    <a href="{{ route('warehouse.inspections.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.inspections*') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-clipboard-check text-amber-600"></i>
                        <span>محاضر فحص واستلام</span>
                    </a>
                    <a href="{{ route('warehouse.dailyChecks') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.dailyChecks*') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-clipboard-list text-amber-600"></i>
                        <span>الجرد اليومي للمخزن</span>
                    </a>
                    <a href="{{ route('warehouse.reports') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.reports*') && !request()->routeIs('warehouse.reports.archived*') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-chart-pie text-amber-600"></i>
                        <span>تقارير المخازن وحركة الأصناف</span>
                    </a>
                    <a href="{{ route('warehouse.reports.archived') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('warehouse.reports.archived*') ? 'bg-amber-50 text-amber-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-box-archive text-amber-600"></i>
                        <span>أرشيف التقارير المعتمدة</span>
                    </a>
                    </div>
                </div>
                @endif

                <!-- 4. المشتريات والتوريدات -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->isPurchasing())
                <div class="border border-slate-100 rounded-2xl bg-slate-50/40 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_purchasing')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100/80 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-cart-flatbed text-purple-600"></i>
                            <span>المشتريات وسلاسل الإمداد</span>
                        </span>
                        <i id="icon_nav_purchasing" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $purchOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_purchasing" class="px-2 pb-2 space-y-1 {{ $purchOpen ? '' : 'hidden' }}">
                    <a href="{{ route('purchasing.warehouseShortages') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('purchasing.warehouseShortages*') ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-triangle-exclamation text-rose-500"></i>
                            <span>نواقص المخازن وتنبيهات الطلب</span>
                        </div>
                        @php
                            $shortageAlerts = \App\Models\RawMaterial::where('status', true)->where(function($q) {
                                $q->whereColumn('current_stock', '<=', 'reorder_level')->orWhere('current_stock', '<=', 0);
                            })->count();
                        @endphp
                        @if($shortageAlerts > 0)
                            <span class="text-xs bg-rose-100 text-rose-700 font-bold px-2 py-0.5 rounded-full">
                                {{ $shortageAlerts }}
                            </span>
                        @endif
                    </a>
                    <a href="{{ route('purchasing.requisitions') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('purchasing.requisitions*') ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-bell-concierge text-purple-600"></i>
                            <span>طلبات النواقص من المخزن</span>
                        </div>
                        <span class="text-xs bg-purple-100 text-purple-800 font-bold px-2 py-0.5 rounded-full">
                            {{ \App\Models\PurchaseRequisition::where('status', 'pending_procurement')->count() }}
                        </span>
                    </a>
                    <a href="{{ route('purchasing.orders') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('purchasing.orders*') ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-truck-ramp-box text-purple-600"></i>
                        <span>أوامر الشراء (موردين + خطوط 14%)</span>
                    </a>
                    <a href="{{ route('purchasing.suppliers') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('purchasing.suppliers*') ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-handshake text-purple-600"></i>
                        <span>سجل الموردين والتصنيع الخارجي</span>
                    </a>
                    </div>
                </div>
                @endif

                <!-- 5. الحسابات والمالية -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->isFinance())
                <div class="border border-slate-100 rounded-2xl bg-slate-50/40 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_finance')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100/80 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-scale-balanced text-teal-600"></i>
                            <span>المالية والحسابات والقيود</span>
                        </span>
                        <i id="icon_nav_finance" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $finOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_finance" class="px-2 pb-2 space-y-1 {{ $finOpen ? '' : 'hidden' }}">
                    <a href="{{ route('finance.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.index') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-chart-line text-teal-600"></i>
                        <span>لوحة الحسابات والسيولة</span>
                    </a>
                    <a href="{{ route('finance.customers') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.customers*') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-users text-teal-600"></i>
                        <span>مستحقات العملاء وسندات القبض</span>
                    </a>
                    <a href="{{ route('finance.suppliers') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.suppliers*') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-handshake text-teal-600"></i>
                        <span>حسابات الموردين والعربونات</span>
                    </a>
                    <a href="{{ route('finance.treasury') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.treasury*') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-vault text-teal-600"></i>
                        <span>حركة الخزينة وسندات الصرف/القبض</span>
                    </a>
                    <a href="{{ route('finance.expenses') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.expenses*') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-file-invoice-dollar text-teal-600"></i>
                        <span>المصروفات العمومية والتشغيلية</span>
                    </a>
                    <a href="{{ route('finance.journal') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.journal*') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-book-journal-whills text-teal-600"></i>
                        <span>دفتر اليومية العامة والقيود المزدوجة</span>
                    </a>
                    <a href="{{ route('finance.analysis.october') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.analysis*') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-table-list text-teal-600"></i>
                        <span>التحليل المالي الشهري (أكتوبر)</span>
                    </a>
                    <a href="{{ route('finance.pricing') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.pricing*') ? 'bg-teal-50 text-teal-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-tags text-teal-600"></i>
                        <span>محرك التسعير وتكاليف BOM</span>
                    </a>
                    <a href="{{ route('finance.lossAlarms') }}" class="flex items-center justify-between px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('finance.lossAlarms*') ? 'bg-rose-50 text-rose-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                            <span>شاشة إنذارات الخسارة</span>
                        </div>
                        @if($headerLossAlarms > 0)
                        <span class="text-xs bg-rose-100 text-rose-800 font-bold px-2 py-0.5 rounded-full">
                            {{ $headerLossAlarms }}
                        </span>
                        @endif
                    </a>
                    </div>
                </div>
                @endif

                <!-- 6. المصانع والخطوط المستقلة (مراكز ربح 14%) -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->isOperations() || Auth::user()->isFinance())
                <div class="border border-slate-100 rounded-2xl bg-slate-50/40 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_factories')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100/80 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-microchip text-indigo-600"></i>
                            <span>المصانع والخطوط المستقلة (6)</span>
                        </span>
                        <i id="icon_nav_factories" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $facOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_factories" class="px-2 pb-2 space-y-1 {{ $facOpen ? '' : 'hidden' }}">
                    <a href="{{ route('factories.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('factories*') ? 'bg-indigo-50 text-indigo-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-chart-pie text-indigo-600"></i>
                        <span>مراكز ربحية المصانع والـ 14%</span>
                    </a>
                    </div>
                </div>
                @endif

                <!-- 7. الصيانة والمعدات -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM() || Auth::user()->isMaintenance())
                <div class="border border-slate-100 rounded-2xl bg-slate-50/40 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_maintenance')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-700 hover:bg-slate-100/80 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-screwdriver-wrench text-orange-600"></i>
                            <span>الصيانة الهندسية</span>
                        </span>
                        <i id="icon_nav_maintenance" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $maintOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_maintenance" class="px-2 pb-2 space-y-1 {{ $maintOpen ? '' : 'hidden' }}">
                    <a href="{{ route('maintenance.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('maintenance*') ? 'bg-orange-50 text-orange-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-oil-can text-orange-600"></i>
                        <span>ماكينات الخطوط وجاهزيتها</span>
                    </a>
                    @if(Auth::user()->email === 'fadi@alphaegypt.com' || Auth::user()->isMaintenance())
                    <a href="{{ route('departmentReports.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('departmentReports*') ? 'bg-red-50 text-red-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-envelope-open-text text-red-600"></i>
                        <span>تقارير تسليم الأقسام اليومية</span>
                    </a>
                    <a href="{{ route('tasks.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('tasks*') ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-business-time text-purple-600"></i>
                        <span>متابعة إنتاجية مكن الجوانتي</span>
                    </a>
                    @endif
                    </div>
                </div>
                @endif

                <!-- 8. الإدارة العليا والمستخدمين -->
                @if(Auth::user()->isOwner() || Auth::user()->isGM())
                <div class="border border-amber-200/70 rounded-2xl bg-amber-50/30 overflow-hidden">
                    <button type="button" onclick="toggleNavGroup('nav_admin')" class="w-full flex items-center justify-between px-3 py-2.5 text-xs font-extrabold text-slate-800 hover:bg-amber-100/50 transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-crown text-amber-500"></i>
                            <span>الإدارة العليا والتكليفات</span>
                        </span>
                        <i id="icon_nav_admin" class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 {{ $adminOpen ? 'rotate-180' : '' }}"></i>
                    </button>
                    <div id="nav_admin" class="px-2 pb-2 space-y-1 {{ $adminOpen ? '' : 'hidden' }}">
                    <a href="{{ route('executive.pricing') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('executive.pricing*') ? 'bg-amber-100 text-amber-900 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-coins text-amber-600"></i>
                        <span>مركز تسعير الخامات والكوڤير</span>
                    </a>
                    <a href="{{ route('departmentReports.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('departmentReports*') ? 'bg-red-50 text-red-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-envelope-open-text text-red-600"></i>
                        <span>تقارير تسليم الأقسام اليومية</span>
                    </a>
                    <a href="{{ route('tasks.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('tasks*') ? 'bg-purple-50 text-purple-700 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-list-check text-purple-600"></i>
                        <span>المهام والتكليفات الإضافية</span>
                    </a>
                    <a href="{{ route('users.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition {{ request()->routeIs('users*') ? 'bg-slate-100 text-slate-900 font-bold' : 'text-slate-600 hover:bg-slate-50' }}">
                        <i class="fa-solid fa-user-shield text-slate-700"></i>
                        <span>إدارة المديرين والموظفين</span>
                    </a>
                    </div>
                </div>
                @endif

            </div>

            <!-- Footer info in sidebar -->
            <div class="p-4 border-t border-slate-200 text-xs text-slate-500 bg-slate-50 text-center">
                <img src="{{ asset('images/alpha_logo_nav.png') }}" class="h-8 mx-auto object-contain mb-1.5 drop-shadow-sm">
                <div class="font-black text-slate-800">شركة الفا ايجبت</div>
                <div class="text-[10px] text-slate-400">لصناعة مواد التغليف الحديث © {{ date('Y') }}</div>
            </div>
        </aside>

        <!-- MAIN CONTENT AREA -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto lg:h-full">
            <!-- Flash Notifications -->
            @if(session('success'))
                <div class="mb-6 bg-emerald-50 border-r-4 border-brand-600 p-4 rounded-xl shadow-sm flex items-start gap-3 no-print">
                    <i class="fa-solid fa-circle-check text-brand-600 text-lg mt-0.5"></i>
                    <div class="text-sm font-semibold text-emerald-900">{!! session('success') !!}</div>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 bg-rose-50 border-r-4 border-rose-600 p-4 rounded-xl shadow-sm flex items-start gap-3 no-print">
                    <i class="fa-solid fa-circle-exclamation text-rose-600 text-lg mt-0.5"></i>
                    <div class="text-sm font-semibold text-rose-900">{!! session('error') !!}</div>
                </div>
            @endif

            @if(session('info'))
                <div class="mb-6 bg-blue-50 border-r-4 border-blue-600 p-4 rounded-xl shadow-sm flex items-start gap-3 no-print">
                    <i class="fa-solid fa-circle-info text-blue-600 text-lg mt-0.5"></i>
                    <div class="text-sm font-semibold text-blue-900">{!! session('info') !!}</div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Navigation & Dropdown Scripts -->
    <script>
        // Mobile Sidebar Toggle
        const toggleBtn = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        if (toggleBtn && sidebar) {
            toggleBtn.addEventListener('click', () => {
                sidebar.classList.toggle('hidden');
                sidebar.classList.toggle('fixed');
                sidebar.classList.toggle('inset-y-0');
                sidebar.classList.toggle('right-0');
                sidebar.classList.toggle('z-50');
            });
        }

        // Robust Dropdown Handler (Click to lock open + Smooth safe hover)
        function setupDropdown(wrapperId, triggerBtnId, menuId) {
            const wrapper = document.getElementById(wrapperId);
            const trigger = document.getElementById(triggerBtnId);
            const menu = document.getElementById(menuId);
            if (!wrapper || !trigger || !menu) return;

            let closeTimer = null;

            function openMenu() {
                if (closeTimer) clearTimeout(closeTimer);
                document.querySelectorAll('.dropdown-menu-custom').forEach(m => {
                    if (m !== menu) m.classList.add('hidden');
                });
                menu.classList.remove('hidden');
            }

            function closeMenu(delay = 0) {
                if (delay === 0) {
                    menu.classList.add('hidden');
                } else {
                    if (closeTimer) clearTimeout(closeTimer);
                    closeTimer = setTimeout(() => {
                        menu.classList.add('hidden');
                    }, delay);
                }
            }

            // Click toggle: Locks open until outside click or selecting an item
            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                if (menu.classList.contains('hidden')) {
                    openMenu();
                } else {
                    closeMenu(0);
                }
            });

            // Smooth Hover: open on enter, 350ms grace period on leave
            wrapper.addEventListener('mouseenter', () => {
                openMenu();
            });

            wrapper.addEventListener('mouseleave', () => {
                closeMenu(350);
            });

            menu.addEventListener('mouseenter', () => {
                if (closeTimer) clearTimeout(closeTimer);
            });

            menu.addEventListener('mouseleave', () => {
                closeMenu(350);
            });
        }

        setupDropdown('userProfileDropdown', 'userProfileBtn', 'userProfileMenu');
        setupDropdown('execNotifDropdown', 'execNotifBtn', 'execNotifMenu');

        // Sidebar Accordion Toggle
        function toggleNavGroup(groupId) {
            const group = document.getElementById(groupId);
            const icon = document.getElementById('icon_' + groupId);
            if (!group) return;
            const isHidden = group.classList.contains('hidden');
            group.classList.toggle('hidden', !isHidden);
            if (icon) {
                icon.classList.toggle('rotate-180', isHidden);
            }
        }

        // Click outside closes all dropdowns
        document.addEventListener('click', (e) => {
            if (!e.target.closest('#userProfileDropdown') && !e.target.closest('#execNotifDropdown')) {
                document.querySelectorAll('.dropdown-menu-custom').forEach(m => m.classList.add('hidden'));
            }
        });

        // ESC key closes all dropdowns
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.dropdown-menu-custom').forEach(m => m.classList.add('hidden'));
                closeDeptReportModal();
            }
        });

        function openDeptReportModal() {
            const m = document.getElementById('deptReportModal');
            if (m) {
                m.style.display = 'flex';
                m.classList.remove('hidden');
            }
        }

        function closeDeptReportModal() {
            const m = document.getElementById('deptReportModal');
            if (m) {
                m.style.display = 'none';
                m.classList.add('hidden');
            }
        }
    </script>
    @if(!Auth::user()->isTopManagement())
    <!-- Modal: Submit Daily Department Report to Top Management -->
    <div id="deptReportModal" onclick="if(event.target === this) closeDeptReportModal()" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4" style="display: none;">
        <div onclick="event.stopPropagation()" class="bg-white rounded-3xl shadow-2xl max-w-lg w-full p-6 space-y-4 border border-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-paper-plane text-amber-600"></i>
                    <span>تسليم تقرير اليوم للإدارة العليا</span>
                </h3>
                <button type="button" onclick="closeDeptReportModal()" class="text-slate-400 hover:text-slate-700 font-bold text-lg cursor-pointer">✕</button>
            </div>

            <form method="POST" action="{{ route('departmentReports.store') }}" class="space-y-4 text-xs">
                @csrf
                <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 text-slate-700">
                    <div>القسم / المسؤول: <b>{{ Auth::user()->name }}</b> ({{ Auth::user()->role_arabic_name }})</div>
                    <div>تاريخ التقرير: <b class="font-mono">{{ date('Y-m-d') }}</b> — يرسل مباشرة إلى <b>د. عزت الفيل & م. بولا الفيل</b></div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">ملخص ما تم إنجازه اليوم *</label>
                    <textarea name="summary" rows="3" required placeholder="اكتب ملخص العمل المنجز اليوم (مثال: تم إتمام مراجعة طلبات الشراء / تم جرد الأصناف / تم تسجيل تقارير الساعات...)" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-1 focus:ring-amber-600 outline-none">{{ $myTodayDeptReport->summary ?? '' }}</textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">معوقات أو ملاحظات تحتاج قرار الإدارة (اختياري)</label>
                    <textarea name="issues" rows="2" placeholder="أي نواقص أو أعطال أو طلبات عاجلة للإدارة العليا..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:ring-1 focus:ring-amber-600 outline-none">{{ $myTodayDeptReport->issues ?? '' }}</textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" onclick="closeDeptReportModal()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold cursor-pointer">إلغاء</button>
                    <button type="submit" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl font-bold shadow cursor-pointer">إرسال واعتماد التسليم</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    @stack('scripts')
</body>
</html>

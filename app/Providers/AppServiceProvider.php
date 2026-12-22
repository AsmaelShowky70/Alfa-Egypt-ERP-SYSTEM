<?php

namespace App\Providers;

use App\Models\DailyInventoryCheck;
use App\Models\FinancialTransaction;
use App\Models\HourlyMachineReport;
use App\Models\Machine;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\ReceivingInspection;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\TaskFollowUp;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            if (! Auth::check() || ! Auth::user()->isTopManagement()) {
                $view->with([
                    'execNotifications' => [],
                    'execPendingCount' => 0,
                    'execDeliveredCount' => 0,
                ]);

                return;
            }

            $today = Carbon::today()->toDateString();

            $salesToday = SalesOrder::whereDate('created_at', $today)->count();
            $opsHourlyToday = HourlyMachineReport::whereDate('report_date', $today)->count();
            $whChecksToday = DailyInventoryCheck::whereDate('check_date', $today)->count();
            $whInspectionsToday = ReceivingInspection::whereDate('inspection_date', $today)->count();
            $whVouchersToday = StockMovement::whereDate('voucher_date', $today)->count();
            $purchOrdersToday = PurchaseOrder::whereDate('order_date', $today)->count();
            $purchPendingReqs = PurchaseRequisition::where('status', 'pending_procurement')->count();
            $finTxnsToday = FinancialTransaction::whereDate('created_at', $today)->count();

            $gloveIds = Machine::whereIn('code', ['MCH-GLV-CUT01', 'MCH-GLV-PCK01'])->pluck('id');
            $gloveHourlyToday = HourlyMachineReport::whereIn('machine_id', $gloveIds)->whereDate('report_date', $today)->count();
            $gloveFollowUpToday = TaskFollowUp::whereDate('report_date', $today)
                ->whereHas('taskAssignment', fn ($q) => $q->whereIn('machine_id', $gloveIds))
                ->count();

            $wipesId = Machine::where('code', 'MCH-WIPES-01')->value('id');
            $wipesHourlyToday = $wipesId
                ? HourlyMachineReport::where('machine_id', $wipesId)->whereDate('report_date', $today)->count()
                : 0;
            $wipesFollowUpToday = $wipesId
                ? TaskFollowUp::whereDate('report_date', $today)
                    ->whereHas('taskAssignment', fn ($q) => $q->where('machine_id', $wipesId))
                    ->count()
                : 0;

            $notifications = [
                [
                    'dept' => 'المبيعات',
                    'delivered' => $salesToday > 0,
                    'title' => $salesToday > 0 ? "تم تسجيل {$salesToday} طلبية مبيعات اليوم" : 'لم تُسجل طلبيات مبيعات اليوم حتى الآن',
                    'route' => route('sales.orders'),
                    'icon' => 'fa-bag-shopping',
                ],
                [
                    'dept' => 'التشغيل والإنتاج',
                    'delivered' => $opsHourlyToday > 0,
                    'title' => $opsHourlyToday > 0 ? "تم رفع {$opsHourlyToday} تقرير ساعة تشغيل اليوم" : 'لم تُرفع تقارير ساعات التشغيل اليوم',
                    'route' => route('operations.hourlyReports'),
                    'icon' => 'fa-industry',
                ],
                [
                    'dept' => 'المخازن المركزية',
                    'delivered' => ($whChecksToday + $whInspectionsToday + $whVouchersToday) > 0,
                    'title' => ($whChecksToday + $whInspectionsToday + $whVouchersToday) > 0
                        ? "تم تسليم {$whChecksToday} جرد، {$whInspectionsToday} محضر فحص، {$whVouchersToday} سند"
                        : 'لم يُسلم الجرد اليومي أو محاضر الفحص اليوم',
                    'route' => route('warehouse.dailyChecks'),
                    'icon' => 'fa-warehouse',
                ],
                [
                    'dept' => 'المشتريات',
                    'delivered' => $purchOrdersToday > 0 || $purchPendingReqs === 0,
                    'title' => $purchPendingReqs > 0
                        ? "يوجد {$purchPendingReqs} طلب نواقص بانتظار الرد من المشتريات"
                        : ($purchOrdersToday > 0 ? "تم إصدار {$purchOrdersToday} أمر شراء اليوم" : 'لا توجد طلبات نواقص معلقة'),
                    'route' => route('purchasing.requisitions'),
                    'icon' => 'fa-cart-flatbed',
                ],
                [
                    'dept' => 'المالية والحسابات',
                    'delivered' => $finTxnsToday > 0,
                    'title' => $finTxnsToday > 0 ? "تم ترحيل {$finTxnsToday} حركة مالية اليوم" : 'لم تُسجل حركات مالية جديدة اليوم',
                    'route' => route('finance.index'),
                    'icon' => 'fa-scale-balanced',
                ],
                [
                    'dept' => 'إنتاجية الجوانتي (فادي أشرف)',
                    'delivered' => ($gloveHourlyToday + $gloveFollowUpToday) > 0,
                    'title' => ($gloveHourlyToday + $gloveFollowUpToday) > 0
                        ? "تم تسليم متابعة إنتاجية الجوانتي اليوم ({$gloveHourlyToday} ساعة / {$gloveFollowUpToday} تقرير)"
                        : 'لم يُسلم تقرير إنتاجية مكنتي الجوانتي اليوم',
                    'route' => route('tasks.index'),
                    'icon' => 'fa-hand-holding-hand',
                ],
                [
                    'dept' => 'إنتاجية الوايبس (جرجس غطاس)',
                    'delivered' => ($wipesHourlyToday + $wipesFollowUpToday) > 0,
                    'title' => ($wipesHourlyToday + $wipesFollowUpToday) > 0
                        ? "تم تسليم تقرير ماكينة الوايبس اليوم ({$wipesHourlyToday} ساعة / {$wipesFollowUpToday} تقرير)"
                        : 'لم يُسلم تقرير إنتاجية ماكينة الوايبس اليوم',
                    'route' => route('tasks.index'),
                    'icon' => 'fa-soap',
                ],
            ];

            $pendingCount = collect($notifications)->where('delivered', false)->count();
            $deliveredCount = collect($notifications)->where('delivered', true)->count();

            $view->with([
                'execNotifications' => $notifications,
                'execPendingCount' => $pendingCount,
                'execDeliveredCount' => $deliveredCount,
            ]);
        });
    }
}

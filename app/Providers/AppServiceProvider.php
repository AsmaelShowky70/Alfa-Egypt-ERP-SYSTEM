<?php

namespace App\Providers;

use App\Models\DailyInventoryCheck;
use App\Models\DepartmentDailyReport;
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
        if (config('database.default') === 'sqlite' && basename(base_path()) === 'public_html') {
            $parentDir = dirname(base_path());
            $persistentDir = $parentDir.DIRECTORY_SEPARATOR.'erp_data';
            $persistentDb = $persistentDir.DIRECTORY_SEPARATOR.'database.sqlite';

            if (@is_writable($parentDir) || @is_dir($persistentDir)) {
                if (! is_dir($persistentDir)) {
                    @mkdir($persistentDir, 0755, true);
                }
                if (is_dir($persistentDir) && is_writable($persistentDir)) {
                    $resetMarker = $persistentDir.DIRECTORY_SEPARATOR.'.reset_2026_12_22_prelaunch_v1';
                    if (! file_exists($persistentDb) || ! file_exists($resetMarker)) {
                        $source = file_exists(database_path('seed_template.sqlite'))
                            ? database_path('seed_template.sqlite')
                            : database_path('database.sqlite');
                        if (file_exists($source)) {
                            @copy($source, $persistentDb);
                            @file_put_contents($resetMarker, date('c'));
                        }
                    }
                    config(['database.connections.sqlite.database' => $persistentDb]);
                }
            }
        }
    }

    public function boot(): void
    {
        if (config('database.default') === 'sqlite') {
            $dbPath = config('database.connections.sqlite.database');
            $templatePath = database_path('seed_template.sqlite');
            if ($dbPath && $dbPath !== ':memory:' && ! file_exists($dbPath) && file_exists($templatePath)) {
                @copy($templatePath, $dbPath);
            }
        }

        View::composer(['layouts.app', 'dashboard.executive'], function ($view) {
            if (! Auth::check()) {
                return;
            }

            $user = Auth::user();
            $today = Carbon::today()->toDateString();

            if (! $user->isTopManagement()) {
                $myTodayReport = DepartmentDailyReport::where('department_key', $user->role)
                    ->whereDate('report_date', $today)
                    ->first();

                $view->with([
                    'myTodayDeptReport' => $myTodayReport,
                    'execNotifications' => [],
                    'execPendingCount' => 0,
                    'execDeliveredCount' => 0,
                ]);

                return;
            }

            $dailyReports = DepartmentDailyReport::with('user')
                ->whereDate('report_date', $today)
                ->get()
                ->keyBy('department_key');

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

            $buildStatus = function (string $key, string $dept, bool $hasActivityToday, string $activityMsg, string $missingMsg, string $route, string $icon) use ($dailyReports) {
                $report = $dailyReports->get($key);
                $delivered = $report !== null || $hasActivityToday;

                if ($report) {
                    $timeStr = $report->submitted_at ? $report->submitted_at->format('H:i') : '';
                    $title = "تم تسليم تقرير اليوم ({$timeStr}): ".mb_strimwidth($report->summary, 0, 55, '...');
                } elseif ($hasActivityToday) {
                    $title = $activityMsg;
                } else {
                    $title = $missingMsg;
                }

                return [
                    'dept' => $dept,
                    'delivered' => $delivered,
                    'has_explicit_report' => $report !== null,
                    'title' => $title,
                    'route' => $report ? route('departmentReports.index') : $route,
                    'icon' => $icon,
                ];
            };

            $notifications = [
                $buildStatus(
                    'sales',
                    'المبيعات',
                    $salesToday > 0,
                    "تم تسجيل {$salesToday} طلبية مبيعات اليوم",
                    'لم يُسلم تقرير اليوم ولم تُسجل طلبيات مبيعات',
                    route('sales.orders'),
                    'fa-bag-shopping'
                ),
                $buildStatus(
                    'operations',
                    'التشغيل والإنتاج',
                    $opsHourlyToday > 0,
                    "تم رفع {$opsHourlyToday} تقرير ساعة تشغيل اليوم",
                    'لم يُسلم تقرير اليوم ولم تُرفع تقارير ساعات',
                    route('operations.hourlyReports'),
                    'fa-industry'
                ),
                $buildStatus(
                    'warehouse',
                    'المخازن المركزية',
                    ($whChecksToday + $whInspectionsToday + $whVouchersToday) > 0,
                    "تم تسليم {$whChecksToday} جرد، {$whInspectionsToday} محضر فحص، {$whVouchersToday} سند",
                    'لم يُسلم تقرير اليوم أو الجرد اليومي اليوم',
                    route('warehouse.dailyChecks'),
                    'fa-warehouse'
                ),
                $buildStatus(
                    'purchasing',
                    'المشتريات',
                    $purchOrdersToday > 0,
                    "تم إصدار {$purchOrdersToday} أمر شراء اليوم",
                    $purchPendingReqs > 0
                        ? "لم يُسلم تقرير اليوم (ويوجد {$purchPendingReqs} طلب نواقص معلق)"
                        : 'لم يُسلم تقرير اليوم ولم تصدر أوامر شراء اليوم',
                    route('purchasing.orders'),
                    'fa-cart-flatbed'
                ),
                $buildStatus(
                    'finance',
                    'المالية والحسابات',
                    $finTxnsToday > 0,
                    "تم ترحيل {$finTxnsToday} حركة مالية اليوم",
                    'لم يُسلم تقرير اليوم ولم تُسجل حركات مالية',
                    route('finance.index'),
                    'fa-scale-balanced'
                ),
                $buildStatus(
                    'maintenance',
                    'إنتاجية الجوانتي (فادي أشرف)',
                    ($gloveHourlyToday + $gloveFollowUpToday) > 0,
                    "تم تسليم متابعة إنتاجية الجوانتي اليوم ({$gloveHourlyToday} ساعة / {$gloveFollowUpToday} تقرير)",
                    'لم يُسلم تقرير إنتاجية مكنتي الجوانتي اليوم',
                    route('tasks.index'),
                    'fa-hand-holding-hand'
                ),
                $buildStatus(
                    'wipes_supervisor',
                    'إنتاجية الوايبس (جرجس غطاس)',
                    ($wipesHourlyToday + $wipesFollowUpToday) > 0,
                    "تم تسليم تقرير ماكينة الوايبس اليوم ({$wipesHourlyToday} ساعة / {$wipesFollowUpToday} تقرير)",
                    'لم يُسلم تقرير إنتاجية ماكينة الوايبس اليوم',
                    route('tasks.index'),
                    'fa-soap'
                ),
            ];

            $pendingCount = collect($notifications)->where('delivered', false)->count();
            $deliveredCount = collect($notifications)->where('delivered', true)->count();

            $view->with([
                'myTodayDeptReport' => null,
                'execNotifications' => $notifications,
                'execPendingCount' => $pendingCount,
                'execDeliveredCount' => $deliveredCount,
            ]);
        });
    }
}

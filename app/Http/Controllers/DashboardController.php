<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DailyInventoryCheck;
use App\Models\Factory;
use App\Models\FinancialTransaction;
use App\Models\HourlyMachineReport;
use App\Models\Machine;
use App\Models\MaterialRequisition;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\RawMaterial;
use App\Models\ReceivingInspection;
use App\Models\SalesOrder;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\TaskAssignment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $today = Carbon::today()->toDateString();

        // 1. Common KPIs and Alarm Counters
        $lossAlarmsCount = SalesOrder::where('has_loss_alarm', true)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->count();

        $lowStockMaterialsCount = RawMaterial::whereColumn('current_stock', '<=', 'reorder_level')->count();
        $pendingOperationsCount = SalesOrder::where('status', 'pending_operations')->count();
        $pendingPurchasingRequisitionsCount = PurchaseRequisition::where('status', 'pending_procurement')->count();

        // 2. Data payload tailored specifically to the user's role
        $data = [
            'user' => $user,
            'lossAlarmsCount' => $lossAlarmsCount,
            'lowStockMaterialsCount' => $lowStockMaterialsCount,
            'pendingOperationsCount' => $pendingOperationsCount,
            'pendingPurchasingRequisitionsCount' => $pendingPurchasingRequisitionsCount,
        ];

        if ($user->isOwner() || $user->isGM()) {
            // Executive Top Management Dashboard
            $totalSalesRevenue = FinancialTransaction::where('type', 'customer_payment')->sum('amount');
            $totalExpenses = FinancialTransaction::whereIn('type', ['fixed_cost', 'variable_cost', 'supplier_payment'])->sum('amount');
            $totalFactoryMarkup14 = FinancialTransaction::where('type', 'factory_internal_14_markup')->sum('amount');

            $warehouseRawValue = RawMaterial::sum(\DB::raw('current_stock * unit_cost'));
            $warehouseFinishedValue = Product::sum(\DB::raw('current_stock * cost_price'));
            $totalWarehouseValue = $warehouseRawValue + $warehouseFinishedValue;

            $factories = Factory::withCount(['machines', 'productionOrders'])->get();
            $recentOrders = SalesOrder::with(['customer', 'items.product'])->latest()->take(6)->get();
            $hourlyReportsToday = HourlyMachineReport::with(['machine', 'factory'])
                ->whereDate('report_date', $today)
                ->latest()
                ->take(8)
                ->get();

            // Factory P&L calculations
            $factoryPerformance = [];
            foreach ($factories as $f) {
                $rev = FinancialTransaction::where('factory_id', $f->id)->whereIn('type', ['customer_payment', 'factory_internal_14_markup'])->sum('amount');
                $cost = FinancialTransaction::where('factory_id', $f->id)->whereIn('type', ['variable_cost', 'fixed_cost'])->sum('amount');
                $factoryPerformance[] = [
                    'name' => $f->name,
                    'code' => $f->code,
                    'type' => $f->type,
                    'revenue' => (float) $rev,
                    'cost' => (float) $cost,
                    'profit' => (float) ($rev - $cost),
                ];
            }

            $lossOrders = SalesOrder::with('customer')
                ->where('has_loss_alarm', true)
                ->latest()
                ->take(5)
                ->get();

            // Company-wide 5-stage live pipeline & daily department status
            $pipelineStats = [
                'salesOrdersTotal' => SalesOrder::count(),
                'salesPendingOps' => $pendingOperationsCount,
                'activeWorkOrders' => ProductionOrder::whereIn('status', ['ready', 'in_progress'])->count(),
                'pendingMaterialReqs' => MaterialRequisition::where('status', 'requested')->count(),
                'pendingPurchaseReqs' => $pendingPurchasingRequisitionsCount,
                'activePurchaseOrders' => PurchaseOrder::whereNotIn('status', ['received_in_warehouse', 'cancelled'])->count(),
                'todayHourlyCount' => HourlyMachineReport::whereDate('report_date', $today)->count(),
                'todayChecksCount' => DailyInventoryCheck::whereDate('check_date', $today)->count(),
                'todayInspectionsCount' => ReceivingInspection::whereDate('inspection_date', $today)->count(),
                'todaySalesCount' => SalesOrder::whereDate('created_at', $today)->count(),
                'todayFinanceCount' => FinancialTransaction::whereDate('created_at', $today)->count(),
            ];

            $data = array_merge($data, compact(
                'totalSalesRevenue',
                'totalExpenses',
                'totalFactoryMarkup14',
                'totalWarehouseValue',
                'factories',
                'recentOrders',
                'hourlyReportsToday',
                'factoryPerformance',
                'lossOrders',
                'pipelineStats'
            ));

            return view('dashboard.executive', $data);
        }

        if ($user->isSales()) {
            // Sales Department Dashboard
            $totalCustomers = Customer::where('status', true)->count();
            $totalOrdersCount = SalesOrder::count();
            $activeOrdersCount = SalesOrder::whereNotIn('status', ['completed', 'cancelled'])->count();
            $totalSalesValue = SalesOrder::sum('total_amount');

            $recentOrders = SalesOrder::with(['customer', 'items.product'])
                ->latest()
                ->take(10)
                ->get();

            $topCustomers = Customer::withCount('salesOrders')
                ->orderByDesc('sales_orders_count')
                ->take(6)
                ->get();

            $lossOrders = SalesOrder::with('customer')
                ->where('has_loss_alarm', true)
                ->latest()
                ->get();

            $data = array_merge($data, compact(
                'totalCustomers',
                'totalOrdersCount',
                'activeOrdersCount',
                'totalSalesValue',
                'recentOrders',
                'topCustomers',
                'lossOrders'
            ));

            return view('dashboard.sales', $data);
        }

        if ($user->isWipesSupervisor()) {
            // Dedicated Wipes Machine Supervisor Dashboard
            $wipesMachine = Machine::where('code', 'MCH-WIPES-01')->first() ?? Machine::where('name', 'like', '%وايبس%')->first();
            $machineId = $wipesMachine?->id;

            $todayReports = HourlyMachineReport::where('machine_id', $machineId)
                ->whereDate('report_date', $today)
                ->latest()
                ->get();

            $totalProducedToday = (float) $todayReports->sum('units_produced');
            $avgEfficiency = (float) ($todayReports->avg('efficiency_rate') ?? 98.0);
            $downtimeToday = (int) $todayReports->sum('downtime_minutes');
            $wasteUnitsToday = (float) $todayReports->sum('waste_units');

            $myTasks = TaskAssignment::where('assigned_to_user_id', $user->id)
                ->with(['machine', 'followUps'])
                ->get();

            $wipesProduct = Product::where('code', 'PROD-WIPES-PACK-100')->first();
            $wipesMaterials = RawMaterial::where('name', 'like', '%وايبس%')
                ->orWhere('name', 'like', '%معطر%')
                ->get();

            $data = array_merge($data, compact(
                'wipesMachine',
                'todayReports',
                'totalProducedToday',
                'avgEfficiency',
                'downtimeToday',
                'wasteUnitsToday',
                'myTasks',
                'wipesProduct',
                'wipesMaterials'
            ));

            return view('dashboard.wipes_supervisor', $data);
        }

        if ($user->isOperations()) {
            // Operations & Production Dashboard
            $activeWorkOrders = ProductionOrder::with(['factory', 'product', 'machine', 'salesOrder.customer'])
                ->whereIn('status', ['ready', 'in_progress', 'waiting_materials'])
                ->latest()
                ->get();

            $todayOutputByMachine = HourlyMachineReport::whereDate('report_date', $today)
                ->selectRaw('machine_id, SUM(units_produced) as total_units, AVG(efficiency_rate) as avg_eff')
                ->groupBy('machine_id')
                ->get()
                ->keyBy('machine_id');

            $todayProducedUnits = HourlyMachineReport::whereDate('report_date', $today)->sum('units_produced');
            $avgEfficiencyToday = HourlyMachineReport::whereDate('report_date', $today)->avg('efficiency_rate') ?? 95.0;
            $todayDowntimeMinutes = HourlyMachineReport::whereDate('report_date', $today)->sum('downtime_minutes');

            $machines = Machine::with('factory')->get();
            $pendingOrdersForScheduling = SalesOrder::with(['customer', 'items.product'])
                ->whereIn('status', ['pending_operations', 'procurement_delayed'])
                ->latest()
                ->get();

            $hourlyReportsToday = HourlyMachineReport::with(['machine', 'factory'])
                ->whereDate('report_date', $today)
                ->latest()
                ->take(10)
                ->get();

            // Delegated Production Lines metrics (تخفيف العبء عن مدير التشغيل)
            $gloveCutMachine = Machine::where('code', 'MCH-GLV-CUT01')->first();
            $glovePckMachine = Machine::where('code', 'MCH-GLV-PCK01')->first();
            $wipesMachine = Machine::where('code', 'MCH-WIPES-01')->first();

            $fadiGloveTodayUnits = (float) HourlyMachineReport::whereIn('machine_id', array_filter([$gloveCutMachine?->id, $glovePckMachine?->id]))
                ->whereDate('report_date', $today)
                ->sum('units_produced');

            $gergesWipesTodayUnits = (float) HourlyMachineReport::where('machine_id', $wipesMachine?->id)
                ->whereDate('report_date', $today)
                ->sum('units_produced');

            $data = array_merge($data, compact(
                'activeWorkOrders',
                'todayProducedUnits',
                'avgEfficiencyToday',
                'todayDowntimeMinutes',
                'machines',
                'pendingOrdersForScheduling',
                'hourlyReportsToday',
                'gloveCutMachine',
                'glovePckMachine',
                'wipesMachine',
                'fadiGloveTodayUnits',
                'gergesWipesTodayUnits',
                'todayOutputByMachine'
            ));

            return view('dashboard.operations', $data);
        }

        if ($user->isWarehouse()) {
            // Warehouse Department Dashboard
            $rawMaterialsCount = RawMaterial::count();
            $finishedGoodsCount = Product::count();
            $sparePartsCount = RawMaterial::where('category', 'spare_part')->count();

            $rawMaterialsValue = (float) RawMaterial::where('category', '!=', 'spare_part')->get()->sum(fn ($r) => (float) $r->current_stock * (float) $r->unit_cost);
            $finishedGoodsValue = (float) Product::get()->sum(fn ($p) => (float) $p->current_stock * (float) $p->cost_price);
            $sparePartsValue = (float) RawMaterial::where('category', 'spare_part')->get()->sum(fn ($r) => (float) $r->current_stock * (float) $r->unit_cost);

            $lowStockMaterials = RawMaterial::whereColumn('current_stock', '<=', 'reorder_level')
                ->with('supplier')
                ->get();
            $lowStockItems = $lowStockMaterials;

            $recentMovements = StockMovement::with(['items', 'warehouseManager'])
                ->latest()
                ->take(10)
                ->get();
            $recentVouchers = $recentMovements;

            $pendingRequisitions = MaterialRequisition::with(['productionOrder.product', 'items.rawMaterial'])
                ->where('status', 'requested')
                ->latest()
                ->get();
            $pendingMaterialRequisitions = $pendingRequisitions;

            $latestDailyCheck = DailyInventoryCheck::with('items')->latest()->first();

            $data = array_merge($data, compact(
                'rawMaterialsCount',
                'finishedGoodsCount',
                'sparePartsCount',
                'rawMaterialsValue',
                'finishedGoodsValue',
                'sparePartsValue',
                'lowStockItems',
                'lowStockMaterials',
                'recentMovements',
                'recentVouchers',
                'pendingRequisitions',
                'pendingMaterialRequisitions',
                'latestDailyCheck'
            ));

            return view('dashboard.warehouse', $data);
        }

        if ($user->isPurchasing()) {
            // Purchasing Department Dashboard
            $pendingRequisitions = PurchaseRequisition::with(['items.rawMaterial', 'salesOrder.customer', 'warehouseManager'])
                ->whereIn('status', ['pending_procurement', 'lead_time_quoted'])
                ->latest()
                ->get();

            $activePurchaseOrders = PurchaseOrder::with(['supplier', 'fromFactory', 'items'])
                ->whereNotIn('status', ['received_in_warehouse', 'cancelled'])
                ->latest()
                ->get();

            $suppliers = Supplier::where('status', true)->withCount('purchaseOrders')->get();
            $totalSpend = PurchaseOrder::where('status', 'received_in_warehouse')->sum('total_amount');

            $data = array_merge($data, compact(
                'pendingRequisitions',
                'activePurchaseOrders',
                'suppliers',
                'totalSpend'
            ));

            return view('dashboard.purchasing', $data);
        }

        if ($user->isFinance()) {
            // Finance & Accounts Dashboard
            $totalRevenue = FinancialTransaction::where('type', 'customer_payment')->sum('amount');
            $fixedCosts = FinancialTransaction::where('type', 'fixed_cost')->sum('amount');
            $variableCosts = FinancialTransaction::where('type', 'variable_cost')->sum('amount');
            $markup14Total = FinancialTransaction::where('type', 'factory_internal_14_markup')->sum('amount');

            $recentTransactions = FinancialTransaction::with(['salesOrder', 'purchaseOrder', 'factory'])
                ->latest()
                ->take(10)
                ->get();

            $productsWithCosts = Product::with('customer')->get();

            $lossAlertOrders = SalesOrder::with('customer')
                ->where('has_loss_alarm', true)
                ->latest()
                ->get();

            $data = array_merge($data, compact(
                'totalRevenue',
                'fixedCosts',
                'variableCosts',
                'markup14Total',
                'recentTransactions',
                'productsWithCosts',
                'lossAlertOrders'
            ));

            return view('dashboard.finance', $data);
        }

        if ($user->isMaintenance()) {
            // Maintenance Department Dashboard
            $machines = Machine::with(['factory', 'hourlyReports'])->get();
            $totalMachines = $machines->count();
            $runningMachines = $machines->where('status', 'running')->count();
            $maintenanceDueMachines = $machines->where('status', 'maintenance')->count();

            $spareParts = RawMaterial::where('category', 'spare_part')->get();
            $lowSpareParts = $spareParts->filter(fn ($p) => $p->current_stock <= $p->reorder_level);

            $recentDowntimeReports = HourlyMachineReport::with(['machine', 'factory'])
                ->where('downtime_minutes', '>', 0)
                ->latest()
                ->take(8)
                ->get();

            // Glove Machines Delegated Production Overtime (عمل إضافي تشغيلي لمتابعة إنتاج الجوانتي وتخفيف العبء عن مدير التشغيل)
            $gloveCutMachine = Machine::where('code', 'MCH-GLV-CUT01')->first();
            $glovePckMachine = Machine::where('code', 'MCH-GLV-PCK01')->first();
            $gloveMachineIds = array_filter([$gloveCutMachine?->id, $glovePckMachine?->id]);

            $gloveHourlyReportsToday = HourlyMachineReport::with(['machine'])
                ->whereIn('machine_id', $gloveMachineIds)
                ->whereDate('report_date', $today)
                ->latest()
                ->get();

            $gloveCuttingUnitsToday = (float) $gloveHourlyReportsToday->where('machine_id', $gloveCutMachine?->id)->sum('units_produced');
            $glovePackingUnitsToday = (float) $gloveHourlyReportsToday->where('machine_id', $glovePckMachine?->id)->sum('units_produced');
            $gloveAvgEfficiency = (float) ($gloveHourlyReportsToday->avg('efficiency_rate') ?? 97.5);
            $gloveDowntimeToday = (int) $gloveHourlyReportsToday->sum('downtime_minutes');

            $gloveTasks = TaskAssignment::where('assigned_to_user_id', $user->id)
                ->with(['machine', 'followUps'])
                ->get();

            $data = array_merge($data, compact(
                'machines',
                'totalMachines',
                'runningMachines',
                'maintenanceDueMachines',
                'spareParts',
                'lowSpareParts',
                'recentDowntimeReports',
                'gloveCutMachine',
                'glovePckMachine',
                'gloveHourlyReportsToday',
                'gloveCuttingUnitsToday',
                'glovePackingUnitsToday',
                'gloveAvgEfficiency',
                'gloveDowntimeToday',
                'gloveTasks'
            ));

            return view('dashboard.maintenance', $data);
        }

        return view('dashboard.index', $data);
    }
}

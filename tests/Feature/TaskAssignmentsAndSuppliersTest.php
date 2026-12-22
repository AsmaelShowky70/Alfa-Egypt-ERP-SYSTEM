<?php

namespace Tests\Feature;

use App\Models\BillOfMaterial;
use App\Models\Customer;
use App\Models\DepartmentDailyReport;
use App\Models\Factory;
use App\Models\Machine;
use App\Models\MaterialRequisition;
use App\Models\Product;
use App\Models\ProductionOrder;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\RawMaterial;
use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\Supplier;
use App\Models\TaskAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TaskAssignmentsAndSuppliersTest extends TestCase
{
    use DatabaseTransactions;

    protected User $gm;

    protected User $fadi;

    protected User $gergesGhatas;

    protected User $purchasing;

    protected User $sales;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gm = User::where('role', 'gm')->first() ?? User::factory()->create(['role' => 'gm']);
        $this->fadi = User::where('email', 'fadi@alphaegypt.com')->first();
        $this->gergesGhatas = User::where('email', 'gerges.ghatas@alphaegypt.com')->first();
        $this->purchasing = User::where('role', 'purchasing')->first() ?? User::factory()->create(['role' => 'purchasing']);
        $this->sales = User::where('role', 'sales')->first() ?? User::factory()->create(['role' => 'sales']);
    }

    public function test_suppliers_page_displays_notes_and_edit_works(): void
    {
        $supplier = Supplier::where('code', 'SUP-007')->first() ?? Supplier::first();
        $this->assertNotNull($supplier);

        // Check index view
        $response = $this->actingAs($this->purchasing)->get(route('purchasing.suppliers'));
        $response->assertStatus(200);
        $response->assertSee($supplier->name);

        // Update supplier
        $updateData = [
            'name' => $supplier->name,
            'category' => $supplier->category,
            'contact_person' => 'مسؤول تواصل محدث للتجربة',
            'phone' => '01099999999',
            'email' => 'updated_supplier@test.com',
            'address' => 'المنطقة الصناعية - العاشر من رمضان',
            'average_lead_time_days' => 4,
            'notes' => "سعر الألف قطعة 260 ج بعد التحديث\nشروط الدفع عند الاستلام",
        ];

        $updateResponse = $this->actingAs($this->purchasing)->put(
            route('purchasing.suppliers.update', $supplier),
            $updateData
        );

        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'contact_person' => 'مسؤول تواصل محدث للتجربة',
            'phone' => '01099999999',
            'average_lead_time_days' => 4,
        ]);
    }

    public function test_inventory_has_no_imageless_or_dummy_records(): void
    {
        $emptyRM = RawMaterial::whereNull('image_url')->orWhere('image_url', '')->count();
        $this->assertEquals(0, $emptyRM, 'No raw material should be without an image.');

        $emptyProds = Product::whereNull('image_url')->orWhere('image_url', '')->count();
        $this->assertEquals(0, $emptyProds, 'No product should be without an image.');

        // Verify that raw materials with local uploads exist on disk
        foreach (RawMaterial::where('image_url', 'like', '%/uploads/%')->get() as $rm) {
            $path = parse_url($rm->image_url, PHP_URL_PATH);
            $this->assertFileExists(public_path($path), "Raw material {$rm->code} image must exist on disk.");
        }

        // Verify that products with local uploads exist on disk
        foreach (Product::where('image_url', 'like', '%/uploads/%')->get() as $prod) {
            $path = parse_url($prod->image_url, PHP_URL_PATH);
            $this->assertFileExists(public_path($path), "Product {$prod->code} image must exist on disk.");
        }
    }

    public function test_glove_machines_overtime_assignments_for_fadi_ashraf(): void
    {
        $cutMachine = Machine::where('code', 'MCH-GLV-CUT01')->first();
        $pckMachine = Machine::where('code', 'MCH-GLV-PCK01')->first();

        $this->assertNotNull($cutMachine);
        $this->assertNotNull($pckMachine);
        $this->assertNotNull($this->fadi);

        // Check task for cutting machine
        $cutTask = TaskAssignment::where('assigned_to_user_id', $this->fadi->id)
            ->where('machine_id', $cutMachine->id)
            ->where('task_type', 'overtime')
            ->first();

        $this->assertNotNull($cutTask, 'Glove cutting machine overtime assignment must exist for Fadi Ashraf.');
        $this->assertEquals('in_progress', $cutTask->status);
        $this->assertStringContainsString('متابعة إنتاجية', $cutTask->title);
        $this->assertStringNotContainsString('صيانة دورية', $cutTask->title);

        // Check task for packaging machine
        $pckTask = TaskAssignment::where('assigned_to_user_id', $this->fadi->id)
            ->where('machine_id', $pckMachine->id)
            ->where('task_type', 'overtime')
            ->first();

        $this->assertNotNull($pckTask, 'Glove packaging machine overtime assignment must exist for Fadi Ashraf.');
        $this->assertEquals('in_progress', $pckTask->status);
        $this->assertStringContainsString('متابعة إنتاجية', $pckTask->title);
        $this->assertStringNotContainsString('صيانة دورية', $pckTask->title);
    }

    public function test_wipes_machine_supervisor_dedicated_dashboard_and_task(): void
    {
        $wipesMachine = Machine::where('code', 'MCH-WIPES-01')->first();
        $this->assertNotNull($wipesMachine);
        $this->assertNotNull($this->gergesGhatas);

        $this->assertTrue($this->gergesGhatas->isWipesSupervisor());
        $this->assertNotEmpty($this->gergesGhatas->avatar);
        $this->assertFileExists(public_path($this->gergesGhatas->avatar));

        // Test Gerges Ghatas Dashboard: dedicated Wipes dashboard
        $dashResponse = $this->actingAs($this->gergesGhatas)->get(route('dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('لوحة إشراف وتشغيل خط ماكينة الوايبس');
        $dashResponse->assertSee('جرجس غطاس');
        $dashResponse->assertSee('MCH-WIPES-01');

        // Check Gerges Ghatas Task on wipes machine
        $wipesTask = TaskAssignment::where('assigned_to_user_id', $this->gergesGhatas->id)
            ->where('machine_id', $wipesMachine->id)
            ->first();

        $this->assertNotNull($wipesTask, 'Wipes machine task must exist for Gerges Ghatas.');
        $this->assertEquals('supervision', $wipesTask->task_type);
        $this->assertEquals('in_progress', $wipesTask->status);

        // Hourly reports for Gerges Ghatas should ONLY show MCH-WIPES-01
        $hourlyResponse = $this->actingAs($this->gergesGhatas)->get(route('operations.hourlyReports'));
        $hourlyResponse->assertStatus(200);
        $hourlyResponse->assertSee('MCH-WIPES-01');
        $hourlyResponse->assertDontSee('MCH-GLV-CUT01');

        // Gerges Ghatas cannot submit hourly report for a non-wipes machine
        $otherMachine = Machine::where('code', '!=', 'MCH-WIPES-01')->first();
        if ($otherMachine) {
            $this->actingAs($this->gergesGhatas)->post(route('operations.hourlyReports.store'), [
                'machine_id' => $otherMachine->id,
                'operator_name' => $this->gergesGhatas->name,
                'report_date' => now()->toDateString(),
                'shift' => '1',
                'hour_slot' => '08:00 - 09:00',
                'units_produced' => 1000,
                'belt_speed_m_min' => 25,
            ])->assertStatus(403);
        }
    }

    public function test_tasks_restricted_to_top_management_fadi_and_gerges_only(): void
    {
        // GM can access
        $this->actingAs($this->gm)->get(route('tasks.index'))->assertStatus(200);

        // Fadi Ashraf can access
        $this->actingAs($this->fadi)->get(route('tasks.index'))->assertStatus(200);

        // Gerges Ghatas can access
        $this->actingAs($this->gergesGhatas)->get(route('tasks.index'))->assertStatus(200);

        // Sales user is NOT allowed (403)
        $this->actingAs($this->sales)->get(route('tasks.index'))->assertStatus(403);

        // Purchasing user is NOT allowed (403)
        $this->actingAs($this->purchasing)->get(route('tasks.index'))->assertStatus(403);

        // Only Top Management can create new tasks
        $taskData = [
            'assigned_to_user_id' => $this->fadi->id,
            'machine_id' => Machine::first()->id,
            'title' => 'مهمة فحص دوري طارئة للسيور',
            'task_type' => 'maintenance',
            'priority' => 'urgent',
            'due_date' => now()->addDays(5)->toDateString(),
            'description' => 'مطلوب فحص شامل للسيور والحساسات لتلافي التباطؤ.',
            'notes' => 'تكليف صادر من الإدارة العليا.',
        ];

        // Fadi cannot create a new task assignment (403)
        $this->actingAs($this->fadi)->post(route('tasks.store'), $taskData)->assertStatus(403);

        // GM CAN create a new task assignment
        $gmResponse = $this->actingAs($this->gm)->post(route('tasks.store'), $taskData);
        $gmResponse->assertRedirect();
        $this->assertDatabaseHas('task_assignments', ['title' => 'مهمة فحص دوري طارئة للسيور']);
    }

    public function test_production_login_has_no_fast_login_or_fouad(): void
    {
        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertDontSee('الدخول السريع');
        $response->assertDontSee('فؤاد عبد الملك');
    }

    public function test_delegated_production_monitoring_in_operations_and_maintenance_dashboards(): void
    {
        $opsManager = User::where('role', 'operations')->where('email', '!=', 'gerges.ghatas@alphaegypt.com')->first();
        $this->assertNotNull($opsManager);

        // 1. Operations Manager Dashboard shows delegated production lines to relieve burden
        $opsDash = $this->actingAs($opsManager)->get(route('dashboard'));
        $opsDash->assertStatus(200);
        $opsDash->assertSee('متابعة الخطوط المفوضة (لتخفيف العبء عن مدير التشغيل)');
        $opsDash->assertSee('فادي أشرف');
        $opsDash->assertSee('جرجس غطاس');

        // 2. Fadi Ashraf Maintenance Dashboard shows Glove production monitoring overtime
        $fadiDash = $this->actingAs($this->fadi)->get(route('dashboard'));
        $fadiDash->assertStatus(200);
        $fadiDash->assertSee('متابعة تشغيل وإنتاجية ماكينات الجوانتي');
        $fadiDash->assertSee('MCH-GLV-CUT01');
        $fadiDash->assertSee('MCH-GLV-PCK01');
    }

    public function test_department_daily_report_submission_and_dynamic_top_management_notifications(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->assertNotNull($owner);

        // Initially with zeroed today reports, all 7 departments show pending (none falsely marked delivered)
        $dashBefore = $this->actingAs($owner)->get(route('dashboard'));
        $dashBefore->assertStatus(200);
        $dashBefore->assertSee('تم التسليم: 0');
        $dashBefore->assertSee('لم يُسلم تقرير اليوم ولم تصدر أوامر شراء اليوم');

        // Purchasing user cannot view the executive reports inbox (403)
        $this->actingAs($this->purchasing)->get(route('departmentReports.index'))->assertStatus(403);

        // Purchasing submits today's daily report to Top Management
        $this->actingAs($this->purchasing)->post(route('departmentReports.store'), [
            'summary' => 'تمت مراجعة كافة الموردين وأرصدة النواقص اليوم بنجاح.',
            'issues' => 'لا توجد معوقات.',
        ])->assertRedirect();

        $report = DepartmentDailyReport::where('department_key', 'purchasing')->first();
        $this->assertNotNull($report);

        // Now Top Management sees 1 delivered & the exact summary in notifications
        $dashAfter = $this->actingAs($owner)->get(route('dashboard'));
        $dashAfter->assertStatus(200);
        $dashAfter->assertSee('تم التسليم: 1');
        $dashAfter->assertSee('تمت مراجعة كافة الموردين');

        // Top Management can view and mark reviewed
        $this->actingAs($owner)->get(route('departmentReports.index'))
            ->assertStatus(200)
            ->assertSee('تمت مراجعة كافة الموردين');

        $this->actingAs($owner)->post(route('departmentReports.review', $report->id))
            ->assertRedirect();
        $this->assertTrue($report->fresh()->is_reviewed);
    }

    public function test_executive_pricing_center_is_exclusive_to_top_management(): void
    {
        $owner = User::where('role', 'owner')->first();
        $raw = RawMaterial::where('category', '!=', 'spare_part')->first();
        $prod = Product::first();

        // Sales cannot access or update executive pricing
        $this->actingAs($this->sales)->get(route('executive.pricing'))->assertStatus(403);
        $this->actingAs($this->sales)->put(route('executive.pricing.raw', $raw->id), ['unit_cost' => 10])->assertStatus(403);
        $this->actingAs($this->sales)->put(route('executive.pricing.product', $prod->id), ['cost_price' => 10, 'selling_price' => 15])->assertStatus(403);

        // Owner can access and update both raw material and product prices
        $this->actingAs($owner)->get(route('executive.pricing'))->assertStatus(200);
        $this->actingAs($owner)->put(route('executive.pricing.raw', $raw->id), ['unit_cost' => 12.50])->assertRedirect();
        $this->assertEquals(12.50, (float) $raw->fresh()->unit_cost);

        $this->actingAs($owner)->put(route('executive.pricing.product', $prod->id), [
            'cost_price' => 10.00,
            'selling_price' => 12.00,
        ])->assertRedirect();
        $prod->refresh();
        $this->assertEquals(10.00, (float) $prod->cost_price);
        $this->assertEquals(12.00, (float) $prod->selling_price);
        $this->assertEquals(11.40, (float) $prod->min_selling_price);
    }

    public function test_sales_can_upload_and_update_customer_logo(): void
    {
        $customer = Customer::first();
        $this->assertNotNull($customer);

        $file = UploadedFile::fake()->image('customer-logo.png', 120, 120);
        $response = $this->actingAs($this->sales)->post(route('sales.customers.logo', $customer->id), [
            'logo' => $file,
        ]);

        $response->assertRedirect();
        $updatedLogo = (string) $customer->fresh()->logo;
        $this->assertStringStartsWith('uploads/customers/', $updatedLogo);
        $this->assertFileExists(public_path($updatedLogo));

        @unlink(public_path($updatedLogo));
    }

    public function test_sales_can_edit_customer_custom_product_bom(): void
    {
        $customer = Customer::first();
        $materials = RawMaterial::where('category', '!=', 'spare_part')->take(2)->get();
        $this->assertNotNull($customer);
        $this->assertCount(2, $materials);

        $product = Product::where('customer_id', $customer->id)->first() ?? Product::first();
        $product->update(['customer_id' => $customer->id]);

        $this->actingAs($this->sales)->get(route('sales.customers.show', $customer->id))->assertStatus(200);

        $response = $this->actingAs($this->sales)->put(
            route('sales.customers.custom_product.update', [$customer->id, $product->id]),
            [
                'name' => $product->name,
                'code' => $product->code,
                'category' => 'couvert',
                'selling_price' => 5.50,
                'materials' => [
                    ['id' => $materials[0]->id, 'qty' => 2],
                    ['id' => $materials[1]->id, 'qty' => 1],
                ],
            ]
        );

        $response->assertRedirect();
        $product->refresh();
        $expectedCost = round(((float) $materials[0]->unit_cost * 2) + (float) $materials[1]->unit_cost, 4);
        $this->assertEqualsWithDelta($expectedCost, (float) $product->cost_price, 0.01);
        $this->assertEquals(5.50, (float) $product->selling_price);
        $this->assertCount(2, $product->boms);
    }

    public function test_operations_hourly_report_appears_in_filtered_table_with_trend_and_work_order_delivers_to_warehouse(): void
    {
        $ops = User::where('role', 'operations')->first();
        $machine = Machine::first();
        $today = now()->toDateString();

        $this->actingAs($ops)->post(route('operations.hourlyReports.store'), [
            'machine_id' => $machine->id,
            'operator_name' => 'مشغل اختبار الساعة',
            'report_date' => $today,
            'shift' => '1',
            'hour_slot' => '08:00 - 09:00',
            'units_produced' => 2000,
            'belt_speed_m_min' => 40,
            'waste_units' => 20,
            'downtime_minutes' => 0,
        ])->assertRedirect();

        $this->actingAs($ops)->post(route('operations.hourlyReports.store'), [
            'machine_id' => $machine->id,
            'operator_name' => 'مشغل اختبار الساعة',
            'report_date' => $today,
            'shift' => '1',
            'hour_slot' => '09:00 - 10:00',
            'units_produced' => 2500,
            'belt_speed_m_min' => 45,
            'waste_units' => 10,
            'downtime_minutes' => 0,
        ])->assertRedirect();

        $res = $this->actingAs($ops)->get(route('operations.hourlyReports', [
            'date_from' => $today,
            'date_to' => $today,
            'machine_id' => $machine->id,
            'shift' => '1',
        ]));

        $res->assertStatus(200);
        $res->assertSee('مشغل اختبار الساعة');
        $res->assertSee('تصاعد +25%');

        // Verify work order completion delivers finished goods to Warehouse
        $product = Product::first();
        $beforeStock = (float) $product->current_stock;
        $wo = ProductionOrder::create([
            'order_number' => 'WO-TEST-999',
            'factory_id' => $machine->factory_id,
            'product_id' => $product->id,
            'machine_id' => $machine->id,
            'planned_quantity' => 1000,
            'produced_quantity' => 0,
            'defective_quantity' => 0,
            'status' => 'in_progress',
        ]);

        $this->actingAs($ops)->post(route('operations.workOrders.status', $wo->id), [
            'status' => 'completed',
            'produced_quantity' => 1000,
            'defective_quantity' => 15,
        ])->assertRedirect();

        $this->assertEquals($beforeStock + 1000, (float) $product->fresh()->current_stock);
        $this->assertDatabaseHas('stock_movements', [
            'type' => 'receipt_factory_internal',
            'reference_type' => 'factory',
            'reference_id' => $machine->factory_id,
        ]);
    }

    public function test_scheduling_order_with_shortage_creates_warehouse_requisition_and_purchasing_shortage_pr(): void
    {
        $ops = User::where('role', 'operations')->first();
        $customer = Customer::first();
        $factory = Factory::first();
        $rm = RawMaterial::where('category', '!=', 'spare_part')->first();
        $rm->update(['current_stock' => 100]);

        $product = Product::first();
        $product->boms()->delete();
        BillOfMaterial::create([
            'product_id' => $product->id,
            'raw_material_id' => $rm->id,
            'quantity_per_unit' => 1,
            'waste_percentage' => 0,
            'unit_cost_snapshot' => $rm->unit_cost,
            'total_cost_per_unit' => $rm->unit_cost,
        ]);

        $order = SalesOrder::create([
            'order_number' => 'SO-SHORTAGE-01',
            'customer_id' => $customer->id,
            'sales_rep_id' => $this->sales->id,
            'product_id' => $product->id,
            'quantity' => 500,
            'unit_price' => 5.0,
            'total_amount' => 2500,
            'order_date' => now()->toDateString(),
            'status' => 'pending_operations',
        ]);
        SalesOrderItem::create([
            'sales_order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 500,
            'unit_price' => 5.0,
            'unit_cost' => $rm->unit_cost,
            'subtotal' => 2500,
            'total_cost' => 500 * (float) $rm->unit_cost,
        ]);

        $this->actingAs($ops)->post(route('operations.schedule', $order->id), [
            'operations_lead_time_days' => 3,
            'factory_id' => $factory->id,
            'has_missing_materials' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('material_requisition_items', [
            'raw_material_id' => $rm->id,
            'quantity_requested' => 500,
            'quantity_missing' => 400,
        ]);

        $this->assertDatabaseHas('purchase_requisitions', [
            'sales_order_id' => $order->id,
            'status' => 'pending_procurement',
        ]);

        $this->assertDatabaseHas('purchase_requisition_items', [
            'raw_material_id' => $rm->id,
            'needed_quantity' => 400,
            'current_stock_at_request' => 100,
        ]);

        // Warehouse forwarding missing items for the same order must NOT create a duplicate PR
        $warehouse = User::where('role', 'warehouse')->first();
        $mr = MaterialRequisition::latest('id')->first();
        $this->actingAs($warehouse)->post(route('warehouse.materialRequisitions.purchaseMissing', $mr->id))->assertRedirect();
        $this->assertEquals(1, PurchaseRequisition::where('sales_order_id', $order->id)->count());
    }

    public function test_purchasing_shortage_preselects_material_and_receive_clears_shortage(): void
    {
        $rm = RawMaterial::where('category', '!=', 'spare_part')->first();
        $rm->update(['current_stock' => 10, 'reorder_level' => 100]);

        $res = $this->actingAs($this->purchasing)->get(route('purchasing.orders.create', [
            'raw_material_id' => $rm->id,
            'supplier_id' => $rm->supplier_id,
        ]));
        $res->assertStatus(200);
        $res->assertSee($rm->name);

        $supplier = Supplier::first();
        $this->actingAs($this->purchasing)->post(route('purchasing.orders.store'), [
            'is_internal_factory' => 0,
            'supplier_id' => $supplier->id,
            'order_date' => now()->toDateString(),
            'expected_delivery_date' => now()->addDays(2)->toDateString(),
            'destination_warehouse' => 'المخزن المركزي',
            'items' => [
                [
                    'raw_material_id' => $rm->id,
                    'item_name' => $rm->name,
                    'quantity' => 200,
                    'unit_price' => (float) $rm->unit_cost,
                ],
            ],
        ])->assertRedirect();

        $po = PurchaseOrder::latest('id')->first();
        $this->actingAs($this->purchasing)->post(route('purchasing.orders.receive', $po->id))->assertRedirect();

        $this->assertEquals(210, (float) $rm->fresh()->current_stock);
        $this->assertFalse($rm->fresh()->isLowStock());
    }
}

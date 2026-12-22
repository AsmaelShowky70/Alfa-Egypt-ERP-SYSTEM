<?php

namespace App\Http\Controllers;

use App\Models\BillOfMaterial;
use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ExecutivePricingController extends Controller
{
    public function index(Request $request): View
    {
        if (! Auth::user()->isTopManagement()) {
            abort(403, 'غير مصرح: مركز تسعير الخامات والكوڤير محصور بالإدارة العليا فقط (د. عزت الفيل وم. بولا الفيل).');
        }

        $tab = $request->get('tab', 'raw');
        $search = trim((string) $request->get('search', ''));

        $rawQuery = RawMaterial::where('status', true)
            ->where('category', '!=', 'spare_part')
            ->orderByRaw('CASE WHEN unit_cost <= 0 THEN 0 ELSE 1 END')
            ->orderBy('name');

        if ($search !== '') {
            $rawQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $rawMaterials = $rawQuery->get();

        $prodQuery = Product::with(['customer', 'boms.rawMaterial'])
            ->where('status', true)
            ->orderBy('name');

        if ($search !== '') {
            $prodQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $products = $prodQuery->get();

        $unpricedRawCount = RawMaterial::where('status', true)
            ->where('category', '!=', 'spare_part')
            ->where('unit_cost', '<=', 0)
            ->count();

        $lossProductsCount = $products->filter(function ($p) {
            $min14 = round((float) $p->cost_price * 1.14, 2);

            return (float) $p->selling_price < $min14;
        })->count();

        return view('executive.pricing', compact(
            'tab',
            'search',
            'rawMaterials',
            'products',
            'unpricedRawCount',
            'lossProductsCount'
        ));
    }

    public function updateRawMaterial(Request $request, RawMaterial $rawMaterial): RedirectResponse
    {
        if (! Auth::user()->isTopManagement()) {
            abort(403, 'غير مصرح: تسعير الخامات محصور بالإدارة العليا فقط.');
        }

        $validated = $request->validate([
            'unit_cost' => 'required|numeric|min:0',
        ]);

        $rawMaterial->update([
            'unit_cost' => $validated['unit_cost'],
        ]);

        // Recalculate BOM costs for any products using this raw material
        $productIds = BillOfMaterial::where('raw_material_id', $rawMaterial->id)->pluck('product_id')->unique();
        $updatedProducts = 0;
        foreach (Product::whereIn('id', $productIds)->get() as $prod) {
            $newCost = $prod->recalculateCostFromBom();
            $prod->update(['min_selling_price' => round($newCost * 1.14, 2)]);
            $updatedProducts++;
        }

        $extra = $updatedProducts > 0 ? " وتم تحديث تكلفة {$updatedProducts} منتج كوڤير مرتبط به تلقائياً." : '';

        return back()->with('success', 'تم اعتماد سعر تكلفة الخامة «'.$rawMaterial->name.'» بمقدار '.number_format((float) $validated['unit_cost'], 2).' ج.م'.$extra);
    }

    public function updateProduct(Request $request, Product $product): RedirectResponse
    {
        if (! Auth::user()->isTopManagement()) {
            abort(403, 'غير مصرح: تسعير الكوڤير محصور بالإدارة العليا فقط.');
        }

        $validated = $request->validate([
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
        ]);

        $cost = (float) $validated['cost_price'];
        $selling = (float) $validated['selling_price'];
        $min14 = round($cost * 1.14, 2);

        $product->update([
            'cost_price' => $cost,
            'selling_price' => $selling,
            'min_selling_price' => $min14,
        ]);

        $profit = round($selling - $cost, 2);
        $statusMsg = $selling >= $min14
            ? 'ربح صافي '.number_format($profit, 2).' ج.م/قطعة (فوق حد الـ 14%).'
            : 'تنبيه: السعر أقل من التكلفة + 14% مصنعية ('.number_format($min14, 2).' ج.م).';

        return back()->with('success', 'تم اعتماد سعر «'.$product->name.'» (بيع: '.number_format($selling, 2).' ج.م) — '.$statusMsg);
    }
}

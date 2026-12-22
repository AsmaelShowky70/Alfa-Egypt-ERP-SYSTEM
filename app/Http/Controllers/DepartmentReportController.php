<?php

namespace App\Http\Controllers;

use App\Models\DepartmentDailyReport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DepartmentReportController extends Controller
{
    public function index(Request $request): View
    {
        if (! Auth::user()->isTopManagement()) {
            abort(403, 'غير مصرح: استعراض تقارير تسليم الأقسام اليومية مخصص للإدارة العليا فقط.');
        }

        $date = $request->get('date', Carbon::today()->toDateString());
        $reports = DepartmentDailyReport::with('user')
            ->when($date !== 'all', fn ($q) => $q->whereDate('report_date', $date))
            ->latest('submitted_at')
            ->paginate(20)
            ->withQueryString();

        return view('department_reports.index', compact('reports', 'date'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if ($user->isTopManagement()) {
            return back()->with('error', 'الإدارة العليا تستقبل تقارير الأقسام ولا ترسل تقريراً يومياً.');
        }

        $validated = $request->validate([
            'summary' => 'required|string|min:3|max:2000',
            'issues' => 'nullable|string|max:1000',
        ]);

        $deptMap = [
            'sales' => 'المبيعات',
            'operations' => 'التشغيل والإنتاج',
            'warehouse' => 'المخازن المركزية',
            'purchasing' => 'المشتريات',
            'finance' => 'المالية والحسابات',
            'maintenance' => 'الصيانة وإنتاجية الجوانتي (فادي أشرف)',
            'wipes_supervisor' => 'إنتاجية الوايبس (جرجس غطاس)',
        ];

        $deptKey = $user->role;
        $deptName = $deptMap[$deptKey] ?? $user->role_arabic_name;
        $today = Carbon::today()->toDateString();

        DepartmentDailyReport::updateOrCreate(
            [
                'department_key' => $deptKey,
                'report_date' => $today,
            ],
            [
                'user_id' => $user->id,
                'department_name' => $deptName,
                'summary' => $validated['summary'],
                'issues' => $validated['issues'] ?? null,
                'submitted_at' => Carbon::now(),
                'is_reviewed' => false,
            ]
        );

        return back()->with('success', 'تم إرسال وتسليم تقرير اليوم لقسم «'.$deptName.'» إلى الإدارة العليا (د. عزت الفيل وم. بولا الفيل) بنجاح.');
    }

    public function markReviewed(DepartmentDailyReport $report): RedirectResponse
    {
        if (! Auth::user()->isTopManagement()) {
            abort(403);
        }

        $report->update(['is_reviewed' => true]);

        return back()->with('success', 'تم تأكيد مراجعة تقرير قسم «'.$report->department_name.'».');
    }
}

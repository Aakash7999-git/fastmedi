<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\BusinessType;
use App\Enums\PaymentStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalBusinesses = Tenant::count();
        $medicalStores = Tenant::where('business_type', BusinessType::MEDICAL_STORE->value)->count();
        $clinics = Tenant::where('business_type', BusinessType::CLINIC->value)->count();
        $hospitals = Tenant::where('business_type', BusinessType::HOSPITAL->value)->count();
        $laboratories = Tenant::where('business_type', BusinessType::PATHOLOGY_LAB->value)->count();
        $totalUsers = User::where('is_super_admin', false)->count();
        $activeSubscriptions = Subscription::withoutGlobalScopes()
            ->where('is_current', true)
            ->whereIn('status', [SubscriptionStatus::ACTIVE->value, SubscriptionStatus::TRIALING->value])
            ->count();
        $expiredSubscriptions = Subscription::withoutGlobalScopes()
            ->where('is_current', true)
            ->where('status', SubscriptionStatus::EXPIRED->value)
            ->count();
        $pendingRegistrations = Tenant::whereIn('status', [
            TenantStatus::PENDING_VERIFICATION->value,
            TenantStatus::PENDING_APPROVAL->value,
        ])->count();
        $pendingPayments = SubscriptionPayment::withoutGlobalScopes()
            ->where('status', PaymentStatus::SUBMITTED->value)
            ->count();

        $monthlyRevenue = (float) SubscriptionPayment::withoutGlobalScopes()
            ->where('status', PaymentStatus::PAID->value)
            ->where('paid_at', '>=', now()->startOfMonth())
            ->sum('total_amount');

        $totalRevenue = (float) SubscriptionPayment::withoutGlobalScopes()
            ->where('status', PaymentStatus::PAID->value)
            ->sum('total_amount');

        $recentRegistrations = Tenant::with(['profile', 'currentSubscription.plan'])
            ->latest()
            ->take(6)
            ->get();

        $recentActivities = AuditLog::with(['user', 'tenant'])
            ->latest('created_at')
            ->take(8)
            ->get();

        // Chart data: last 6 months revenue & registrations (DB-agnostic PHP grouping).
        $monthLabels = [];
        $revenueSeries = [];
        $registrationSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();
            $monthLabels[] = $start->format('M Y');
            $revenueSeries[] = (float) SubscriptionPayment::withoutGlobalScopes()
                ->where('status', PaymentStatus::PAID->value)
                ->whereBetween('paid_at', [$start, $end])
                ->sum('total_amount');
            $registrationSeries[] = Tenant::whereBetween('created_at', [$start, $end])->count();
        }

        $subscriptionBreakdown = Subscription::withoutGlobalScopes()
            ->where('is_current', true)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('super-admin.dashboard', [
            'stats' => compact(
                'totalBusinesses',
                'medicalStores',
                'clinics',
                'hospitals',
                'laboratories',
                'totalUsers',
                'activeSubscriptions',
                'expiredSubscriptions',
                'pendingRegistrations',
                'pendingPayments',
                'monthlyRevenue',
                'totalRevenue'
            ),
            'recentRegistrations' => $recentRegistrations,
            'recentActivities' => $recentActivities,
            'charts' => [
                'monthLabels' => $monthLabels,
                'revenueSeries' => $revenueSeries,
                'registrationSeries' => $registrationSeries,
                'businessTypes' => [
                    'labels' => ['Medical Stores', 'Clinics', 'Hospitals', 'Pathology Labs'],
                    'data' => [$medicalStores, $clinics, $hospitals, $laboratories],
                ],
                'subscriptionStatus' => [
                    'labels' => ['Active', 'Trialing', 'Expired', 'Past Due'],
                    'data' => [
                        $subscriptionBreakdown['active'] ?? 0,
                        $subscriptionBreakdown['trialing'] ?? 0,
                        $subscriptionBreakdown['expired'] ?? 0,
                        $subscriptionBreakdown['past_due'] ?? 0,
                    ],
                ],
            ],
        ]);
    }
}

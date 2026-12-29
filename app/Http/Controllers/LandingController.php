<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $plans = SubscriptionPlan::with('features')
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        return view('landing', compact('plans'));
    }
}

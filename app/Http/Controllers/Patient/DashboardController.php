<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $profiles = PatientProfile::withoutGlobalScopes()
            ->with(['tenant', 'branch'])
            ->where('user_id', $request->user()->id)
            ->get();

        return view('patient.dashboard', compact('profiles'));
    }
}

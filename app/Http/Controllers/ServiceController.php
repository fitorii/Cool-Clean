<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class ServiceController extends Controller
{
    public function index()
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $services = Service::all();

        $defaults = ['markup_percent' => 50, 'revenue_admin_share' => 80, 'service_fee' => 7, 'service_fee_admin_share' => 70, 'delivery_fee' => 7, 'bag_weight_kg' => 14];
        $stored = SystemSetting::whereIn('SETTING_KEY', array_keys($defaults))->pluck('SETTING_VALUE', 'SETTING_KEY');
        $s = [];
        foreach ($defaults as $k => $v) $s[$k] = $stored[$k] ?? $v;

        return view('admin.services', compact('services', 's'));
    }

    public function updateSettings(Request $request)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $request->validate([
            'markup_percent' => 'required|numeric|min:0|max:1000',
            'revenue_admin_share' => 'required|numeric|min:0|max:100',
            'service_fee' => 'required|numeric|min:0',
            'service_fee_admin_share' => 'required|numeric|min:0|max:100',
            'delivery_fee' => 'required|numeric|min:0',
            'bag_weight_kg' => 'required|numeric|min:1|max:100',
        ]);

        foreach (['markup_percent', 'revenue_admin_share', 'service_fee', 'service_fee_admin_share', 'delivery_fee', 'bag_weight_kg'] as $key) {
            SystemSetting::updateOrCreate(['SETTING_KEY' => $key], ['SETTING_VALUE' => $request->input($key)]);
        }

        return back()->with('status', 'Pricing settings saved successfully.');
    }

    public function storeService(Request $request)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $request->validate([
            'service_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'cost_per_bag' => 'required|numeric|min:0',
            'status' => 'required|in:ACTIVE,INACTIVE',
        ]);

        $name = trim($request->service_name);
        if (Service::whereRaw('LOWER(SERVICE_NAME) = ?', [strtolower($name)])->exists()) {
            return back()->withInput()->withErrors(['service_name' => 'A service named "'.$name.'" already exists.']);
        }

        $service = new Service();
        $service->SERVICE_NAME = $name;
        $service->DESCRIPTION = trim((string) $request->description);
        $service->PRICE = $request->cost_per_bag;   // old column, kept in step with the cost
        $service->COST_PER_BAG = $request->cost_per_bag;
        $service->STATUS = $request->status;
        $service->save();

        return back()->with('status', 'Service "'.$name.'" added. Customers can book it when it is Active.');
    }

    public function updateService(Request $request, $id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $request->validate([
            'status' => 'required|in:ACTIVE,INACTIVE',
            'cost_per_bag' => 'required|numeric|min:0',
        ]);

        $service = Service::findOrFail($id);
        $service->STATUS = $request->status;
        $service->COST_PER_BAG = $request->cost_per_bag;
        $service->save();

        return back()->with('status', $service->SERVICE_NAME.' updated: RM '.number_format($service->COST_PER_BAG, 2).' per bag, '.$service->STATUS.'.');
    }
}
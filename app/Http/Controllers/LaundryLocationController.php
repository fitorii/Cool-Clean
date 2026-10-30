<?php

namespace App\Http\Controllers;

use App\Models\LaundryLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class LaundryLocationController extends Controller
{
    public function index()
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $locations = LaundryLocation::all();
        return view('admin.laundry-locations', compact('locations'));
    }

    public function create()
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        return view('admin.laundry-location-create');
    }

    public function store(Request $request)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'name'    => 'required|string|max:255',
            'address' => 'required|string|max:500',
            'status'  => 'required|in:ACTIVE,INACTIVE',
        ]);

        $location = new LaundryLocation();
        $location->timestamps = false;
        $location->NAME    = $data['name'];
        $location->ADDRESS = $data['address'];
        $location->STATUS  = $data['status'];
        $location->save();

        return redirect()->route('admin.laundry-locations')
            ->with('success', 'Laundry location "' . $location->NAME . '" added.');
    }
}
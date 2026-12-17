<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServicesController extends Controller
{
    // create service
    public function create(Request $request)
    {
        $admin = $request->user();

    if ($admin->role !== 'admin' && $admin->role !== 'super_admin') {
        abort(403, 'Unauthorised action');
    }
    $validated = $request->validate([
        'name'=>'required|string|max:45',
        'description'=>'nullable'
    ]);
    $service = Service::create($validated);
    return response()->json([
        'message'=>'Service created successifully',
        'service'=>$service
    ],201);
    }
    // update services 
    public function update(Request $request,Service $service)
    {
            $admin = $request->user();

    if ($admin->role !== 'admin' && $admin->role !== 'super_admin') {
        abort(403, 'Unauthorised action');
    }
    $validated = $request->validate([
        'name'=>'nullable',
        'description'=>'nullable'
    ]);
    $service->update([
        'name'=>$request->name ?? $service->name,
        'description'=>$request->description ?? $service->description
    ]);
    return response()->json([
        'message'=>'Service updated successifully',
        'service'=>$service
    ]);
    }
    // soft delete service 
    public function destroy(Request $request,Service $service)
    {
           $admin = $request->user();

    if ($admin->role !== 'admin' && $admin->role !== 'super_admin') {
        abort(403, 'Unauthorised action');
    }
        $service->update([
            'is_active'=>false
        ]);
        return response()->json([
            'message'=>'Service deleted successifully',
            'service'=>$service
        ]);
    }
    // view all services
    public function index(Request $request)
    {
        $services = Service::where('is_active',true)->latest()->get();
        return response()->json($services);
    }
}

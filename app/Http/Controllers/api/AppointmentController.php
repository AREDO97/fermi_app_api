<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use App\Services\YoolaSmsService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class AppointmentController extends Controller
{
        // create appointment
        public function create(Request $request, YoolaSmsService $sms)
{
    $validated = $request->validate([
        'service_id' => 'required|integer|exists:services,id',

        'full_name' => 'required|string|max:45',

        'phone' => [
            'required',
            'string',
            'max:15',
            'regex:/^\+?[0-9]{7,15}$/'
        ],

        'location' => 'required|string|max:50',

        'preferred_date' => 'required|date_format:Y-m-d|after_or_equal:today',

        'project_details' => 'nullable|string|max:2000'
    ]);

    $appointment = Appointment::create($validated);
    Cache::forget('admin:appointments:page:1');

    // Send appointment confirmation SMS
    try {
        $date = \Carbon\Carbon::parse($appointment->preferred_date)
            ->format('d M Y');

        $firstName = explode(' ', trim($appointment->full_name))[1];

        $sms->send(
            $appointment->phone,
            "Hello {$firstName}, thank you for choosing FERMI Security & Electrical Solutions. We have received your appointment request and our team will get back to you shortly. Thank you for trusting FERMI!"
        );

    } catch (\Throwable $e) {
        Log::error('Appointment SMS failed', [
            'appointment_id' => $appointment->id,
            'error' => $e->getMessage()
        ]);
    }

    return response()->json([
        'message' => 'Appointment scheduled successfully.',
        'appointment' => $appointment
    ], 201);
}
        // view appointments
      // View appointments
public function index(Request $request)
{
    $admin = $request->user();

    if ($admin->role !== 'admin' && $admin->role !== 'super_admin') {
        abort(403, 'Unauthorised action');
    }

    $page = $request->integer('page', 1);

    $appointments = Cache::remember(
        "admin:appointments:page:{$page}",
        now()->addMinutes(5),
        function () {
            return Appointment::latest()->paginate(10);
        }
    );

    return response()->json($appointments);
}
        // delete appointment
        public function destroy(Request $request, Appointment $appointment)
        {
                  $admin = $request->user();

    if ($admin->role !== 'admin' && $admin->role !== 'super_admin') {
        abort(403, 'Unauthorised action');
    }
        $appointment->update([
            'is_active'=>false
        ]);
        return response()->json([
            'message'=>'Appointment deleted successifully',
            'appointment' =>$appointment
        ]);
        }
}

<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\Request;
use App\Services\YoolaSmsService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Mail\InquiryReply;
use Illuminate\Support\Facades\Mail;

class InquiryController extends Controller
{

         // create inquiry
        public function create(Request $request, YoolaSmsService $sms)
{
    $validated = $request->validate([
        'full_name' => 'required|string|max:45',
        'email'     => 'nullable|email|max:120',
        'phone' => [
            'required',
            'string',
            'max:15',
            'regex:/^\+?[0-9]{7,15}$/'
        ],

        'subject' => 'required|string|max:50',

        'message' => 'nullable|string|max:2000'
    ]);

    $inquiry = Inquiry::create($validated);
    Cache::forget('admin:inquiries:page:1');

    return response()->json([
        'message' => 'inquiry submitted successfully.',
        'inquiry' => $inquiry
    ], 201);
}


// View inquiries
public function index(Request $request)
{
    $admin = $request->user();

    if ($admin->role !== 'admin' && $admin->role !== 'super_admin') {
        abort(403, 'Unauthorised action');
    }

    $page = $request->integer('page', 1);

    $inquiries = Cache::remember(
        "admin:inquiries:page:{$page}",
        now()->addMinutes(5),
        function () {
            return Inquiry::latest()->paginate(10);
        }
    );

    return response()->json($inquiries);
}
// reply to inquiry
    public function reply(Request $request,
    Inquiry $inquiry,
    YoolaSmsService $sms,
    )
    {
      $admin = $request->user();

    if ($admin->role !== 'admin' && $admin->role !== 'super_admin') {
        abort(403, 'Unauthorised action');
    }
    $validated = $request->validate([
        'reply'=>'required|max:100'
    ]);

// Send sms reply to inquiry
    try {
    
  $nameParts = explode(' ', trim($inquiry->full_name));
    $firstName = $nameParts[1] ?? $nameParts[0]; 
    
       $sms->send(
            $inquiry->phone,
            "Hello {$firstName}. $request->reply"
        );

    } catch (\Throwable $e) {
        Log::error('in$inquiry SMS failed', [
            'in$inquiry_id' => $inquiry->id,
            'error' => $e->getMessage()
        ]);
    }
 
    
     $nameParts = explode(' ', trim($inquiry->full_name));
    $firstName = $nameParts[1] ?? $nameParts[0]; 

    // Send email reply
    try {
        Mail::to($inquiry->email)->send(
            new InquiryReply($inquiry, $validated['reply'], $firstName)
        );
    } catch (\Throwable $e) {
        Log::error('Inquiry email reply failed', [
            'inquiry_id' => $inquiry->id,
            'error'      => $e->getMessage(),
        ]);
    }

    return response()->json([
        'message'    => 'Reply processed.',
    ]);
}

    
}

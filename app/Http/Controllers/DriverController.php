<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\QueuedEmail;
use App\Models\User;
use App\Services\FirebasePushService;
use App\Services\QueuedEmailSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;

class DriverController extends Controller
{
    public function index()
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $drivers = Driver::with('user')->get();
        $documents = DB::table('DRIVER_DOCUMENTS')->orderBy('ID')->get()->groupBy('USER_ID');

        return view('admin.drivers', compact('drivers', 'documents'));
    }

    /** Streams a private document image to a logged-in admin only. */
    public function document($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $doc = DB::table('DRIVER_DOCUMENTS')->where('ID', $id)->first();
        abort_if(! $doc || ! Storage::disk('local')->exists($doc->FILE_PATH), 404);

        return Storage::disk('local')->response($doc->FILE_PATH);
    }

    public function approve($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $user = User::where('ID', $id)->where('ROLE', 'DRIVER')->firstOrFail();
        $user->STATUS = 'ACTIVE';
        $user->save();

        $queued = QueuedEmail::create([
            'RECIPIENT' => $user->EMAIL,
            'SUBJECT' => 'CoolClean Driver Application Approved',
            'HTML_BODY' => '<p>Congratulations! Your driver application has been approved. You can now log in and start accepting jobs.</p>',
            'STATUS' => 'PENDING',
            'ATTEMPT_COUNT' => 0,
            'CREATED_AT' => now(),
        ]);
        app(QueuedEmailSender::class)->sendOne($queued);

        app(FirebasePushService::class)->sendToUser($user, 'Driver application approved', 'You can now go online and accept jobs. Please log in again.', ['type' => 'DRIVER_APPROVED']);

        return back()->with('status', $user->FULL_NAME.' has been approved.');
    }

    public function reject($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $user = User::where('ID', $id)->where('ROLE', 'DRIVER')->firstOrFail();
        $user->STATUS = 'REJECTED';
        $user->save();

        $queued = QueuedEmail::create([
            'RECIPIENT' => $user->EMAIL,
            'SUBJECT' => 'CoolClean Driver Application Update',
            'HTML_BODY' => '<p>We\'re sorry, your driver application was not approved at this time.</p>',
            'STATUS' => 'PENDING',
            'ATTEMPT_COUNT' => 0,
            'CREATED_AT' => now(),
        ]);
        app(QueuedEmailSender::class)->sendOne($queued);

        app(FirebasePushService::class)->sendToUser($user, 'Driver application update', 'Your driver application was not approved at this time.', ['type' => 'DRIVER_REJECTED']);

        return back()->with('status', $user->FULL_NAME.' has been rejected.');
    }
}
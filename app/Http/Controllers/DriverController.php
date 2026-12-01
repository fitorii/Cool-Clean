<?php

namespace App\Http\Controllers;

use App\Models\Driver;
use App\Models\QueuedEmail;
use App\Models\User;
use App\Services\FirebasePushService;
use App\Services\QueuedEmailSender;
use Illuminate\Http\Request;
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

        // Average star rating customers gave each driver (null when not rated yet).
        $drivers = Driver::with('user')
            ->withAvg(['bookings as AVG_RATING' => fn ($q) => $q->whereNotNull('CUSTOMER_RATING')], 'CUSTOMER_RATING')
            ->withCount(['bookings as RATING_COUNT' => fn ($q) => $q->whereNotNull('CUSTOMER_RATING')])
            ->get();

        // Latest document of each type per driver, without loading the photos themselves.
        $documents = DB::table('DRIVER_DOCUMENTS')
            ->select('ID', 'USER_ID', 'DOC_TYPE', 'FILE_PATH')
            ->selectRaw('FILE_DATA IS NOT NULL AS HAS_DATA')
            ->orderBy('ID')
            ->get()
            ->each(function ($doc) {
                $doc->AVAILABLE = $doc->HAS_DATA
                    || ($doc->FILE_PATH && Storage::disk('local')->exists($doc->FILE_PATH));
            })
            ->groupBy('USER_ID')
            ->map(fn ($docs) => $docs->keyBy('DOC_TYPE'));

        // How many customer reports mention a booking this driver did (helps the admin decide).
        $reportCounts = DB::table('REPORTS')
            ->join('BOOKINGS', 'REPORTS.BOOKING_ID', '=', 'BOOKINGS.ID')
            ->where('REPORTS.REPORTER_ROLE', 'CUSTOMER')
            ->whereNotNull('BOOKINGS.DRIVER_ID')
            ->selectRaw('BOOKINGS.DRIVER_ID AS DRIVER_ID, COUNT(*) AS TOTAL')
            ->groupBy('BOOKINGS.DRIVER_ID')
            ->pluck('TOTAL', 'DRIVER_ID');

        return view('admin.drivers', compact('drivers', 'documents', 'reportCounts'));
    }

    /** Streams a private document image to a logged-in admin only. */
    public function document($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $doc = DB::table('DRIVER_DOCUMENTS')->where('ID', $id)->first();
        abort_if(! $doc, 404);

        if ($doc->FILE_DATA) {
            return response(base64_decode($doc->FILE_DATA), 200, [
                'Content-Type' => $doc->MIME_TYPE ?: 'image/jpeg',
                'Cache-Control' => 'private, max-age=3600',
            ]);
        }

        // Older uploads that were saved as files on the server.
        abort_if(! $doc->FILE_PATH || ! Storage::disk('local')->exists($doc->FILE_PATH), 404);

        return Storage::disk('local')->response($doc->FILE_PATH);
    }

    /** Lets an admin upload a missing document photo, or replace one, for a driver. */
    public function uploadDocument(Request $request, $userId, $type)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        abort_unless(in_array($type, ['IC', 'LICENCE', 'VEHICLE'], true), 404);
        abort_unless(User::where('ID', $userId)->exists(), 404);

        $request->validate(
            ['document' => ['required', 'image', 'max:8192']],
            ['document.image' => 'The document must be a photo (JPG or PNG).']
        );

        $file = $request->file('document');
        $fields = [
            'FILE_PATH' => null,
            'FILE_DATA' => base64_encode($file->get()),
            'MIME_TYPE' => $file->getMimeType(),
            'ORIGINAL_NAME' => $file->getClientOriginalName(),
            'UPLOADED_AT' => now(),
        ];

        $existing = DB::table('DRIVER_DOCUMENTS')->where('USER_ID', $userId)->where('DOC_TYPE', $type)->orderByDesc('ID')->first();
        if ($existing) {
            DB::table('DRIVER_DOCUMENTS')->where('ID', $existing->ID)->update($fields);
        } else {
            DB::table('DRIVER_DOCUMENTS')->insert(['USER_ID' => $userId, 'DOC_TYPE' => $type] + $fields);
        }

        return back()->with('status', 'Document uploaded.');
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

    /**
     * The admin sets an approved driver to ACTIVE, SUSPENDED or BLOCKED (with a reason the driver will see).
     * A suspended or blocked driver is forced offline and cannot use the driver app until set back to ACTIVE.
     */
    public function updateStatus(Request $request, $id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $data = $request->validate([
            'status' => ['required', 'in:ACTIVE,SUSPENDED,BLOCKED'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $user = User::where('ID', $id)->where('ROLE', 'DRIVER')->firstOrFail();
        if (!in_array(strtoupper((string) $user->STATUS), ['ACTIVE', 'SUSPENDED', 'BLOCKED'], true)) {
            return back()->with('error', 'Only approved drivers can be set to Active, Suspended or Blocked. Use Approve or Reject for new applications.');
        }

        $newStatus = $data['status'];
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($newStatus !== 'ACTIVE' && $reason === '') {
            return back()->with('error', 'Please enter a reason. The driver will see it in the app.');
        }
        if (strtoupper((string) $user->STATUS) === $newStatus && $newStatus === 'ACTIVE') {
            return back()->with('status', $user->FULL_NAME.' is already active.');
        }

        $user->STATUS = $newStatus;
        $user->STATUS_REASON = $newStatus === 'ACTIVE' ? null : $reason;
        $user->STATUS_CHANGED_AT = now();
        $user->save();

        if ($newStatus !== 'ACTIVE') {
            $user->driver?->update(['AVAILABILITY_STATUS' => 'OFFLINE']);
        }

        $label = ['ACTIVE' => 'reactivated', 'SUSPENDED' => 'suspended', 'BLOCKED' => 'blocked'][$newStatus];
        $body = $newStatus === 'ACTIVE'
            ? '<p>Good news! Your CoolClean driver account is active again. You can log in and accept jobs.</p>'
            : '<p>Your CoolClean driver account has been <strong>'.$label.'</strong> by the admin.</p><p>Reason: '.e($reason).'</p><p>If you think this is a mistake, please contact CoolClean support.</p>';

        $queued = QueuedEmail::create([
            'RECIPIENT' => $user->EMAIL,
            'SUBJECT' => 'CoolClean Driver Account '.ucfirst($label),
            'HTML_BODY' => $body,
            'STATUS' => 'PENDING',
            'ATTEMPT_COUNT' => 0,
            'CREATED_AT' => now(),
        ]);
        app(QueuedEmailSender::class)->sendOne($queued);

        app(FirebasePushService::class)->sendToUser(
            $user,
            $newStatus === 'ACTIVE' ? 'Account active again' : 'Account '.$label,
            $newStatus === 'ACTIVE' ? 'You can log in and accept jobs again.' : $reason,
            ['type' => 'ACCOUNT_STATUS', 'status' => $newStatus]
        );

        return back()->with('status', $user->FULL_NAME.' has been '.$label.'.');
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
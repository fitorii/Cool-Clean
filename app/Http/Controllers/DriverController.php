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

        $drivers = Driver::with('user')->get();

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

        return view('admin.drivers', compact('drivers', 'documents'));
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
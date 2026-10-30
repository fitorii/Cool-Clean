<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AdminUserController extends Controller
{
    private const DENIED = 'Only a super admin can do that.';

    /** The logged-in admin account, or null. */
    private function currentAdmin(): ?User
    {
        $id = Session::get('admin_id');
        return $id ? User::find($id) : null;
    }

    private function isSuperAdmin(?User $admin): bool
    {
        return $admin !== null && strtoupper((string) $admin->ROLE) === 'SUPER_ADMIN';
    }

    /** How many other ACTIVE super admins exist besides $exceptId. */
    private function otherActiveSuperAdmins(int $exceptId): int
    {
        return User::where('ROLE', 'SUPER_ADMIN')->where('STATUS', 'ACTIVE')->where('ID', '!=', $exceptId)->count();
    }

    public function index()
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }

        $admins = User::where('ROLE', 'admin')->orWhere('ROLE', 'SUPER_ADMIN')->get();
        $isSuper = $this->isSuperAdmin($this->currentAdmin());
        return view('admin.admin-users', compact('admins', 'isSuper'));
    }

    public function store(Request $request)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }
        if (!$this->isSuperAdmin($this->currentAdmin())) {
            return redirect()->route('admin.admin-users')->withErrors(['status' => self::DENIED]);
        }

        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:USERS,EMAIL',
            'phone' => 'nullable|string|max:50',
            'password' => 'required|min:8',
            'admin_type' => 'required|in:admin,super_admin',
        ]);

        User::create([
            'FULL_NAME' => $request->full_name,
            'EMAIL' => strtolower(trim($request->email)),
            'PHONE' => $request->phone,
            'PASSWORD_HASH' => bcrypt($request->password),
            'ROLE' => strtoupper($request->admin_type),
            'STATUS' => 'ACTIVE',
            'PASSWORD_CHANGE_REQUIRED' => 1,
            'FAILED_LOGIN_ATTEMPTS' => 0,
        ]);

        return back()->with('status', 'Admin account created successfully.');
    }

    public function edit($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }
        if (!$this->isSuperAdmin($this->currentAdmin())) {
            return redirect()->route('admin.admin-users')->withErrors(['status' => self::DENIED]);
        }

        $admin = User::findOrFail($id);
        return view('admin.admin-users-edit', compact('admin'));
    }

    public function update(Request $request, $id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }
        if (!$this->isSuperAdmin($this->currentAdmin())) {
            return redirect()->route('admin.admin-users')->withErrors(['status' => self::DENIED]);
        }

        $admin = User::findOrFail($id);

        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:USERS,EMAIL,' . $admin->ID . ',ID',
            'phone' => 'nullable|string|max:50',
            'admin_type' => 'required|in:admin,super_admin',
        ]);

        // Do not let the last active super admin be turned into a normal admin.
        $newRole = strtoupper($request->admin_type);
        if (strtoupper((string) $admin->ROLE) === 'SUPER_ADMIN' && $newRole !== 'SUPER_ADMIN'
            && $this->otherActiveSuperAdmins((int) $admin->ID) === 0) {
            return back()->withErrors(['status' => 'There must be at least one active super admin.']);
        }

        $admin->FULL_NAME = $request->full_name;
        $admin->EMAIL = strtolower(trim($request->email));
        $admin->PHONE = $request->phone;
        $admin->ROLE = $newRole;
        $admin->save();

        return redirect()->route('admin.admin-users')->with('status', 'Admin updated successfully.');
    }

    public function toggleStatus($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }
        if (!$this->isSuperAdmin($this->currentAdmin())) {
            return redirect()->route('admin.admin-users')->withErrors(['status' => self::DENIED]);
        }

        // Prevent an admin from deactivating their own account
        if ((int) $id === (int) Session::get('admin_id')) {
            return back()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }

        $admin = User::findOrFail($id);
        $active = strtoupper((string) $admin->STATUS) === 'ACTIVE';

        if ($active && strtoupper((string) $admin->ROLE) === 'SUPER_ADMIN'
            && $this->otherActiveSuperAdmins((int) $admin->ID) === 0) {
            return back()->withErrors(['status' => 'There must be at least one active super admin.']);
        }

        $admin->STATUS = $active ? 'INACTIVE' : 'ACTIVE';
        $admin->save();

        return back()->with('status', $active ? 'Admin deactivated. They can no longer log in.' : 'Admin activated.');
    }

    public function destroy($id)
    {
        if (!Session::has('admin_id')) {
            return redirect()->route('login');
        }
        if (!$this->isSuperAdmin($this->currentAdmin())) {
            return redirect()->route('admin.admin-users')->withErrors(['status' => self::DENIED]);
        }
        if ((int) $id === (int) Session::get('admin_id')) {
            return back()->withErrors(['status' => 'You cannot delete your own account.']);
        }

        $admin = User::findOrFail($id);
        if (!in_array(strtoupper((string) $admin->ROLE), ['ADMIN', 'SUPER_ADMIN'], true)) {
            return back()->withErrors(['status' => 'That account is not an admin.']);
        }
        if (strtoupper((string) $admin->ROLE) === 'SUPER_ADMIN' && $this->otherActiveSuperAdmins((int) $admin->ID) === 0) {
            return back()->withErrors(['status' => 'There must be at least one active super admin.']);
        }

        try {
            $admin->delete();
        } catch (\Throwable $e) {
            // The admin is referenced by other records (history). Keep the data safe.
            return back()->withErrors(['status' => 'This admin has activity history and cannot be deleted. Deactivate the account instead.']);
        }

        return back()->with('status', 'Admin deleted.');
    }
}
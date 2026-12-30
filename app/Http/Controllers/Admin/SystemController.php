<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\BackupLog;
use App\Models\Branch;
use App\Models\PaymentMethod;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditService;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SystemController extends Controller
{
    // --- Users & Roles ---
    public function users(Request $request)
    {
        $query = User::with(['role', 'branch'])
            ->orderByRaw('CASE WHEN role_id IS NULL THEN 999 ELSE role_id END ASC')
            ->orderBy('name');

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->role_id);
        }

        $users = $query->paginate(20)->withQueryString();
        $roles = Role::with('permissions')->orderBy('id')->get();
        $branches = Branch::active()->get();
        $permissions = Permission::orderBy('module')->orderBy('slug')->get()->groupBy('module');

        return view('admin.system.users', compact('users', 'roles', 'branches', 'permissions'));
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'exists:roles,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'password' => ['required', Password::min(8)],
        ]);
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role_id' => $data['role_id'],
            'branch_id' => $data['branch_id'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);
        AuditService::log('create', 'users', "Created user {$user->email}", $user);
        return back()->with('success', 'User account created.');
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role_id' => ['required', 'exists:roles,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'password' => ['nullable', Password::min(8)],
        ]);
        $updates = [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'role_id' => $data['role_id'],
            'branch_id' => $data['branch_id'] ?? null,
        ];
        if (!empty($data['password'])) {
            $updates['password'] = Hash::make($data['password']);
        }
        $user->update($updates);
        AuditService::log('update', 'users', "Updated user {$user->email} (role #{$data['role_id']})", $user);
        return back()->with('success', "User {$user->name} updated.");
    }

    public function toggleUser(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        $user->update(['is_active' => !$user->is_active]);
        AuditService::log('status_change', 'users', ($user->is_active ? 'Activated' : 'Deactivated') . " user {$user->email}", $user);
        return back()->with('success', 'User account status updated.');
    }

    public function updateRolePermissions(Request $request, Role $role)
    {
        if ($role->slug === 'super_admin') {
            return back()->with('error', 'Super Administrator always holds all permissions.');
        }
        $permIds = $request->input('permissions', []);
        $role->permissions()->sync($permIds);
        AuditService::log('permission_change', 'users', "Updated permissions for role {$role->name}", $role, null, ['permission_ids' => $permIds]);
        return back()->with('success', "Permissions updated for {$role->name}.");
    }

    // --- System Settings ---
    public function settings()
    {
        $settings = Setting::all()->keyBy('key');
        $paymentMethods = PaymentMethod::orderBy('sort_order')->get();
        return view('admin.system.settings', compact('settings', 'paymentMethods'));
    }

    public function saveSettings(Request $request)
    {
        $allowed = [
            'company_name' => ['general', 'string'],
            'company_tagline' => ['general', 'string'],
            'company_address' => ['general', 'string'],
            'company_phone' => ['general', 'string'],
            'company_email' => ['general', 'string'],
            'company_reg_no' => ['general', 'string'],
            'currency' => ['general', 'string'],
            'timezone' => ['general', 'string'],
            'tax_rate' => ['pricing', 'decimal'],
            'tax_label' => ['pricing', 'string'],
            'weekend_surcharge_percent' => ['pricing', 'decimal'],
            'long_term_discount_percent' => ['pricing', 'decimal'],
            'monthly_discount_percent' => ['pricing', 'decimal'],
            'default_driver_daily_rate' => ['pricing', 'decimal'],
            'late_return_grace_minutes' => ['pricing', 'integer'],
            'cancellation_free_hours' => ['policies', 'integer'],
            'cancellation_policy' => ['policies', 'text'],
            'min_driver_age' => ['policies', 'integer'],
            'advance_payment_percent' => ['policies', 'integer'],
            'agreement_terms' => ['policies', 'text'],
            'email_notifications_enabled' => ['notifications', 'boolean'],
            'reminder_hours_before_pickup' => ['notifications', 'integer'],
            'reminder_days_before_expiry' => ['notifications', 'integer'],
            'booking_prefix' => ['numbering', 'string'],
            'invoice_prefix' => ['numbering', 'string'],
            'receipt_prefix' => ['numbering', 'string'],
            'agreement_prefix' => ['numbering', 'string'],
            'site_show_stats' => ['website', 'boolean'],
            'site_show_destinations' => ['website', 'boolean'],
            'site_show_reviews' => ['website', 'boolean'],
        ];

        foreach ($allowed as $key => [$group, $type]) {
            if ($type === 'boolean') {
                Setting::setValue($key, $request->boolean($key), $group, $type);
            } elseif ($request->has($key)) {
                Setting::setValue($key, $request->input($key), $group, $type);
            }
        }

        if ($request->hasFile('company_logo')) {
            $request->validate(['company_logo' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
            $path = $request->file('company_logo')->store('branding', 'public');
            Setting::setValue('company_logo', $path, 'branding', 'string');
        }

        $siteMediaFields = [
            'site_hero_image',
            'site_about_image',
            'site_contact_image',
            'site_service_self_drive_image',
            'site_service_chauffeur_image',
            'site_service_airport_image',
        ];
        foreach ($siteMediaFields as $mediaKey) {
            if ($request->hasFile($mediaKey)) {
                $request->validate([$mediaKey => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096']]);
                $path = $request->file($mediaKey)->store('site-media', 'public');
                Setting::setValue($mediaKey, $path, 'website', 'string');
            }
        }

        AuditService::log('update', 'settings', 'Updated system configuration settings.');
        return back()->with('success', 'System settings saved successfully.');
    }

    public function storePaymentMethod(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:40', 'unique:payment_methods,code'],
            'instructions' => ['nullable', 'string', 'max:500'],
            'requires_reference' => ['nullable', 'boolean'],
        ]);
        PaymentMethod::create($data + ['requires_reference' => $request->boolean('requires_reference'), 'is_active' => true]);
        return back()->with('success', 'Payment method added.');
    }

    public function togglePaymentMethod(PaymentMethod $method)
    {
        $method->update(['is_active' => !$method->is_active]);
        return back()->with('success', 'Payment method updated.');
    }

    // --- Audit Logs ---
    public function auditLogs(Request $request)
    {
        $query = AuditLog::with('user');
        if ($request->filled('module')) {
            $query->where('module', $request->module);
        }
        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }
        if ($request->filled('q')) {
            $query->where('description', 'like', '%' . $request->q . '%');
        }
        $logs = $query->latest('created_at')->paginate(30)->withQueryString();
        $modules = AuditLog::distinct()->pluck('module');
        return view('admin.system.audit-logs', compact('logs', 'modules'));
    }

    // --- Backups ---
    public function backups()
    {
        $backups = BackupLog::with('creator')->latest('created_at')->paginate(20);
        return view('admin.system.backups', compact('backups'));
    }

    public function createBackup(Request $request, BackupService $backupService)
    {
        $log = $backupService->createBackup($request->input('notes'));
        if ($log->status === 'completed') {
            return back()->with('success', "Database backup {$log->filename} created securely in private storage.");
        }
        return back()->with('error', 'Backup failed: ' . $log->notes);
    }

    public function downloadBackup(BackupLog $backup)
    {
        $path = 'backups/' . $backup->filename;
        abort_unless(Storage::disk('local')->exists($path), 404, 'Backup file not found.');
        AuditService::log('download', 'backups', "Downloaded backup {$backup->filename}", $backup);
        return Storage::disk('local')->download($path, $backup->filename);
    }
}

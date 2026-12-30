<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use App\Models\Vehicle;
use App\Services\AuditService;
use App\Services\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $branchId = (!$user->isSuperAdmin() && $user->branch_id) ? $user->branch_id : null;
        $query = Expense::with(['category', 'branch', 'vehicle', 'supplier', 'recorder'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_date')) {
            $query->whereDate('expense_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('expense_date', '<=', $request->to_date);
        }

        $totalApproved = (clone $query)->where('status', 'approved')->sum('amount');
        $totalPending = (clone $query)->where('status', 'pending')->sum('amount');
        $expenses = $query->latest('expense_date')->paginate(20)->withQueryString();

        $categories = ExpenseCategory::active()->orderBy('name')->get();
        $branches = Branch::active()->get();
        $vehicles = Vehicle::orderBy('name')->get();
        $suppliers = Supplier::active()->orderBy('name')->get();

        return view('admin.expenses.index', compact('expenses', 'categories', 'branches', 'vehicles', 'suppliers', 'totalApproved', 'totalPending'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:expense_categories,id'],
            'branch_id' => ['required', 'exists:branches,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:40'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('expense-receipts', 'local');
        }

        $autoApprove = Auth::user()->hasPermission('expenses.approve');
        $expense = Expense::create([
            'expense_number' => NumberGenerator::next('EXP', 'expenses', 'expense_number'),
            'category_id' => $data['category_id'],
            'branch_id' => $data['branch_id'],
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'supplier_id' => $data['supplier_id'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'amount' => $data['amount'],
            'expense_date' => $data['expense_date'],
            'payment_method' => $data['payment_method'],
            'reference_no' => $data['reference_no'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => $autoApprove ? 'approved' : 'pending',
            'recorded_by' => Auth::id(),
            'approved_by' => $autoApprove ? Auth::id() : null,
            'approved_at' => $autoApprove ? now() : null,
        ]);

        AuditService::log('create', 'expenses', "Recorded expense {$expense->expense_number} (" . money($expense->amount) . ')', $expense);
        return back()->with('success', "Expense {$expense->expense_number} saved.");
    }

    public function updateStatus(Request $request, Expense $expense)
    {
        abort_unless(Auth::user()->hasPermission('expenses.approve'), 403);
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $expense->update([
            'status' => $data['status'],
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);
        AuditService::log('status_change', 'expenses', "Expense {$expense->expense_number} -> {$data['status']}", $expense);
        return back()->with('success', 'Expense status updated.');
    }

    public function downloadAttachment(Expense $expense)
    {
        abort_unless(Auth::user()->canAccessBranch($expense->branch_id), 403);
        abort_unless($expense->attachment_path && Storage::disk('local')->exists($expense->attachment_path), 404);
        return Storage::disk('local')->download($expense->attachment_path);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:40', 'unique:expense_categories,code'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        $data['code'] = strtoupper($data['code']);
        ExpenseCategory::create($data + ['is_active' => true]);
        return back()->with('success', 'Expense category added.');
    }
}

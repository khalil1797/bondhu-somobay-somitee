<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Services\AccountingService;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly AccountingService $accountingService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        $category = $request->query('category', '');
        $expenses = Expense::query()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('expense_date')
            ->paginate(15)
            ->withQueryString();

        $categories = config('samity.expense_categories');
        $totalExpenses = $this->accountingService->totalExpenses();
        $availableBalance = $this->accountingService->availableBalance();

        return view('admin.expenses.index', compact('expenses', 'categories', 'category', 'totalExpenses', 'availableBalance'));
    }

    public function store(Request $request): RedirectResponse
    {
        $categories = array_keys(config('samity.expense_categories'));

        $validated = $request->validate([
            'category' => ['required', Rule::in($categories)],
            'title' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:1', 'max:50000000'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('uploads/expenses', 'public')
            : null;

        DB::transaction(function () use ($validated, $path, $request): void {
            $ym = Carbon::parse($validated['expense_date'])->format('Ym');
            $count = Expense::withTrashed()->where('expense_no', 'like', "EXP-{$ym}-%")->count() + 1;
            $expenseNo = sprintf('EXP-%s-%04d', $ym, $count);

            $expense = Expense::query()->create([
                'expense_no' => $expenseNo,
                'category' => $validated['category'],
                'title' => $validated['title'],
                'amount' => $validated['amount'],
                'expense_date' => $validated['expense_date'],
                'description' => $validated['description'] ?? null,
                'attachment_path' => $path,
                'created_by' => $request->user()->id,
            ]);

            $this->accountingService->syncExpenseLedger($expense, $request->user()->id);

            $this->auditLogService->log(
                'expense.created',
                $expense,
                "Recorded expense {$expense->expense_no}: {$expense->title} (".format_bdt($expense->amount).').',
                null,
                $expense->only(['expense_no', 'category', 'title', 'amount', 'expense_date'])
            );
        });

        return back()->with('success', 'Expense record saved and deducted from Samity ledger.');
    }

    public function update(Request $request, Expense $expense): RedirectResponse
    {
        $categories = array_keys(config('samity.expense_categories'));

        $validated = $request->validate([
            'category' => ['required', Rule::in($categories)],
            'title' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:1', 'max:50000000'],
            'expense_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $oldValues = $expense->only(['category', 'title', 'amount', 'expense_date', 'description']);

        if ($request->hasFile('attachment')) {
            if ($expense->attachment_path) {
                Storage::disk('public')->delete($expense->attachment_path);
            }
            $path = $request->file('attachment')->store('uploads/expenses', 'public');
        } else {
            $path = $expense->attachment_path;
        }

        DB::transaction(function () use ($expense, $validated, $path, $request, $oldValues): void {
            $expense->update([
                'category' => $validated['category'],
                'title' => $validated['title'],
                'amount' => $validated['amount'],
                'expense_date' => $validated['expense_date'],
                'description' => $validated['description'] ?? null,
                'attachment_path' => $path,
                'updated_by' => $request->user()->id,
            ]);

            $this->accountingService->syncExpenseLedger($expense->fresh(), $request->user()->id);

            $this->auditLogService->log(
                'expense.updated',
                $expense,
                "Updated expense {$expense->expense_no}.",
                $oldValues,
                $expense->only(['category', 'title', 'amount', 'expense_date', 'description'])
            );
        });

        return back()->with('success', "Expense {$expense->expense_no} updated with audit trail.");
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        DB::transaction(function () use ($expense): void {
            $oldValues = $expense->only(['expense_no', 'category', 'title', 'amount', 'expense_date']);

            if ($expense->fundTransaction) {
                $expense->fundTransaction->delete();
            }

            $expense->delete();

            $this->auditLogService->log(
                'expense.deleted',
                $expense,
                "Removed expense {$expense->expense_no} ({$expense->title}) and reversed ledger entry.",
                $oldValues
            );
        });

        return back()->with('success', "Expense {$expense->expense_no} deleted and Samity balance adjusted.");
    }
}

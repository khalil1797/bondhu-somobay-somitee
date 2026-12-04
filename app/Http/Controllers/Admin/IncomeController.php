<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Services\AccountingService;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncomeController extends Controller
{
    public function __construct(
        private readonly AccountingService $accountingService,
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        $category = $request->query('category', '');
        $incomes = Income::query()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->latest('income_date')
            ->paginate(15)
            ->withQueryString();

        $categories = collect(config('samity.income_categories'))->except('monthly_deposit')->all();
        $totalOtherIncome = (float) Income::query()->sum('amount');
        $totalVerifiedIncome = $this->accountingService->verifiedTotalIncome();

        return view('admin.incomes.index', compact('incomes', 'categories', 'category', 'totalOtherIncome', 'totalVerifiedIncome'));
    }

    public function store(Request $request): RedirectResponse
    {
        $categories = array_keys(collect(config('samity.income_categories'))->except('monthly_deposit')->all());

        $validated = $request->validate([
            'category' => ['required', Rule::in($categories)],
            'title' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:1', 'max:50000000'],
            'income_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('uploads/incomes', 'public')
            : null;

        DB::transaction(function () use ($validated, $path, $request): void {
            $ym = Carbon::parse($validated['income_date'])->format('Ym');
            $count = Income::withTrashed()->where('income_no', 'like', "INC-{$ym}-%")->count() + 1;
            $incomeNo = sprintf('INC-%s-%04d', $ym, $count);

            $income = Income::query()->create([
                'income_no' => $incomeNo,
                'category' => $validated['category'],
                'title' => $validated['title'],
                'amount' => $validated['amount'],
                'income_date' => $validated['income_date'],
                'description' => $validated['description'] ?? null,
                'attachment_path' => $path,
                'created_by' => $request->user()->id,
            ]);

            $this->accountingService->syncIncomeLedger($income, $request->user()->id);

            $this->auditLogService->log(
                'income.created',
                $income,
                "Recorded income {$income->income_no}: {$income->title} (".format_bdt($income->amount).').',
                null,
                $income->only(['income_no', 'category', 'title', 'amount', 'income_date'])
            );
        });

        return back()->with('success', 'Income record added and synced to the Samity ledger.');
    }

    public function update(Request $request, Income $income): RedirectResponse
    {
        $categories = array_keys(collect(config('samity.income_categories'))->except('monthly_deposit')->all());

        $validated = $request->validate([
            'category' => ['required', Rule::in($categories)],
            'title' => ['required', 'string', 'max:180'],
            'amount' => ['required', 'numeric', 'min:1', 'max:50000000'],
            'income_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $oldValues = $income->only(['category', 'title', 'amount', 'income_date', 'description']);

        if ($request->hasFile('attachment')) {
            if ($income->attachment_path) {
                Storage::disk('public')->delete($income->attachment_path);
            }
            $path = $request->file('attachment')->store('uploads/incomes', 'public');
        } else {
            $path = $income->attachment_path;
        }

        DB::transaction(function () use ($income, $validated, $path, $request, $oldValues): void {
            $income->update([
                'category' => $validated['category'],
                'title' => $validated['title'],
                'amount' => $validated['amount'],
                'income_date' => $validated['income_date'],
                'description' => $validated['description'] ?? null,
                'attachment_path' => $path,
                'updated_by' => $request->user()->id,
            ]);

            $this->accountingService->syncIncomeLedger($income->fresh(), $request->user()->id);

            $this->auditLogService->log(
                'income.updated',
                $income,
                "Updated income {$income->income_no}.",
                $oldValues,
                $income->only(['category', 'title', 'amount', 'income_date', 'description'])
            );
        });

        return back()->with('success', "Income {$income->income_no} updated with audit trail.");
    }
}

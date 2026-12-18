<?php

namespace App\Http\Controllers;

use App\Models\Copy;
use App\Models\Library;
use App\Models\Loan;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Préstamos (fase 3). Prestar, renovar y devolver lo hacen administradores y editores; todos ven los suyos. */
class LoanController extends CatalogController
{
    public function index(Request $request, Library $library)
    {
        $this->canView($library);
        $canEdit = $request->user()->can('edit-catalog', $library);
        $scope = $request->query('ver') === 'historial' ? 'history' : 'open';

        $loans = $library->loans()->with(['copy.edition.work', 'borrower'])
            ->when(! $canEdit, fn ($q) => $q->where('borrower_user_id', $request->user()->id))
            ->when($scope === 'open', fn ($q) => $q->open()->orderByRaw('due_on is null')->orderBy('due_on'),
                fn ($q) => $q->whereNotNull('returned_on')->orderByDesc('returned_on'))
            ->paginate(30)->withQueryString();

        return view('loans.index', ['library' => $library, 'loans' => $loans, 'scope' => $scope, 'canEdit' => $canEdit]);
    }

    public function store(Request $request, Library $library, Copy $copy)
    {
        $this->canEdit($library);
        $data = $request->validate([
            'borrower_user_id' => ['nullable', Rule::exists('library_user', 'user_id')->where('library_id', $library->id)],
            'borrower_name' => ['nullable', 'string', 'max:255', 'required_without:borrower_user_id'],
            'lent_on' => ['required', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:lent_on'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        if (! empty($data['borrower_user_id'])) {
            $data['borrower_name'] = null;
        }

        $loan = DB::transaction(function () use ($copy, $data, $library, $request) {
            $copy = Copy::whereKey($copy->id)->lockForUpdate()->firstOrFail();
            if ($copy->loans()->open()->exists()) {
                throw ValidationException::withMessages(['borrower_name' => __('loans.already_lent')]);
            }
            $loan = new Loan($data);
            $loan->library_id = $library->id;
            $loan->copy_id = $copy->id;
            $loan->created_by = $request->user()->id;
            $loan->save();
            $copy->forceFill(['availability' => 'loaned'])->save();

            return $loan;
        });
        Audit::log('loan.created', $loan, ['copy' => $copy->id], $library->id);

        return back()->with('status', __('loans.lent'));
    }

    public function update(Request $request, Library $library, Loan $loan)
    {
        $this->canEdit($library);
        abort_unless($loan->isOpen(), 404);
        $data = $request->validate(['due_on' => ['nullable', 'date', 'after_or_equal:'.$loan->lent_on->format('Y-m-d')]]);
        $loan->forceFill($data)->save();
        Audit::log('loan.renewed', $loan, ['due_on' => $data['due_on'] ?? null], $library->id);

        return back()->with('status', __('app.saved'));
    }

    public function return(Request $request, Library $library, Loan $loan)
    {
        $this->canEdit($library);
        abort_unless($loan->isOpen(), 404);
        DB::transaction(function () use ($loan) {
            $loan->forceFill(['returned_on' => today()])->save();
            Copy::withTrashed()->whereKey($loan->copy_id)->where('availability', 'loaned')->update(['availability' => 'available']);
        });
        Audit::log('loan.returned', $loan, ['copy' => $loan->copy_id], $library->id);

        return back()->with('status', __('loans.returned'));
    }
}

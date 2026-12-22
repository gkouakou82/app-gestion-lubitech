<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockReturn;
use App\Models\Stock\StockSetting;
use App\Services\Stock\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockReturnController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(): View
    {
        return view('stock.returns.index', [
            'returns' => StockReturn::with(['article', 'createdBy', 'validatedBy'])
                ->latest('return_date')
                ->latest('id')
                ->paginate(15),
            'articles' => StockArticle::where('status', 'actif')->orderBy('reference')->get(),
            'settings' => StockSetting::current(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'return_date' => ['required', 'date'],
            'return_type' => ['required', Rule::in(array_keys(StockReturn::TYPE_LABELS))],
            'initial_reference' => ['nullable', 'string', 'max:120'],
            'article_id' => ['required', Rule::exists('stock_articles', 'id')->where('status', 'actif')],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'condition' => ['required', Rule::in(array_keys(StockReturn::CONDITION_LABELS))],
            'motif' => ['required', 'string', 'max:255'],
            'responsible_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'validate_now' => ['nullable', 'boolean'],
        ]);

        $settings = StockSetting::current();
        $shouldValidate = ($request->boolean('validate_now') || ! $settings->require_validation_retour)
            && auth()->user()->hasStockPermission('validate');

        $return = DB::transaction(function () use ($data, $settings): StockReturn {
            return StockReturn::create([
                'number' => $this->stockService->nextDocumentNumber('stock_returns', $settings->prefix_retour ?: 'BR', $data['return_date']),
                'return_date' => $data['return_date'],
                'return_type' => $data['return_type'],
                'initial_reference' => $data['initial_reference'] ?? null,
                'article_id' => (int) $data['article_id'],
                'quantity' => (int) $data['quantity'],
                'condition' => $data['condition'],
                'motif' => $data['motif'],
                'responsible_name' => $data['responsible_name'] ?? auth()->user()->name,
                'notes' => $data['notes'] ?? null,
                'status' => 'en_attente',
                'created_by' => auth()->id(),
            ]);
        });

        if ($shouldValidate) {
            $this->stockService->validateReturn($return, auth()->user());

            return redirect()->route('stock.returns.index')->with('success', 'Bon de retour '.$return->number.' validé.');
        }

        return redirect()->route('stock.returns.index')->with('success', 'Bon de retour '.$return->number.' enregistré en attente de validation.');
    }

    public function validateReturn(StockReturn $stockReturn): RedirectResponse
    {
        $this->stockService->validateReturn($stockReturn, auth()->user());

        return redirect()->route('stock.returns.index')->with('success', 'Bon de retour '.$stockReturn->number.' validé.');
    }

    public function cancel(StockReturn $stockReturn): RedirectResponse
    {
        if ($stockReturn->status === 'valide') {
            return back()->with('error', 'Un retour déjà validé ne peut pas être supprimé ou annulé directement.');
        }
        $stockReturn->update(['status' => 'annule']);

        return redirect()->route('stock.returns.index')->with('success', 'Bon de retour annulé.');
    }
}

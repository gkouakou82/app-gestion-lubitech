<?php

namespace App\Http\Controllers;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\CaisseTransaction;
use App\Models\CategorieCaisse;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CaisseController extends Controller
{
    public function index(): View
    {
        $caisses = Caisse::query()
            ->withSum(['transactions as entries_sum' => fn ($q) => $q->where('type', 'entree')], 'amount')
            ->withSum(['transactions as exits_sum' => fn ($q) => $q->where('type', 'sortie')], 'amount')
            ->withSum('incomingApprovisionnements as incoming_sum', 'amount')
            ->withSum('outgoingApprovisionnements as outgoing_sum', 'amount')
            ->orderBy('name')
            ->get();
        $totalEntries = (float) $caisses->sum('entries_sum')
            + (float) Approvisionnement::where('type', 'apport')->sum('amount');
        $totalExits = (float) $caisses->sum('exits_sum');
        $transactions = CaisseTransaction::with(['caisse', 'categorie', 'client', 'devis', 'createdBy'])
            ->latest('transaction_date')->latest('id')->paginate(12);

        return view('caisses.index', [
            'caisses' => $caisses,
            'totalEntries' => $totalEntries,
            'totalExits' => $totalExits,
            'totalBalance' => $caisses->sum(fn (Caisse $caisse) => $caisse->balance()),
            'categories' => CategorieCaisse::where('type', 'sortie')->orderBy('name')->get(),
            'clients' => Client::orderBy('name')->get(),
            'transactions' => $transactions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:caisses,name'],
            'opening_balance' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);
        Caisse::create($data);

        return back()->with('success', 'Caisse créée.');
    }

    public function update(Request $request, Caisse $caisse): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:caisses,name,'.$caisse->id],
            'is_active' => ['required', 'boolean'],
        ]);
        $caisse->update($data);

        return back()->with('success', 'Caisse mise à jour.');
    }

    public function destroy(Caisse $caisse): RedirectResponse
    {
        $hasTransactions = $caisse->transactions()->exists();
        $hasTransfers = Approvisionnement::where('caisse_source_id', $caisse->id)
            ->orWhere('caisse_destination_id', $caisse->id)->exists();

        if ($hasTransactions || $hasTransfers || (float) $caisse->opening_balance !== 0.0) {
            return back()->with('error', 'Une caisse ayant un solde initial ou un historique ne peut pas être supprimée. Désactivez-la plutôt.');
        }

        $caisse->delete();

        return back()->with('success', 'Caisse supprimée.');
    }
}

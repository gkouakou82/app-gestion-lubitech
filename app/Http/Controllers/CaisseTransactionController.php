<?php

namespace App\Http\Controllers;

use App\Models\Caisse;
use App\Models\CaisseTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CaisseTransactionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'caisse_id' => ['required', 'exists:caisses,id'],
            'type' => ['required', Rule::in(['entree', 'sortie'])],
            'categorie_caisse_id' => [
                'required',
                Rule::exists('categories_caisse', 'id')->where('type', $request->input('type')),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'mode' => ['nullable', Rule::in(['especes', 'orange_money', 'wave', 'banque', 'autre'])],
            'client_id' => ['nullable', 'exists:clients,id'],
            'transaction_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data) {
            $caisse = Caisse::whereKey($data['caisse_id'])->lockForUpdate()->firstOrFail();

            if (! $caisse->is_active) {
                throw ValidationException::withMessages([
                    'caisse_id' => 'Cette caisse est inactive.',
                ]);
            }

            if ($data['type'] === 'sortie' && (float) $data['amount'] > $caisse->balance()) {
                throw ValidationException::withMessages([
                    'amount' => 'Le montant dépasse le solde disponible dans cette caisse.',
                ]);
            }

            CaisseTransaction::create([
                ...$data,
                'created_by' => auth()->id(),
            ]);
        });

        return back()->with('success', 'Opération enregistrée.');
    }
}

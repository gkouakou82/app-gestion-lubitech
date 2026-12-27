<?php

namespace App\Http\Controllers;

use App\Models\Caisse;
use App\Models\CaisseTransaction;
use App\Models\CategorieCaisse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CaisseTransactionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $isCustomCategory = $request->input('categorie_caisse_id') === '__other__'
            || (blank($request->input('categorie_caisse_id')) && filled($request->input('custom_category_name')));

        $rules = [
            'caisse_id' => ['required', 'exists:caisses,id'],
            'type' => ['required', Rule::in(['entree', 'sortie'])],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'mode' => ['nullable', Rule::in(['especes', 'orange_money', 'wave', 'banque', 'autre'])],
            'client_id' => ['nullable', 'exists:clients,id'],
            'transaction_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'recipient_name' => ['nullable', 'string', 'max:150'],
        ];

        if ($isCustomCategory) {
            $rules['custom_category_name'] = ['required', 'string', 'max:120'];
        } else {
            $rules['categorie_caisse_id'] = [
                'required',
                Rule::exists('categories_caisse', 'id')->where('type', $request->input('type')),
            ];
        }

        $data = $request->validate($rules);

        if ($isCustomCategory) {
            $category = CategorieCaisse::firstOrCreate([
                'name' => trim($data['custom_category_name']),
                'type' => $data['type'],
            ]);
            $data['categorie_caisse_id'] = $category->id;
            unset($data['custom_category_name']);
        }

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

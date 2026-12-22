<?php

namespace App\Http\Controllers;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\Devis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApprovisionnementController extends Controller
{
    public function index(): View
    {
        return view('approvisionnements.index', [
            'caisses' => Caisse::where('is_active', true)->orderBy('name')->get(),
            'proformas' => Devis::with('client')->latest('devis_date')->latest('id')->get(),
            'history' => Approvisionnement::with(['source', 'destination', 'devis.client', 'createdBy'])
                ->latest('movement_date')->latest('id')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $sourceType = $request->input('source_type');
        $legacyType = $request->input('type');

        if (! $sourceType && $legacyType) {
            $sourceType = $legacyType === 'transfert' ? 'transfert' : 'approvisionnement';
        }

        $effectiveType = $sourceType === 'transfert' ? 'transfert' : 'apport';

        $request->merge([
            'source_type' => $sourceType ?: 'approvisionnement',
            'type' => $effectiveType,
        ]);

        $data = $request->validate([
            'source_type' => ['required', Rule::in(array_keys(Approvisionnement::SOURCE_LABELS))],
            'type' => ['required', Rule::in(['transfert', 'apport'])],
            'devis_id' => ['nullable', 'required_if:source_type,paiement_client', 'exists:devis,id'],
            'caisse_source_id' => ['nullable', 'required_if:type,transfert', 'exists:caisses,id'],
            'caisse_destination_id' => ['required', 'exists:caisses,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'mode' => ['nullable', Rule::in(array_keys(Approvisionnement::PAYMENT_MODES))],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'cheque_number' => ['nullable', 'string', 'max:80'],
            'movement_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:2000'],
            'received_by' => ['nullable', 'string', 'max:120'],
        ], [
            'devis_id.required_if' => 'Veuillez sélectionner la proforma liée pour un paiement client.',
        ]);

        if ($data['type'] === 'transfert' && (int) $data['caisse_source_id'] === (int) $data['caisse_destination_id']) {
            return back()->withErrors(['caisse_destination_id' => 'La caisse source et la destination doivent être différentes.'])->withInput();
        }

        DB::transaction(function () use ($data) {
            $ids = array_filter([$data['caisse_source_id'] ?? null, $data['caisse_destination_id']]);
            $lockedCaisses = Caisse::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $destination = $lockedCaisses->get($data['caisse_destination_id']);

            if (! $destination || ! $destination->is_active) {
                throw ValidationException::withMessages([
                    'caisse_destination_id' => 'La caisse de destination est introuvable ou inactive.',
                ]);
            }

            if ($data['type'] === 'transfert') {
                $source = $lockedCaisses->get($data['caisse_source_id']);

                if (! $source || ! $source->is_active) {
                    throw ValidationException::withMessages([
                        'caisse_source_id' => 'La caisse source est introuvable ou inactive.',
                    ]);
                }

                if ((float) $data['amount'] > $source->balance()) {
                    throw ValidationException::withMessages([
                        'amount' => 'Le montant dépasse le solde disponible dans la caisse source.',
                    ]);
                }
            }

            Approvisionnement::create([
                'type' => $data['type'],
                'source_type' => $data['source_type'],
                'devis_id' => $data['source_type'] === 'paiement_client' ? $data['devis_id'] : null,
                'caisse_source_id' => $data['type'] === 'transfert' ? $data['caisse_source_id'] : null,
                'caisse_destination_id' => $data['caisse_destination_id'],
                'amount' => $data['amount'],
                'mode' => $data['mode'] ?? 'especes',
                'bank_name' => filled($data['bank_name'] ?? null) ? trim((string) $data['bank_name']) : null,
                'cheque_number' => filled($data['cheque_number'] ?? null) ? trim((string) $data['cheque_number']) : null,
                'movement_date' => $data['movement_date'],
                'note' => $data['note'] ?? null,
                'received_by' => filled($data['received_by'] ?? null) ? trim($data['received_by']) : auth()->user()?->name,
                'created_by' => auth()->id(),
            ]);
        });

        $message = match ($data['source_type']) {
            'paiement_client' => 'Paiement client (Approvisionnement caisse) enregistré.',
            'autre_entree' => 'Entrée en caisse enregistrée.',
            'transfert' => 'Transfert entre caisses enregistré.',
            default => 'Approvisionnement caisse enregistré.',
        };

        return back()->with('success', $message);
    }
}

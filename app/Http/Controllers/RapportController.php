<?php

namespace App\Http\Controllers;

use App\Models\Approvisionnement;
use App\Models\Caisse;
use App\Models\CaisseTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class RapportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $report = $this->reportData($filters);

        return view('rapports.index', [
            ...$report,
            'caisses' => Caisse::orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function history(Request $request): View
    {
        $filters = $this->filters($request);
        $direction = in_array($request->query('direction'), ['entree', 'sortie'], true)
            ? (string) $request->query('direction')
            : '';
        $search = trim((string) $request->query('q', ''));

        $report = $this->reportData($filters);

        $filteredJournal = $report['journal']
            ->when($direction !== '', fn ($items) => $items->where('direction', $direction))
            ->when($search !== '', function ($items) use ($search) {
                $needle = mb_strtolower($search);

                return $items->filter(fn (array $row): bool => str_contains(mb_strtolower($row['source']), $needle)
                    || str_contains(mb_strtolower($row['detail']), $needle)
                    || str_contains(mb_strtolower($row['recipient']), $needle)
                    || str_contains(mb_strtolower($row['caisse']), $needle)
                    || str_contains(mb_strtolower($row['user']), $needle));
            })
            ->values();

        return view('rapports.history', [
            ...$report,
            'journal' => $filteredJournal,
            'caisses' => Caisse::orderBy('name')->get(),
            'filters' => [
                ...$filters,
                'direction' => $direction,
                'q' => $search,
            ],
        ]);
    }

    public function pdf(Request $request)
    {
        $filters = $this->filters($request);
        $report = $this->reportData($filters);

        return Pdf::loadView('rapports.pdf', [...$report, 'filters' => $filters])
            ->setPaper('a4', 'landscape')
            ->download('rapport-caisse-'.$filters['from'].'-'.$filters['to'].'.pdf');
    }

    private function filters(Request $request): array
    {
        $raw = Validator::make($request->query(), [
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'caisse_id' => ['nullable', 'exists:caisses,id'],
        ])->validate();

        $to = $raw['to'] ?? now()->toDateString();
        $from = $raw['from'] ?? Carbon::parse($to)->startOfMonth()->toDateString();

        Validator::make(
            ['from' => $from, 'to' => $to],
            ['to' => ['after_or_equal:from']],
        )->validate();

        return [
            'from' => $from,
            'to' => $to,
            'caisse_id' => $raw['caisse_id'] ?? null,
        ];
    }

    private function reportData(array $filters): array
    {
        $transactions = CaisseTransaction::with(['caisse', 'categorie', 'client', 'devis', 'createdBy'])
            ->whereBetween('transaction_date', [$filters['from'], $filters['to']])
            ->when($filters['caisse_id'], fn ($query) => $query->where('caisse_id', $filters['caisse_id']))
            ->orderBy('transaction_date')->orderBy('id')->get();

        $approvisionnements = Approvisionnement::with(['source', 'destination', 'devis.client', 'createdBy'])
            ->whereBetween('movement_date', [$filters['from'], $filters['to']])
            ->when($filters['caisse_id'], fn ($query) => $query->where(function ($subQuery) use ($filters) {
                $subQuery->where('caisse_source_id', $filters['caisse_id'])
                    ->orWhere('caisse_destination_id', $filters['caisse_id']);
            }))
            ->orderBy('movement_date')->orderBy('id')->get();

        $approInflows = $approvisionnements->where('type', 'apport');

        $journal = $transactions->map(fn (CaisseTransaction $t) => [
            'date' => $t->transaction_date,
            'sort_key' => $t->transaction_date->format('Y-m-d').'-1-'.str_pad((string) $t->id, 10, '0', STR_PAD_LEFT),
            'direction' => $t->type,
            'source' => $t->sourceLabel(),
            'caisse' => $t->caisse->name,
            'detail' => $t->client?->name ?? $t->note ?? '—',
            'recipient' => filled($t->recipient_name) ? $t->recipient_name : '—',
            'user' => $t->createdBy?->name ?? '—',
            'amount' => (float) $t->amount,
        ])->concat(
            $approInflows->map(function (Approvisionnement $a) {
                $detailParts = [];
                if ($a->devis?->client?->name) {
                    $detailParts[] = $a->devis->client->name;
                }
                if ($a->bankChequeSummary()) {
                    $detailParts[] = $a->bankChequeSummary();
                }
                if (filled($a->note)) {
                    $detailParts[] = $a->note;
                }

                return [
                    'date' => $a->movement_date,
                    'sort_key' => $a->movement_date->format('Y-m-d').'-2-'.str_pad((string) $a->id, 10, '0', STR_PAD_LEFT),
                    'direction' => 'entree',
                    'source' => $a->sourceLabel(),
                    'caisse' => $a->destination->name,
                    'detail' => $detailParts !== [] ? implode(' — ', $detailParts) : $a->modeLabel(),
                    'recipient' => filled($a->received_by) ? $a->received_by : '—',
                    'user' => $a->received_by ?: ($a->createdBy?->name ?? '—'),
                    'amount' => (float) $a->amount,
                ];
            })
        )->sortBy('sort_key')->values();

        $monthly = collect(range(5, 0))->map(function (int $offset) use ($filters) {
            $month = Carbon::parse($filters['to'])->startOfMonth()->subMonths($offset);
            $start = $month->copy()->startOfMonth()->toDateString();
            $end = $month->copy()->endOfMonth()->toDateString();

            $query = CaisseTransaction::whereBetween('transaction_date', [$start, $end])
                ->when($filters['caisse_id'], fn ($q) => $q->where('caisse_id', $filters['caisse_id']));

            $approEntries = (float) Approvisionnement::where('type', 'apport')
                ->whereBetween('movement_date', [$start, $end])
                ->when($filters['caisse_id'], fn ($q) => $q->where('caisse_destination_id', $filters['caisse_id']))
                ->sum('amount');

            return [
                'label' => $month->locale('fr')->translatedFormat('M y'),
                'entries' => (float) (clone $query)->where('type', 'entree')->sum('amount') + $approEntries,
                'exits' => (float) (clone $query)->where('type', 'sortie')->sum('amount'),
            ];
        });

        $runningBalance = 0.0;
        $journal = $journal->map(function (array $row) use (&$runningBalance): array {
            $runningBalance += $row['direction'] === 'entree' ? $row['amount'] : -$row['amount'];
            $row['running_balance'] = $runningBalance;

            return $row;
        });

        $totalEntries = (float) $transactions->where('type', 'entree')->sum('amount')
            + (float) $approInflows->sum('amount');
        $totalExits = (float) $transactions->where('type', 'sortie')->sum('amount');

        return [
            'transactions' => $transactions,
            'approvisionnements' => $approvisionnements,
            'journal' => $journal,
            'totalEntries' => $totalEntries,
            'totalExits' => $totalExits,
            'periodBalance' => $totalEntries - $totalExits,
            'monthly' => $monthly,
        ];
    }
}

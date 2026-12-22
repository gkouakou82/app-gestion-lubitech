<?php

namespace App\Services\Stock;

use App\Models\Stock\StockArticle;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockExit;
use App\Models\Stock\StockInventory;
use App\Models\Stock\StockMovement;
use App\Models\Stock\StockReturn;
use App\Models\Stock\StockSetting;
use App\Models\Stock\StockTransfer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockService
{
    public function nextDocumentNumber(string $table, string $prefix, string|Carbon $date): string
    {
        $cleanPrefix = strtoupper(trim($prefix)).'-'.Carbon::parse($date)->format('Ymd').'-';

        $last = DB::table($table)
            ->where('number', 'like', $cleanPrefix.'%')
            ->lockForUpdate()
            ->pluck('number')
            ->map(fn (string $num) => (int) substr($num, strlen($cleanPrefix)))
            ->max() ?? 0;

        return $cleanPrefix.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }

    public function validateEntry(StockEntry $entry, User $validator): StockEntry
    {
        return DB::transaction(function () use ($entry, $validator): StockEntry {
            $locked = StockEntry::with('items')->whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'valide') {
                throw ValidationException::withMessages(['status' => 'Ce bon d’entrée a déjà été validé.']);
            }
            if ($locked->status === 'annule') {
                throw ValidationException::withMessages(['status' => 'Un bon d’entrée annulé ne peut pas être validé.']);
            }

            $articleIds = $locked->items->pluck('article_id')->unique()->sort()->values();
            $articles = StockArticle::whereIn('id', $articleIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($locked->items as $item) {
                $article = $articles->get($item->article_id);
                if (! $article) {
                    continue;
                }

                $before = $article->available_quantity;
                $after = $before + $item->quantity;

                // Weighted Average Cost (CMP)
                $oldValue = max(0, $before) * (float) $article->average_cost;
                $addedValue = $item->quantity * (float) $item->unit_price;
                $newAvgCost = $after > 0 ? round(($oldValue + $addedValue) / $after, 2) : (float) $item->unit_price;

                $article->update([
                    'available_quantity' => $after,
                    'purchase_price' => (float) $item->unit_price > 0 ? $item->unit_price : $article->purchase_price,
                    'average_cost' => $newAvgCost,
                    'location_id' => $locked->location_id ?: $article->location_id,
                ]);

                StockMovement::create([
                    'movement_date' => $locked->entry_date ?? now(),
                    'type' => 'entree',
                    'document_number' => $locked->number,
                    'article_id' => $article->id,
                    'location_id' => $locked->location_id ?: $article->location_id,
                    'quantity_before' => $before,
                    'quantity_change' => $item->quantity,
                    'quantity_after' => $after,
                    'unit_cost' => $item->unit_price,
                    'performed_by' => $locked->created_by,
                    'validated_by' => $validator->id,
                    'motif' => $locked->motif,
                    'status' => 'valide',
                    'reference_type' => 'stock_entry',
                    'reference_id' => $locked->id,
                    'created_at' => now(),
                ]);
            }

            $locked->update([
                'status' => 'valide',
                'validated_by' => $validator->id,
                'validated_at' => now(),
            ]);

            return $locked->fresh(['items.article', 'supplier', 'location']);
        });
    }

    public function cancelEntry(StockEntry $entry, User $actor): StockEntry
    {
        return DB::transaction(function () use ($entry, $actor): StockEntry {
            $locked = StockEntry::with('items')->whereKey($entry->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'annule') {
                throw ValidationException::withMessages(['status' => 'Ce bon d’entrée est déjà annulé.']);
            }

            if ($locked->status === 'valide') {
                $articleIds = $locked->items->pluck('article_id')->unique()->sort()->values();
                $articles = StockArticle::whereIn('id', $articleIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                foreach ($locked->items as $item) {
                    $article = $articles->get($item->article_id);
                    if (! $article || $article->available_quantity < $item->quantity) {
                        throw ValidationException::withMessages([
                            'status' => 'Impossible d’annuler : le stock disponible de '.$article?->name.' est inférieur à la quantité entrée.',
                        ]);
                    }
                }

                foreach ($locked->items as $item) {
                    $article = $articles->get($item->article_id);
                    $before = $article->available_quantity;
                    $after = $before - $item->quantity;
                    $article->update(['available_quantity' => $after]);

                    StockMovement::create([
                        'movement_date' => now(),
                        'type' => 'annulation',
                        'document_number' => $locked->number.'-ANN',
                        'article_id' => $article->id,
                        'location_id' => $locked->location_id ?: $article->location_id,
                        'quantity_before' => $before,
                        'quantity_change' => -$item->quantity,
                        'quantity_after' => $after,
                        'unit_cost' => $item->unit_price,
                        'performed_by' => $actor->id,
                        'validated_by' => $actor->id,
                        'motif' => 'Annulation du bon d’entrée '.$locked->number,
                        'status' => 'valide',
                        'reference_type' => 'stock_entry',
                        'reference_id' => $locked->id,
                        'created_at' => now(),
                    ]);
                }
            }

            $locked->update(['status' => 'annule']);

            return $locked->fresh();
        });
    }

    public function validateExit(StockExit $exit, User $validator): StockExit
    {
        return DB::transaction(function () use ($exit, $validator): StockExit {
            $locked = StockExit::with('items')->whereKey($exit->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'valide') {
                throw ValidationException::withMessages(['status' => 'Ce bon de sortie a déjà été validé.']);
            }
            if (in_array($locked->status, ['refuse', 'annule'], true)) {
                throw ValidationException::withMessages(['status' => 'Un bon de sortie refusé ou annulé ne peut pas être validé.']);
            }

            $articleIds = $locked->items->pluck('article_id')->unique()->sort()->values();
            $articles = StockArticle::whereIn('id', $articleIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            // Verify sufficient stock across aggregated quantities per article first
            $neededByArticle = $locked->items->groupBy('article_id')->map(fn ($rows) => $rows->sum('quantity_issued'));
            foreach ($neededByArticle as $articleId => $neededQty) {
                $article = $articles->get($articleId);
                if (! $article || $article->status === 'archive') {
                    throw ValidationException::withMessages(['items' => 'Un article sélectionné est introuvable ou archivé.']);
                }
                if ($article->available_quantity < $neededQty) {
                    throw ValidationException::withMessages([
                        'items' => "Stock insuffisant pour {$article->reference} ({$article->name}) : disponible {$article->available_quantity}, demandé {$neededQty}.",
                    ]);
                }
            }

            $totalAmount = 0;
            foreach ($locked->items as $item) {
                $article = $articles->get($item->article_id);
                $before = $article->available_quantity;
                $after = $before - $item->quantity_issued;
                $unitCost = (float) $article->average_cost;
                $lineTotal = round($item->quantity_issued * $unitCost, 2);
                $totalAmount += $lineTotal;

                $article->update(['available_quantity' => $after]);

                $item->update([
                    'available_before' => $before,
                    'available_after' => $after,
                    'unit_cost' => $unitCost,
                    'line_total' => $lineTotal,
                ]);

                StockMovement::create([
                    'movement_date' => $locked->exit_date ?? now(),
                    'type' => 'sortie',
                    'document_number' => $locked->number,
                    'article_id' => $article->id,
                    'location_id' => $locked->location_id ?: $article->location_id,
                    'quantity_before' => $before,
                    'quantity_change' => -$item->quantity_issued,
                    'quantity_after' => $after,
                    'unit_cost' => $unitCost,
                    'performed_by' => $locked->created_by,
                    'validated_by' => $validator->id,
                    'motif' => $locked->motif,
                    'status' => 'valide',
                    'reference_type' => 'stock_exit',
                    'reference_id' => $locked->id,
                    'created_at' => now(),
                ]);
            }

            $locked->update([
                'status' => 'valide',
                'total_amount' => round($totalAmount, 2),
                'authorized_by' => $locked->authorized_by ?: $validator->name,
                'validated_by' => $validator->id,
                'validated_at' => now(),
            ]);

            return $locked->fresh(['items.article', 'client', 'location']);
        });
    }

    public function cancelExit(StockExit $exit, User $actor): StockExit
    {
        return DB::transaction(function () use ($exit, $actor): StockExit {
            $locked = StockExit::with('items')->whereKey($exit->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'annule') {
                throw ValidationException::withMessages(['status' => 'Ce bon de sortie est déjà annulé.']);
            }

            if ($locked->status === 'valide') {
                $articleIds = $locked->items->pluck('article_id')->unique()->sort()->values();
                $articles = StockArticle::whereIn('id', $articleIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                foreach ($locked->items as $item) {
                    $article = $articles->get($item->article_id);
                    if (! $article) {
                        continue;
                    }

                    $before = $article->available_quantity;
                    $after = $before + $item->quantity_issued;
                    $article->update(['available_quantity' => $after]);

                    StockMovement::create([
                        'movement_date' => now(),
                        'type' => 'annulation',
                        'document_number' => $locked->number.'-ANN',
                        'article_id' => $article->id,
                        'location_id' => $locked->location_id ?: $article->location_id,
                        'quantity_before' => $before,
                        'quantity_change' => $item->quantity_issued,
                        'quantity_after' => $after,
                        'unit_cost' => $item->unit_cost,
                        'performed_by' => $actor->id,
                        'validated_by' => $actor->id,
                        'motif' => 'Annulation du bon de sortie '.$locked->number,
                        'status' => 'valide',
                        'reference_type' => 'stock_exit',
                        'reference_id' => $locked->id,
                        'created_at' => now(),
                    ]);
                }
            }

            $locked->update(['status' => 'annule']);

            return $locked->fresh();
        });
    }

    public function validateReturn(StockReturn $return, User $validator): StockReturn
    {
        return DB::transaction(function () use ($return, $validator): StockReturn {
            $locked = StockReturn::whereKey($return->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'valide') {
                throw ValidationException::withMessages(['status' => 'Ce bon de retour a déjà été validé.']);
            }
            if ($locked->status === 'annule') {
                throw ValidationException::withMessages(['status' => 'Un bon de retour annulé ne peut pas être validé.']);
            }

            $article = StockArticle::whereKey($locked->article_id)->lockForUpdate()->firstOrFail();
            $before = $article->available_quantity;
            $qty = $locked->quantity;
            $isUsable = in_array($locked->condition, ['neuf', 'bon_etat'], true);

            if ($locked->return_type === 'retour_fournisseur') {
                if (! $isUsable && $article->quarantine_quantity >= $qty) {
                    $article->update(['quarantine_quantity' => $article->quarantine_quantity - $qty]);
                    $after = $before;
                    $change = 0;
                    $motif = $locked->motif.' (sortie de quarantaine vers fournisseur)';
                } else {
                    if ($before < $qty) {
                        throw ValidationException::withMessages([
                            'quantity' => "Stock insuffisant pour retourner {$qty} unité(s) au fournisseur (disponible : {$before}).",
                        ]);
                    }
                    $after = $before - $qty;
                    $change = -$qty;
                    $article->update(['available_quantity' => $after]);
                    $motif = $locked->motif;
                }
            } elseif ($isUsable && $locked->return_type !== 'retour_defectueux') {
                $after = $before + $qty;
                $change = $qty;
                $article->update(['available_quantity' => $after]);
                $motif = $locked->motif;
            } else {
                // Defective or unusable: isolate in quarantine, never add to available stock
                $after = $before;
                $change = 0;
                $article->update(['quarantine_quantity' => $article->quarantine_quantity + $qty]);
                $motif = $locked->motif.' (isolé en quarantaine : '.(StockReturn::CONDITION_LABELS[$locked->condition] ?? $locked->condition).')';
            }

            StockMovement::create([
                'movement_date' => now(),
                'type' => $locked->return_type,
                'document_number' => $locked->number,
                'article_id' => $article->id,
                'location_id' => $article->location_id,
                'quantity_before' => $before,
                'quantity_change' => $change,
                'quantity_after' => $after,
                'unit_cost' => $article->average_cost,
                'performed_by' => $locked->created_by,
                'validated_by' => $validator->id,
                'motif' => $motif,
                'status' => 'valide',
                'reference_type' => 'stock_return',
                'reference_id' => $locked->id,
                'created_at' => now(),
            ]);

            $locked->update([
                'status' => 'valide',
                'validated_by' => $validator->id,
                'validated_at' => now(),
            ]);

            return $locked->fresh('article');
        });
    }

    public function validateInventory(StockInventory $inventory, User $validator): StockInventory
    {
        return DB::transaction(function () use ($inventory, $validator): StockInventory {
            $locked = StockInventory::with('items')->whereKey($inventory->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'valide') {
                throw ValidationException::withMessages(['status' => 'Cet inventaire a déjà été validé.']);
            }
            if ($locked->status === 'annule') {
                throw ValidationException::withMessages(['status' => 'Un inventaire annulé ne peut pas être validé.']);
            }

            $articleIds = $locked->items->pluck('article_id')->unique()->sort()->values();
            $articles = StockArticle::whereIn('id', $articleIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $totalVarianceValue = 0;
            foreach ($locked->items as $item) {
                $article = $articles->get($item->article_id);
                if (! $article) {
                    continue;
                }

                $before = $article->available_quantity;
                $physical = max(0, $item->physical_quantity);
                $variance = $physical - $before;
                $unitCost = (float) $article->average_cost;
                $varianceValue = round($variance * $unitCost, 2);
                $totalVarianceValue += $varianceValue;

                $item->update([
                    'theoretical_quantity' => $before,
                    'variance' => $variance,
                    'unit_cost' => $unitCost,
                    'variance_value' => $varianceValue,
                ]);

                if ($variance !== 0) {
                    $article->update(['available_quantity' => $physical]);

                    StockMovement::create([
                        'movement_date' => now(),
                        'type' => 'inventaire',
                        'document_number' => $locked->number,
                        'article_id' => $article->id,
                        'location_id' => $locked->location_id ?: $article->location_id,
                        'quantity_before' => $before,
                        'quantity_change' => $variance,
                        'quantity_after' => $physical,
                        'unit_cost' => $unitCost,
                        'performed_by' => $locked->created_by,
                        'validated_by' => $validator->id,
                        'motif' => $item->reason ?: 'Régularisation inventaire '.$locked->number,
                        'status' => 'valide',
                        'reference_type' => 'stock_inventory',
                        'reference_id' => $locked->id,
                        'created_at' => now(),
                    ]);
                }
            }

            $locked->update([
                'status' => 'valide',
                'total_variance_value' => round($totalVarianceValue, 2),
                'validated_by' => $validator->id,
                'validated_at' => now(),
            ]);

            return $locked->fresh(['items.article', 'location']);
        });
    }

    public function recordTransfer(StockArticle $article, int $toLocationId, int $quantity, ?string $notes, User $actor): StockTransfer
    {
        return DB::transaction(function () use ($article, $toLocationId, $quantity, $notes, $actor): StockTransfer {
            $locked = StockArticle::whereKey($article->id)->lockForUpdate()->firstOrFail();

            if ($locked->location_id === $toLocationId) {
                throw ValidationException::withMessages(['to_location_id' => 'L’emplacement de destination doit être différent de l’emplacement actuel.']);
            }
            if ($quantity > $locked->available_quantity) {
                throw ValidationException::withMessages(['quantity' => 'La quantité transférée dépasse le stock disponible ('.$locked->available_quantity.').']);
            }

            $settings = StockSetting::current();
            $today = now()->toDateString();
            $number = $this->nextDocumentNumber('stock_transfers', $settings->prefix_transfert ?: 'TR', $today);
            $fromLocationId = $locked->location_id;

            $transfer = StockTransfer::create([
                'number' => $number,
                'transfer_date' => $today,
                'article_id' => $locked->id,
                'from_location_id' => $fromLocationId,
                'to_location_id' => $toLocationId,
                'quantity' => $quantity,
                'notes' => $notes,
                'status' => 'valide',
                'created_by' => $actor->id,
            ]);

            $locked->update(['location_id' => $toLocationId]);

            StockMovement::create([
                'movement_date' => now(),
                'type' => 'transfert',
                'document_number' => $number,
                'article_id' => $locked->id,
                'location_id' => $toLocationId,
                'quantity_before' => $locked->available_quantity,
                'quantity_change' => 0,
                'quantity_after' => $locked->available_quantity,
                'unit_cost' => $locked->average_cost,
                'performed_by' => $actor->id,
                'validated_by' => $actor->id,
                'motif' => $notes ?: 'Transfert vers nouvel emplacement',
                'status' => 'valide',
                'reference_type' => 'stock_transfer',
                'reference_id' => $transfer->id,
                'created_at' => now(),
            ]);

            return $transfer;
        });
    }

    public function exportCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM for clean accent display in Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map($this->sanitizeCsvCell(...), $headers), ';');
            foreach ($rows as $row) {
                fputcsv($handle, array_map($this->sanitizeCsvCell(...), $row), ';');
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function sanitizeCsvCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[\t\r\n]*[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}

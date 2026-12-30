<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Stock\StockSupplier;
use App\Support\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class AdminImportController extends Controller
{
    public function index(): View
    {
        return view('admin.imports.index', [
            'preview' => session('admin_import_preview'),
            'clientsCount' => Client::count(),
            'suppliersCount' => StockSupplier::count(),
        ]);
    }

    public function preview(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'target' => ['required', 'in:clients,suppliers'],
            'update_existing' => ['nullable', 'boolean'],
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'ods', 'csv', 'txt', 'tsv', 'xml'], true)) {
            return back()->with('error', 'Format non supporté. Utilisez un fichier Excel (.xlsx, .xls, .ods, .xml) ou CSV/TXT.');
        }

        try {
            $rawRows = SpreadsheetReader::read($file->getRealPath(), $ext);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (count($rawRows) < 2) {
            return back()->with('error', 'Le fichier doit contenir au moins une ligne d’en-tête et une ligne de données.');
        }

        $target = $data['target'];
        $updateExisting = $request->boolean('update_existing', true);
        [$headerIdx, $colMap] = $this->detectHeaderRow($rawRows, $target);

        if ($colMap === []) {
            return back()->with('error', 'Impossible d’identifier les colonnes du fichier. Téléchargez un modèle ci-dessous ou vérifiez les en-têtes (Nom / Fournisseur, Téléphone, E-mail…).');
        }

        $parsed = $target === 'clients'
            ? $this->parseClients($rawRows, $headerIdx, $colMap)
            : $this->parseSuppliers($rawRows, $headerIdx, $colMap);

        session()->put('admin_import_preview', [
            'target' => $target,
            'update_existing' => $updateExisting,
            'filename' => $file->getClientOriginalName(),
            'rows' => $parsed,
            'valid_count' => collect($parsed)->where('valid', true)->count(),
            'existing_count' => collect($parsed)->where('exists', true)->count(),
            'error_count' => collect($parsed)->where('valid', false)->count(),
        ]);

        return redirect()->route('admin.imports.index');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $preview = session('admin_import_preview');
        if (! is_array($preview) || empty($preview['rows'])) {
            return redirect()->route('admin.imports.index')->with('error', 'Aucune prévisualisation d’import en attente.');
        }

        $target = $preview['target'];
        $updateExisting = (bool) ($preview['update_existing'] ?? true);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($preview, $target, $updateExisting, &$created, &$updated, &$skipped): void {
            foreach ($preview['rows'] as $row) {
                if (! ($row['valid'] ?? false)) {
                    $skipped++;

                    continue;
                }

                if ($target === 'clients') {
                    $existing = Client::whereRaw('LOWER(name) = ?', [mb_strtolower($row['name'])])->first();
                    if ($existing) {
                        if ($updateExisting) {
                            $existing->update(array_filter([
                                'company' => $row['company'],
                                'referent' => $row['referent'] ?? null,
                                'country' => $row['country'],
                                'phone' => $row['phone'],
                                'email' => $row['email'],
                                'address' => $row['address'],
                            ], fn ($v) => $v !== null && $v !== ''));
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        Client::create([
                            'name' => $row['name'],
                            'company' => $row['company'],
                            'referent' => $row['referent'] ?? null,
                            'country' => $row['country'],
                            'phone' => $row['phone'],
                            'email' => $row['email'],
                            'address' => $row['address'],
                        ]);
                        $created++;
                    }
                } else {
                    $existing = StockSupplier::whereRaw('LOWER(name) = ?', [mb_strtolower($row['name'])])->first();
                    if ($existing) {
                        if ($updateExisting) {
                            $existing->update(array_filter([
                                'activity_domain' => $row['activity_domain'],
                                'contact_name' => $row['contact_name'],
                                'phone' => $row['phone'],
                                'secondary_phone' => $row['secondary_phone'],
                                'whatsapp' => $row['whatsapp'],
                                'email' => $row['email'],
                                'secondary_email' => $row['secondary_email'],
                                'address' => $row['address'],
                                'products_supplied' => $row['products_supplied'],
                                'notes' => $row['notes'],
                            ], fn ($v) => $v !== null && $v !== ''));
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        StockSupplier::create([
                            'name' => $row['name'],
                            'activity_domain' => $row['activity_domain'],
                            'contact_name' => $row['contact_name'],
                            'phone' => $row['phone'],
                            'secondary_phone' => $row['secondary_phone'],
                            'whatsapp' => $row['whatsapp'],
                            'email' => $row['email'],
                            'secondary_email' => $row['secondary_email'],
                            'address' => $row['address'],
                            'products_supplied' => $row['products_supplied'],
                            'notes' => $row['notes'],
                            'is_active' => true,
                        ]);
                        $created++;
                    }
                }
            }
        });

        session()->forget('admin_import_preview');

        $label = $target === 'clients' ? 'client(s)' : 'fournisseur(s)';

        return redirect()->route('admin.imports.index')
            ->with('success', "Import terminé : {$created} {$label} créé(s), {$updated} mis à jour, {$skipped} ignoré(s).");
    }

    public function template(string $target): Response
    {
        abort_unless(in_array($target, ['clients', 'suppliers'], true), 404);

        if ($target === 'clients') {
            $csv = "\xEF\xBB\xBFNom;Entreprise;Pays;Telephone;Email;Adresse\r\n"
                ."Kouakou Gregoire;KAJY-TECHNOLOGIE;Côte d'Ivoire;+225 07 00 00 00 00;contact@entreprise.ci;Abidjan Plateau\r\n";
            $filename = 'modele-import-clients.csv';
        } else {
            $csv = "\xEF\xBB\xBFDomaine d'activite;Fournisseurs;Contact;Num de tel;Adresse email;WhatsApp;Adresse;Produits fournis;Observations\r\n"
                ."QUINCAILLERIE;BERNABE;Service Commercial;21-21-20-30;proforma@bernabeafrique.com;;KM4 Abidjan;Quincaillerie et outillage;OK\r\n";
            $filename = 'modele-import-fournisseurs.csv';
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Détecte automatiquement la ligne d'en-tête parmi les 10 premières lignes.
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: int, 1: array<string, int>}
     */
    private function detectHeaderRow(array $rows, string $target): array
    {
        $aliases = $target === 'clients'
            ? [
                'company' => ['entreprise', 'raison sociale', 'societe', 'company', 'denomination', 'organisation', 'etablissement'],
                'name' => ['nom', 'nom complet', 'nom et prenom', 'client', 'clients', 'name', 'entreprise', 'raison sociale', 'societe'],
                'referent' => ['referent', 'interlocuteur', 'contact', 'responsable', 'gerant', 'dirigeant'],
                'country' => ['pays', 'country'],
                'phone' => ['tel', 'telephone', 'num de tel', 'numero', 'phone', 'contact tel', 'cel', 'mobile', 'fixe'],
                'email' => ['email', 'e mail', 'adresse email', 'adresse mail', 'mail', 'courriel'],
                'address' => ['situation geographique', 'situation geo', 'adresse', 'address', 'adresse geographique', 'localisation', 'ville', 'commune', 'quartier', 'siege'],
            ]
            : [
                'name' => ['fournisseur', 'fournisseurs', 'raison sociale', 'nom', 'name', 'societe', 'entreprise'],
                'activity_domain' => ['domaine', 'activite', 'acivite', 'secteur', 'categorie'],
                'contact_name' => ['referent', 'contact', 'interlocuteur', 'responsable'],
                'phone' => ['tel', 'telephone', 'num de tel', 'numero', 'phone', 'cel', 'mobile', 'fixe'],
                'whatsapp' => ['whatsapp', 'wa'],
                'email' => ['email', 'e mail', 'adresse email', 'adresse mail', 'mail', 'courriel'],
                'address' => ['situation geographique', 'situation geo', 'adresse', 'address', 'localisation', 'ville', 'commune'],
                'products_supplied' => ['produits', 'produit', 'articles', 'article', 'specialite'],
                'notes' => ['observations', 'observation', 'notes', 'note', 'remarques', 'commentaire'],
            ];

        $bestIdx = 0;
        $bestMap = [];
        $bestScore = 0;

        foreach (array_slice($rows, 0, 25, true) as $idx => $row) {
            $map = [];
            $score = 0;
            foreach ($row as $colIndex => $cell) {
                $norm = $this->normalizeHeader($cell);
                if ($norm === '' || strlen($norm) > 60) {
                    continue;
                }
                foreach ($aliases as $field => $candidates) {
                    if (isset($map[$field])) {
                        continue;
                    }
                    if (in_array($norm, $candidates, true)) {
                        $map[$field] = $colIndex;
                        $score += 3;

                        continue;
                    }
                    foreach ($candidates as $cand) {
                        if (strlen($cand) >= 3 && str_contains($norm, $cand)) {
                            $map[$field] = $colIndex;
                            $score += 2;
                            break;
                        }
                    }
                }
            }
            if ((isset($map['name']) || isset($map['company'])) && $score > $bestScore) {
                $bestIdx = $idx;
                $bestMap = $map;
                $bestScore = $score;
            }
        }

        if ($bestMap === []) {
            foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
                foreach ($row as $colIndex => $cell) {
                    if (trim($cell) !== '') {
                        $bestIdx = $idx;
                        $bestMap['name'] = $colIndex;
                        break 2;
                    }
                }
            }
        }

        return [$bestIdx, $bestMap];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<string, int>  $colMap
     * @return array<int, array<string, mixed>>
     */
    private function parseClients(array $rows, int $headerIdx, array $colMap): array
    {
        $existingNames = Client::pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $result = [];

        foreach (array_slice($rows, $headerIdx + 1) as $offset => $row) {
            $name = $this->cell($row, $colMap, 'name');
            $company = $this->cell($row, $colMap, 'company');
            if ($name === '' && $company !== '') {
                $name = $company;
            }
            if ($name === '') {
                continue;
            }

            $emailRaw = $this->cell($row, $colMap, 'email');
            [$primaryEmail] = $this->splitMultiValues($emailRaw);
            $validEmail = $primaryEmail && filter_var($primaryEmail, FILTER_VALIDATE_EMAIL) ? $primaryEmail : null;

            $result[] = [
                'line' => $headerIdx + $offset + 2,
                'name' => Str::limit($name, 150, ''),
                'company' => $company !== '' ? Str::limit($company, 150, '') : null,
                'referent' => ($r = $this->cell($row, $colMap, 'referent')) !== '' ? Str::limit($r, 150, '') : null,
                'country' => ($c = $this->cell($row, $colMap, 'country')) !== '' ? Str::limit($c, 100, '') : null,
                'phone' => ($p = $this->cell($row, $colMap, 'phone')) !== '' ? Str::limit(str_replace(["\r\n", "\n"], ' / ', $p), 60, '') : null,
                'email' => $validEmail,
                'address' => ($a = $this->cell($row, $colMap, 'address')) !== '' ? Str::limit($a, 255, '') : null,
                'exists' => in_array(mb_strtolower($name), $existingNames, true),
                'valid' => true,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<string, int>  $colMap
     * @return array<int, array<string, mixed>>
     */
    private function parseSuppliers(array $rows, int $headerIdx, array $colMap): array
    {
        $existingNames = StockSupplier::pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $merged = [];

        foreach (array_slice($rows, $headerIdx + 1) as $offset => $row) {
            $name = $this->cell($row, $colMap, 'name');
            if ($name === '') {
                continue;
            }

            $key = mb_strtolower($name);
            [$primaryPhone, $secondaryPhone] = $this->splitMultiValues($this->cell($row, $colMap, 'phone'));
            [$primaryEmail, $secondaryEmail] = $this->splitMultiValues($this->cell($row, $colMap, 'email'));

            $validPrimaryEmail = $primaryEmail && filter_var($primaryEmail, FILTER_VALIDATE_EMAIL) ? $primaryEmail : null;
            if ($primaryEmail && ! $validPrimaryEmail) {
                $secondaryEmail = trim(implode(' / ', array_filter([$primaryEmail, $secondaryEmail])));
            }

            $domain = $this->cell($row, $colMap, 'activity_domain') ?: null;
            $products = $this->cell($row, $colMap, 'products_supplied') ?: null;
            $notes = $this->cell($row, $colMap, 'notes') ?: null;
            if (! $products && $notes && strtoupper($notes) !== 'OK') {
                $products = $notes;
            }

            if (isset($merged[$key])) {
                $merged[$key]['activity_domain'] = $this->mergeUnique($merged[$key]['activity_domain'], $domain, ' · ');
                $merged[$key]['secondary_phone'] = $this->mergeUnique($merged[$key]['secondary_phone'], $primaryPhone !== $merged[$key]['phone'] ? $primaryPhone : null, ' / ');
                $merged[$key]['secondary_phone'] = $this->mergeUnique($merged[$key]['secondary_phone'], $secondaryPhone, ' / ');
                $merged[$key]['secondary_email'] = $this->mergeUnique($merged[$key]['secondary_email'], $validPrimaryEmail !== $merged[$key]['email'] ? $validPrimaryEmail : null, ' / ');
                $merged[$key]['secondary_email'] = $this->mergeUnique($merged[$key]['secondary_email'], $secondaryEmail, ' / ');
                $merged[$key]['products_supplied'] = $this->mergeUnique($merged[$key]['products_supplied'], $products, ' - ');
                $merged[$key]['notes'] = $this->mergeUnique($merged[$key]['notes'], $notes, ' · ');

                continue;
            }

            $merged[$key] = [
                'line' => $headerIdx + $offset + 2,
                'name' => Str::limit($name, 180, ''),
                'activity_domain' => $domain ? Str::limit($domain, 255, '') : null,
                'contact_name' => ($cn = $this->cell($row, $colMap, 'contact_name')) !== '' ? Str::limit($cn, 120, '') : null,
                'phone' => $primaryPhone ? Str::limit($primaryPhone, 60, '') : null,
                'secondary_phone' => $secondaryPhone ? Str::limit($secondaryPhone, 180, '') : null,
                'whatsapp' => ($wa = $this->cell($row, $colMap, 'whatsapp')) !== '' ? Str::limit($wa, 60, '') : null,
                'email' => $validPrimaryEmail,
                'secondary_email' => $secondaryEmail ? Str::limit($secondaryEmail, 255, '') : null,
                'address' => ($ad = $this->cell($row, $colMap, 'address')) !== '' ? Str::limit($ad, 255, '') : null,
                'products_supplied' => $products ? Str::limit($products, 2000, '') : null,
                'notes' => $notes ? Str::limit($notes, 2000, '') : null,
                'exists' => in_array($key, $existingNames, true),
                'valid' => true,
            ];
        }

        return array_values($merged);
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $colMap
     */
    private function cell(array $row, array $colMap, string $field): string
    {
        if (! isset($colMap[$field])) {
            return '';
        }

        return trim((string) ($row[$colMap[$field]] ?? ''));
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function splitMultiValues(string $value): array
    {
        $parts = array_values(array_filter(
            array_map('trim', preg_split('/[\r\n\/;]+/', $value) ?: []),
            fn ($v) => $v !== ''
        ));

        if ($parts === []) {
            return [null, null];
        }

        $first = array_shift($parts);
        $rest = $parts !== [] ? implode(' / ', array_unique($parts)) : null;

        return [$first, $rest];
    }

    private function mergeUnique(?string $current, ?string $incoming, string $separator): ?string
    {
        if (! $incoming) {
            return $current;
        }
        if (! $current) {
            return $incoming;
        }
        $existing = array_map('trim', explode($separator, $current));
        if (in_array(trim($incoming), $existing, true)) {
            return $current;
        }

        return Str::limit($current.$separator.trim($incoming), 255, '');
    }

    private function normalizeHeader(string $header): string
    {
        $ascii = Str::ascii(mb_strtolower(trim($header)));
        $clean = (string) preg_replace('/[^a-z0-9]+/', ' ', $ascii);

        return trim($clean);
    }
}

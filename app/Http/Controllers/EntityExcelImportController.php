<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Product;
use App\Models\Stock\StockSupplier;
use App\Models\User;
use App\Support\SpreadsheetReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class EntityExcelImportController extends Controller
{
    private const CONFIG = [
        'clients' => [
            'title' => 'Importer des Clients (Excel / CSV)',
            'subtitle' => 'Importez une liste de clients depuis un fichier Excel (.xlsx, .ods, .csv, .txt, .xml, .xls).',
            'layout' => 'proforma.layout',
            'section' => 'proforma_content',
            'back_route' => 'clients.index',
            'back_label' => '← Retour aux clients',
            'columns_hint' => 'Entreprise / Nom, Pays, Téléphone, E-mail, Situation géographique (Adresse)',
        ],
        'fournisseurs' => [
            'title' => 'Importer des Fournisseurs (Excel / CSV)',
            'subtitle' => 'Importez une liste de fournisseurs avec détection des domaines d’activité et cellules fusionnées.',
            'layout' => 'stock.layout',
            'section' => 'stock_content',
            'back_route' => 'stock.suppliers.index',
            'back_label' => '← Retour aux fournisseurs',
            'columns_hint' => 'Domaine d’activité, Fournisseur, Contact, Téléphone, WhatsApp, E-mail, Adresse, Produits fournis, Observations',
        ],
        'produits' => [
            'title' => 'Importer des Produits / Services (Excel / CSV)',
            'subtitle' => 'Importez rapidement votre catalogue de produits et services utilisés dans les factures proforma.',
            'layout' => 'proforma.layout',
            'section' => 'proforma_content',
            'back_route' => 'products.index',
            'back_label' => '← Retour aux produits',
            'columns_hint' => 'Nom / Désignation, Description, Prix unitaire HT',
        ],
    ];

    public function form(string $target): View
    {
        $this->authorizeTarget($target);

        $preview = session('entity_import_preview');
        if (is_array($preview) && ($preview['target'] ?? null) !== $target) {
            $preview = null;
        }

        return view('imports.entity', [
            'target' => $target,
            'config' => self::CONFIG[$target],
            'preview' => $preview,
        ]);
    }

    public function preview(Request $request, string $target): RedirectResponse
    {
        $this->authorizeTarget($target);

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'update_existing' => ['nullable', 'boolean'],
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
            return back()->with('error', 'Le fichier doit contenir une ligne d’en-tête et au moins une ligne de données.');
        }

        [$headerIdx, $colMap] = $this->detectHeaderRow($rawRows, $target);
        if ($colMap === []) {
            return back()->with('error', 'Colonnes non reconnues. Téléchargez le modèle Excel/CSV ci-dessous pour voir les en-têtes attendus.');
        }

        $rows = match ($target) {
            'clients' => $this->parseClients($rawRows, $headerIdx, $colMap),
            'fournisseurs' => $this->parseSuppliers($rawRows, $headerIdx, $colMap),
            'produits' => $this->parseProducts($rawRows, $headerIdx, $colMap),
        };

        session()->put('entity_import_preview', [
            'target' => $target,
            'update_existing' => $request->boolean('update_existing', true),
            'filename' => $file->getClientOriginalName(),
            'rows' => $rows,
            'valid_count' => collect($rows)->where('valid', true)->count(),
            'existing_count' => collect($rows)->where('exists', true)->count(),
        ]);

        return redirect()->route('excel-import.form', $target);
    }

    public function confirm(string $target): RedirectResponse
    {
        $this->authorizeTarget($target);

        $preview = session('entity_import_preview');
        if (! is_array($preview) || ($preview['target'] ?? null) !== $target || empty($preview['rows'])) {
            return redirect()->route('excel-import.form', $target)->with('error', 'Aucune prévisualisation en attente.');
        }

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
                            'country' => $row['country'],
                            'phone' => $row['phone'],
                            'email' => $row['email'],
                            'address' => $row['address'],
                        ]);
                        $created++;
                    }
                } elseif ($target === 'fournisseurs') {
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
                } elseif ($target === 'produits') {
                    $existing = Product::whereRaw('LOWER(name) = ?', [mb_strtolower($row['name'])])->first();
                    if ($existing) {
                        if ($updateExisting) {
                            $existing->update([
                                'description' => $row['description'] ?: $existing->description,
                                'price' => $row['price'],
                            ]);
                            $updated++;
                        } else {
                            $skipped++;
                        }
                    } else {
                        Product::create([
                            'name' => $row['name'],
                            'description' => $row['description'],
                            'price' => $row['price'],
                        ]);
                        $created++;
                    }
                }
            }
        });

        session()->forget('entity_import_preview');

        return redirect()->route(self::CONFIG[$target]['back_route'])
            ->with('success', "Import terminé : {$created} créé(s), {$updated} mis à jour, {$skipped} ignoré(s).");
    }

    public function template(string $target): Response
    {
        $this->authorizeTarget($target);

        [$csv, $filename] = match ($target) {
            'clients' => [
                "\xEF\xBB\xBFEntreprise;Pays;Telephone;Email;Situation geographique\r\n"
                ."KAJY-TECHNOLOGIE;Côte d'Ivoire;+225 07 00 00 00 00;contact@entreprise.ci;Abidjan Plateau\r\n",
                'modele-clients.csv',
            ],
            'fournisseurs' => [
                "\xEF\xBB\xBFDomaine d'activite;Fournisseurs;Contact;Num de tel;Adresse email;WhatsApp;Adresse;Produits fournis;Observations\r\n"
                ."QUINCAILLERIE;BERNABE;Service Commercial;21-21-20-30;proforma@bernabeafrique.com;;KM4 Abidjan;Outillage et quincaillerie;OK\r\n",
                'modele-fournisseurs.csv',
            ],
            'produits' => [
                "\xEF\xBB\xBFNom;Description;Prix unitaire\r\n"
                ."Huile Hydraulique ISO 46;Bidon 20L haute performance;45000\r\n",
                'modele-produits.csv',
            ],
        };

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function authorizeTarget(string $target): void
    {
        abort_unless(isset(self::CONFIG[$target]), 404);

        /** @var User $user */
        $user = auth()->user();

        $allowed = match ($target) {
            'clients' => $user->canSubmenuAction('proforma.clients', 'creer'),
            'fournisseurs' => $user->hasStockPermission('create') && $user->canAccessSubmenu('stock.suppliers'),
            'produits' => $user->canSubmenuAction('proforma.products', 'creer'),
        };

        abort_unless($allowed, 403, 'Accès non autorisé.');
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: int, 1: array<string, int>}
     */
    private function detectHeaderRow(array $rows, string $target): array
    {
        $aliases = match ($target) {
            'clients' => [
                'name' => ['entreprise', 'societe', 'company', 'raison sociale', 'nom', 'nom complet', 'client', 'clients', 'name'],
                'company' => ['entreprise', 'societe', 'company', 'raison sociale'],
                'country' => ['pays', 'country'],
                'phone' => ['tel', 'telephone', 'num de tel', 'numero', 'phone', 'cel', 'mobile'],
                'email' => ['email', 'e-mail', 'adresse email', 'mail', 'courriel'],
                'address' => ['situation geographique', 'adresse', 'address', 'adresse geographique', 'localisation', 'ville'],
            ],
            'fournisseurs' => [
                'name' => ['fournisseur', 'fournisseurs', 'raison sociale', 'nom', 'name', 'societe', 'entreprise'],
                'activity_domain' => ['domaine', 'domaine d activite', 'domaine d acivite', 'activite', 'secteur', 'categorie'],
                'contact_name' => ['contact', 'nom du contact', 'interlocuteur', 'responsable'],
                'phone' => ['tel', 'telephone', 'num de tel', 'numero', 'phone', 'telephone principal'],
                'whatsapp' => ['whatsapp', 'wa'],
                'email' => ['email', 'e-mail', 'adresse email', 'mail', 'courriel'],
                'address' => ['adresse', 'address', 'situation geographique', 'adresse geographique', 'localisation', 'ville'],
                'products_supplied' => ['produits', 'produits fournis', 'articles', 'specialite'],
                'notes' => ['observations', 'observation', 'notes', 'remarques'],
            ],
            'produits' => [
                'name' => ['nom', 'designation', 'produit', 'article', 'libelle', 'name', 'intitule'],
                'description' => ['description', 'details', 'caracteristiques', 'observations'],
                'price' => ['prix', 'prix unitaire', 'prix unitaire ht', 'pu', 'pu ht', 'prix ht', 'tarif', 'price', 'montant'],
            ],
        };

        $bestIdx = 0;
        $bestMap = [];

        foreach (array_slice($rows, 0, 10, true) as $idx => $row) {
            $map = [];
            foreach ($row as $colIndex => $cell) {
                $norm = trim((string) preg_replace('/[^a-z0-9]+/', ' ', Str::ascii(mb_strtolower(trim($cell)))));
                if ($norm === '') {
                    continue;
                }
                foreach ($aliases as $field => $candidates) {
                    if (isset($map[$field])) {
                        continue;
                    }
                    if (in_array($norm, $candidates, true)) {
                        $map[$field] = $colIndex;
                    }
                }
            }
            if ((isset($map['name']) || isset($map['company'])) && count($map) > count($bestMap)) {
                $bestIdx = $idx;
                $bestMap = $map;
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
        $existing = Client::pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $out = [];

        foreach (array_slice($rows, $headerIdx + 1) as $offset => $row) {
            $company = $this->cell($row, $colMap, 'company');
            $name = $this->cell($row, $colMap, 'name') ?: $company;
            if ($name === '') {
                continue;
            }
            [$primaryEmail] = $this->splitMulti($this->cell($row, $colMap, 'email'));
            $validEmail = $primaryEmail && filter_var($primaryEmail, FILTER_VALIDATE_EMAIL) ? $primaryEmail : null;

            $out[] = [
                'line' => $headerIdx + $offset + 2,
                'name' => Str::limit($name, 150, ''),
                'company' => $company !== '' ? Str::limit($company, 150, '') : Str::limit($name, 150, ''),
                'country' => ($c = $this->cell($row, $colMap, 'country')) !== '' ? Str::limit($c, 100, '') : 'Côte d’Ivoire',
                'phone' => ($p = $this->cell($row, $colMap, 'phone')) !== '' ? Str::limit(str_replace(["\r\n", "\n"], ' / ', $p), 40, '') : null,
                'email' => $validEmail,
                'address' => ($a = $this->cell($row, $colMap, 'address')) !== '' ? Str::limit($a, 255, '') : null,
                'exists' => in_array(mb_strtolower($name), $existing, true),
                'valid' => true,
            ];
        }

        return $out;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<string, int>  $colMap
     * @return array<int, array<string, mixed>>
     */
    private function parseSuppliers(array $rows, int $headerIdx, array $colMap): array
    {
        $existing = StockSupplier::pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $merged = [];

        foreach (array_slice($rows, $headerIdx + 1) as $offset => $row) {
            $name = $this->cell($row, $colMap, 'name');
            if ($name === '') {
                continue;
            }
            $key = mb_strtolower($name);
            [$primaryPhone, $secondaryPhone] = $this->splitMulti($this->cell($row, $colMap, 'phone'));
            [$primaryEmail, $secondaryEmail] = $this->splitMulti($this->cell($row, $colMap, 'email'));
            $validEmail = $primaryEmail && filter_var($primaryEmail, FILTER_VALIDATE_EMAIL) ? $primaryEmail : null;
            if ($primaryEmail && ! $validEmail) {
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
                $merged[$key]['secondary_email'] = $this->mergeUnique($merged[$key]['secondary_email'], $validEmail !== $merged[$key]['email'] ? $validEmail : null, ' / ');
                $merged[$key]['secondary_email'] = $this->mergeUnique($merged[$key]['secondary_email'], $secondaryEmail, ' / ');
                $merged[$key]['products_supplied'] = $this->mergeUnique($merged[$key]['products_supplied'], $products, ' - ');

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
                'email' => $validEmail,
                'secondary_email' => $secondaryEmail ? Str::limit($secondaryEmail, 255, '') : null,
                'address' => ($ad = $this->cell($row, $colMap, 'address')) !== '' ? Str::limit($ad, 255, '') : null,
                'products_supplied' => $products ? Str::limit($products, 2000, '') : null,
                'notes' => $notes ? Str::limit($notes, 2000, '') : null,
                'exists' => in_array($key, $existing, true),
                'valid' => true,
            ];
        }

        return array_values($merged);
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @param  array<string, int>  $colMap
     * @return array<int, array<string, mixed>>
     */
    private function parseProducts(array $rows, int $headerIdx, array $colMap): array
    {
        $existing = Product::pluck('name')->map(fn ($n) => mb_strtolower(trim((string) $n)))->all();
        $out = [];

        foreach (array_slice($rows, $headerIdx + 1) as $offset => $row) {
            $name = $this->cell($row, $colMap, 'name');
            if ($name === '') {
                continue;
            }
            $rawPrice = $this->cell($row, $colMap, 'price');
            $cleanPrice = preg_replace('/[^0-9.,]/', '', str_replace([' ', "\xC2\xA0"], '', $rawPrice));
            $price = max(0, (float) str_replace(',', '.', (string) $cleanPrice));

            $out[] = [
                'line' => $headerIdx + $offset + 2,
                'name' => Str::limit($name, 180, ''),
                'description' => ($d = $this->cell($row, $colMap, 'description')) !== '' ? Str::limit($d, 2000, '') : null,
                'price' => $price,
                'exists' => in_array(mb_strtolower($name), $existing, true),
                'valid' => true,
            ];
        }

        return $out;
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $colMap
     */
    private function cell(array $row, array $colMap, string $field): string
    {
        return isset($colMap[$field]) ? trim((string) ($row[$colMap[$field]] ?? '')) : '';
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function splitMulti(string $value): array
    {
        $parts = array_values(array_filter(
            array_map('trim', preg_split('/[\r\n\/;]+/', $value) ?: []),
            fn ($v) => $v !== ''
        ));

        if ($parts === []) {
            return [null, null];
        }

        $first = array_shift($parts);

        return [$first, $parts !== [] ? implode(' / ', array_unique($parts)) : null];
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
}

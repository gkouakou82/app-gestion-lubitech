<?php

namespace App\Http\Controllers;

use App\Models\Approvisionnement;
use App\Models\ClientVisit;
use App\Models\Devis;
use App\Models\ModuleSetting;
use App\Models\SiteSetting;
use App\Models\Stock\StockSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ModuleManagementController extends Controller
{
    public function index(): View
    {
        return view('admin.modules', [
            'modules' => ModuleSetting::allModules(),
            'proformaModes' => Devis::PAYMENT_MODES,
            'cashModes' => Approvisionnement::PAYMENT_MODES,
            'visitLocations' => ClientVisit::LOCATIONS,
            'visitClientTypes' => ClientVisit::CLIENT_TYPES,
        ]);
    }

    public function update(Request $request, string $moduleKey): RedirectResponse
    {
        $defaults = ModuleSetting::defaults();
        abort_unless(isset($defaults[$moduleKey]), 404);

        $base = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:20'],
            'is_enabled' => ['nullable', 'boolean'],
        ]);

        $module = ModuleSetting::forModule($moduleKey);
        $config = $this->validateModuleConfig($request, $moduleKey);

        $module->fill([
            'module_key' => $moduleKey,
            'label' => trim($base['label']),
            'description' => filled($base['description'] ?? null) ? trim((string) $base['description']) : null,
            'sort_order' => (int) $base['sort_order'],
            'is_enabled' => $request->boolean('is_enabled'),
            'config' => $config,
        ])->save();

        // Synchronisation avec les tables de paramètres existantes
        if ($moduleKey === 'proforma' && isset($config['default_tax_rate'])) {
            SiteSetting::updateSettings(['default_tax_rate' => $config['default_tax_rate']]);
        }

        if ($moduleKey === 'stock' && Schema::hasTable('stock_settings')) {
            $stockSettings = StockSetting::current();
            $stockSettings->fill([
                'prefix_entree' => $config['entry_prefix'],
                'prefix_sortie' => $config['exit_prefix'],
                'prefix_retour' => $config['return_prefix'],
                'prefix_inventaire' => $config['inventory_prefix'],
                'default_min_threshold' => $config['default_min_threshold'],
                'require_validation_entree' => $config['require_validation'],
                'require_validation_sortie' => $config['require_validation'],
            ])->save();
        }

        return redirect()->route('admin.modules.index')
            ->with('success', "Module « {$module->label} » mis à jour avec succès.");
    }

    public function toggle(string $moduleKey): RedirectResponse
    {
        $defaults = ModuleSetting::defaults();
        abort_unless(isset($defaults[$moduleKey]), 404);

        $module = ModuleSetting::forModule($moduleKey);
        $module->is_enabled = ! $module->is_enabled;
        $module->save();

        return redirect()->route('admin.modules.index')->with(
            'success',
            $module->is_enabled
                ? "Module « {$module->label} » activé."
                : "Module « {$module->label} » désactivé.",
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validateModuleConfig(Request $request, string $moduleKey): array
    {
        return match ($moduleKey) {
            'proforma' => [
                ...$request->validate([
                    'config.number_prefix' => ['required', 'string', 'max:10'],
                    'config.default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
                    'config.default_delivery_delay' => ['nullable', 'string', 'max:160'],
                    'config.default_validity' => ['nullable', 'string', 'max:120'],
                    'config.default_payment_mode' => ['required', Rule::in(Devis::PAYMENT_MODES)],
                ])['config'],
                'block_out_of_stock' => $request->boolean('config.block_out_of_stock'),
                'auto_deduct_stock' => $request->boolean('config.auto_deduct_stock'),
            ],
            'approcaisse' => [
                ...$request->validate([
                    'config.currency' => ['required', 'string', 'max:15'],
                    'config.default_payment_mode' => ['required', Rule::in(array_keys(Approvisionnement::PAYMENT_MODES))],
                ])['config'],
                'require_proforma_on_client_payment' => $request->boolean('config.require_proforma_on_client_payment'),
            ],
            'stock' => [
                ...$request->validate([
                    'config.entry_prefix' => ['required', 'string', 'max:10'],
                    'config.exit_prefix' => ['required', 'string', 'max:10'],
                    'config.return_prefix' => ['required', 'string', 'max:10'],
                    'config.inventory_prefix' => ['required', 'string', 'max:10'],
                    'config.default_min_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
                ])['config'],
                'require_validation' => $request->boolean('config.require_validation'),
            ],
            'visites' => [
                ...$request->validate([
                    'config.default_client_type' => ['required', Rule::in(array_keys(ClientVisit::CLIENT_TYPES))],
                    'config.default_location' => ['required', Rule::in(array_keys(ClientVisit::LOCATIONS))],
                    'config.pdf_footer_note' => ['nullable', 'string', 'max:255'],
                ])['config'],
                'allow_vendeur_see_all' => $request->boolean('config.allow_vendeur_see_all'),
            ],
            default => [],
        };
    }
}

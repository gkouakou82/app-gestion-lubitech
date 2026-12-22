<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockLocation;
use App\Models\Stock\StockSetting;
use App\Models\Stock\StockTransfer;
use App\Models\Stock\StockUserPermission;
use App\Models\User;
use App\Services\Stock\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockSettingController extends Controller
{
    public function __construct(private readonly StockService $stockService) {}

    public function index(): View
    {
        return view('stock.settings.index', [
            'settings' => StockSetting::current(),
            'locations' => StockLocation::withCount('articles')->orderBy('name')->get(),
            'articles' => StockArticle::with('location')->where('status', 'actif')->orderBy('reference')->get(),
            'transfers' => StockTransfer::with(['article', 'fromLocation', 'toLocation', 'createdBy'])->latest()->take(15)->get(),
            'users' => User::with('stockPermission')->orderBy('name')->get(),
            'profiles' => StockUserPermission::PROFILE_LABELS,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'prefix_article' => ['required', 'string', 'max:20'],
            'prefix_entree' => ['required', 'string', 'max:20'],
            'prefix_sortie' => ['required', 'string', 'max:20'],
            'prefix_retour' => ['required', 'string', 'max:20'],
            'prefix_inventaire' => ['required', 'string', 'max:20'],
            'prefix_transfert' => ['required', 'string', 'max:20'],
            'default_min_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'units_text' => ['required', 'string', 'max:1000'],
            'entry_motifs_text' => ['required', 'string', 'max:1000'],
            'exit_motifs_text' => ['required', 'string', 'max:1000'],
        ]);

        $parseList = fn (string $raw): array => array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $raw) ?: []))));

        $settings = StockSetting::current();
        $settings->update([
            'prefix_article' => strtoupper(trim($data['prefix_article'])),
            'prefix_entree' => strtoupper(trim($data['prefix_entree'])),
            'prefix_sortie' => strtoupper(trim($data['prefix_sortie'])),
            'prefix_retour' => strtoupper(trim($data['prefix_retour'])),
            'prefix_inventaire' => strtoupper(trim($data['prefix_inventaire'])),
            'prefix_transfert' => strtoupper(trim($data['prefix_transfert'])),
            'default_min_threshold' => (int) $data['default_min_threshold'],
            'require_validation_entree' => $request->boolean('require_validation_entree'),
            'require_validation_sortie' => $request->boolean('require_validation_sortie'),
            'require_validation_retour' => $request->boolean('require_validation_retour'),
            'require_validation_inventaire' => $request->boolean('require_validation_inventaire'),
            'custom_units' => $parseList($data['units_text']),
            'entry_motifs' => $parseList($data['entry_motifs_text']),
            'exit_motifs' => $parseList($data['exit_motifs_text']),
        ]);

        return redirect()->route('stock.settings.index')->with('success', 'Paramètres du stock enregistrés.');
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:stock_locations,name'],
            'code' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        StockLocation::create($data);

        return redirect()->route('stock.settings.index')->with('success', 'Emplacement de stockage créé.');
    }

    public function updateLocation(Request $request, StockLocation $location): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', Rule::unique('stock_locations', 'name')->ignore($location->id)],
            'is_active' => ['required', 'boolean'],
        ]);
        $location->update($data);

        return redirect()->route('stock.settings.index')->with('success', 'Emplacement mis à jour.');
    }

    public function storeTransfer(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'article_id' => ['required', Rule::exists('stock_articles', 'id')->where('status', 'actif')],
            'to_location_id' => ['required', Rule::exists('stock_locations', 'id')->where('is_active', true)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $article = StockArticle::findOrFail($data['article_id']);
        $this->stockService->recordTransfer($article, (int) $data['to_location_id'], (int) $data['quantity'], $data['notes'] ?? null, auth()->user());

        return redirect()->route('stock.settings.index')->with('success', 'Transfert d’emplacement enregistré.');
    }

    public function updatePermission(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->canManageUsers(), 403);

        if ($user->canManageUsers()) {
            return back()->with('error', 'Les permissions d’un administrateur ne peuvent pas être modifiées ici.');
        }

        $data = $request->validate([
            'stock_profile' => ['required', Rule::in(array_keys(StockUserPermission::PROFILE_LABELS))],
        ]);

        $profile = $data['stock_profile'];
        if ($profile !== 'personnalise' && isset(StockUserPermission::PROFILE_PRESETS[$profile]) && $request->boolean('apply_preset')) {
            $flags = StockUserPermission::PROFILE_PRESETS[$profile];
        } else {
            $flags = [
                'can_view' => $request->boolean('can_view'),
                'can_create' => $request->boolean('can_create'),
                'can_edit' => $request->boolean('can_edit'),
                'can_validate' => $request->boolean('can_validate'),
                'can_print' => $request->boolean('can_print'),
                'can_export' => $request->boolean('can_export'),
                'can_view_financials' => $request->boolean('can_view_financials'),
                'can_manage_settings' => $request->boolean('can_manage_settings'),
            ];
        }

        StockUserPermission::updateOrCreate(
            ['user_id' => $user->id],
            ['stock_profile' => $profile, ...$flags],
        );

        return redirect()->route('stock.settings.index')->with('success', 'Permissions stock mises à jour pour '.$user->name.'.');
    }
}

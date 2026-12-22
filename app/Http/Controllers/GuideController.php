<?php

namespace App\Http\Controllers;

use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;

class GuideController extends Controller
{
    public const MODULES = [
        'proforma' => [
            'key' => 'proforma',
            'label' => 'Devis / Gestion de Proforma',
            'short' => 'Proforma / Devis',
            'title' => 'Guide Utilisateur — Module Devis (Gestion de Proforma)',
            'subtitle' => 'Factures proforma, liaison stock temps réel, bons de commande, bons de livraison et encaissement.',
            'partial' => 'guides.partials._proforma',
            'filename' => 'guide-utilisateur-module-devis-proforma.pdf',
        ],
        'approcaisse' => [
            'key' => 'approcaisse',
            'label' => 'Gestion Approcaisse',
            'short' => 'Approcaisse',
            'title' => 'Guide Utilisateur — Module Gestion Approcaisse',
            'subtitle' => 'Approvisionnements (banque / chèque / paiement client), sorties de caisse, soldes en temps réel et journal PDF.',
            'partial' => 'guides.partials._approcaisse',
            'filename' => 'guide-utilisateur-module-approcaisse.pdf',
        ],
    ];

    public function show(?string $module = null): View
    {
        /** @var User $user */
        $user = auth()->user();
        $allowedModules = $this->allowedModulesFor($user);

        abort_if($allowedModules === [], 403, 'Accès non autorisé.');

        if ($module === null) {
            $module = array_key_first($allowedModules);
        } else {
            abort_unless(isset(self::MODULES[$module]), 404);
            abort_unless(isset($allowedModules[$module]), 403, 'Accès non autorisé.');
        }

        return view('guides.show', [
            'guide' => $allowedModules[$module],
            'modules' => $allowedModules,
            'guideImage' => fn (string $file): ?string => is_file(public_path('images/guides/'.$file))
                ? asset('images/guides/'.$file)
                : null,
        ]);
    }

    public function pdf(string $module)
    {
        /** @var User $user */
        $user = auth()->user();

        abort_unless(isset(self::MODULES[$module]), 404);
        abort_unless($user->canAccessModule($module), 403, 'Accès non autorisé.');

        $guide = self::MODULES[$module];

        return Pdf::loadView('guides.pdf', [
            'guide' => $guide,
            'guideImage' => function (string $file): ?string {
                $path = public_path('images/guides/'.$file);
                if (! is_file($path)) {
                    return null;
                }

                return 'data:image/png;base64,'.base64_encode((string) file_get_contents($path));
            },
        ])
            ->setPaper('a4', 'portrait')
            ->download($guide['filename']);
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function allowedModulesFor(User $user): array
    {
        return array_filter(
            self::MODULES,
            fn (array $config, string $key): bool => $user->canAccessModule($key),
            ARRAY_FILTER_USE_BOTH
        );
    }
}

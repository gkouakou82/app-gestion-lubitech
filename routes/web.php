<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminImportController;
use App\Http\Controllers\AdminIpsController;
use App\Http\Controllers\ApprovisionnementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BonCommandeController;
use App\Http\Controllers\BonLivraisonController;
use App\Http\Controllers\CaisseController;
use App\Http\Controllers\CaisseTransactionController;
use App\Http\Controllers\CategorieCaisseController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientVisitController;
use App\Http\Controllers\CompanyLogoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevisController;
use App\Http\Controllers\EntityExcelImportController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\ModuleManagementController;
use App\Http\Controllers\ModulePermissionController;
use App\Http\Controllers\MouvementStockController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\ProformaArchiveController;
use App\Http\Controllers\ProformaDashboardController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\Stock\StockAlertController;
use App\Http\Controllers\Stock\StockArticleController;
use App\Http\Controllers\Stock\StockCategoryController;
use App\Http\Controllers\Stock\StockDashboardController;
use App\Http\Controllers\Stock\StockEntryController;
use App\Http\Controllers\Stock\StockExitController;
use App\Http\Controllers\Stock\StockHistoryController;
use App\Http\Controllers\Stock\StockInventoryController;
use App\Http\Controllers\Stock\StockReportController;
use App\Http\Controllers\Stock\StockReturnController;
use App\Http\Controllers\Stock\StockSettingController;
use App\Http\Controllers\Stock\StockStateController;
use App\Http\Controllers\Stock\StockSupplierController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WindowsShortcutController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'home']);
Route::get('/logo-entreprise', [CompanyLogoController::class, 'show'])->name('company.logo');

Route::get('/connexion', [AuthController::class, 'loginForm'])->name('login');
Route::post('/connexion', [AuthController::class, 'login'])->name('login.store');
Route::get('/raccourci-windows', [WindowsShortcutController::class, 'download'])->name('windows.shortcut');

Route::middleware('guest')->group(function () {
    Route::get('/configuration-initiale', [AuthController::class, 'setupForm'])->name('setup');
    Route::post('/configuration-initiale', [AuthController::class, 'setup'])
        ->middleware('throttle:10,1')
        ->name('setup.store');
});

Route::middleware(['auth', 'session.version', 'is_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/parametres', [AdminController::class, 'settings'])->name('settings');
    Route::post('/parametres', [AdminController::class, 'updateSettings'])->name('settings.update');
    Route::get('/modules', [ModuleManagementController::class, 'index'])->name('modules.index');
    Route::put('/modules/{moduleKey}', [ModuleManagementController::class, 'update'])->name('modules.update');
    Route::patch('/modules/{moduleKey}/toggle', [ModuleManagementController::class, 'toggle'])->name('modules.toggle');
    Route::get('/utilisateurs', [AdminController::class, 'users'])->name('users');
    Route::get('/utilisateurs/autorisations', [AdminController::class, 'permissions'])->name('permissions.index');
    Route::post('/utilisateurs/autorisations', [AdminController::class, 'savePermissions'])->name('permissions.save');
    Route::patch('/utilisateurs/{user}/statut', [AdminController::class, 'toggleUserStatus'])->name('users.toggle');
    Route::post('/utilisateurs/{user}/mot-de-passe', [AdminController::class, 'updateUserPassword'])->name('users.password');
    Route::get('/securite-ips', [AdminIpsController::class, 'index'])->name('ips.index');
    Route::post('/securite-ips/bloquer', [AdminIpsController::class, 'block'])->name('ips.block');
    Route::delete('/securite-ips/{blockedIp}/debloquer', [AdminIpsController::class, 'unblock'])->name('ips.unblock');
    Route::post('/securite-ips/purger', [AdminIpsController::class, 'purge'])->name('ips.purge');
    Route::get('/imports', [AdminImportController::class, 'index'])->name('imports.index');
    Route::post('/imports/previsualiser', [AdminImportController::class, 'preview'])
        ->middleware('throttle:10,1')->name('imports.preview');
    Route::post('/imports/confirmer', [AdminImportController::class, 'confirm'])
        ->middleware('throttle:10,1')->name('imports.confirm');
    Route::get('/imports/modele/{target}', [AdminImportController::class, 'template'])->name('imports.template');
});

Route::middleware(['auth', 'session.version'])->group(function () {
    Route::post('/deconnexion', [AuthController::class, 'logout'])->name('logout');
    Route::post('/deconnexion-tous', [AuthController::class, 'logoutAll'])->name('logout.all');
    Route::get('/changer-mot-de-passe', [AuthController::class, 'forcePasswordForm'])->name('password.change.form');
    Route::post('/changer-mot-de-passe', [AuthController::class, 'forcePasswordUpdate'])->name('password.change.update');
    Route::get('/comptes/ajouter', [AuthController::class, 'addAccountForm'])->name('accounts.add');
    Route::post('/comptes/ajouter', [AuthController::class, 'addAccount'])->name('accounts.store');
    Route::post('/comptes/basculer/{user}', [AuthController::class, 'switchAccount'])->name('accounts.switch');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/aide/{module?}', [GuideController::class, 'show'])
        ->whereIn('module', array_keys(GuideController::MODULES))
        ->name('guides.show');
    Route::get('/aide/{module}/pdf', [GuideController::class, 'pdf'])
        ->whereIn('module', array_keys(GuideController::MODULES))
        ->middleware('throttle:30,1')
        ->name('guides.pdf');

    Route::middleware('role:admin')->group(function () {
        Route::get('/utilisateurs', [UserController::class, 'index'])->name('users.index');
        Route::post('/utilisateurs', [UserController::class, 'store'])->name('users.store');
        Route::put('/utilisateurs/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/utilisateurs/{user}/mot-de-passe', [UserController::class, 'resetPassword'])->name('users.password');
        Route::post('/utilisateurs/{user}/reinitialiser-defaut', [UserController::class, 'resetDefaultPassword'])->name('users.password.default');
        Route::post('/utilisateurs/{user}/deconnecter', [UserController::class, 'disconnect'])->name('users.disconnect');
        Route::patch('/utilisateurs/{user}/statut', [UserController::class, 'toggleStatus'])->name('users.toggle');
        Route::delete('/utilisateurs/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        Route::post('/entreprise/logo', [CompanyLogoController::class, 'update'])->name('company.logo.update');
        Route::delete('/entreprise/logo', [CompanyLogoController::class, 'destroy'])->name('company.logo.destroy');

        Route::get('/droits/{module}', [ModulePermissionController::class, 'index'])
            ->whereIn('module', ['proforma', 'approcaisse', 'stock', 'visites'])
            ->name('module-permissions.index');
        Route::put('/droits/{module}/{user}', [ModulePermissionController::class, 'update'])
            ->whereIn('module', ['proforma', 'approcaisse', 'stock', 'visites'])
            ->name('module-permissions.update');
        Route::post('/droits/{module}/{user}/reinitialiser', [ModulePermissionController::class, 'reset'])
            ->whereIn('module', ['proforma', 'approcaisse', 'stock', 'visites'])
            ->name('module-permissions.reset');
    });

    // Gestion de Proforma (droits granulaires par sous-menu : voir / creer / modifier / supprimer)
    Route::get('/proformas', ProformaDashboardController::class)
        ->middleware('submenu:proforma.dashboard:voir')->name('proforma.dashboard');
    Route::get('/proformas/archives', [ProformaArchiveController::class, 'index'])
        ->middleware('submenu:proforma.dashboard:voir,proforma.list:voir,proforma.orders:voir,proforma.deliveries:voir')
        ->name('proforma.archives');

    // Import Excel direct (Clients, Fournisseurs, Produits)
    Route::get('/import-excel/{target}', [EntityExcelImportController::class, 'form'])
        ->whereIn('target', ['clients', 'fournisseurs', 'produits'])->name('excel-import.form');
    Route::post('/import-excel/{target}/previsualiser', [EntityExcelImportController::class, 'preview'])
        ->whereIn('target', ['clients', 'fournisseurs', 'produits'])
        ->middleware('throttle:10,1')->name('excel-import.preview');
    Route::post('/import-excel/{target}/confirmer', [EntityExcelImportController::class, 'confirm'])
        ->whereIn('target', ['clients', 'fournisseurs', 'produits'])
        ->middleware('throttle:10,1')->name('excel-import.confirm');
    Route::get('/import-excel/{target}/modele', [EntityExcelImportController::class, 'template'])
        ->whereIn('target', ['clients', 'fournisseurs', 'produits'])->name('excel-import.template');

    Route::get('/clients', [ClientController::class, 'index'])
        ->middleware('submenu:proforma.clients:voir')->name('clients.index');
    Route::get('/clients/create', [ClientController::class, 'create'])
        ->middleware('submenu:proforma.clients:creer')->name('clients.create');
    Route::post('/clients', [ClientController::class, 'store'])
        ->middleware('submenu:proforma.clients:creer')->name('clients.store');
    Route::get('/clients/{client}/edit', [ClientController::class, 'edit'])
        ->middleware('submenu:proforma.clients:modifier')->name('clients.edit');
    Route::put('/clients/{client}', [ClientController::class, 'update'])
        ->middleware('submenu:proforma.clients:modifier')->name('clients.update');
    Route::delete('/clients/{client}', [ClientController::class, 'destroy'])
        ->middleware('submenu:proforma.clients:supprimer')->name('clients.destroy');

    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('submenu:proforma.products:voir')->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])
        ->middleware('submenu:proforma.products:creer')->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])
        ->middleware('submenu:proforma.products:creer')->name('products.store');
    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
        ->middleware('submenu:proforma.products:modifier')->name('products.edit');
    Route::put('/products/{product}', [ProductController::class, 'update'])
        ->middleware('submenu:proforma.products:modifier')->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])
        ->middleware('submenu:proforma.products:supprimer')->name('products.destroy');

    Route::middleware('submenu:proforma.create:creer')->group(function () {
        Route::get('/devis/create', [DevisController::class, 'create'])->name('devis.create');
        Route::post('/devis', [DevisController::class, 'store'])->name('devis.store');
    });

    Route::get('/devis', [DevisController::class, 'index'])
        ->middleware('submenu:proforma.list:voir')->name('devis.index');
    Route::middleware('submenu:proforma.list:modifier')->group(function () {
        Route::get('/devis/{devis}/edit', [DevisController::class, 'edit'])->name('devis.edit');
        Route::put('/devis/{devis}', [DevisController::class, 'update'])->name('devis.update');
        Route::patch('/devis/{devis}/statut', [DevisController::class, 'status'])->name('devis.status');
    });
    Route::post('/devis/{devis}/dupliquer', [DevisController::class, 'duplicate'])
        ->middleware('submenu:proforma.list:creer,proforma.create:creer')->name('devis.duplicate');
    Route::delete('/devis/{devis}', [DevisController::class, 'destroy'])
        ->middleware('submenu:proforma.list:supprimer')->name('devis.destroy');

    // Bons de commande (liés aux Proformas)
    Route::get('/bons-commande', [BonCommandeController::class, 'index'])
        ->middleware('submenu:proforma.orders:voir')->name('bons-commande.index');
    Route::get('/bons-commande/nouveau', [BonCommandeController::class, 'create'])
        ->middleware('submenu:proforma.orders:creer')->name('bons-commande.create');
    Route::post('/bons-commande', [BonCommandeController::class, 'store'])
        ->middleware('submenu:proforma.orders:creer')->name('bons-commande.store');
    Route::post('/devis/{devis}/bon-commande', [BonCommandeController::class, 'fromDevis'])
        ->middleware('submenu:proforma.orders:creer')->name('bons-commande.from-devis');
    Route::get('/bons-commande/{bonCommande}', [BonCommandeController::class, 'show'])
        ->middleware('submenu:proforma.orders:voir')->name('bons-commande.show');
    Route::patch('/bons-commande/{bonCommande}/statut', [BonCommandeController::class, 'status'])
        ->middleware('submenu:proforma.orders:modifier')->name('bons-commande.status');
    Route::get('/bons-commande/{bonCommande}/pdf', [BonCommandeController::class, 'pdf'])
        ->middleware(['submenu:proforma.orders:voir', 'throttle:30,1'])->name('bons-commande.pdf');
    Route::delete('/bons-commande/{bonCommande}', [BonCommandeController::class, 'destroy'])
        ->middleware('submenu:proforma.orders:supprimer')->name('bons-commande.destroy');

    // Bons de livraison (liés aux Proformas et Bons de commande)
    Route::get('/bons-livraison', [BonLivraisonController::class, 'index'])
        ->middleware('submenu:proforma.deliveries:voir')->name('bons-livraison.index');
    Route::get('/bons-livraison/nouveau', [BonLivraisonController::class, 'create'])
        ->middleware('submenu:proforma.deliveries:creer')->name('bons-livraison.create');
    Route::post('/bons-livraison', [BonLivraisonController::class, 'store'])
        ->middleware('submenu:proforma.deliveries:creer')->name('bons-livraison.store');
    Route::post('/devis/{devis}/bon-livraison', [BonLivraisonController::class, 'fromDevis'])
        ->middleware('submenu:proforma.deliveries:creer')->name('bons-livraison.from-devis');
    Route::post('/bons-commande/{bonCommande}/bon-livraison', [BonLivraisonController::class, 'fromOrder'])
        ->middleware('submenu:proforma.deliveries:creer')->name('bons-livraison.from-order');
    Route::get('/bons-livraison/{bonLivraison}', [BonLivraisonController::class, 'show'])
        ->middleware('submenu:proforma.deliveries:voir')->name('bons-livraison.show');
    Route::patch('/bons-livraison/{bonLivraison}/statut', [BonLivraisonController::class, 'status'])
        ->middleware('submenu:proforma.deliveries:modifier')->name('bons-livraison.status');
    Route::get('/bons-livraison/{bonLivraison}/pdf', [BonLivraisonController::class, 'pdf'])
        ->middleware(['submenu:proforma.deliveries:voir', 'throttle:30,1'])->name('bons-livraison.pdf');
    Route::delete('/bons-livraison/{bonLivraison}', [BonLivraisonController::class, 'destroy'])
        ->middleware('submenu:proforma.deliveries:supprimer')->name('bons-livraison.destroy');

    Route::middleware(['role:admin,devis,devis_caisse', 'submenu:stock.articles'])->group(function () {
        Route::get('/produits', [ProduitController::class, 'index'])->name('produits.index');
        Route::get('/produits/create', [ProduitController::class, 'create'])->name('produits.create');
        Route::post('/produits', [ProduitController::class, 'store'])->name('produits.store');
        Route::get('/produits/{produit}/edit', [ProduitController::class, 'edit'])->name('produits.edit');
        Route::put('/produits/{produit}', [ProduitController::class, 'update'])->name('produits.update');
    });

    Route::middleware(['role:admin,devis,devis_caisse', 'submenu:stock.history'])->group(function () {
        Route::get('/mouvements-stock', [MouvementStockController::class, 'index'])->name('mouvements-stock.index');
        Route::post('/mouvements-stock', [MouvementStockController::class, 'store'])->name('mouvements-stock.store');
    });

    Route::get('/devis-a-encaisser', [DevisController::class, 'toCollect'])
        ->middleware('submenu:approcaisse.dashboard,approcaisse.supply')->name('devis.to-collect');
    Route::get('/devis/{devis}', [DevisController::class, 'show'])
        ->middleware('submenu:proforma.list,proforma.dashboard,approcaisse.dashboard,approcaisse.supply')->name('devis.show');
    Route::get('/devis/{devis}/apercu', [DevisController::class, 'preview'])
        ->middleware('submenu:proforma.list,proforma.dashboard,approcaisse.dashboard,approcaisse.supply')->name('devis.preview');
    Route::get('/devis/{devis}/pdf', [DevisController::class, 'pdf'])
        ->middleware(['submenu:proforma.list,proforma.dashboard,approcaisse.dashboard,approcaisse.supply', 'throttle:30,1'])->name('devis.pdf');
    Route::post('/devis/{devis}/encaisser', [DevisController::class, 'collect'])
        ->middleware('submenu:approcaisse.dashboard,approcaisse.supply')->name('devis.collect');

    // Gestion Approcaisse (droits granulaires par sous-menu : voir / creer / modifier / supprimer)
    Route::get('/caisses', [CaisseController::class, 'index'])
        ->middleware('submenu:approcaisse.dashboard:voir,approcaisse.exits:voir,approcaisse.balance:voir')->name('caisses.index');

    Route::post('/caisses', [CaisseController::class, 'store'])
        ->middleware('submenu:approcaisse.dashboard:creer,approcaisse.balance:creer')->name('caisses.store');
    Route::put('/caisses/{caisse}', [CaisseController::class, 'update'])
        ->middleware('submenu:approcaisse.dashboard:modifier,approcaisse.balance:modifier')->name('caisses.update');
    Route::delete('/caisses/{caisse}', [CaisseController::class, 'destroy'])
        ->middleware('submenu:approcaisse.dashboard:supprimer,approcaisse.balance:supprimer')->name('caisses.destroy');

    Route::get('/categories-caisse', [CategorieCaisseController::class, 'index'])
        ->middleware('submenu:approcaisse.dashboard:voir,approcaisse.balance:voir')->name('categories-caisse.index');
    Route::post('/categories-caisse', [CategorieCaisseController::class, 'store'])
        ->middleware('submenu:approcaisse.dashboard:creer,approcaisse.balance:creer')->name('categories-caisse.store');
    Route::put('/categories-caisse/{categorieCaisse}', [CategorieCaisseController::class, 'update'])
        ->middleware('submenu:approcaisse.dashboard:modifier,approcaisse.balance:modifier')->name('categories-caisse.update');
    Route::delete('/categories-caisse/{categorieCaisse}', [CategorieCaisseController::class, 'destroy'])
        ->middleware('submenu:approcaisse.dashboard:supprimer,approcaisse.balance:supprimer')->name('categories-caisse.destroy');

    Route::post('/caisse-transactions', [CaisseTransactionController::class, 'store'])
        ->middleware('submenu:approcaisse.exits:creer,approcaisse.dashboard:creer')->name('caisse-transactions.store');

    Route::get('/approvisionnements', [ApprovisionnementController::class, 'index'])
        ->middleware('submenu:approcaisse.supply:voir')->name('approvisionnements.index');
    Route::post('/approvisionnements', [ApprovisionnementController::class, 'store'])
        ->middleware('submenu:approcaisse.supply:creer')->name('approvisionnements.store');

    Route::middleware('submenu:approcaisse.journal')->group(function () {
        Route::get('/caisse-historique', [RapportController::class, 'history'])->name('rapports.history');
        Route::get('/rapports', [RapportController::class, 'index'])->name('rapports.index');
        Route::get('/rapports/pdf', [RapportController::class, 'pdf'])
            ->middleware('throttle:30,1')->name('rapports.pdf');
    });

    // Espace complet « Gestion de stock »
    Route::prefix('stock')->name('stock.')->group(function () {
        Route::get('/', StockDashboardController::class)
            ->middleware(['stock.permission:view', 'submenu:stock.dashboard'])->name('dashboard');

        // Articles & produits + import CSV/Excel + photo
        Route::middleware('submenu:stock.articles')->group(function () {
            Route::get('/articles', [StockArticleController::class, 'index'])
                ->middleware('stock.permission:view')->name('articles.index');
            Route::get('/articles/create', [StockArticleController::class, 'create'])
                ->middleware('stock.permission:create')->name('articles.create');
            Route::post('/articles', [StockArticleController::class, 'store'])
                ->middleware('stock.permission:create')->name('articles.store');
            Route::get('/articles/import', [StockArticleController::class, 'importForm'])
                ->middleware('stock.permission:create')->name('articles.import');
            Route::post('/articles/import/preview', [StockArticleController::class, 'importPreview'])
                ->middleware(['stock.permission:create', 'throttle:10,1'])->name('articles.import.preview');
            Route::post('/articles/import/confirm', [StockArticleController::class, 'importConfirm'])
                ->middleware(['stock.permission:create', 'throttle:10,1'])->name('articles.import.confirm');
            Route::get('/articles/{article}', [StockArticleController::class, 'show'])
                ->middleware('stock.permission:view')->name('articles.show');
            Route::get('/articles/{article}/photo', [StockArticleController::class, 'photo'])
                ->middleware('stock.permission:view')->name('articles.photo');
            Route::get('/articles/{article}/edit', [StockArticleController::class, 'edit'])
                ->middleware('stock.permission:edit')->name('articles.edit');
            Route::put('/articles/{article}', [StockArticleController::class, 'update'])
                ->middleware('stock.permission:edit')->name('articles.update');
            Route::patch('/articles/{article}/archive', [StockArticleController::class, 'toggleArchive'])
                ->middleware('stock.permission:edit')->name('articles.archive');
        });

        // Catégories & sous-catégories
        Route::middleware('submenu:stock.categories')->group(function () {
            Route::get('/categories', [StockCategoryController::class, 'index'])
                ->middleware('stock.permission:view')->name('categories.index');
            Route::post('/categories', [StockCategoryController::class, 'store'])
                ->middleware('stock.permission:create')->name('categories.store');
            Route::put('/categories/{category}', [StockCategoryController::class, 'update'])
                ->middleware('stock.permission:edit')->name('categories.update');
            Route::patch('/categories/{category}/archive', [StockCategoryController::class, 'toggleArchive'])
                ->middleware('stock.permission:edit')->name('categories.archive');
        });

        // État du stock en temps réel + exports Excel / PDF
        Route::middleware('submenu:stock.state')->group(function () {
            Route::get('/etat', [StockStateController::class, 'index'])
                ->middleware('stock.permission:view')->name('state.index');
            Route::get('/etat/excel', [StockStateController::class, 'exportExcel'])
                ->middleware('stock.permission:export')->name('state.excel');
            Route::get('/etat/pdf', [StockStateController::class, 'exportPdf'])
                ->middleware(['stock.permission:print', 'throttle:30,1'])->name('state.pdf');
        });

        // Entrées de stock + validation + PDF
        Route::middleware('submenu:stock.entries')->group(function () {
            Route::get('/entrees', [StockEntryController::class, 'index'])
                ->middleware('stock.permission:view')->name('entries.index');
            Route::get('/entrees/create', [StockEntryController::class, 'create'])
                ->middleware('stock.permission:create')->name('entries.create');
            Route::post('/entrees', [StockEntryController::class, 'store'])
                ->middleware('stock.permission:create')->name('entries.store');
            Route::get('/entrees/{entry}', [StockEntryController::class, 'show'])
                ->middleware('stock.permission:view')->name('entries.show');
            Route::get('/entrees/{entry}/piece', [StockEntryController::class, 'attachment'])
                ->middleware('stock.permission:view')->name('entries.attachment');
            Route::post('/entrees/{entry}/valider', [StockEntryController::class, 'validateEntry'])
                ->middleware('stock.permission:validate')->name('entries.validate');
            Route::post('/entrees/{entry}/annuler', [StockEntryController::class, 'cancel'])
                ->middleware('stock.permission:validate')->name('entries.cancel');
            Route::get('/entrees/{entry}/pdf', [StockEntryController::class, 'pdf'])
                ->middleware(['stock.permission:print', 'throttle:30,1'])->name('entries.pdf');
        });

        // Sorties de stock + validation + refus + PDF
        Route::middleware('submenu:stock.exits')->group(function () {
            Route::get('/sorties', [StockExitController::class, 'index'])
                ->middleware('stock.permission:view')->name('exits.index');
            Route::get('/sorties/create', [StockExitController::class, 'create'])
                ->middleware('stock.permission:view')->name('exits.create');
            Route::post('/sorties', [StockExitController::class, 'store'])
                ->middleware('stock.permission:view')->name('exits.store');
            Route::get('/sorties/{exit}', [StockExitController::class, 'show'])
                ->middleware('stock.permission:view')->name('exits.show');
            Route::post('/sorties/{exit}/valider', [StockExitController::class, 'validateExit'])
                ->middleware('stock.permission:validate')->name('exits.validate');
            Route::post('/sorties/{exit}/refuser', [StockExitController::class, 'refuse'])
                ->middleware('stock.permission:validate')->name('exits.refuse');
            Route::post('/sorties/{exit}/annuler', [StockExitController::class, 'cancel'])
                ->middleware('stock.permission:validate')->name('exits.cancel');
            Route::get('/sorties/{exit}/pdf', [StockExitController::class, 'pdf'])
                ->middleware(['stock.permission:print', 'throttle:30,1'])->name('exits.pdf');
        });

        // Retours de matériel
        Route::middleware('submenu:stock.returns')->group(function () {
            Route::get('/retours', [StockReturnController::class, 'index'])
                ->middleware('stock.permission:view')->name('returns.index');
            Route::post('/retours', [StockReturnController::class, 'store'])
                ->middleware('stock.permission:create')->name('returns.store');
            Route::post('/retours/{stockReturn}/valider', [StockReturnController::class, 'validateReturn'])
                ->middleware('stock.permission:validate')->name('returns.validate');
            Route::post('/retours/{stockReturn}/annuler', [StockReturnController::class, 'cancel'])
                ->middleware('stock.permission:validate')->name('returns.cancel');
        });

        // Fournisseurs
        Route::middleware('submenu:stock.suppliers')->group(function () {
            Route::get('/fournisseurs', [StockSupplierController::class, 'index'])
                ->middleware('stock.permission:view')->name('suppliers.index');
            Route::post('/fournisseurs', [StockSupplierController::class, 'store'])
                ->middleware('stock.permission:create')->name('suppliers.store');
            Route::put('/fournisseurs/{supplier}', [StockSupplierController::class, 'update'])
                ->middleware('stock.permission:edit')->name('suppliers.update');
            Route::get('/fournisseurs/{supplier}', [StockSupplierController::class, 'show'])
                ->middleware('stock.permission:view')->name('suppliers.show');
        });

        // Inventaires + validation + Excel / PDF
        Route::middleware('submenu:stock.inventories')->group(function () {
            Route::get('/inventaires', [StockInventoryController::class, 'index'])
                ->middleware('stock.permission:view')->name('inventories.index');
            Route::get('/inventaires/create', [StockInventoryController::class, 'create'])
                ->middleware('stock.permission:create')->name('inventories.create');
            Route::post('/inventaires', [StockInventoryController::class, 'store'])
                ->middleware('stock.permission:create')->name('inventories.store');
            Route::get('/inventaires/{inventory}', [StockInventoryController::class, 'show'])
                ->middleware('stock.permission:view')->name('inventories.show');
            Route::post('/inventaires/{inventory}/valider', [StockInventoryController::class, 'validateInventory'])
                ->middleware('stock.permission:validate')->name('inventories.validate');
            Route::get('/inventaires/{inventory}/excel', [StockInventoryController::class, 'exportExcel'])
                ->middleware('stock.permission:export')->name('inventories.excel');
            Route::get('/inventaires/{inventory}/pdf', [StockInventoryController::class, 'exportPdf'])
                ->middleware(['stock.permission:print', 'throttle:30,1'])->name('inventories.pdf');
        });

        // Alertes de stock
        Route::get('/alertes', StockAlertController::class)
            ->middleware(['stock.permission:view', 'submenu:stock.alerts'])->name('alerts.index');

        // Historique immuable des mouvements
        Route::get('/historique', StockHistoryController::class)
            ->middleware(['stock.permission:view', 'submenu:stock.history'])->name('history.index');

        // Rapports & statistiques + Excel / PDF
        Route::middleware('submenu:stock.reports')->group(function () {
            Route::get('/rapports', [StockReportController::class, 'index'])
                ->middleware('stock.permission:view')->name('reports.index');
            Route::get('/rapports/excel', [StockReportController::class, 'exportExcel'])
                ->middleware('stock.permission:export')->name('reports.excel');
            Route::get('/rapports/pdf', [StockReportController::class, 'exportPdf'])
                ->middleware(['stock.permission:print', 'throttle:30,1'])->name('reports.pdf');
        });

        // Paramètres, emplacements, transferts & permissions utilisateurs
        Route::middleware('submenu:stock.settings')->group(function () {
            Route::get('/parametres', [StockSettingController::class, 'index'])
                ->middleware('stock.permission:manage_settings')->name('settings.index');
            Route::put('/parametres', [StockSettingController::class, 'updateSettings'])
                ->middleware('stock.permission:manage_settings')->name('settings.update');
            Route::post('/parametres/emplacements', [StockSettingController::class, 'storeLocation'])
                ->middleware('stock.permission:manage_settings')->name('settings.locations.store');
            Route::put('/parametres/emplacements/{location}', [StockSettingController::class, 'updateLocation'])
                ->middleware('stock.permission:manage_settings')->name('settings.locations.update');
            Route::post('/parametres/transferts', [StockSettingController::class, 'storeTransfer'])
                ->middleware('stock.permission:create')->name('settings.transfers.store');
        });
        Route::put('/parametres/permissions/{user}', [StockSettingController::class, 'updatePermission'])
            ->middleware('role:admin')->name('settings.permissions.update');
    });

    // Module « Gestion des Visites Clients »
    Route::prefix('visites')->middleware('module.enabled:visites')->name('visites.')->group(function () {
        Route::get('/', [ClientVisitController::class, 'index'])
            ->middleware('submenu:visites.dashboard:voir,visites.list:voir')->name('index');
        Route::get('/nouvelle', [ClientVisitController::class, 'create'])
            ->middleware('submenu:visites.create:creer,visites.list:creer')->name('create');
        Route::post('/', [ClientVisitController::class, 'store'])
            ->middleware('submenu:visites.create:creer,visites.list:creer')->name('store');
        Route::get('/clients/{client}', [ClientVisitController::class, 'clientHistory'])
            ->middleware('submenu:visites.list:voir,visites.dashboard:voir')->name('client');
        Route::get('/{visite}', [ClientVisitController::class, 'show'])
            ->middleware('submenu:visites.list:voir,visites.dashboard:voir')->name('show');
        Route::get('/{visite}/pdf', [ClientVisitController::class, 'pdf'])
            ->middleware(['submenu:visites.list:voir,visites.dashboard:voir', 'throttle:30,1'])->name('pdf');
        Route::get('/{visite}/modifier', [ClientVisitController::class, 'edit'])
            ->middleware('submenu:visites.list:modifier')->name('edit');
        Route::put('/{visite}', [ClientVisitController::class, 'update'])
            ->middleware('submenu:visites.list:modifier')->name('update');
        Route::post('/{visite}/valider', [ClientVisitController::class, 'validateVisit'])
            ->middleware('submenu:visites.list:valider')->name('validate');
        Route::delete('/{visite}', [ClientVisitController::class, 'destroy'])
            ->middleware('submenu:visites.list:supprimer')->name('destroy');
    });
});

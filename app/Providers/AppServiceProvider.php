<?php

namespace App\Providers;

use App\Models\ModuleSetting;
use App\Models\SiteSetting;
use App\Models\Stock\StockArticle;
use App\Models\Stock\StockEntry;
use App\Models\Stock\StockExit;
use App\Support\AccountSwitcher;
use App\Support\CompanyLogo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));

        View::composer([
            'auth.*',
            'layouts.app',
            'admin.*',
            'users.index',
            'devis.show',
            'stock.*',
        ], function ($view): void {
            $view->with([
                'companyLogoUrl' => CompanyLogo::url(),
                'siteSettings' => SiteSetting::current(),
            ]);
        });

        View::composer([
            'layouts.app',
            'admin.layout',
        ], function ($view): void {
            $request = request();
            $view->with([
                'connectedAccounts' => $request->user() ? AccountSwitcher::all($request) : collect(),
                'moduleSettings' => ModuleSetting::allModules(),
            ]);
        });

        View::composer('stock.layout', function ($view): void {
            $alertCount = 0;
            if (Schema::hasTable('stock_articles')) {
                $alertCount = StockArticle::where('status', 'actif')
                    ->whereColumn('available_quantity', '<=', 'min_threshold')
                    ->count()
                    + StockEntry::where('status', 'en_attente')->count()
                    + StockExit::where('status', 'en_attente')->count();
            }
            $view->with('stockAlertCount', $alertCount);
        });

        View::composer([
            'devis.pdf',
            'admin.proformas.*',
            'rapports.pdf',
            'stock.pdf.*',
            'visites.pdf',
            'bons-commande.pdf',
            'bons-livraison.pdf',
            'guides.pdf',
        ], function ($view): void {
            $view->with([
                'companyLogoDataUri' => CompanyLogo::dataUri(),
                'siteSettings' => SiteSetting::current(),
            ]);
        });
    }
}

<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock\StockSupplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockSupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $domain = trim((string) $request->query('domain', ''));

        $suppliers = StockSupplier::withCount(['articles', 'entries'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('activity_domain', 'like', "%{$search}%")
                        ->orWhere('contact_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('secondary_phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('secondary_email', 'like', "%{$search}%")
                        ->orWhere('products_supplied', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when($domain !== '', fn ($q) => $q->where('activity_domain', 'like', "%{$domain}%"))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $domains = StockSupplier::whereNotNull('activity_domain')
            ->pluck('activity_domain')
            ->flatMap(fn (string $d) => array_map('trim', explode('·', $d)))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        return view('stock.suppliers.index', [
            'suppliers' => $suppliers,
            'domains' => $domains,
            'search' => $search,
            'selectedDomain' => $domain,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        StockSupplier::create($this->validated($request));

        return redirect()->route('stock.suppliers.index')->with('success', 'Fournisseur ajouté.');
    }

    public function show(StockSupplier $supplier): View
    {
        $supplier->load(['articles', 'entries' => fn ($q) => $q->with('createdBy')->latest('entry_date')->take(30)]);

        return view('stock.suppliers.show', [
            'supplier' => $supplier,
            'canViewFinancials' => auth()->user()->hasStockPermission('view_financials'),
        ]);
    }

    public function update(Request $request, StockSupplier $supplier): RedirectResponse
    {
        $supplier->update($this->validated($request));

        return back()->with('success', 'Fournisseur mis à jour.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'activity_domain' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:60'],
            'secondary_phone' => ['nullable', 'string', 'max:180'],
            'whatsapp' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'secondary_email' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'products_supplied' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}

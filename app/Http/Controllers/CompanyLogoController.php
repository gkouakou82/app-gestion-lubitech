<?php

namespace App\Http\Controllers;

use App\Support\CompanyLogo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompanyLogoController extends Controller
{
    public function show(): StreamedResponse
    {
        $path = CompanyLogo::path();

        abort_if($path === null, 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        CompanyLogo::store($request->file('logo'));

        return back()->with('success', 'Logo de l’entreprise mis à jour.');
    }

    public function destroy(): RedirectResponse
    {
        CompanyLogo::delete();

        return back()->with('success', 'Logo de l’entreprise supprimé.');
    }
}

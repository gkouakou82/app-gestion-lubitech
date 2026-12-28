<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class WindowsShortcutController extends Controller
{
    public function download(): Response
    {
        $settings = SiteSetting::current();
        $appName = trim((string) ($settings->app_name ?: 'LUBITECHSARL'));
        $safeFilename = Str::of($appName)->ascii()->replaceMatches('/[^A-Za-z0-9 _-]/', '')->trim()->toString() ?: 'LUBITECHSARL';
        $targetUrl = url('/connexion');
        $iconUrl = url('/images/icons/icon-192.png');

        $content = "[InternetShortcut]\r\n"
            ."URL={$targetUrl}\r\n"
            ."IconFile={$iconUrl}\r\n"
            ."IconIndex=0\r\n";

        return response($content, 200, [
            'Content-Type' => 'application/internet-shortcut; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$safeFilename.'.url"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}

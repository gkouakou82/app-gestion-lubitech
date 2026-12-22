<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ModulePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModulePermissionController extends Controller
{
    public function index(string $module): View
    {
        $modules = ModulePermissions::modules();
        abort_unless(isset($modules[$module]), 404);

        $users = User::query()->orderBy('name')->get();

        return view('permissions.module', [
            'moduleKey' => $module,
            'moduleConfig' => $modules[$module],
            'allModules' => $modules,
            'users' => $users,
            'roles' => User::ROLE_LABELS,
        ]);
    }

    public function update(Request $request, string $module, User $user): RedirectResponse
    {
        abort_unless($request->user()?->canManageUsers(), 403);

        $modules = ModulePermissions::modules();
        abort_unless(isset($modules[$module]), 404);

        if ($user->canManageUsers()) {
            return back()->with('error', 'Un administrateur dispose toujours d’un accès complet à tous les sous-menus.');
        }

        $allowedKeys = ModulePermissions::keysForModule($module);
        $submitted = $request->input('permissions', []);
        if (! is_array($submitted)) {
            $submitted = [];
        }

        $updates = [];
        foreach ($allowedKeys as $key) {
            $updates[$key] = in_array($key, $submitted, true);
        }

        ModulePermissions::syncForUser($user, $updates);

        return back()->with('success', "Droits des sous-menus « {$modules[$module]['label']} » mis à jour pour {$user->name}.");
    }

    public function reset(Request $request, string $module, User $user): RedirectResponse
    {
        abort_unless($request->user()?->canManageUsers(), 403);

        $modules = ModulePermissions::modules();
        abort_unless(isset($modules[$module]), 404);

        if ($user->canManageUsers()) {
            return back()->with('error', 'Un administrateur dispose toujours d’un accès complet.');
        }

        $current = is_array($user->submenu_permissions) ? $user->submenu_permissions : [];
        foreach (ModulePermissions::keysForModule($module) as $key) {
            unset($current[$key]);
        }

        $user->update(['submenu_permissions' => $current === [] ? null : $current]);

        return back()->with('success', "Droits « {$modules[$module]['label']} » réinitialisés selon le rôle pour {$user->name}.");
    }
}

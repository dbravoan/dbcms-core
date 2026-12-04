<?php

declare(strict_types=1);

namespace DbCms\Core\Http\Controllers\Install;

use DbCms\Core\Services\Install\InstallationAccess;
use DbCms\Core\Services\Install\InstallationProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class InstallationAccessPostController
{
    public function __invoke(Request $request, InstallationAccess $access, InstallationProgress $progress): RedirectResponse
    {
        if ($access->granted($request) || $access->grant($request)) {
            $step = $progress->status()['step'];

            return redirect()->route('install.step'.$step);
        }

        return redirect()->route('install.access')->withErrors(['install_token' => 'El código de instalación no es válido.']);
    }
}

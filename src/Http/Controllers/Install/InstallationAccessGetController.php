<?php

declare(strict_types=1);

namespace DbCms\Core\Http\Controllers\Install;

use DbCms\Core\Services\Install\InstallationAccess;
use DbCms\Core\Services\Install\InstallationProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class InstallationAccessGetController
{
    public function __invoke(Request $request, InstallationAccess $access, InstallationProgress $progress): Response|RedirectResponse
    {
        if ($access->granted($request)) {
            $step = $progress->status()['step'];

            return redirect()->route('install.step'.$step);
        }

        return response()->view('install.access', ['configured' => $access->configured()])->header('Cache-Control', 'private, no-store');
    }
}

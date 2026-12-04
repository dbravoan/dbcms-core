<?php

declare(strict_types=1);

namespace DbCms\Core\Http\Controllers\Install;

use DbCms\Core\Contracts\Services\InstallationViewServiceInterface;
use DbCms\Core\Http\Controllers\Controller;
use DbCms\Core\Services\Install\InstallationPrivacy;
use DbCms\Core\Services\Install\InstallationProgress;
use Illuminate\Contracts\View\View;

final class AdminGetController extends Controller
{
    public function __construct(private readonly InstallationViewServiceInterface $service) {}

    public function __invoke(InstallationProgress $progress): View
    {
        $draft = $progress->draft();

        return view('install.step4_admin', $this->service->administrator() + [
            'draft' => $draft,
            'input' => static fn (string $key, mixed $default = null): mixed => old($key, data_get($draft['fields'] ?? [], $key, $default)),
            'presets' => InstallationPrivacy::presets(), 'contactBases' => InstallationPrivacy::contactBases(),
        ]);
    }
}

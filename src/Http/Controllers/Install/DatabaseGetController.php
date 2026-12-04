<?php

declare(strict_types=1);

namespace DbCms\Core\Http\Controllers\Install;

use DbCms\Core\Contracts\Services\InstallationViewServiceInterface;
use DbCms\Core\Http\Controllers\Controller;
use DbCms\Core\Services\Install\InstallationProgress;
use Illuminate\Contracts\View\View;

final class DatabaseGetController extends Controller
{
    public function __construct(private readonly InstallationViewServiceInterface $service) {}

    public function __invoke(InstallationProgress $progress): View
    {
        if (request()->attributes->get('installationStatus')['step'] === 1 && $this->service->requirements()['canProceed']) {
            $progress->exclusive(function () use ($progress): void {
                if ($progress->status()['step'] === 1) {
                    $progress->record(2);
                }
            });
            request()->attributes->set('installationStatus', $progress->status());
        }

        return view('install.step2_database', $this->service->database());
    }
}

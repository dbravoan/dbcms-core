<?php

declare(strict_types=1);

namespace DbCms\Core\Http\Controllers\Install;

use DbCms\Core\Contracts\Services\InstallationDatabaseServiceInterface;
use DbCms\Core\Http\Controllers\Controller;
use DbCms\Core\Http\Requests\Install\DatabaseSetupRequest;
use DbCms\Core\Services\Install\InstallationProgress;
use Illuminate\Http\RedirectResponse;

final class DatabaseSavePostController extends Controller
{
    public function __construct(private readonly InstallationDatabaseServiceInterface $service) {}

    public function __invoke(DatabaseSetupRequest $request, InstallationProgress $progress): RedirectResponse
    {
        $progress->exclusive(function () use ($request, $progress): void {
            abort_if($progress->status()['step'] === 4, 409, 'La base de datos ya está preparada.');
            $this->service->save($request->toDto());
            $progress->record(3);
        });

        return redirect()->route('install.step3');
    }
}

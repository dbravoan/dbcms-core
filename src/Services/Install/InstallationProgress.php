<?php

declare(strict_types=1);

namespace DbCms\Core\Services\Install;

use Closure;
use DbCms\Core\Contracts\Services\InstallationProvisioningServiceInterface;
use DbCms\Core\DTOs\Install\InstallationResultDTO;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Laravel\Passport\ClientRepository;

final class InstallationProgress
{
    /** @return array{step:int,missing:list<string>} */
    public function status(): array
    {
        $state = $this->read('progress');
        if (($state['database'] ?? '') === $this->database() && empty($state['interrupted'])) {
            return ['step' => $state['step'], 'missing' => []];
        }

        // Older installers persisted their connection, but did not record the last step.
        $env = app()->environmentFilePath();
        if (empty($state['interrupted']) && (! is_file($env) || ! preg_match('/^DB_DATABASE=.+/m', (string) file_get_contents($env)))) {
            return ['step' => 1, 'missing' => []];
        }
        try {
            $migrator = app(Migrator::class);
            if (! $migrator->repositoryExists()) {
                return ['step' => empty($state['interrupted']) ? 1 : 3, 'missing' => ['Todavía no existe el historial de migraciones.']];
            }
            $files = $migrator->getMigrationFiles([...$migrator->paths(), database_path('migrations')]);
            $missing = [];
            if (array_diff(array_keys($files), $migrator->getRepository()->getRan()) !== []) {
                $missing[] = 'Hay migraciones pendientes.';
            }
            foreach (['languages', 'markets', 'roles', 'permissions', 'block_components'] as $table) {
                if (! DB::getSchemaBuilder()->hasTable($table) || ! DB::table($table)->exists()) {
                    $missing[] = 'Faltan datos iniciales en '.$table.'.';
                }
            }
            $selected = (array) config('cms.modules', []);
            if ($selected !== [] && (! DB::getSchemaBuilder()->hasTable('cms_modules') || array_diff($selected, DB::table('cms_modules')->where('is_installed', true)->pluck('identifier')->all()) !== [])) {
                $missing[] = 'Faltan módulos de la selección inicial.';
            }
            if (! is_link(public_path('storage'))) {
                $missing[] = 'Falta el enlace al almacenamiento público.';
            }
            if (! is_file(storage_path('oauth-private.key')) || ! is_file(storage_path('oauth-public.key'))) {
                $missing[] = 'Faltan las claves de acceso de la aplicación.';
            }
            if ($missing === []) {
                try {
                    app(ClientRepository::class)->personalAccessClient((string) config('auth.guards.api.provider', 'users'));
                } catch (\RuntimeException) {
                    $missing[] = 'Falta el cliente de acceso personal.';
                }
                if (config('cache.default') !== 'database' || config('queue.default') !== 'database') {
                    $missing[] = 'No se ha confirmado el último paso de configuración de caché y cola.';
                }
            }

            if ($missing === [] && ! empty($state['interrupted'])) {
                $missing[] = 'El intento anterior no confirmó la finalización. Reintenta para completar el aprovisionamiento.';
            }

            return ['step' => $missing === [] ? 4 : 3, 'missing' => $missing];
        } catch (\Exception) {
            return ['step' => isset($state['step']) ? 2 : 1, 'missing' => ['No se ha podido comprobar la base de datos. Revisa la conexión.']];
        }
    }

    /** @template T
     * @param  Closure(): T  $action
     * @return T
     */
    public function exclusive(Closure $action): mixed
    {
        $path = $this->path('progress.lock');
        File::ensureDirectoryExists(dirname($path), 0700);
        if (is_link($path)) {
            throw new \RuntimeException('Lock de instalación inválido.');
        }
        $lock = fopen($path, 'c');
        if (! $lock) {
            throw new \RuntimeException('No se puede bloquear el progreso.');
        }
        try {
            if (! flock($lock, LOCK_EX)) {
                throw new \RuntimeException('No se puede bloquear el progreso.');
            }
            abort_if(is_file(storage_path('installed')), 409, 'La instalación ya ha terminado.');

            return $action();
        } finally {
            fclose($lock);
        }
    }

    public function record(int $step, bool $interrupted = false): void
    {
        $this->write('progress', ['database' => $this->database(), 'step' => $step, 'interrupted' => $interrupted]);
    }

    public function provision(InstallationProvisioningServiceInterface $service, bool $demo): InstallationResultDTO
    {
        return $this->exclusive(function () use ($service, $demo): InstallationResultDTO {
            if ($this->status()['step'] === 4) {
                return new InstallationResultDTO(true, 'Base de datos preparada.');
            }
            $this->record(3, true);
            $result = $service->provision($demo);
            if ($result->success) {
                $this->record(4);
            }

            return $result;
        });
    }

    /** @return array<string,mixed> */
    public function draft(): array
    {
        return $this->read('draft');
    }

    /** @param array<string,mixed> $fields */
    public function saveDraft(array $fields, int $tab, int $revision): int
    {
        return $this->exclusive(function () use ($fields, $tab, $revision): int {
            abort_if(($this->draft()['revision'] ?? 0) !== $revision, 409, 'El borrador cambió en otra pestaña. Recarga para ver la última versión.');
            $this->write('draft', ['fields' => $fields, 'tab' => $tab, 'revision' => $revision + 1]);

            return $revision + 1;
        });
    }

    public function clear(): void
    {
        File::delete([$this->path('draft.json'), $this->path('progress.json')]);
    }

    private function database(): string
    {
        $config = DB::connection()->getConfig();

        return hash('sha256', json_encode([$config['driver'], $config['host'] ?? '', $config['port'] ?? '', $config['database']], JSON_THROW_ON_ERROR));
    }

    /** @return array<string,mixed> */
    private function read(string $type): array
    {
        $path = $this->path($type.'.json');
        if (! is_file($path)) {
            return [];
        }

        return json_decode(Crypt::decryptString(File::get($path)), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @param array<string,mixed> $data */
    private function write(string $type, array $data): void
    {
        $path = $this->path($type.'.json');
        File::ensureDirectoryExists(dirname($path), 0700);
        File::replace($path, Crypt::encryptString(json_encode($data, JSON_THROW_ON_ERROR)), 0600);
    }

    private function path(string $name): string
    {
        return storage_path('app/.dbcms-install/'.$name);
    }
}

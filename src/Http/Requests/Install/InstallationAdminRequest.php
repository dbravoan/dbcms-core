<?php

declare(strict_types=1);

namespace DbCms\Core\Http\Requests\Install;

use DbCms\Core\DTOs\Install\InstallationAdminDTO;
use DbCms\Core\DTOs\Install\LegalCompanyDTO;
use DbCms\Core\Services\Install\BrandRegistry;
use DbCms\Core\Services\Install\InstallationPrivacy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class InstallationAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(BrandRegistry $brands): array
    {
        $rules = ['company' => ['required', 'array'], 'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', 'unique:users,email'], 'password' => ['required', 'string', 'min:8', 'confirmed'], 'site_name' => ['required', 'string', 'max:255'], 'app_url' => ['nullable', 'url:http,https', 'max:2048'], 'admin_path' => ['required', 'string', 'regex:/^[a-zA-Z0-9_\-]+$/'], 'brand' => ['nullable', 'string', Rule::in($brands->brandIdentifiers())], 'front_theme' => ['nullable', 'string', Rule::in($brands->frontThemeIdentifiers())]];
        if ($this->has('privacy')) {
            foreach (LegalCompanyDTO::rules($this->array('company')) as $field => $validation) {
                if (! str_starts_with($field, 'processing')) {
                    $rules['company.'.$field] = $validation;
                }
            }
            $rules += [
                'privacy' => ['array'], 'privacy.contact_use' => ['required', Rule::in(array_keys(InstallationPrivacy::contactBases()))],
                'privacy.mail_provider' => ['nullable', 'string', 'max:255'],
                'privacy.transfer_mode' => ['required', Rule::in(['none', 'documented'])],
                'privacy.transfer_details' => ['required_if:privacy.transfer_mode,documented', 'nullable', 'string', 'max:1000'],
                'privacy.rows' => ['required', 'array:core,forms,executions'],
                'privacy.rows.*' => ['array:purpose,data,legal_basis,transfers,recipients,retention_days'],
                'privacy.rows.*.*' => ['nullable', 'string', 'max:1000'],
            ];
            foreach (array_keys(InstallationPrivacy::presets()) as $owner) {
                $rules['privacy.rows.'.$owner.'.retention_days'] = ['required', 'integer', 'between:1,36500'];
            }
        }

        return $rules;
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            'required' => 'Completa este campo.', 'required_if' => 'Completa este campo para la opción elegida.',
            'email' => 'Introduce una dirección de correo válida.', 'url' => 'Introduce una URL web válida.',
            'confirmed' => 'Las contraseñas deben coincidir.', 'accepted' => 'Confirma que has revisado los datos.',
            'in' => 'Selecciona una opción válida.', 'unique' => 'Ya existe una cuenta con ese correo.',
            'integer' => 'Introduce un número entero.', 'between' => 'Indica entre 1 y 36.500 días.',
            'min' => 'Introduce al menos :min caracteres.', 'max' => 'El límite es de :max caracteres.',
            'size' => 'Usa el código de país de dos letras.', 'regex' => 'Revisa el formato.',
            'string' => 'Introduce texto.', 'array' => 'Revisa los datos de este apartado.', 'boolean' => 'Revisa esta opción.',
        ];
    }

    public function toDto(): InstallationAdminDTO
    {
        $company = $this->array('company');
        if ($this->has('privacy')) {
            $company['processing'] = InstallationPrivacy::processing($this->array('privacy'), $company);
        }

        return new InstallationAdminDTO($this->string('name')->toString(), $this->string('email')->toString(), $this->string('password')->toString(), $this->string('site_name')->toString(), $this->string('admin_path')->toString(), $this->string('brand', (string) config('cms.admin_theme', 'dbcms'))->toString(), $this->string('front_theme', (string) config('cms.theme', 'default-clean'))->toString(), rtrim($this->string('app_url', (string) config('app.url'))->toString(), '/'), LegalCompanyDTO::fromArray($company));
    }
}

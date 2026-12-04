<?php

declare(strict_types=1);

namespace DbCms\Core\Http\Controllers\Install;

use DbCms\Core\Services\Install\InstallationProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

final class InstallationDraftPostController
{
    public function __invoke(Request $request, InstallationProgress $progress): JsonResponse
    {
        $request->validate(['tab' => 'required|integer|between:0,3', 'revision' => 'required|integer|min:0']);
        $fields = $request->only(['name', 'email', 'site_name', 'app_url', 'admin_path', 'brand', 'front_theme']);
        $fields['company'] = Arr::only($request->array('company'), [
            'company_name', 'country', 'contact_email', 'privacy_email', 'activity', 'address', 'tax_id',
            'commercial_activity', 'registry_required', 'commercial_registry', 'dpo_required', 'dpo_contact', 'hosting_provider', 'hosting_country',
        ]);
        $fields['privacy'] = Arr::only($request->array('privacy'), ['transfer_mode', 'transfer_details', 'mail_provider', 'contact_use', 'rows']);
        $rules = ['company.*' => 'nullable|string|max:1000', 'privacy.rows' => 'sometimes|array:core,forms,executions',
            'privacy.rows.*' => 'array:purpose,legal_basis,data,retention_days,recipients,transfers',
            'privacy.rows.*.*' => 'nullable|string|max:1000'];
        foreach (array_keys($fields) as $key) {
            if (! in_array($key, ['company', 'privacy'], true)) {
                $rules[$key] = 'nullable|string|max:2048';
            }
        }
        foreach (['transfer_mode', 'transfer_details', 'mail_provider', 'contact_use'] as $key) {
            $rules['privacy.'.$key] = 'nullable|string|max:1000';
        }
        validator($fields, $rules)->validate();
        $revision = $progress->saveDraft($fields, $request->integer('tab'), $request->integer('revision'));

        return response()->json(['revision' => $revision])->header('Cache-Control', 'no-store');
    }
}

<?php

declare(strict_types=1);

namespace DbCms\Core\Services\Install;

final class InstallationPrivacy
{
    /** @return array<string,array{label:string,purpose:string,data:string,legal_basis:string,retention_days:int}> */
    public static function presets(): array
    {
        return [
            'core' => ['label' => 'Seguridad de la web', 'purpose' => 'Proteger el acceso al panel e investigar errores e incidentes de seguridad.', 'data' => 'Identificadores de cuenta y sesión, operaciones realizadas, fechas y registros técnicos.', 'legal_basis' => 'Interés legítimo del titular en proteger la web y prevenir accesos indebidos.', 'retention_days' => 30],
            'forms' => ['label' => 'Mensajes de contacto', 'purpose' => 'Responder a las consultas recibidas y hacer seguimiento de la conversación.', 'data' => 'Datos de contacto y contenido que la persona envía en el formulario.', 'legal_basis' => 'Interés legítimo en responder a las consultas recibidas.', 'retention_days' => 90],
            'executions' => ['label' => 'Operaciones autorizadas', 'purpose' => 'Ejecutar las operaciones solicitadas y revisar su resultado ante incidencias.', 'data' => 'Identificadores de la operación y de quien la autoriza, fechas, estado y resultado.', 'legal_basis' => 'Interés legítimo del titular en mantener la trazabilidad y seguridad de las operaciones autorizadas.', 'retention_days' => 30],
        ];
    }

    /** @return array<string,string> */
    public static function contactBases(): array
    {
        return ['general' => self::presets()['forms']['legal_basis'], 'quotes' => 'Aplicación de medidas precontractuales solicitadas por la persona interesada.', 'both' => 'Interés legítimo para responder consultas generales y medidas precontractuales para solicitudes de presupuesto.'];
    }

    /** @param array<string,mixed> $privacy
     * @param  array<string,mixed>  $company
     * @return list<array<string,mixed>>
     */
    public static function processing(array $privacy, array $company): array
    {
        $rows = [];
        foreach (self::presets() as $owner => $preset) {
            $input = $privacy['rows'][$owner];
            $recipients = implode(', ', array_filter([$company['company_name'] ?? '', $company['hosting_provider'] ?? '', $owner === 'forms' ? ($privacy['mail_provider'] ?? '') : '']));
            $days = (int) $input['retention_days'];
            $rows[] = [
                'owner' => $owner, 'purpose' => $input['purpose'] ?? $preset['purpose'], 'data' => $input['data'] ?? $preset['data'],
                'legal_basis' => $input['legal_basis'] ?? ($owner === 'forms' ? self::contactBases()[$privacy['contact_use']] : $preset['legal_basis']),
                'retention_days' => $days, 'retention' => 'Conservación de los registros durante '.$days.' días.',
                'recipients' => $input['recipients'] ?? $recipients,
                'transfers' => $input['transfers'] ?? ($privacy['transfer_mode'] === 'none' ? 'No se prevén transferencias internacionales de estos datos.' : $privacy['transfer_details']),
            ];
        }

        return $rows;
    }
}

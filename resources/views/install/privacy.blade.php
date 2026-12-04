<section data-install-step="privacy" x-show="step === 3" class="space-y-4" aria-labelledby="install-privacy-heading">
    <h3 id="install-privacy-heading" tabindex="-1" class="text-lg font-bold text-white">Privacidad y alojamiento</h3>
    <p>Revisa este resumen. Se utilizará para preparar la política de privacidad del sitio.</p>
    <div class="grid gap-3 sm:grid-cols-2">
        @foreach(['hosting_provider' => 'Proveedor de alojamiento', 'hosting_country' => 'País del alojamiento (código ISO, por ejemplo ES)'] as $key => $label)
            <label>{{ $label }}
                <input name="company[{{ $key }}]" required value="{{ $input('company.'.$key) }}" @if($key === 'hosting_country') pattern="[A-Z]{2}" maxlength="2" @else maxlength="255" @endif class="install-input">
            </label>
        @endforeach
        <label>Proveedor de correo, si recibe los mensajes del formulario
            <input name="privacy[mail_provider]" maxlength="255" value="{{ $input('privacy.mail_provider') }}" class="install-input">
        </label>
        <label>¿Para qué se usa el formulario?
            <select name="privacy[contact_use]" x-model="contactUse" class="install-input">
                @foreach(['general' => 'Consultas', 'quotes' => 'Presupuestos', 'both' => 'Consultas y presupuestos'] as $key => $label)
                    <option value="{{ $key }}" @selected($input('privacy.contact_use','general') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <label class="block">¿Tus proveedores tratan estos datos fuera del Espacio Económico Europeo?
        <select required name="privacy[transfer_mode]" x-model="transferMode" class="install-input">
            @foreach(['' => 'Selecciona una respuesta', 'none' => 'No', 'documented' => 'Sí', 'unknown' => 'No lo sé todavía'] as $key => $label)
                <option value="{{ $key }}" @selected($input('privacy.transfer_mode','') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <p x-cloak x-show="transferMode === 'unknown'">Consulta con tus proveedores dónde tratan los datos, incluidas las copias y el soporte. Puedes volver a este borrador cuando lo sepas.</p>
    <label x-show="transferMode === 'documented'" class="block">Destinos y garantías de las transferencias
        <textarea name="privacy[transfer_details]" :required="transferMode === 'documented'" maxlength="1000" class="install-input">{{ $input('privacy.transfer_details') }}</textarea>
    </label>
    @foreach($presets as $owner => $preset)
        <fieldset class="space-y-2 border border-gray-700 rounded p-4">
            <legend>{{ $preset['label'] }}</legend>
            <p>{{ $preset['purpose'] }}</p>
            <label>Conservación automática (días)
                <input class="install-input" type="number" min="1" max="36500" required name="privacy[rows][{{ $owner }}][retention_days]" value="{{ $input('privacy.rows.'.$owner.'.retention_days', $preset['retention_days']) }}">
            </label>
            <details><summary>Personalizar {{ mb_strtolower($preset['label']) }}</summary>
                @foreach(['purpose' => 'Finalidad', 'data' => 'Datos tratados', 'legal_basis' => 'Base jurídica propuesta', 'recipients' => 'Destinatarios', 'transfers' => 'Transferencias'] as $field => $label)
                    <label class="block">{{ $label }}
                        <textarea name="privacy[rows][{{ $owner }}][{{ $field }}]" maxlength="1000" class="install-input"
                            @if($owner === 'forms' && $field === 'legal_basis') :placeholder="contactBases[contactUse]"
                            @elseif($field === 'recipients') :placeholder="recipients('{{ $owner }}')"
                            @elseif($field === 'transfers') :placeholder="transferText()"
                            @endif placeholder="{{ $preset[$field] ?? 'Según los proveedores indicados arriba' }}">{{ $input('privacy.rows.'.$owner.'.'.$field) }}</textarea>
                    </label>
                @endforeach
            </details>
        </fieldset>
    @endforeach
    <label class="block"><input type="checkbox" required name="company[reviewed]" value="1"> He revisado los datos y las propuestas de tratamiento para este sitio.</label>
    @include('install.final-password')
</section>

@php
    $privacyCard = 'p-5 bg-[#121212] rounded-xl border border-gray-800 space-y-4';
    $privacyHeading = 'text-xs font-bold text-[#00FF99] uppercase tracking-wider flex items-center gap-1.5';
    $privacyLabel = 'block text-xs font-bold text-gray-400 uppercase';
    $privacyControl = 'w-full bg-[#181818] border border-gray-700 focus:border-[#00FF99] focus:ring-1 focus:ring-[#00FF99] rounded-lg px-4 py-2 text-white text-sm';
@endphp

<section data-install-step="privacy" x-show="step === 3" class="space-y-4" aria-labelledby="install-privacy-heading">
    <h3 id="install-privacy-heading" tabindex="-1" class="text-lg font-bold text-white">Privacidad y alojamiento</h3>
    <p class="text-sm text-gray-400">Revisa este resumen. Se utilizará para preparar la política de privacidad del sitio.</p>

    <section class="{{ $privacyCard }}" aria-labelledby="install-providers-heading">
        <h4 id="install-providers-heading" class="{{ $privacyHeading }}">
            <i aria-hidden="true" class="fa-solid fa-server"></i> Alojamiento y proveedores
        </h4>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="space-y-1">
                <label for="install-hosting-provider" class="{{ $privacyLabel }}">Proveedor de alojamiento</label>
                <input id="install-hosting-provider" name="company[hosting_provider]" required maxlength="255"
                       value="{{ $input('company.hosting_provider') }}" class="{{ $privacyControl }}">
            </div>
            <div class="space-y-1">
                <label for="install-hosting-country" class="{{ $privacyLabel }}">País del alojamiento</label>
                <input id="install-hosting-country" name="company[hosting_country]" required pattern="[A-Z]{2}" maxlength="2"
                       aria-describedby="install-hosting-country-hint" value="{{ $input('company.hosting_country') }}" class="{{ $privacyControl }}">
                <p id="install-hosting-country-hint" class="text-xs text-gray-400">Código de dos letras, por ejemplo ES.</p>
            </div>
            <div class="space-y-1">
                <label for="install-mail-provider" class="{{ $privacyLabel }}">Proveedor de correo</label>
                <input id="install-mail-provider" name="privacy[mail_provider]" maxlength="255" aria-describedby="install-mail-hint"
                       value="{{ $input('privacy.mail_provider') }}" class="{{ $privacyControl }}">
                <p id="install-mail-hint" class="text-xs text-gray-400">Solo si recibe los mensajes del formulario.</p>
            </div>
            <div class="space-y-1">
                <label for="install-contact-use" class="{{ $privacyLabel }}">Uso del formulario</label>
                <select id="install-contact-use" name="privacy[contact_use]" x-model="contactUse" class="{{ $privacyControl }}">
                    @foreach(['general' => 'Consultas', 'quotes' => 'Presupuestos', 'both' => 'Consultas y presupuestos'] as $key => $label)
                        <option value="{{ $key }}" @selected($input('privacy.contact_use', 'general') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="space-y-1">
            <label for="install-transfer-mode" class="{{ $privacyLabel }}">¿Tus proveedores tratan estos datos fuera del Espacio Económico Europeo?</label>
            <select id="install-transfer-mode" required name="privacy[transfer_mode]" x-model="transferMode" class="{{ $privacyControl }}">
                @foreach(['' => 'Selecciona una respuesta', 'none' => 'No', 'documented' => 'Sí', 'unknown' => 'No lo sé todavía'] as $key => $label)
                    <option value="{{ $key }}" @selected($input('privacy.transfer_mode', '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <p x-cloak x-show="transferMode === 'unknown'" class="text-xs text-gray-400">Consulta con tus proveedores dónde tratan los datos, incluidas las copias y el soporte. Puedes volver a este borrador cuando lo sepas.</p>
        </div>
        <div x-show="transferMode === 'documented'" class="space-y-1">
            <label for="install-transfer-details" class="{{ $privacyLabel }}">Destinos y garantías de las transferencias</label>
            <textarea id="install-transfer-details" name="privacy[transfer_details]" :required="transferMode === 'documented'"
                      maxlength="1000" rows="3" class="{{ $privacyControl }}">{{ $input('privacy.transfer_details') }}</textarea>
        </div>
    </section>

    <section class="{{ $privacyCard }}" aria-labelledby="install-processing-heading">
        <h4 id="install-processing-heading" class="{{ $privacyHeading }}">
            <i aria-hidden="true" class="fa-solid fa-shield-halved"></i> Tratamientos y conservación
        </h4>
        @foreach($presets as $owner => $preset)
            <div role="group" aria-labelledby="install-{{ $owner }}-heading" class="space-y-3 {{ $loop->first ? '' : 'border-t border-gray-800 pt-4' }}">
                <div class="grid grid-cols-1 sm:grid-cols-[minmax(0,1fr)_10rem] gap-3 sm:gap-4">
                    <div class="space-y-1">
                        <h5 id="install-{{ $owner }}-heading" class="text-sm font-bold text-white">{{ $preset['label'] }}</h5>
                        <p class="text-xs text-gray-400 leading-relaxed">{{ $preset['purpose'] }}</p>
                    </div>
                    <div class="space-y-1">
                        <label for="install-days-{{ $owner }}" class="{{ $privacyLabel }}">Conservación (días)</label>
                        <input id="install-days-{{ $owner }}" class="{{ $privacyControl }}" type="number" min="1" max="36500" required
                               name="privacy[rows][{{ $owner }}][retention_days]" value="{{ $input('privacy.rows.'.$owner.'.retention_days', $preset['retention_days']) }}">
                    </div>
                </div>
                <details class="space-y-3">
                    <summary class="cursor-pointer text-sm font-bold text-gray-300">Personalizar {{ mb_strtolower($preset['label']) }}</summary>
                    @foreach(['purpose' => 'Finalidad', 'data' => 'Datos tratados', 'legal_basis' => 'Base jurídica propuesta', 'recipients' => 'Destinatarios', 'transfers' => 'Transferencias'] as $field => $label)
                        <div class="space-y-1">
                            <label for="install-{{ $owner }}-{{ $field }}" class="{{ $privacyLabel }}">{{ $label }}</label>
                            <textarea id="install-{{ $owner }}-{{ $field }}" name="privacy[rows][{{ $owner }}][{{ $field }}]" maxlength="1000" rows="3"
                                class="{{ $privacyControl }} placeholder:text-gray-400"
                                @if($owner === 'forms' && $field === 'legal_basis') :placeholder="contactBases[contactUse]"
                                @elseif($field === 'recipients') :placeholder="recipients('{{ $owner }}')"
                                @elseif($field === 'transfers') :placeholder="transferText()"
                                @endif placeholder="{{ $preset[$field] ?? 'Según los proveedores indicados arriba' }}">{{ $input('privacy.rows.'.$owner.'.'.$field) }}</textarea>
                        </div>
                    @endforeach
                </details>
            </div>
        @endforeach
        <label class="flex items-start gap-2 border-t border-gray-800 pt-4 text-sm">
            <input type="checkbox" required name="company[reviewed]" value="1" class="mt-1 shrink-0">
            He revisado los datos y las propuestas de tratamiento para este sitio.
        </label>
    </section>
    @include('install.final-password')
</section>

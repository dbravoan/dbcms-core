@if(captcha_available())
    @php
        $ui = \DbCms\Core\Forms\FormUi::classes($variant ?? 'cyber');
        $service = app(\DbCms\Core\Captcha\Services\CaptchaService::class);
        $challenge = $service->challenge();
        $captchaLabel = isset($field) && $field instanceof \DbCms\Core\Forms\FieldSchema
            ? $field->label()
            : __('Verificación de Seguridad Captcha');
        $nonce = $cspNonce ?? '';
        $captchaAction = $captchaAction ?? 'submit';
        $answerId = 'cms-captcha-'.\Illuminate\Support\Str::random(10);
        $external = app(\DbCms\Core\Services\Privacy\LegalPageService::class)->canCollect('captcha', true) ? $challenge['provider'] : null;
        $errorKeys = ['captcha_response', 'g-recaptcha-response', 'cf-turnstile-response'];
    @endphp

    <div class="{{ trim(($wrapperClass ?? '').' space-y-1') }}">
        <label for="{{ $answerId }}" class="{{ $ui['label'] }}">
            {{ $captchaLabel }}
            <span class="{{ $ui['star'] }}">*</span>
        </label>

        {{-- Internal math challenge (SVG + signed token) --}}
        @if($challenge['internal'] !== null)
            <div class="flex items-center space-x-3">
                <div class="shrink-0">
                    {!! $challenge['internal']['svg'] !!}
                </div>
                <input type="hidden" name="_captcha_token" value="{{ $challenge['internal']['token'] }}">
                <input type="text"
                       name="captcha_response"
                       id="{{ $answerId }}"
                       inputmode="numeric"
                       @required($external === null)
                       placeholder="{{ __('Resultado...') }}"
                       autocomplete="off"
                       class="{{ $ui['input'] }}">
            </div>
        @endif

        @if($external !== null)
        <div data-cms-consent="external">
            <p data-consent-placeholder>{{ __('legal.captcha_fallback') }} <button type="button" data-dispatch="open-cookie-settings">{{ __('legal.settings') }}</button></p>
            <template>
        @if($external === 'recaptcha')
            <input type="hidden" name="g-recaptcha-response" data-cms-recaptcha="{{ $captchaAction }}">
            <script src="https://www.google.com/recaptcha/api.js?render={{ rawurlencode($challenge['site_key']) }}" data-cms-recaptcha-key="{{ $challenge['site_key'] }}" nonce="{{ $nonce }}" async defer></script>
        @endif

        {{-- Cloudflare Turnstile (managed widget) --}}
        @if($external === 'turnstile')
            <div class="cf-turnstile"
                 data-sitekey="{{ $challenge['site_key'] }}"
                 data-response-field-name="cf-turnstile-response"></div>
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" nonce="{{ $nonce }}" async defer></script>
        @endif

            </template>
        </div>
        @endif

        @foreach($errorKeys as $errorKey)
            @if(isset($errors) && $errors->has($errorKey))
                <p class="{{ $ui['error'] }}">{{ $errors->first($errorKey) }}</p>
                @break
            @endif
        @endforeach
    </div>
@endif

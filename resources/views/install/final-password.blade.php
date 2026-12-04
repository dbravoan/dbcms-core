<section class="{{ $privacyCard }}" aria-labelledby="install-password-heading">
    <h4 id="install-password-heading" class="{{ $privacyHeading }}">
        <i aria-hidden="true" class="fa-solid fa-key"></i> Contraseña para finalizar la instalación
    </h4>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="space-y-1">
            <label class="block text-xs font-mono font-bold text-gray-400 uppercase" for="install-admin-password">Contraseña</label>
            <input type="password" id="install-admin-password" autocomplete="new-password" name="password" required minlength="8"
                   class="w-full bg-[#181818] border border-gray-700 focus:border-[#00FF99] focus:ring-1 focus:ring-[#00FF99] rounded-lg px-4 py-2 text-white font-mono text-sm"
                   placeholder="Mínimo 8 caracteres">
        </div>

        <div class="space-y-1">
            <label class="block text-xs font-mono font-bold text-gray-400 uppercase" for="install-admin-confirmation">Confirmar Contraseña</label>
            <input type="password" id="install-admin-confirmation" autocomplete="new-password" name="password_confirmation" required minlength="8"
                   class="w-full bg-[#181818] border border-gray-700 focus:border-[#00FF99] focus:ring-1 focus:ring-[#00FF99] rounded-lg px-4 py-2 text-white font-mono text-sm"
                   placeholder="Repite la contraseña">
        </div>
    </div>
</section>

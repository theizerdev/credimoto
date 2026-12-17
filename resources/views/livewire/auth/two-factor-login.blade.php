<div>
    <div class="mb-6">
        <span class="badge bg-label-primary rounded-pill mb-3">
            <i class="ri ri-shield-keyhole-line me-1"></i> Autenticación 2FA
        </span>
        <h4 class="mb-1 fw-bold">{{ __('auth_ui.two_factor_title') }}</h4>
        <p class="mb-0 text-body-secondary">
            {{ __('auth_ui.two_factor_subtitle') }}
        </p>
    </div>

    @if (session()->has('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form wire:submit.prevent="verifyCode" id="twoFactorForm" class="mb-5">
        <input type="hidden" wire:model="latitude" id="latitude">
        <input type="hidden" wire:model="longitude" id="longitude">

        <div class="mb-5">
            <div class="form-floating form-floating-outline">
                <input
                    type="text"
                    class="form-control text-center fw-bold fs-4"
                    id="code"
                    name="code"
                    wire:model="code"
                    placeholder="{{ __('auth_ui.two_factor_code') }}"
                    autofocus
                    maxlength="6"
                    inputmode="numeric"
                    pattern="[0-9]*" />
                <label for="code">{{ __('auth_ui.two_factor_code') }}</label>
            </div>
        </div>

        <button class="btn btn-primary d-grid w-100 waves-effect waves-light" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="verifyCode">{{ __('auth_ui.verify_2fa') }}</span>
            <span wire:loading wire:target="verifyCode" class="d-inline-flex align-items-center justify-content-center gap-2">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Verificando...
            </span>
        </button>
    </form>

    <div class="text-center">
        <a href="{{ route('login') }}" class="d-inline-flex align-items-center justify-content-center gap-1 fw-medium text-primary">
            <i class="icon-base ri ri-arrow-left-s-line"></i>
            {{ __('auth_ui.back_to_login') }}
        </a>
    </div>

    @push('scripts')
    <script>
        document.addEventListener('livewire:initialized', () => {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        @this.latitude = position.coords.latitude;
                        @this.longitude = position.coords.longitude;
                    },
                    (error) => {
                        @this.dispatch('setError', { error: error.message });
                    }
                );
            }

            const codeInput = document.getElementById('code');
            if (codeInput) {
                codeInput.addEventListener('input', function() {
                    this.value = this.value.replace(/[^0-9]/g, '');
                    if (this.value.length === 6) {
                        @this.verifyCode();
                    }
                });
                if (!codeInput.value) {
                    codeInput.focus();
                }
            }
        });
    </script>
    @endpush
</div>

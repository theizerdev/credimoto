<div>
    <div class="mb-6">
        <span class="badge bg-label-success rounded-pill mb-3">
            <i class="ri ri-whatsapp-line me-1"></i> Verificación de seguridad
        </span>
        <h4 class="mb-1 fw-bold">Verificación en dos pasos</h4>
        <p class="mb-0 text-body-secondary">
            Enviamos un código de verificación a tu WhatsApp.
            @php
                $telefono = optional(Auth::user()->cliente)->telefono;
                $digits = preg_replace('/\D+/', '', $telefono ?? '');
                $mask = $digits ? '*****' . substr($digits, -4) : 'N/A';
            @endphp
            <span class="d-block mt-1 fw-semibold text-heading">{{ $mask }}</span>
        </p>
    </div>

    @if (session('resent'))
        <div class="alert alert-success mb-4" role="alert">
            {{ session('resent') }}
        </div>
    @endif

    <form wire:submit="verifyCode" class="mb-4">
        <div class="mb-5">
            <label class="form-label fw-medium">{{ __('auth_ui.verification_code') }}</label>
            <div class="d-flex justify-content-between align-items-center gap-2">
                @for ($i = 0; $i < 6; $i++)
                    <input
                        type="text"
                        class="form-control text-center fw-bold @if($hasError('code')) is-invalid @endif"
                        maxlength="1"
                        inputmode="numeric"
                        pattern="[0-9]*"
                        wire:model="codeInputs.{{ $i }}"
                        wire:key="code-input-{{ $i }}"
                        style="flex: 1; min-width: 40px; max-width: 52px; height: 3.1rem; font-size: 1.4rem;"
                        x-data
                        x-init="
                            $watch('$wire.codeInputs.{{ $i }}', value => {
                                if (value && value.length === 1 && {{ $i }} < 5) {
                                    $nextTick(() => {
                                        $el.nextElementSibling && $el.nextElementSibling.focus();
                                    });
                                }
                            });
                        "
                    />
                @endfor
            </div>
            @if($hasError('code'))
                <div class="invalid-feedback d-block">{{ $getError('code') }}</div>
            @endif
        </div>

        <button class="btn btn-primary d-grid w-100 waves-effect waves-light" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="verifyCode">{{ __('auth_ui.verify_button') }}</span>
            <span wire:loading wire:target="verifyCode" class="d-inline-flex align-items-center justify-content-center gap-2">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Verificando...
            </span>
        </button>
    </form>

    <form wire:submit="sendCode" class="mb-5">
        @if($canResend)
            <button class="btn btn-outline-primary d-grid w-100 waves-effect" type="submit">
                Reenviar código
            </button>
        @else
            <button class="btn btn-outline-secondary d-grid w-100" type="button" disabled>
                Reenviar código ({{ floor($resendCountdown / 60) }}:{{ str_pad($resendCountdown % 60, 2, '0', STR_PAD_LEFT) }})
            </button>
        @endif
    </form>

    <div class="text-center">
        <a href="{{ route('logout') }}"
           onclick="event.preventDefault(); document.getElementById('logout-form').submit();"
           class="d-inline-flex align-items-center justify-content-center gap-1 fw-medium text-primary">
            <i class="icon-base ri ri-arrow-left-s-line"></i>
            {{ __('auth_ui.logout') }}
        </a>
        <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
            @csrf
        </form>
    </div>
</div>

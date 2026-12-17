<div>
    <div class="mb-6">
        <span class="badge bg-label-warning rounded-pill mb-3">
            <i class="ri ri-lock-unlock-line me-1"></i> Recuperación de acceso
        </span>
        <h4 class="mb-1 fw-bold">{{ __('auth_ui.forgot_password_title') }}</h4>
        <p class="mb-0 text-body-secondary">
            {{ __('auth_ui.forgot_password_subtitle') }}
        </p>
    </div>

    @if (session()->has('status'))
        <div class="alert alert-success mb-4" role="alert">
            {{ session('status') }}
        </div>
    @endif

    @if ($successMessage)
        <div class="alert alert-success mb-4" role="alert">
            {{ $successMessage }}
        </div>
    @endif

    <form wire:submit="sendResetLink" class="mb-5">
        <div class="form-floating form-floating-outline mb-5">
            <input
                type="text"
                class="form-control @if($hasError('email')) is-invalid @endif"
                id="email"
                name="email"
                wire:model="email"
                placeholder="{{ __('auth_ui.email') }}"
                autofocus />
            <label for="email">{{ __('auth_ui.email') }}</label>
            @if($hasError('email'))
                <div class="invalid-feedback d-block">{{ $getError('email') }}</div>
            @endif
        </div>

        <button class="btn btn-primary d-grid w-100 waves-effect waves-light" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="sendResetLink">
                {{ __('auth_ui.send_reset_link') }}
            </span>
            <span wire:loading wire:target="sendResetLink" class="d-inline-flex align-items-center justify-content-center gap-2">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Enviando...
            </span>
        </button>
    </form>

    <div class="text-center">
        <a href="{{ route('login') }}" class="d-inline-flex align-items-center justify-content-center gap-1 fw-medium text-primary">
            <i class="icon-base ri ri-arrow-left-s-line"></i>
            {{ __('auth_ui.back_to_login') }}
        </a>
    </div>
</div>

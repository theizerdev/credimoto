<div>
    <div class="mb-6">
        <span class="badge bg-label-primary rounded-pill mb-3">
            <i class="ri ri-key-2-line me-1"></i> Nueva contraseña
        </span>
        <h4 class="mb-1 fw-bold">{{ __('auth_ui.reset_password_title') }}</h4>
        <p class="mb-0 text-body-secondary">
            {{ __('auth_ui.reset_password_subtitle') }} <span class="fw-semibold text-heading">{{ $email }}</span>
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

    <form wire:submit="resetPassword" class="mb-5">
        @csrf
        <input type="hidden" wire:model="token">

        <div class="form-floating form-floating-outline mb-5">
            <input
                type="email"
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

        <div class="mb-5">
            <div class="form-password-toggle">
                <div class="input-group input-group-merge">
                    <div class="form-floating form-floating-outline">
                        <input
                            type="password"
                            id="password"
                            class="form-control @if($hasError('password')) is-invalid @endif"
                            name="password"
                            wire:model="password"
                            placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                            aria-describedby="password" />
                        <label for="password">{{ __('auth_ui.new_password') }}</label>
                    </div>
                    <span class="input-group-text cursor-pointer">
                        <i class="icon-base ri ri-eye-off-line icon-20px"></i>
                    </span>
                </div>
                @if($hasError('password'))
                    <div class="invalid-feedback d-block">{{ $getError('password') }}</div>
                @endif
            </div>
        </div>

        <div class="mb-5">
            <div class="form-password-toggle">
                <div class="input-group input-group-merge">
                    <div class="form-floating form-floating-outline">
                        <input
                            type="password"
                            id="password_confirmation"
                            class="form-control @if($hasError('password_confirmation')) is-invalid @endif"
                            name="password_confirmation"
                            wire:model="password_confirmation"
                            placeholder="&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;&#xb7;"
                            aria-describedby="password_confirmation" />
                        <label for="password_confirmation">{{ __('auth_ui.confirm_password') }}</label>
                    </div>
                    <span class="input-group-text cursor-pointer">
                        <i class="icon-base ri ri-eye-off-line icon-20px"></i>
                    </span>
                </div>
                @if($hasError('password_confirmation'))
                    <div class="invalid-feedback d-block">{{ $getError('password_confirmation') }}</div>
                @endif
            </div>
        </div>

        <button class="btn btn-primary d-grid w-100 waves-effect waves-light" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="resetPassword">
                {{ __('auth_ui.reset_button') }}
            </span>
            <span wire:loading wire:target="resetPassword" class="d-inline-flex align-items-center justify-content-center gap-2">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Guardando...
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

<div>
    <div class="mb-6">
        <span class="badge bg-label-primary rounded-pill mb-3">
            <i class="ri ri-admin-line me-1"></i> Panel Administrativo
        </span>
        <h4 class="mb-1 fw-bold">¡Bienvenido de nuevo!</h4>
        <p class="mb-0 text-body-secondary">
            Ingresa tus credenciales para gestionar motos, contratos y pagos.
        </p>
    </div>

    @if (session()->has('status'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form wire:submit.prevent="authenticate" id="loginForm">
        <input type="hidden" wire:model="latitude" id="latitude">
        <input type="hidden" wire:model="longitude" id="longitude">

        <div class="form-floating form-floating-outline mb-5">
            <input
                type="text"
                class="form-control @if($hasError('email')) is-invalid @endif"
                id="email"
                name="email"
                wire:model="email"
                placeholder="Ingresa tu usuario o correo"
                autocomplete="username"
                autofocus />
            <label for="email">
                {{ config('app.locale') == 'es' ? 'Usuario o Correo Electrónico' : 'Username or Email' }}
            </label>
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
                            autocomplete="current-password"
                            aria-describedby="password" />
                        <label for="password">{{ __('auth_ui.password') }}</label>
                    </div>
                    <span class="input-group-text cursor-pointer" title="Mostrar / ocultar contraseña">
                        <i class="icon-base ri ri-eye-off-line icon-20px"></i>
                    </span>
                </div>
                @if($hasError('password'))
                    <div class="invalid-feedback d-block">{{ $getError('password') }}</div>
                @endif
            </div>
        </div>

        <div class="mb-5 d-flex justify-content-between flex-wrap gap-2">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="remember-me" wire:model="remember" />
                <label class="form-check-label" for="remember-me">
                    {{ __('auth_ui.remember_me') }}
                </label>
            </div>
            <a href="{{ route('password.request') }}" class="text-primary small fw-medium">
                {{ __('auth_ui.forgot_password') }}
            </a>
        </div>

        <button
            class="btn btn-primary d-grid w-100 waves-effect waves-light"
            type="submit"
            wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="authenticate" class="d-inline-flex align-items-center justify-content-center gap-2">
                <i class="ri ri-login-box-line"></i>
                {{ __('auth_ui.login_button') }}
            </span>
            <span wire:loading wire:target="authenticate" class="d-inline-flex align-items-center justify-content-center gap-2">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Verificando...
            </span>
        </button>
    </form>

    <div class="mt-5 p-3 rounded-3 bg-lighter d-flex align-items-start gap-2">
        <i class="ri ri-information-line text-primary ri-18px mt-1"></i>
        <small class="text-body-secondary">
            Acceso exclusivo para personal autorizado. Si no tienes cuenta, solicítala a un administrador.
        </small>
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
                        @this.dispatch('setError', {
                            message: error.message
                        });
                    }
                );
            }
        });
    </script>
    @endpush
</div>

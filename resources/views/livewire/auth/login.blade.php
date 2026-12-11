<div class="min-vh-100 d-flex align-items-center justify-content-center p-3"
     style="background: #f8fafc;">
    <div class="w-100" style="max-width: 410px;">
        <div class="mb-3">
            <a href="{{ route('tienda.index') }}" class="text-decoration-none d-inline-flex align-items-center gap-1 small fw-medium text-secondary">
                <i class="ri ri-arrow-left-line"></i> Volver a la Tienda
            </a>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-sm-5">
                <!-- Brand -->
                <div class="text-center mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white mb-2" style="width: 44px; height: 44px;">
                        <i class="ri ri-motorbike-line ri-22px"></i>
                    </span>
                    <h5 class="fw-bold text-dark mb-0">CrediMoto</h5>
                    <small class="text-muted">Iniciar sesión</small>
                </div>

                <form wire:submit.prevent="authenticate" id="loginForm">
                    <input type="hidden" wire:model="latitude" id="latitude">
                    <input type="hidden" wire:model="longitude" id="longitude">

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold text-dark">Usuario o Correo</label>
                        <input
                            type="text"
                            class="form-control @if($hasError('email')) is-invalid @endif"
                            id="email"
                            name="email"
                            wire:model="email"
                            placeholder="Usuario o correo electrónico"
                            autofocus />
                        @if($hasError('email'))
                            <div class="invalid-feedback d-block">{{ $getError('email') }}</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="password" class="form-label small fw-semibold text-dark mb-0">
                                {{ __('auth_ui.password') }}
                            </label>
                            <a href="{{ route('password.request') }}" class="small text-primary text-decoration-none">
                                ¿La olvidaste?
                            </a>
                        </div>
                        <div class="form-password-toggle">
                            <div class="input-group input-group-merge">
                                <input
                                    type="password"
                                    id="password"
                                    class="form-control @if($hasError('password')) is-invalid @endif"
                                    name="password"
                                    wire:model="password"
                                    placeholder="••••••••"
                                    aria-describedby="password" />
                                <span class="input-group-text cursor-pointer">
                                    <i class="icon-base ri ri-eye-off-line icon-18px"></i>
                                </span>
                            </div>
                            @if($hasError('password'))
                                <div class="invalid-feedback d-block">{{ $getError('password') }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="mb-4 form-check">
                        <input class="form-check-input" type="checkbox" id="remember-me" wire:model="remember" />
                        <label class="form-check-label small text-muted" for="remember-me">
                            {{ __('auth_ui.remember_me') }}
                        </label>
                    </div>

                    <button class="btn btn-primary w-100 fw-semibold" type="submit" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="authenticate">
                            {{ __('auth_ui.login_button') }}
                        </span>
                        <span wire:loading wire:target="authenticate">
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            Ingresando...
                        </span>
                    </button>
                </form>

                <div class="text-center mt-4 pt-3 border-top">
                    <span class="small text-muted">¿No tienes cuenta?</span>
                    <a href="{{ route('register') }}" class="small fw-semibold text-primary text-decoration-none ms-1">
                        Regístrate
                    </a>
                </div>
            </div>
        </div>
    </div>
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

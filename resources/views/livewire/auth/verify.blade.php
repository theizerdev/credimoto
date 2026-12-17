<div>
    <div class="mb-6">
        <span class="badge bg-label-info rounded-pill mb-3">
            <i class="ri ri-mail-check-line me-1"></i> Verificación de correo
        </span>
        <h4 class="mb-1 fw-bold">Verifica tu correo electrónico</h4>
        <p class="mb-0 text-body-secondary">
            Enviamos un enlace de activación a <span class="fw-semibold text-heading">{{ Auth::user()->email }}</span>.
            Sigue el enlace para continuar.
        </p>
    </div>

    @if (session('resent'))
        <div class="alert alert-success mb-4" role="alert">
            {{ session('resent') }}
        </div>
    @endif

    <form wire:submit="resend" class="mb-5">
        <button class="btn btn-primary d-grid w-100 waves-effect waves-light" type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="resend">Reenviar enlace de verificación</span>
            <span wire:loading wire:target="resend" class="d-inline-flex align-items-center justify-content-center gap-2">
                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                Enviando...
            </span>
        </button>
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

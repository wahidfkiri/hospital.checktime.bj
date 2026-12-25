{{-- Barre de navigation basse (téléphones et tablettes). Le menu complet reste la barre latérale. --}}
@auth
@php
    $user = auth()->user();
    $isAdmin = $user->hasRole('super-admin');
    $hasMenu = true;

    // [route, motif de l'onglet actif, icône, libellé, visible]
    if ($user->hasRole('employee')) {
        // Espace du personnel : ces cinq écrans le couvrent en entier, sans menu.
        $hasMenu = false;
        $tabs = [
            ['espace.dashboard', 'espace.dashboard', 'bi-house-door', 'Accueil', true],
            ['espace.planning', 'espace.planning', 'bi-calendar-week', 'Planning', true],
            ['espace.presence', 'espace.presence', 'bi-fingerprint', 'Pointages', true],
            ['espace.honoraires', 'espace.honoraires', 'bi-cash-coin', 'Honoraires', true],
            ['espace.demandes', 'espace.demandes', 'bi-envelope-paper', 'Demandes', true],
        ];
    } elseif ($isAdmin && !\App\Support\CurrentClient::get()) {
        // Super-admin n'ayant pas encore choisi d'établissement.
        $tabs = [['admin.clients.index', 'admin.clients.*', 'bi-hospital', 'Clients', true]];
    } else {
        // Pointages, plannings et honoraires sont réservés à l'administrateur du client.
        $isManager = $isAdmin || $user->hasRole('client');
        $tabs = [
            ['dashboard', 'dashboard', 'bi-house-door', 'Accueil', true],
            ['admin.daily-attendance.index', 'admin.daily-attendance.*', 'bi-fingerprint', 'Pointages', $isManager && $user->can('menu.daily-attendance')],
            ['employee-schedules.index', 'employee-schedules.*', 'bi-calendar-week', 'Plannings', $isManager && $user->can('menu.employee-schedules')],
            ['honoraires.runs.index', 'honoraires.runs.*', 'bi-cash-coin', 'Honoraires', $isManager && $user->can('honoraire.runs.view')],
            ['leaves.index', 'leaves.*', 'bi-calendar-check', 'Congés', !$isManager && $user->can('menu.leaves')],
            ['authorizations.employee-permissions.index', 'authorizations.employee-permissions.*', 'bi-clipboard-check', 'Permissions', !$isManager && $user->can('menu.employee-permissions')],
        ];
    }
@endphp
<nav class="mobile-nav" aria-label="Navigation principale">
    @foreach (array_filter($tabs, fn ($tab) => $tab[4]) as [$route, $pattern, $icon, $label])
        @php $current = request()->routeIs($pattern); @endphp
        <a href="{{ route($route) }}" @class(['active' => $current]) @if($current) aria-current="page" @endif>
            <i class="bi {{ $icon }}" aria-hidden="true"></i>
            <span>{{ $label }}</span>
        </a>
    @endforeach
    @if ($hasMenu)
        <button type="button" data-open-menu>
            <i class="bi bi-list" aria-hidden="true"></i>
            <span>Menu</span>
        </button>
    @endif
</nav>
@endauth

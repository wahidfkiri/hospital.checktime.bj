{{--
    Gabarit de l'espace du personnel.
    Volontairement distinct de layouts.app : un employé ne doit jamais voir
    la navigation d'administration.
--}}
<!doctype html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Mon espace — Presencia</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/compiled/css/app.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        body { background-color: #f4f6f8; }

        .espace-header {
            background-color: #34495e;
            color: #fff;
            padding: 14px 0;
        }

        .espace-nav .nav-link {
            color: #2c3e50;
            border-radius: 6px;
            padding: 8px 14px;
        }

        .espace-nav .nav-link.active {
            background-color: #34495e;
            color: #fff;
        }

        .invalid-feedback { display: block; }
    </style>
    <x-pwa-head />
</head>
<body>
<x-pwa-splash />

<div class="espace-header">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <div style="font-size:12px; text-transform:uppercase; letter-spacing:1px; opacity:.8;">
                {{ $client?->raison_sociale ?? 'Presencia' }}
            </div>
            <div style="font-size:18px; font-weight:bold;">
                {{ trim($employee->first_name . ' ' . ($employee->last_name ?? '')) }}
                @if($employee->position)
                    <span style="font-size:13px; font-weight:normal; opacity:.85;">
                        — {{ $employee->position->name }}
                    </span>
                @endif
            </div>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-light">
                <i class="bi bi-box-arrow-right me-1"></i> Se déconnecter
            </button>
        </form>
    </div>
</div>

<div class="container py-4 app-content">
    <ul class="nav espace-nav mb-4 gap-1">
        @foreach([
            'espace.dashboard' => ['Accueil', 'bi-house'],
            'espace.planning' => ['Mon planning', 'bi-calendar-week'],
            'espace.presence' => ['Mes pointages', 'bi-clock-history'],
            'espace.honoraires' => ['Mes honoraires', 'bi-cash-coin'],
            'espace.demandes' => ['Mes demandes', 'bi-envelope-paper'],
        ] as $route => [$label, $icon])
            <li class="nav-item">
                <a class="nav-link @if(request()->routeIs($route)) active @endif" href="{{ route($route) }}">
                    <i class="bi {{ $icon }} me-1"></i> {{ $label }}
                </a>
            </li>
        @endforeach
    </ul>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @yield('content')
</div>
<x-mobile-nav />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="{{ asset('assets/compiled/js/app.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@yield('scripts')
</body>
</html>

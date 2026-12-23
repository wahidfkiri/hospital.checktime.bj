<div id="sidebar">
  <div class="sidebar-wrapper active">
    <div class="sidebar-header position-relative">
      <div class="d-flex justify-content-center align-items-center">
        <div class="logo">
          <a href="{{route('dashboard')}}">
            <img src="{{asset('presencia.png')}}" alt="Logo" srcset="" style=" height: 100px;">
          </a>
        </div>
        <div class="sidebar-toggler x">
          <a href="#" class="sidebar-hide d-xl-none d-block"><i class="bi bi-x bi-middle"></i></a>
        </div>
      </div>
    </div>
    <div class="sidebar-menu">
      <ul class="menu">
        {{-- Contexte de travail du super-admin --}}
        @role('super-admin')
          @php($contextClient = \App\Support\CurrentClient::get())
          <li class="sidebar-item">
            <a href="{{ route('admin.clients.index') }}" class="sidebar-link">
              <i class="bi bi-building-gear"></i>
              <span>
                Administration
                @if($contextClient)
                  <br><small class="text-success">{{ $contextClient->raison_sociale }}</small>
                @else
                  <br><small class="text-warning">aucun client sélectionné</small>
                @endif
              </span>
            </a>
          </li>
        @endrole

        <li class="sidebar-title">Menu</li>

        <!-- Tableau de bord -->
        <li class="sidebar-item @if(request()->routeIs('dashboard')) active @endif">
          <a href="{{route('dashboard')}}" class="sidebar-link">
            <i class="bi bi-grid-fill"></i>
            <span>Tableau de bord</span>
          </a>
        </li>

        @canany(['menu.employees','menu.departments','menu.areas'])
        <!-- Gestion des Employés -->
        <li class="sidebar-item has-sub @if(request()->routeIs('employees.*') || request()->routeIs('departments.*') || request()->routeIs('areas.*')) active @endif">
          <a href="#" class="sidebar-link">
            <i class="bi bi-people-fill"></i>
            <span>Gestion des <br>Employés</span>
          </a>
          <ul class="submenu @if(request()->routeIs('employees.*') || request()->routeIs('departments.*') || request()->routeIs('areas.*')) active @endif">
            <li class="submenu-item @if(request()->routeIs('employees.*')) active @endif">
              <a href="{{route('employees.index')}}">
                <i class="bi bi-list-ul"></i>
                <span>Liste des employés</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('departments.*')) active @endif">
              <a href="{{route('departments.index')}}">
                <i class="bi bi-building"></i>
                <span>Départements</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('areas.*')) active @endif">
              <a href="{{route('areas.index')}}">
                <i class="bi bi-geo-alt"></i>
                <span>Zones</span>
              </a>
            </li>
          </ul>
        </li>

        @endcanany
        <!-- Référentiels des honoraires -->
        @can('honoraire.referentiels.view')
        <li class="sidebar-item has-sub @if(request()->routeIs('honoraires.banks.*') || request()->routeIs('honoraires.specialities.*') || request()->routeIs('honoraires.staff-profiles.*') || request()->routeIs('honoraires.occupation-types.*') || request()->routeIs('honoraires.rates.*') || request()->routeIs('honoraires.positions.*')) active @endif">
          <a href="#" class="sidebar-link">
            <i class="bi bi-journal-bookmark-fill"></i>
            <span>Référentiels</span>
          </a>
          <ul class="submenu @if(request()->routeIs('honoraires.banks.*') || request()->routeIs('honoraires.specialities.*') || request()->routeIs('honoraires.staff-profiles.*') || request()->routeIs('honoraires.occupation-types.*') || request()->routeIs('honoraires.rates.*') || request()->routeIs('honoraires.positions.*')) active @endif">
            <li class="submenu-item @if(request()->routeIs('honoraires.banks.*')) active @endif">
              <a href="{{route('honoraires.banks.index')}}">
                <i class="bi bi-bank"></i>
                <span>Banques</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('honoraires.specialities.*')) active @endif">
              <a href="{{route('honoraires.specialities.index')}}">
                <i class="bi bi-heart-pulse"></i>
                <span>Spécialités</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('honoraires.staff-profiles.*')) active @endif">
              <a href="{{route('honoraires.staff-profiles.index')}}">
                <i class="bi bi-person-badge"></i>
                <span>Profils</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('honoraires.occupation-types.*')) active @endif">
              <a href="{{route('honoraires.occupation-types.index')}}">
                <i class="bi bi-moon-stars"></i>
                <span>Types d'occupation</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('honoraires.rates.*')) active @endif">
              <a href="{{route('honoraires.rates.index')}}">
                <i class="bi bi-cash-coin"></i>
                <span>Taux</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('honoraires.positions.*')) active @endif">
              <a href="{{route('honoraires.positions.index')}}">
                <i class="bi bi-person-workspace"></i>
                <span>Postes</span>
              </a>
            </li>
          </ul>
        </li>
        @endcan

        <!-- Gestion des Honoraires -->
        @canany(['honoraire.settings.view', 'honoraire.runs.view', 'honoraire.reports.view'])
        <li class="sidebar-item has-sub @if(request()->routeIs('honoraires.settings.*') || request()->routeIs('honoraires.runs.*') || request()->routeIs('honoraires.reports.*')) active @endif">
          <a href="#" class="sidebar-link">
            <i class="bi bi-cash-stack"></i>
            <span>Gestion des <br>Honoraires</span>
          </a>
          <ul class="submenu @if(request()->routeIs('honoraires.settings.*') || request()->routeIs('honoraires.runs.*') || request()->routeIs('honoraires.reports.*')) active @endif">
            @can('honoraire.settings.view')
            <li class="submenu-item @if(request()->routeIs('honoraires.settings.*')) active @endif">
              <a href="{{route('honoraires.settings.index')}}">
                <i class="bi bi-sliders"></i>
                <span>Règles pénalités <br>et avantages</span>
              </a>
            </li>
            @endcan
            @can('honoraire.runs.view')
            <li class="submenu-item @if(request()->routeIs('honoraires.runs.*')) active @endif">
              <a href="{{route('honoraires.runs.index')}}">
                <i class="bi bi-calculator"></i>
                <span>Calcul du mois</span>
              </a>
            </li>
            @endcan
            @can('honoraire.reports.view')
            <li class="submenu-item @if(request()->routeIs('honoraires.reports.*')) active @endif">
              <a href="{{route('honoraires.reports.index')}}">
                <i class="bi bi-file-earmark-pdf"></i>
                <span>États des honoraires</span>
              </a>
            </li>
            @endcan
          </ul>
        </li>
        @endcanany

        @canany(['menu.work-hours','menu.employee-schedules','menu.schedules'])
        <!-- Gestion des Plannings -->
<li class="sidebar-item has-sub @if(request()->routeIs('schedules.*') || request()->routeIs('work-hours.*') || request()->routeIs('employee-schedules.*')) active @endif">
    <a href="#" class="sidebar-link">
        <i class="bi bi-calendar-week-fill"></i>
        <span>Gestion des <br>Plannings</span>
    </a>
    <ul class="submenu @if(request()->routeIs('schedules.*') || request()->routeIs('work-hours.*') || request()->routeIs('schedules.*') || request()->routeIs('rotations.*')) active @endif">
        <!-- Types d'horaires -->
        <li class="submenu-item @if(request()->routeIs('work-hours.*')) active @endif">
            <a href="{{ route('work-hours.index') }}">
                <i class="bi bi-clock-history"></i>
                <span>Types d'horaires</span>
            </a>
        </li>
        
        <!-- Horaires rotatifs -->
        <li class="d-none submenu-item @if(request()->routeIs('rotations.*')) active @endif">
            <a href="{{ route('rotations.index') }}">
                <i class="bi bi-arrow-repeat"></i>
                <span>Horaires rotatifs</span>
            </a>
        </li>
        
        
               <li class="submenu-item @if(request()->routeIs('employee-schedules.*')) active @endif">
    <a href="{{ route('employee-schedules.index') }}" class="sidebar-link">
        <i class="bi bi-calendar-check"></i>
        <span>Plannings Employés</span>
    </a>
</li>
        <!-- Calendrier d'assignation -->
        <li class="submenu-item @if(request()->routeIs('schedules.calendar')) active @endif">
            <a href="{{ route('schedules.calendar') }}">
                <i class="bi bi-calendar3"></i>
                <span>Calendrier</span>
            </a>
        </li>
    </ul>
</li>

        @endcanany
        @canany(['menu.employee-permissions','menu.missions','menu.leaves'])
        <!-- Gestion des autorisations -->
        <li class="sidebar-item has-sub @if(request()->routeIs('authorizations.*') || request()->routeIs('absences.*') || request()->routeIs('delays.*') || request()->routeIs('leaves.*')) active @endif">
          <a href="#" class="sidebar-link">
            <i class="bi bi-clipboard-check-fill"></i>
            <span>Gestion des<br> autorisations</span>
          </a>
          <ul class="submenu @if(request()->routeIs('authorizations.*') || request()->routeIs('absences.*') || request()->routeIs('delays.*') || request()->routeIs('leaves.*')) active @endif">
            <!-- Absences -->
            {{-- <li class="submenu-item @if(request()->routeIs('absences.*')) active @endif">
              <a href="{{route('authorizations.absences.index')}}">
                <i class="bi bi-person-x-fill"></i>
                <span>Absences</span>
              </a>
            </li> --}}
            <li class="submenu-item @if(request()->routeIs('permissions.*')) active @endif">
              <a href="{{route('authorizations.employee-permissions.index')}}">
                <i class="bi bi-check-circle-fill"></i>
                <span>Permissions</span>
              </a>
            </li>
            <li class="submenu-item {{ request()->routeIs('missions.*') ? 'active' : '' }}">
    <a href="{{ route('missions.index') }}">
        <i class="bi bi-briefcase me-2"></i>
        <span>Missions</span>
    </a>
</li>
            
            <!-- Retards -->
            <!-- <li class="submenu-item @if(request()->routeIs('delays.*')) active @endif">
              <a href="{{route('authorizations.delays.index')}}">
                <i class="bi bi-clock"></i>
                <span>Retards</span>
              </a>
            </li> -->
            
            <!-- Congés -->
            <li class="submenu-item @if(request()->routeIs('leaves.*')) active @endif">
              <a href="{{route('leaves.index')}}">
                <i class="bi bi-calendar-check"></i>
                <span>Congés</span>
              </a>
            </li>
            <!-- Congés -->
            <!-- <li class="submenu-item @if(request()->routeIs('leaves.*')) active @endif">
              <a href="{{route('leaves.index')}}">
                <i class="bi bi-calendar-check"></i>
                <span>Vacances</span>
              </a>
            </li> -->
          </ul>
        </li>

       
        @endcanany
        @can('menu.holidays')
        <!-- Jours fériés -->
        <li class="sidebar-item @if(request()->routeIs('holidays.*')) active @endif">
          <a href="{{ route('holidays.index') }}" class="sidebar-link">
            <i class="bi bi-calendar-event"></i>
            <span>Jours fériés</span>
          </a>
        </li>

        @endcan
        @can('menu.users')
        <!-- Utilisateurs -->
        <li class="sidebar-item @if(request()->routeIs('users.*')) active @endif">
          <a href="{{ route('users.index') }}" class="sidebar-link">
            <i class="bi bi-people"></i>
            <span>Utilisateurs</span>
          </a>
        </li>
        @endcan

       @can('menu.daily-attendance')
        <!-- Gestion des Présences avec sous-menu -->
<li class="sidebar-item has-sub @if(request()->routeIs('admin.daily-attendance.*')) active @endif">
    <a href="#" class="sidebar-link">
        <i class="bi bi-clock-history"></i>
        <span>Historique des pointages</span>
    </a>
    <ul class="submenu @if(request()->routeIs('admin.daily-attendance.*')) active @endif">
        <!-- Historique complet -->
        <li class="submenu-item @if(request()->routeIs('admin.daily-attendance.index')) active @endif">
            <a href="{{ route('admin.daily-attendance.index') }}">
                <i class="bi bi-table"></i>
                <span>Historique complet</span>
            </a>
        </li>
        
        <!-- Liste des présences -->
        <li class="submenu-item @if(request()->routeIs('admin.daily-attendance.presence')) active @endif">
            <a href="{{ route('admin.daily-attendance.presence') }}">
                <i class="bi bi-person-check-fill text-success"></i>
                <span>Liste des présences</span>
            </a>
        </li>
        
        <!-- Liste des absences -->
        <li class="submenu-item @if(request()->routeIs('admin.daily-attendance.absence')) active @endif">
            <a href="{{ route('admin.daily-attendance.absence') }}">
                <i class="bi bi-person-x-fill text-danger"></i>
                <span>Liste des absences</span>
            </a>
        </li>
        
        <!-- Liste des retards -->
        <li class="submenu-item @if(request()->routeIs('admin.daily-attendance.retards')) active @endif">
            <a href="{{ route('admin.daily-attendance.retards') }}">
                <i class="bi bi-person-x-fill text-warning"></i>
                <span>Liste des retards</span>
            </a>
        </li>
    </ul>
</li>

        @endcan
        @can('menu.reports')
        <!-- Rapports des Présences -->
        <li class="sidebar-item has-sub @if(request()->routeIs('reports.*')) active @endif">
          <a href="#" class="sidebar-link">
            <i class="bi bi-bar-chart-fill"></i>
            <span>Rapports des Présences</span>
          </a>
          <ul class="submenu @if(request()->routeIs('reports.*')) active @endif">
            <!-- <li class="submenu-item @if(request()->routeIs('reports.attendance')) active @endif">
              <a href="{{route('reports.attendance')}}">
                <i class="bi bi-calendar-month"></i>
                <span>Rapport mensuel</span>
              </a>
            </li> -->
            <li class="submenu-item @if(request()->routeIs('reports.absences-delays')) active @endif">
              <a href="{{route('admin.reports.absences-delays')}}">
                <i class="bi bi-exclamation-triangle"></i>
                <span>État de pointage <br>(arrivées – départs)</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('reports.custom.presence')) active @endif">
              <a href="{{route('reports.custom.presence')}}">
                <i class="bi bi-funnel"></i>
                <span>Rapport d’assiduité et de ponctualité</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('reports.suivi-ponctualite.*')) active @endif">
              <a href="{{ route('reports.suivi-ponctualite.index') }}">
                <i class="bi bi-calendar-check"></i>
                <span>Tableau de suivi de la ponctualité</span>
              </a>
            </li>
            <li class="submenu-item @if(request()->routeIs('settings.report-templates.*')) active @endif">
              <a href="{{route('settings.report-templates.index')}}">
                <i class="bi bi-sliders"></i>
                <span>Modèles d’édition</span>
              </a>
            </li>
          </ul>
        </li>

        @endcan
        @can('menu.devices')
        <!-- Appareils (existant) -->
        <li class="sidebar-item @if(request()->routeIs('devices.*')) active @endif">
          <a href="{{route('devices.index')}}" class="sidebar-link">
            <i class="bi bi-hdd"></i>
            <span>Appareils</span>
          </a>
        </li>
        
        @endcan
        @can('menu.settings')
        <li class="sidebar-item @if(request()->routeIs('settings.*')) active @endif">
          <a href="{{route('settings.index')}}" class="sidebar-link">
            <i class="bi bi-gear"></i>
            <span>Paramètres</span>
          </a>
        </li>

        @endcan
      </ul>
    </div>
  </div>
</div>

<!-- Ajouter ce CSS pour les badges en direct et les sous-menus -->
<style>
  .live-badge {
    animation: pulse 2s infinite;
    font-size: 0.6rem;
    padding: 0.2rem 0.4rem;
  }
  
  @keyframes pulse {
    0% { opacity: 1; }
    50% { opacity: 0.5; }
    100% { opacity: 1; }
  }
  
  .submenu-header {
    padding: 0.5rem 1rem;
    font-size: 0.75rem;
    text-transform: uppercase;
    color: #6c757d;
    font-weight: 600;
    margin-top: 0.5rem;
    border-top: 1px solid #e9ecef;
  }
  
  .submenu-header:first-child {
    border-top: none;
    margin-top: 0;
  }
</style>
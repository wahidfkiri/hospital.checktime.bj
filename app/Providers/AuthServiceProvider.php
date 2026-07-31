<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        // 'App\Models\Model' => 'App\Policies\ModelPolicy',
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        /*
         * Le super-admin dispose de toutes les fonctionnalités: il satisfait
         * donc toute vérification de permission sans qu'il faille les lui
         * attribuer une à une, ni penser à lui accorder celles des modules
         * ajoutés plus tard.
         *
         * Retourner null (et non false) laisse le contrôle se poursuivre
         * normalement pour les autres utilisateurs.
         */
        Gate::before(function (User $user) {
            return $user->hasRole('super-admin') ? true : null;
        });
    }
}

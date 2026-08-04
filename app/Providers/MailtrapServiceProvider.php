<?php

namespace App\Providers;

use App\Mail\Transport\MailtrapTransport;
use App\Services\MailtrapService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

/**
 * Branche Mailtrap sur le système de messagerie de Laravel.
 *
 * Une fois MAIL_MAILER=mailtrap, tout appel à Mail::to(...)->send(...) part
 * par l'API Mailtrap : les quatre envois automatiques d'honoraires et les
 * rapports de présence n'ont pas eu à être modifiés.
 */
class MailtrapServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MailtrapService::class, fn () => MailtrapService::make());

        /*
         * Mail::extend() s'enregistre sur l'instance courante du gestionnaire :
         * si celle-ci est reconstruite — file d'attente, tests, changement de
         * configuration à chaud — le transport disparaît et Laravel lève
         * « Unsupported mail transport [mailtrap] ».
         *
         * En passant par resolving(), l'enregistrement est rejoué sur chaque
         * gestionnaire créé.
         */
        $this->app->resolving('mail.manager', function ($manager) {
            $manager->extend('mailtrap', function (array $config = []) {
                return new MailtrapTransport($this->app->make(MailtrapService::class));
            });
        });
    }

    public function boot(): void
    {
        // Couvre le cas où le gestionnaire a été résolu avant ce fournisseur.
        if ($this->app->resolved('mail.manager')) {
            Mail::extend('mailtrap', function (array $config = []) {
                return new MailtrapTransport($this->app->make(MailtrapService::class));
            });
        }
    }
}

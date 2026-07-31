<?php

use Illuminate\Support\Facades\Route;
use Vendor\Honoraire\Controllers\BankController;
use Vendor\Honoraire\Controllers\HonorariumReportController;
use Vendor\Honoraire\Controllers\HonorariumRunController;
use Vendor\Honoraire\Controllers\HonorariumSettingController;
use Vendor\Honoraire\Controllers\OccupationTypeController;
use Vendor\Honoraire\Controllers\PositionController;
use Vendor\Honoraire\Controllers\RateController;
use Vendor\Honoraire\Controllers\SpecialityController;
use Vendor\Honoraire\Controllers\StaffProfileController;

/*
 * Habilitations: la consultation et la modification sont separees, de sorte
 * qu'un profil puisse consulter les honoraires sans pouvoir modifier les taux
 * ni valider une cloture.
 *
 * Les permissions sont creees et attribuees au role `client` par
 * Database\Seeders\HonorairePermissionSeeder.
 */
Route::middleware(['web', 'auth', 'role:super-admin|client', 'client.active'])
    ->prefix('honoraires')
    ->name('honoraires.')
    ->group(function () {
        // Referentiels du module Honoraires. Tous exposent le meme contrat CRUD,
        // implemente dans Vendor\Honoraire\Controllers\ReferentialController.
        $referentials = [
            'banques' => ['banks', BankController::class],
            'specialites' => ['specialities', SpecialityController::class],
            'profils' => ['staff-profiles', StaffProfileController::class],
            'types-occupation' => ['occupation-types', OccupationTypeController::class],
            'postes' => ['positions', PositionController::class],
            'taux' => ['rates', RateController::class],
        ];

        foreach ($referentials as $uri => [$name, $controller]) {
            Route::prefix($uri)->name($name . '.')->group(function () use ($controller) {
                Route::get('/', [$controller, 'index'])
                    ->middleware('permission:honoraire.referentiels.view')->name('index');

                Route::middleware('permission:honoraire.referentiels.manage')->group(function () use ($controller) {
                    Route::post('/', [$controller, 'store'])->name('store');
                    Route::put('/{id}', [$controller, 'update'])->name('update');
                    Route::delete('/{id}', [$controller, 'destroy'])->name('destroy');
                    Route::post('/{id}/toggle-status', [$controller, 'toggleStatus'])->name('toggle-status');
                });
            });
        }

        // Point 6.1: regles des penalites et avantages
        Route::get('/parametres', [HonorariumSettingController::class, 'index'])
            ->middleware('permission:honoraire.settings.view')->name('settings.index');
        Route::post('/parametres', [HonorariumSettingController::class, 'update'])
            ->middleware('permission:honoraire.settings.manage')->name('settings.update');

        // Point 6: calcul mensuel des honoraires
        Route::prefix('calcul')->name('runs.')->group(function () {
            Route::middleware('permission:honoraire.runs.view')->group(function () {
                Route::get('/', [HonorariumRunController::class, 'index'])->name('index');
                Route::post('/apercu', [HonorariumRunController::class, 'preview'])->name('preview');
                Route::post('/detail', [HonorariumRunController::class, 'employeeDetail'])->name('detail');
            });

            Route::post('/generer', [HonorariumRunController::class, 'generate'])
                ->middleware('permission:honoraire.runs.generate')->name('generate');
            Route::put('/{id}/statut', [HonorariumRunController::class, 'updateStatus'])
                ->middleware('permission:honoraire.runs.validate')->name('status');
        });

        // Point 8: etats des honoraires
        Route::prefix('rapports')->name('reports.')
            ->middleware('permission:honoraire.reports.view')
            ->group(function () {
                Route::get('/', [HonorariumReportController::class, 'index'])->name('index');
                Route::post('/presence-ponctualite', [HonorariumReportController::class, 'presencePonctualite'])
                    ->name('presence-ponctualite');
                Route::post('/fiche-pointage', [HonorariumReportController::class, 'fichePointage'])
                    ->name('fiche-pointage');
                Route::post('/assiduite', [HonorariumReportController::class, 'assiduite'])->name('assiduite');
                Route::post('/etat-virement', [HonorariumReportController::class, 'etatVirement'])->name('etat-virement');
                Route::post('/planning-hebdo', [HonorariumReportController::class, 'planningHebdo'])->name('planning-hebdo');
            });
    });

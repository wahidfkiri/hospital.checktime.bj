<?php

namespace Vendor\Honoraire\Controllers;

use App\Models\Client;
use App\Models\OccupationType;
use App\Models\Rate;
use App\Models\Speciality;
use App\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Point 3 du CDC: gestion des taux horaires.
 * Un taux est fonction de la specialite, du type d'occupation et du profil.
 * Specialite ou profil a vide signifie "s'applique a toutes/tous".
 */
class RateController extends ReferentialController
{
    protected string $model = Rate::class;
    protected string $view = 'honoraire::rates.index';
    protected string $label = 'Taux';
    protected string $gender = 'm';

    protected function rules(int $clientId, ?int $id = null): array
    {
        return [
            'speciality_id' => [
                'nullable',
                Rule::exists('specialities', 'id')->where('client_id', $clientId),
            ],
            'staff_profile_id' => [
                'nullable',
                Rule::exists('staff_profiles', 'id')->where('client_id', $clientId),
            ],
            'occupation_type_id' => [
                'required',
                Rule::exists('occupation_types', 'id')->where('client_id', $clientId),
            ],
            'hourly_rate' => 'required|numeric|min:0|max:99999999.99',
        ];
    }

    /**
     * MySQL considere chaque NULL comme distinct dans un index unique: la
     * contrainte `rates_context_unique` ne couvre donc pas les combinaisons
     * ou la specialite ou le profil est vide. On verifie ici.
     */
    protected function beforeSave(array $validated, Request $request, ?Model $existing = null): array
    {
        $clientId = $existing?->client_id ?? $this->currentClient()->id;

        $duplicate = Rate::forClient($clientId)
            ->where('occupation_type_id', $validated['occupation_type_id'])
            ->where(fn ($q) => empty($validated['speciality_id'])
                ? $q->whereNull('speciality_id')
                : $q->where('speciality_id', $validated['speciality_id']))
            ->where(fn ($q) => empty($validated['staff_profile_id'])
                ? $q->whereNull('staff_profile_id')
                : $q->where('staff_profile_id', $validated['staff_profile_id']))
            ->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'occupation_type_id' => 'Un taux existe déjà pour cette combinaison spécialité / profil / type d\'occupation.',
            ]);
        }

        $validated['speciality_id'] = $validated['speciality_id'] ?? null ?: null;
        $validated['staff_profile_id'] = $validated['staff_profile_id'] ?? null ?: null;

        return $validated;
    }

    protected function relations(): array
    {
        return ['speciality', 'staffProfile', 'occupationType'];
    }

    protected function columns(): array
    {
        return [
            'speciality_name' => fn ($row) => $row->speciality?->name ?? 'Toutes',
            'profile_name' => fn ($row) => $row->staffProfile?->name ?? 'Tous',
            'occupation_type_name' => fn ($row) => $row->occupationType?->name ?? '-',
            'hourly_rate_formatted' => fn ($row) => number_format((float) $row->hourly_rate, 0, ',', ' ') . ' F CFA',
        ];
    }

    protected function applyOrder($query): void
    {
        $query->orderBy('occupation_type_id')->orderBy('speciality_id');
    }

    protected function applyFilters($query, Request $request): void
    {
        parent::applyFilters($query, $request);

        if ($request->filled('speciality_id')) {
            $query->where('speciality_id', $request->speciality_id);
        }

        if ($request->filled('staff_profile_id')) {
            $query->where('staff_profile_id', $request->staff_profile_id);
        }

        if ($request->filled('occupation_type_id')) {
            $query->where('occupation_type_id', $request->occupation_type_id);
        }
    }

    protected function viewData(Client $client): array
    {
        return [
            'specialities' => Speciality::forClient($client->id)->active()->orderBy('name')->get(),
            'profiles' => StaffProfile::forClient($client->id)->active()->orderBy('name')->get(),
            'occupationTypes' => OccupationType::forClient($client->id)->active()->orderBy('name')->get(),
        ];
    }

    protected function dataAttributes(Model $row): array
    {
        return [
            'speciality_id' => $row->speciality_id,
            'staff_profile_id' => $row->staff_profile_id,
            'occupation_type_id' => $row->occupation_type_id,
            'hourly_rate' => $row->hourly_rate,
            'is_active' => $row->is_active ? 1 : 0,
        ];
    }

    /**
     * Un taux n'a pas de colonne `name`: on compose son libelle.
     */
    protected function rowLabel(Model $row): string
    {
        return sprintf(
            '%s / %s / %s',
            $row->speciality?->name ?? 'Toutes spécialités',
            $row->staffProfile?->name ?? 'Tous profils',
            $row->occupationType?->name ?? '-'
        );
    }
}

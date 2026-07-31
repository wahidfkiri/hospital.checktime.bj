<?php

namespace Vendor\Honoraire\Controllers;

use App\Models\Client;
use App\Models\Position;
use App\Models\Speciality;
use App\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Point 4 du CDC: gestion des postes.
 *
 * Le champ Specialite n'est renseigne que pour le personnel soignant; il est
 * grise cote interface et force a NULL cote serveur pour l'administration.
 * (Le CDC ecrit l'inverse - voir PLAN_MAJ_HONORAIRES.md section 1.3.)
 */
class PositionController extends ReferentialController
{
    protected string $model = Position::class;
    protected string $view = 'honoraire::positions.index';
    protected string $label = 'Poste';
    protected string $gender = 'm';

    protected function rules(int $clientId, ?int $id = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('positions', 'name')->where('client_id', $clientId)->ignore($id),
            ],
            'staff_type' => ['required', Rule::in(array_keys(Position::STAFF_TYPES))],
            'speciality_id' => [
                'nullable', 'required_if:staff_type,soignant',
                Rule::exists('specialities', 'id')->where('client_id', $clientId),
            ],
            'staff_profile_id' => [
                'nullable',
                Rule::exists('staff_profiles', 'id')->where('client_id', $clientId),
            ],
            'hourly_rate' => 'required|numeric|min:0|max:99999999.99',
        ];
    }

    protected function beforeSave(array $validated, Request $request, ?Model $existing = null): array
    {
        // Le personnel administratif n'a pas de specialite.
        if ($validated['staff_type'] === 'administration') {
            $validated['speciality_id'] = null;
        }

        return $validated;
    }

    protected function relations(): array
    {
        return ['speciality', 'staffProfile'];
    }

    protected function columns(): array
    {
        return [
            'staff_type_label' => fn ($row) => $row->staff_type_label,
            'speciality_name' => fn ($row) => $row->speciality?->name ?? '-',
            'profile_name' => fn ($row) => $row->staffProfile?->name ?? '-',
            'hourly_rate_formatted' => fn ($row) => number_format((float) $row->hourly_rate, 0, ',', ' ') . ' F CFA',
        ];
    }

    protected function applyFilters($query, Request $request): void
    {
        parent::applyFilters($query, $request);

        if ($request->filled('staff_type')) {
            $query->where('staff_type', $request->staff_type);
        }

        if ($request->filled('speciality_id')) {
            $query->where('speciality_id', $request->speciality_id);
        }

        if ($request->filled('staff_profile_id')) {
            $query->where('staff_profile_id', $request->staff_profile_id);
        }
    }

    protected function viewData(Client $client): array
    {
        return [
            'specialities' => Speciality::forClient($client->id)->active()->orderBy('name')->get(),
            'profiles' => StaffProfile::forClient($client->id)->active()->orderBy('name')->get(),
            'staffTypes' => Position::STAFF_TYPES,
        ];
    }

    protected function dataAttributes(Model $row): array
    {
        return [
            'name' => $row->name,
            'staff_type' => $row->staff_type,
            'speciality_id' => $row->speciality_id,
            'staff_profile_id' => $row->staff_profile_id,
            'hourly_rate' => $row->hourly_rate,
            'is_active' => $row->is_active ? 1 : 0,
        ];
    }
}

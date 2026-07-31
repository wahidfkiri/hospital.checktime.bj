<?php

namespace Vendor\Honoraire\Controllers;

use App\Models\Position;
use App\Models\Rate;
use App\Models\Speciality;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Point 2 du CDC: gestion des specialites (Cardiologie, Pediatrie...).
 */
class SpecialityController extends ReferentialController
{
    protected string $model = Speciality::class;
    protected string $view = 'honoraire::specialities.index';
    protected string $label = 'Spécialité';
    protected string $gender = 'f';

    protected function rules(int $clientId, ?int $id = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('specialities', 'name')->where('client_id', $clientId)->ignore($id),
            ],
            'code' => 'nullable|string|max:50',
        ];
    }

    protected function dataAttributes(Model $row): array
    {
        return [
            'name' => $row->name,
            'code' => $row->code,
            'is_active' => $row->is_active ? 1 : 0,
        ];
    }

    protected function guardDelete(Model $row): ?string
    {
        if (Position::where('speciality_id', $row->id)->exists()) {
            return 'Suppression impossible: cette spécialité est utilisée par au moins un poste.';
        }

        if (Rate::where('speciality_id', $row->id)->exists()) {
            return 'Suppression impossible: cette spécialité est utilisée par au moins un taux.';
        }

        return null;
    }
}

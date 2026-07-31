<?php

namespace Vendor\Honoraire\Controllers;

use App\Models\Position;
use App\Models\Rate;
use App\Models\StaffProfile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Referentiel des profils (Professeur, Docteur, Infirmier, Aide-soignant).
 * Non prevu comme menu dans le CDC mais consomme par les points 3 et 4.
 */
class StaffProfileController extends ReferentialController
{
    protected string $model = StaffProfile::class;
    protected string $view = 'honoraire::staff-profiles.index';
    protected string $label = 'Profil';
    protected string $gender = 'm';

    protected function rules(int $clientId, ?int $id = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('staff_profiles', 'name')->where('client_id', $clientId)->ignore($id),
            ],
        ];
    }

    protected function dataAttributes(Model $row): array
    {
        return [
            'name' => $row->name,
            'is_active' => $row->is_active ? 1 : 0,
        ];
    }

    protected function guardDelete(Model $row): ?string
    {
        if (Position::where('staff_profile_id', $row->id)->exists()) {
            return 'Suppression impossible: ce profil est utilisé par au moins un poste.';
        }

        if (Rate::where('staff_profile_id', $row->id)->exists()) {
            return 'Suppression impossible: ce profil est utilisé par au moins un taux.';
        }

        return null;
    }
}

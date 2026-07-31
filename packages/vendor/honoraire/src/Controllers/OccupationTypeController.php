<?php

namespace Vendor\Honoraire\Controllers;

use App\Models\OccupationType;
use App\Models\Rate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Referentiel des types d'occupation (Jour, Nuit, Weekend, Jour ferie).
 * Non prevu comme menu dans le CDC mais consomme par le point 3 (taux).
 */
class OccupationTypeController extends ReferentialController
{
    protected string $model = OccupationType::class;
    protected string $view = 'honoraire::occupation-types.index';
    protected string $label = "Type d'occupation";
    protected string $gender = 'm';
    protected array $rawColumns = ['scope'];

    protected function rules(int $clientId, ?int $id = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('occupation_types', 'name')->where('client_id', $clientId)->ignore($id),
            ],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique('occupation_types', 'code')->where('client_id', $clientId)->ignore($id),
            ],
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|required_with:start_time',
        ];
    }

    protected function beforeSave(array $validated, Request $request, ?Model $existing = null): array
    {
        $validated['code'] = strtoupper($validated['code']);
        $validated['applies_to_weekend'] = $request->boolean('applies_to_weekend');
        $validated['applies_to_holiday'] = $request->boolean('applies_to_holiday');

        return $validated;
    }

    protected function columns(): array
    {
        return [
            'time_range' => fn ($row) => $row->time_range,
            'scope' => function ($row) {
                $badges = [];

                if ($row->applies_to_holiday) {
                    $badges[] = '<span class="badge bg-warning text-dark">Jours fériés</span>';
                }

                if ($row->applies_to_weekend) {
                    $badges[] = '<span class="badge bg-info">Week-ends</span>';
                }

                return $badges ? implode(' ', $badges) : '<span class="text-muted">Jours ordinaires</span>';
            },
        ];
    }

    protected function applyOrder($query): void
    {
        $query->orderBy('code');
    }

    protected function dataAttributes(Model $row): array
    {
        return [
            'name' => $row->name,
            'code' => $row->code,
            'start_time' => $row->start_time?->format('H:i'),
            'end_time' => $row->end_time?->format('H:i'),
            'applies_to_weekend' => $row->applies_to_weekend ? 1 : 0,
            'applies_to_holiday' => $row->applies_to_holiday ? 1 : 0,
            'is_active' => $row->is_active ? 1 : 0,
        ];
    }

    protected function guardDelete(Model $row): ?string
    {
        if (Rate::where('occupation_type_id', $row->id)->exists()) {
            return "Suppression impossible: ce type d'occupation est utilisé par au moins un taux.";
        }

        return null;
    }
}

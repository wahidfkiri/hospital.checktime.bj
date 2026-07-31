<?php

namespace Vendor\Honoraire\Controllers;

use App\Models\Bank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/**
 * Point 1 du CDC: gestion des banques (nom + adresse, actif/inactif).
 */
class BankController extends ReferentialController
{
    protected string $model = Bank::class;
    protected string $view = 'honoraire::banks.index';
    protected string $label = 'Banque';
    protected string $gender = 'f';

    protected function rules(int $clientId, ?int $id = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('banks', 'name')->where('client_id', $clientId)->ignore($id),
            ],
            'address' => 'nullable|string|max:255',
        ];
    }

    protected function dataAttributes(Model $row): array
    {
        return [
            'name' => $row->name,
            'address' => $row->address,
            'is_active' => $row->is_active ? 1 : 0,
        ];
    }
}

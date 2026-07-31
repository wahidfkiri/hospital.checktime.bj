<?php

namespace Vendor\Honoraire\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Client;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;
use App\Support\CurrentClient;

/**
 * Socle commun aux referentiels du module Honoraires (banques, specialites,
 * profils, types d'occupation, postes, taux).
 *
 * Chaque referentiel expose le meme contrat: liste DataTables serveur,
 * creation/modification en modale, changement d'etat Actif/Inactif et
 * suppression. Les sous-classes ne declarent que ce qui leur est propre.
 */
abstract class ReferentialController extends Controller
{
    /** Classe du modele Eloquent gere par le referentiel. */
    protected string $model;

    /** Vue Blade de la liste, ex: 'honoraire::banks.index'. */
    protected string $view;

    /** Libelle singulier utilise dans les messages, ex: 'Banque'. */
    protected string $label;

    /** Genre du libelle, pour accorder les messages ('f' ou 'm'). */
    protected string $gender = 'f';

    /** Colonnes DataTables rendues en HTML brut. */
    protected array $rawColumns = [];

    /**
     * Regles de validation. $id est renseigne en modification pour permettre
     * d'exclure la ligne courante des contraintes d'unicite.
     */
    abstract protected function rules(int $clientId, ?int $id = null): array;

    /**
     * Colonnes calculees de la DataTable: ['nom' => callable].
     * Les colonnes physiques de la table n'ont pas besoin d'etre declarees.
     */
    protected function columns(): array
    {
        return [];
    }

    /** Relations a precharger pour la liste. */
    protected function relations(): array
    {
        return [];
    }

    /** Donnees supplementaires passees a la vue (listes de selection...). */
    protected function viewData(Client $client): array
    {
        return [];
    }

    /**
     * Attributs data-* poses sur le bouton "Modifier", relus par le JS pour
     * pre-remplir la modale.
     */
    protected function dataAttributes(Model $row): array
    {
        return ['name' => $row->name];
    }

    protected function applyOrder($query): void
    {
        $query->orderBy('name');
    }

    /** Filtres additionnels issus des selects de la barre de filtres. */
    protected function applyFilters($query, Request $request): void
    {
        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
    }

    /** Dernier mot avant ecriture: normalisation ou controles metier. */
    protected function beforeSave(array $validated, Request $request, ?Model $existing = null): array
    {
        return $validated;
    }

    /**
     * Retourne un message d'erreur si la suppression doit etre refusee,
     * null si elle est autorisee.
     */
    protected function guardDelete(Model $row): ?string
    {
        return null;
    }

    // ---------------------------------------------------------------- actions

    public function index(Request $request)
    {
        $client = $this->currentClient();

        if (!$client) {
            if ($request->ajax()) {
                return response()->json(['data' => []]);
            }

            return redirect()->route('home')->with('error', 'Aucun client associé à votre compte.');
        }

        if ($request->ajax()) {
            return $this->datatable($request, $client);
        }

        return view($this->view, array_merge(
            ['client' => $client],
            $this->viewData($client)
        ));
    }

    public function store(Request $request)
    {
        $client = $this->currentClient();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        try {
            $validated = $request->validate($this->rules($client->id));
            $validated = $this->beforeSave($validated, $request);
            $validated['client_id'] = $client->id;
            $validated['is_active'] = $request->boolean('is_active', true);

            $row = $this->model::create($validated);

            Log::info("{$this->label} créé(e): #{$row->id} (client {$client->id})");

            return response()->json([
                'success' => true,
                'message' => $this->label . ($this->gender === 'f' ? ' créée' : ' créé') . ' avec succès',
                'data' => $row,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error("Erreur création {$this->label}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $client = $this->currentClient();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $row = $this->model::where('client_id', $client->id)->find($id);

        if (!$row) {
            return response()->json(['success' => false, 'message' => $this->label . ' introuvable'], 404);
        }

        try {
            $validated = $request->validate($this->rules($client->id, (int) $id));
            $validated = $this->beforeSave($validated, $request, $row);
            $validated['is_active'] = $request->boolean('is_active', true);

            $row->update($validated);

            Log::info("{$this->label} modifié(e): #{$row->id} (client {$client->id})");

            return response()->json([
                'success' => true,
                'message' => $this->label . ($this->gender === 'f' ? ' modifiée' : ' modifié') . ' avec succès',
                'data' => $row,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['success' => false, 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error("Erreur modification {$this->label}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function toggleStatus($id)
    {
        $client = $this->currentClient();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $row = $this->model::where('client_id', $client->id)->find($id);

        if (!$row) {
            return response()->json(['success' => false, 'message' => $this->label . ' introuvable'], 404);
        }

        $row->update(['is_active' => !$row->is_active]);

        return response()->json([
            'success' => true,
            'message' => $row->is_active ? 'Activé(e) avec succès' : 'Désactivé(e) avec succès',
            'is_active' => $row->is_active,
        ]);
    }

    public function destroy($id)
    {
        $client = $this->currentClient();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Client non trouvé'], 404);
        }

        $row = $this->model::where('client_id', $client->id)->find($id);

        if (!$row) {
            return response()->json(['success' => false, 'message' => $this->label . ' introuvable'], 404);
        }

        if ($blocked = $this->guardDelete($row)) {
            return response()->json(['success' => false, 'message' => $blocked], 409);
        }

        try {
            $row->delete();

            Log::info("{$this->label} supprimé(e): #{$id} (client {$client->id})");

            return response()->json([
                'success' => true,
                'message' => $this->label . ($this->gender === 'f' ? ' supprimée' : ' supprimé') . ' avec succès',
            ]);
        } catch (QueryException $e) {
            // Contrainte de cle etrangere: la ligne est encore referencee.
            return response()->json([
                'success' => false,
                'message' => 'Suppression impossible: cet enregistrement est utilisé ailleurs. '
                    . 'Désactivez-le plutôt que de le supprimer.',
            ], 409);
        } catch (\Exception $e) {
            Log::error("Erreur suppression {$this->label}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ---------------------------------------------------------------- interne

    protected function currentClient(): ?Client
    {
        return CurrentClient::get();
    }

    protected function datatable(Request $request, Client $client)
    {
        $query = $this->model::where('client_id', $client->id);

        if ($relations = $this->relations()) {
            $query->with($relations);
        }

        $this->applyFilters($query, $request);
        $this->applyOrder($query);

        $dt = DataTables::of($query)->addIndexColumn();

        foreach ($this->columns() as $name => $callback) {
            $dt->addColumn($name, $callback);
        }

        $dt->addColumn('status', function ($row) {
            return $row->is_active
                ? '<span class="badge bg-success">Actif</span>'
                : '<span class="badge bg-danger">Inactif</span>';
        });

        $dt->addColumn('actions', fn ($row) => $this->actionButtons($row));

        return $dt->rawColumns(array_merge($this->rawColumns, ['status', 'actions']))->make(true);
    }

    /** Libelle affiche dans la modale de confirmation de suppression. */
    protected function rowLabel(Model $row): string
    {
        return (string) $row->name;
    }

    protected function actionButtons(Model $row): string
    {
        // Sans droit de modification, la ligne reste consultable mais sans action.
        if (!auth()->user()?->can('honoraire.referentiels.manage')) {
            return '<span class="text-muted">—</span>';
        }

        $attributes = '';
        foreach ($this->dataAttributes($row) as $key => $value) {
            $attributes .= ' data-' . $key . '="' . e($value ?? '') . '"';
        }

        $toggleIcon = $row->is_active ? 'bi-toggle-on' : 'bi-toggle-off';
        $toggleClass = $row->is_active ? 'btn-outline-success' : 'btn-outline-secondary';
        $toggleTitle = $row->is_active ? 'Désactiver' : 'Activer';

        return '
            <div class="btn-group" role="group">
                <button type="button" class="btn btn-sm btn-warning edit-btn" data-id="' . $row->id . '"' . $attributes . ' title="Modifier">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn btn-sm ' . $toggleClass . ' toggle-btn" data-id="' . $row->id . '" title="' . $toggleTitle . '">
                    <i class="bi ' . $toggleIcon . '"></i>
                </button>
                <button type="button" class="btn btn-sm btn-danger delete-btn" data-id="' . $row->id . '" data-label="' . e($this->rowLabel($row)) . '" title="Supprimer">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        ';
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\ReportTemplate;
use App\Reports\PresencePonctualiteColumns;
use App\Support\CurrentClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

/**
 * Parametrage des modeles d'edition du rapport d'assiduite et de ponctualite.
 *
 * L'utilisateur coche les sections (« tables ») et les colonnes qu'il veut voir
 * sortir, enregistre le tout sous un nom, puis choisit ce nom au moment de
 * l'export PDF.
 */
class ReportTemplateController extends Controller
{
    private const REPORT_KEY = PresencePonctualiteColumns::REPORT_KEY;

    public function index()
    {
        $client = CurrentClient::get();

        if (!$client) {
            return redirect()->route('home')->with('error', 'Aucun client associé à votre compte.');
        }

        // Un client doit toujours pouvoir exporter, meme sans rien avoir parametre.
        ReportTemplate::ensureDefaultFor($client->id, self::REPORT_KEY);

        return view('reports.templates.index', [
            'client' => $client,
            'groups' => PresencePonctualiteColumns::groups(),
            'templates' => $this->templatesFor($client->id),
            'defaultKeys' => PresencePonctualiteColumns::defaultKeys(),
        ]);
    }

    /**
     * Liste au format JSON, utilisee par le selecteur de la page du rapport.
     */
    public function list()
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'data' => []], 404);
        }

        ReportTemplate::ensureDefaultFor($client->id, self::REPORT_KEY);

        return response()->json(['success' => true, 'data' => $this->templatesFor($client->id)]);
    }

    public function store(Request $request)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Aucun client associé à votre compte.'], 404);
        }

        $donnees = $this->validated($request, $client->id);

        $modele = ReportTemplate::create([
            'client_id' => $client->id,
            'report_key' => self::REPORT_KEY,
            'name' => $donnees['name'],
            'description' => $donnees['description'] ?? null,
            'columns' => $donnees['columns'],
            'options' => $donnees['options'],
            'is_default' => false,
            'created_by' => auth()->id(),
        ]);

        if ($request->boolean('is_default')) {
            $modele->markAsDefault();
        }

        return response()->json([
            'success' => true,
            'message' => "Modèle « {$modele->name} » créé.",
            'data' => $this->present($modele->fresh()),
        ]);
    }

    public function update(Request $request, $id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Aucun client associé à votre compte.'], 404);
        }

        $modele = ReportTemplate::forClient($client->id)->forReport(self::REPORT_KEY)->find($id);

        if (!$modele) {
            return response()->json(['success' => false, 'message' => 'Modèle introuvable.'], 404);
        }

        $donnees = $this->validated($request, $client->id, $modele->id);

        $modele->update([
            'name' => $donnees['name'],
            'description' => $donnees['description'] ?? null,
            'columns' => $donnees['columns'],
            'options' => $donnees['options'],
        ]);

        if ($request->boolean('is_default')) {
            $modele->markAsDefault();
        }

        return response()->json([
            'success' => true,
            'message' => "Modèle « {$modele->name} » mis à jour.",
            'data' => $this->present($modele->fresh()),
        ]);
    }

    public function destroy($id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Aucun client associé à votre compte.'], 404);
        }

        $modele = ReportTemplate::forClient($client->id)->forReport(self::REPORT_KEY)->find($id);

        if (!$modele) {
            return response()->json(['success' => false, 'message' => 'Modèle introuvable.'], 404);
        }

        // L'export impose de choisir un modele : il doit toujours en rester un.
        $restants = ReportTemplate::forClient($client->id)->forReport(self::REPORT_KEY)->count();

        if ($restants <= 1) {
            return response()->json([
                'success' => false,
                'message' => "Impossible de supprimer le dernier modèle : l'export PDF en exige un.",
            ], 409);
        }

        $etaitDefaut = $modele->is_default;
        $nom = $modele->name;
        $modele->delete();

        // Sans cette reprise, plus aucun modele ne serait propose d'office.
        if ($etaitDefaut) {
            $suivant = ReportTemplate::forClient($client->id)->forReport(self::REPORT_KEY)->orderBy('id')->first();
            $suivant?->markAsDefault();
        }

        return response()->json(['success' => true, 'message' => "Modèle « {$nom} » supprimé."]);
    }

    public function setDefault($id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Aucun client associé à votre compte.'], 404);
        }

        $modele = ReportTemplate::forClient($client->id)->forReport(self::REPORT_KEY)->find($id);

        if (!$modele) {
            return response()->json(['success' => false, 'message' => 'Modèle introuvable.'], 404);
        }

        $modele->markAsDefault();

        return response()->json(['success' => true, 'message' => "« {$modele->name} » est désormais le modèle proposé par défaut."]);
    }

    /**
     * Duplique un modele : le point de depart le plus courant pour en creer un
     * nouveau est un modele existant, pas une page blanche.
     */
    public function duplicate($id)
    {
        $client = CurrentClient::get();

        if (!$client) {
            return response()->json(['success' => false, 'message' => 'Aucun client associé à votre compte.'], 404);
        }

        $source = ReportTemplate::forClient($client->id)->forReport(self::REPORT_KEY)->find($id);

        if (!$source) {
            return response()->json(['success' => false, 'message' => 'Modèle introuvable.'], 404);
        }

        // Le nom porte un index unique : on cherche le premier suffixe libre.
        $base = mb_substr($source->name, 0, 140);
        $nom = $base . ' (copie)';
        $suffixe = 2;

        while (ReportTemplate::forClient($client->id)->forReport(self::REPORT_KEY)->where('name', $nom)->exists()) {
            $nom = $base . " (copie {$suffixe})";
            $suffixe++;
        }

        $copie = ReportTemplate::create([
            'client_id' => $client->id,
            'report_key' => self::REPORT_KEY,
            'name' => $nom,
            'description' => $source->description,
            'columns' => $source->columns,
            'options' => $source->options,
            'is_default' => false,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Modèle dupliqué sous « {$copie->name} ».",
            'data' => $this->present($copie),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, int $clientId, $ignoreId = null): array
    {
        $connues = array_keys(PresencePonctualiteColumns::all());

        $donnees = $request->validate([
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('report_templates', 'name')
                    ->where(fn ($q) => $q->where('client_id', $clientId)->where('report_key', self::REPORT_KEY))
                    ->ignore($ignoreId),
            ],
            'description' => 'nullable|string|max:255',
            'columns' => 'required|array|min:1',
            'columns.*' => ['string', Rule::in($connues)],
            'options.orientation' => 'nullable|in:portrait,landscape',
            'options.layout' => 'nullable|in:single,per_section',
            'options.edition' => 'nullable|in:standard,department',
            'options.show_totals' => 'nullable|boolean',
            'options.show_signatures' => 'nullable|boolean',
        ], [
            'name.unique' => 'Un modèle porte déjà ce nom.',
            'columns.required' => 'Sélectionnez au moins une colonne.',
            'columns.min' => 'Sélectionnez au moins une colonne.',
        ]);

        // L'ordre des colonnes suit le catalogue, pas l'ordre de saisie.
        $donnees['columns'] = PresencePonctualiteColumns::sanitize($donnees['columns']);
        $donnees['options'] = PresencePonctualiteColumns::normalizeOptions($request->input('options'));

        return $donnees;
    }

    private function templatesFor(int $clientId): array
    {
        return ReportTemplate::forClient($clientId)->forReport(self::REPORT_KEY)
            ->orderByDesc('is_default')->orderBy('name')
            ->get()
            ->map(fn (ReportTemplate $m) => $this->present($m))
            ->all();
    }

    private function present(ReportTemplate $modele): array
    {
        return [
            'id' => $modele->id,
            'name' => $modele->name,
            'description' => $modele->description,
            'columns' => $modele->resolvedColumns(),
            'options' => $modele->resolvedOptions(),
            'is_default' => (bool) $modele->is_default,
            'column_count' => count($modele->resolvedColumns()),
            'updated_at' => optional($modele->updated_at)->format('d/m/Y H:i'),
        ];
    }
}

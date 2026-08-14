<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\CheckTimeService;
use App\Models\Device;
use App\Models\Client;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Support\CurrentClient;

class DeviceController extends Controller
{
    private CheckTimeService $api;

    public function __construct(CheckTimeService $api)
    {
        $this->api = $api;
    }

    public function index(Request $request)
    {
        // Récupérer le client de l'utilisateur connecté
        $client = CurrentClient::get();
        
        // Si l'utilisateur n'a pas de client associé
        if (!$client) {
            if ($request->ajax()) {
                return response()->json(['data' => []]);
            }
            return view('devices.index')->with('error', 'Aucun client associé à votre compte.');
        }
        
        // Si c'est une requête AJAX pour DataTables
        if ($request->ajax()) {
            // VÉRIFIER ET SYNCHRONISER avant de retourner les données
            $this->checkAndSyncIfNeeded($client->id);
            return $this->getLocalDevices($request);
        }
        
        // Synchroniser automatiquement au premier chargement si nécessaire
        $this->checkAndSyncIfNeeded($client->id);
        
        return view('devices.index');
    }

    /**
     * Vérifie et synchronise si nécessaire pour un client spécifique
     */
    private function checkAndSyncIfNeeded(int $clientId): bool
    {
        // Ne pas synchroniser si déjà en cours
        if (Cache::get('devices_syncing_' . $clientId, false)) {
            return false;
        }
        
        $lastSync = Cache::get('devices_last_sync_' . $clientId, 0);

        /*
         * L'intervalle doit rester inferieur au seuil de mise hors ligne :
         * il valait 300 s pour un seuil de 180 s, donc la derniere activite
         * connue pouvait avoir 5 minutes de retard et tout terminal, meme
         * parfaitement vivant, s'affichait « Inactif ».
         */
        $syncInterval = (int) config('checktime.devices.sync_interval', 60);

        // Si jamais synchronisé ou si ça fait plus de X secondes
        if ($lastSync == 0 || (time() - $lastSync) > $syncInterval) {
            // Marquer comme en cours de synchronisation
            Cache::put('devices_syncing_' . $clientId, true, 300);
            
            // Lancer la synchronisation EN TEMPS RÉEL (pas en arrière-plan)
            $this->syncDevicesForClientNow($clientId);
            
            return true;
        }
        
        return false;
    }

    /**
     * Synchronise les devices pour le client spécifié
     */
    private function syncDevicesForClientNow(int $clientId): int
    {
        try {
            Log::info("Début de la synchronisation des devices pour le client {$clientId}");
            
            // Récupérer la configuration d'accès du client
            $accessConfig = DB::table('access_configs')->where('client_id', $clientId)->first();
            
            if (!$accessConfig) {
                Log::warning("Aucune configuration d'accès trouvée pour le client {$clientId}");
                Cache::forget('devices_syncing_' . $clientId);
                return 0;
            }
            
            $token = $accessConfig->general_token;
            
            // Récupérer toutes les devices de l'API
            $allDevices = $this->fetchAllDevicesFromAPI($token);
            
            if (empty($allDevices)) {
                Cache::forget('devices_syncing_' . $clientId);
                return 0;
            }
            
            // Synchroniser chaque device
            $syncedCount = 0;
            foreach ($allDevices as $deviceData) {
                if ($this->syncSingleDevice($deviceData, $clientId)) {
                    $syncedCount++;
                }
            }
            
            // SUPPRIMER les devices qui n'existent plus dans l'API
            $this->deleteMissingDevices($allDevices, $clientId);
            
            // Mettre à jour le cache
            Cache::put('devices_last_sync_' . $clientId, time(), now()->addHours(2));
            Cache::forget('devices_syncing_' . $clientId);
            
            Log::info("Synchronisation terminée pour le client {$clientId}: {$syncedCount} devices");
            
            return $syncedCount;
            
        } catch (\Exception $e) {
            Log::error("Erreur syncDevicesForClientNow client {$clientId}: " . $e->getMessage());
            Cache::forget('devices_syncing_' . $clientId);
            return 0;
        }
    }

    /**
     * Récupère TOUTES les devices depuis l'API (avec pagination)
     */
    private function fetchAllDevicesFromAPI(string $token): array
    {
        $allDevices = [];
        $page = 1;
        $hasMore = true;
        
        try {
            while ($hasMore && $page <= 20) { // Limite de sécurité
                $response = Http::withHeaders([
                    "Authorization" => "Token " . $token,
                    "Accept" => "application/json"
                ])
                ->timeout(30)
                ->get(rtrim(config('checktime.base_url'), '/') . '/iclock/api/terminals/', [
                    'page' => $page,
                    // L'API ignore `limit` et sert alors 10 elements par page ;
                    // `page_size` est le parametre qu'elle honore reellement.
                    'page_size' => 100,
                ]);
                
                if (!$response->successful()) {
                    Log::warning("Échec de récupération des devices - Page {$page}");
                    break;
                }
                
                $data = $response->json();
                
                if (!isset($data['data']) || !is_array($data['data']) || empty($data['data'])) {
                    break;
                }
                
                // Ajouter les devices de cette page
                $allDevices = array_merge($allDevices, $data['data']);
                
                // Vérifier s'il y a une page suivante
                $hasMore = isset($data['next']) && !empty($data['next']);
                $page++;
                
                // Petite pause pour éviter de surcharger l'API
                if ($hasMore) {
                    usleep(200000); // 0.2 seconde
                }
            }
            
            Log::info("Récupéré " . count($allDevices) . " devices depuis l'API");
            
        } catch (\Exception $e) {
            Log::error('Erreur fetchAllDevicesFromAPI: ' . $e->getMessage());
        }
        
        return $allDevices;
    }

    /**
     * Synchronise une seule device
     */
    private function syncSingleDevice(array $deviceData, int $clientId): bool
    {
        try {
            // Le numero de serie identifie le terminal ; l'alias est facultatif
            // et ne doit pas conditionner l'enregistrement (un terminal sans
            // alias n'apparaissait jamais dans la liste).
            if (empty($deviceData['sn'])) {
                return false;
            }

            $deviceCode = $deviceData['sn'];

            // Vérifier si la device existe déjà
            $existingDevice = Device::where('device_sn', $deviceCode)
                               ->where('client_id', $clientId)
                               ->first();

            // Préparer les données
            $deviceAttributes = [
                'alias' => ($deviceData['alias'] ?? null) ?: $deviceCode,
                'ip' => $deviceData['ip_address'] ?? null,
                'terminal_name' => $deviceData['terminal_name'] ?? null,
                'area_name' => $deviceData['area_name'] ?? null,
                // Derniere activite du terminal, ramenee en UTC (voir la methode).
                'last_sync' => $this->deviceActivityToUtc($deviceData),
                // Horodate notre propre passage : c'est cette colonne qui indique
                // si la liste affichee est fraiche ou non.
                'last_synced_at' => now(),
            ];

            if ($existingDevice) {
                // Mettre à jour la device existante
                $existingDevice->update($deviceAttributes);
                Log::debug("Device mise à jour: {$deviceCode} (client {$clientId})");
            } else {
                // Créer une nouvelle device
                $deviceAttributes['device_sn'] = $deviceCode;
                $deviceAttributes['client_id'] = $clientId;

                Device::create($deviceAttributes);
                Log::info("Device créée: {$deviceCode} (client {$clientId})");
            }
            
            return true;
            
        } catch (\Exception $e) {
            Log::error("Erreur syncSingleDevice {$deviceData['sn']}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Ramene `last_activity` en UTC.
     *
     * L'API exprime cet horodatage dans le fuseau du terminal, pas en UTC.
     * Mesure faite sur le terminal BSTI230914001 (Benin, terminal_tz = 1) :
     * l'API annonce 00:31:59 alors qu'il est 23:32:18 UTC. Interprete en UTC,
     * l'horodatage tombe 59 minutes dans le futur ; interprete en UTC+1, il a
     * 19 secondes — un battement plausible.
     *
     * Sans cette conversion, l'ecart mesure vaut toujours environ une heure et
     * aucun terminal ne peut passer sous un seuil de 3 minutes.
     */
    private function deviceActivityToUtc(array $deviceData): ?string
    {
        $activity = $deviceData['last_activity'] ?? null;

        if (empty($activity)) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($activity, $this->deviceTimezone($deviceData))
                ->setTimezone(config('app.timezone'))
                ->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            Log::warning("last_activity illisible pour {$deviceData['sn']} : {$activity}");

            return null;
        }
    }

    /**
     * Fuseau du terminal. `terminal_tz` est un decalage en heures (1 = UTC+1) ;
     * a defaut on retombe sur le fuseau de l'etablissement.
     */
    private function deviceTimezone(array $deviceData): string
    {
        if (isset($deviceData['terminal_tz']) && is_numeric($deviceData['terminal_tz'])) {
            return sprintf('%+03d:00', (int) $deviceData['terminal_tz']);
        }

        return config('checktime.devices.local_timezone', 'Africa/Porto-Novo');
    }

    /**
     * Supprime les devices qui n'existent plus dans l'API
     */
    private function deleteMissingDevices(array $apiDevices, int $clientId): void
    {
        try {
            // Extraire les codes de device de l'API
            $apiDeviceCodes = [];
            foreach ($apiDevices as $device) {
                if (!empty($device['sn'])) {
                    $apiDeviceCodes[] = $device['sn'];
                }
            }
            
            if (empty($apiDeviceCodes)) {
                return;
            }
            
            // Trouver les devices locales qui ne sont plus dans l'API
            $devicesToDelete = Device::where('client_id', $clientId)
                                ->whereNotIn('device_sn', $apiDeviceCodes)
                                ->get();
            
            // Supprimer les devices obsolètes
            $deletedCount = 0;
            foreach ($devicesToDelete as $device) {
                $device->delete();
                $deletedCount++;
                Log::info("Device supprimée: {$device->device_sn} (client {$clientId}) - n'existe plus dans l'API");
            }
            
            if ($deletedCount > 0) {
                Log::info("Supprimé {$deletedCount} devices obsolètes pour le client {$clientId}");
            }
            
        } catch (\Exception $e) {
            Log::error("Erreur deleteMissingDevices client {$clientId}: " . $e->getMessage());
        }
    }

    /**
     * Récupère les données LOCALES pour DataTables
     */
    public function getLocalDevices(Request $request)
    {
        if ($request->ajax()) {
            // Récupérer le client de l'utilisateur connecté
            $client = CurrentClient::get();
            
            if (!$client) {
                return DataTables::of([])->make(true);
            }
            
            $query = Device::where('client_id', $client->id);
            
            // Appliquer les filtres
            $this->applyFilters($query, $request);
            
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('code', function($device) {
                    return $device->device_sn ?? 'N/A';
                })
                ->addColumn('alias', function($device) {
                    return $device->alias ?? 'N/A';
                })
                ->addColumn('ip', function($device) {
                    return $device->ip ?? 'N/A';
                })
                ->addColumn('area_name', function($device) {
                    return $device->area_name ?? 'N/A';
                })
                ->addColumn('terminal_name', function($device) {
                    return $device->terminal_name ?? 'N/A';
                })
                ->addColumn('status', function($device) {
                    if ($device->isOnline()) {
                        return '<span class="badge bg-success-light text-success">
                            <i class="bi bi-check-circle-fill me-1 fs-6"></i> Actif
                        </span>';
                    }

                    return '<span class="badge bg-danger-light text-danger">
                        <i class="bi bi-x-circle-fill me-1 fs-6"></i> Inactif
                    </span>';
                })
                ->addColumn('last_sync', function($device) {
                    // La colonne s'intitule « Dernière activité » : on affiche donc
                    // bien l'activite du terminal, et non l'heure de notre synchro
                    // (reportee en seconde ligne).
                    if (!$device->last_sync) {
                        return '<span class="text-muted">Jamais</span>';
                    }

                    $classe = $device->isOnline() ? 'text-success' : 'text-danger';

                    $local = $device->last_sync
                        ->copy()
                        ->setTimezone(config('checktime.devices.local_timezone', 'Africa/Porto-Novo'));

                    $ligne = '<span>' . $local->format('d/m/Y H:i:s') . '</span><br>'
                        . '<small class="' . $classe . '">' . $this->humaniserDelai($device->last_sync) . '</small>';

                    if ($device->last_synced_at) {
                        $ligne .= '<br><small class="text-muted">synchro : '
                            . $this->humaniserDelai($device->last_synced_at) . '</small>';
                    }

                    return $ligne;
                })
                ->rawColumns(['status', 'last_sync'])
                ->make(true);
        }
    }

    /**
     * « il y a 42 s », « il y a 7 min »… Le seuil se comptant en minutes,
     * l'ancien affichage en jours ne permettait pas de le verifier a l'oeil.
     */
    private function humaniserDelai(\Carbon\Carbon $date): string
    {
        $secondes = max(0, $date->diffInSeconds(now(), false));

        if ($secondes < 60) {
            return "il y a {$secondes} s";
        }

        if ($secondes < 3600) {
            return 'il y a ' . intdiv($secondes, 60) . ' min';
        }

        if ($secondes < 86400) {
            return 'il y a ' . intdiv($secondes, 3600) . ' h';
        }

        $jours = intdiv($secondes, 86400);

        return "il y a {$jours} jour" . ($jours > 1 ? 's' : '');
    }

    /**
     * Applique les filtres
     */
    private function applyFilters($query, Request $request): void
    {
        // Filtre par SN (device_sn)
        if ($request->has('device_sn') && !empty($request->device_sn)) {
            $query->where('device_sn', 'LIKE', '%' . $request->device_sn . '%');
        }
        
        // Filtre par alias
        if ($request->has('alias') && !empty($request->alias)) {
            $query->where('alias', 'LIKE', '%' . $request->alias . '%');
        }

        // Filtre par IP
        if($request->has('ip') && !empty($request->ip)) {
            $query->where('ip', 'LIKE', '%' . $request->ip . '%');
        }
        
        // Filtre par zone
        if($request->has('area_name') && !empty($request->area_name)) {
            $query->where('area_name', 'LIKE', '%' . $request->area_name . '%');
        }
        
        // Filtre par terminal name
        if($request->has('terminal_name') && !empty($request->terminal_name)) {
            $query->where('terminal_name', 'LIKE', '%' . $request->terminal_name . '%');
        }
        
        // Filtre par statut (actif/inactif) — meme seuil que le badge affiche.
        if ($request->has('status') && !empty($request->status)) {
            $seuil = Device::onlineSince();

            if ($request->status == 'active') {
                $query->whereNotNull('last_sync')
                      ->where('last_sync', '>=', $seuil);
            } elseif ($request->status == 'inactive') {
                $query->where(function($q) use ($seuil) {
                    $q->whereNull('last_sync')
                      ->orWhere('last_sync', '<', $seuil);
                });
            }
        }
        
        // Tri par défaut
        $query->orderBy('device_sn', 'asc');
    }

    /**
     * Synchronisation manuelle via le bouton
     */
    public function sync(Request $request)
    {
        try {
            // Récupérer le client de l'utilisateur connecté
            $client = CurrentClient::get();
            
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun client associé à votre compte.'
                ], 404);
            }
            
            $clientId = $client->id;
            $force = $request->get('force', false);
            
            // Forcer la synchronisation en ignorant le cache
            if ($force) {
                Cache::forget('devices_last_sync_' . $clientId);
                Cache::forget('devices_syncing_' . $clientId);
            }
            
            // Lancer la synchronisation
            $syncedCount = $this->syncDevicesForClientNow($clientId);
            
            return response()->json([
                'success' => true,
                'message' => "Synchronisation terminée avec succès ({$syncedCount} devices)",
                'count' => $syncedCount
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erreur sync manuel: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Statut de synchronisation
     */
    public function syncStatus()
    {
        // Récupérer le client de l'utilisateur connecté
        $client = CurrentClient::get();
        
        if (!$client) {
            return response()->json([
                'total_devices' => 0,
                'last_sync' => 'Jamais',
                'is_syncing' => false,
                'client_name' => 'Non associé'
            ]);
        }
        
        $clientId = $client->id;

        // La date vient de la table et non du cache : le cache est vide apres un
        // `cache:clear` ou un redemarrage, alors que la colonne, elle, subsiste.
        $derniere = Device::where('client_id', $clientId)->max('last_synced_at');

        $enLigne = Device::where('client_id', $clientId)
            ->whereNotNull('last_sync')
            ->where('last_sync', '>=', Device::onlineSince())
            ->count();

        $total = Device::where('client_id', $clientId)->count();

        $status = [
            'total_devices' => $total,
            'online_devices' => $enLigne,
            'offline_devices' => $total - $enLigne,
            'offline_after' => Device::offlineAfterSeconds(),
            'last_sync' => $derniere
                ? \Carbon\Carbon::parse($derniere)
                    ->setTimezone(config('checktime.devices.local_timezone', 'Africa/Porto-Novo'))
                    ->format('d/m/Y H:i:s')
                : 'Jamais',
            'is_syncing' => Cache::get('devices_syncing_' . $clientId, false),
            'client_name' => $client->raison_sociale ?? 'Client #' . $clientId
        ];

        return response()->json($status);
    }

    /**
     * Vider et resynchroniser tous les appareils du client
     */
    public function resetAndSync(Request $request)
    {
        try {
            // Récupérer le client de l'utilisateur connecté
            $client = CurrentClient::get();
            
            if (!$client) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun client associé à votre compte.'
                ], 404);
            }
            
            $clientId = $client->id;
            
            // Vider tous les appareils du client
            Device::where('client_id', $clientId)->delete();
            Log::info("Tous les appareils du client {$clientId} ont été supprimés");
            
            // Vider le cache
            Cache::forget('devices_last_sync_' . $clientId);
            Cache::forget('devices_syncing_' . $clientId);
            
            // Resynchroniser
            $syncedCount = $this->syncDevicesForClientNow($clientId);
            
            return response()->json([
                'success' => true,
                'message' => "Base de données vidée et resynchronisée ({$syncedCount} devices)"
            ]);
            
        } catch (\Exception $e) {
            Log::error('Erreur resetAndSync: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }
}
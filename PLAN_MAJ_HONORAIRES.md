# Plan de mise à jour — Module « Honoraires Cliniques »

Document de cadrage technique pour l'application du cahier des charges
`CHECKTIME-CLINIQUE PAYE.docx` sur le projet CheckTime-Hospital.

---

## 0. Rappel de l'existant (analyse effectuée)

**Stack** (`composer.json`) : Laravel 9 / PHP ^8.0.2, `spatie/laravel-permission` (RBAC,
rôle `client`), `barryvdh/laravel-dompdf` (PDF), `yajra/laravel-datatables-oracle` (tables
serveur), `laravel/sanctum`, `laravel/ui`.

**Architecture** : monolithe modulaire par packages locaux, autoloadés PSR-4 depuis
`composer.json` et enregistrés dans `config/app.php:190-193` :

| Package | Namespace | Préfixe routes | Contenu |
|---|---|---|---|
| `packages/vendor/employee` | `Vendor\Employee` | `/areas`, `/departments`, `/employees` | référentiel RH |
| `packages/vendor/planning` | `Vendor\Planning` | `/work-hours`, `/employee-schedules`, `/schedules` | horaires, calendrier, tours de garde |
| `packages/vendor/attendance` | `Vendor\Attendance` | `/admin/daily-attendance` | pointages, présences, absences, retards |
| `packages/vendor/report` | `Vendor\Report` | `/admin/reports` | rapports + exports PDF |

Chaque package : `src/XServiceProvider.php` (`loadRoutesFrom` + `loadViewsFrom` avec un
namespace de vue court, ex. `report::`), `src/Controllers`, `src/Views`, `src/routes/web.php`.
Middleware standard : `['web','auth','role:client','client.active']`.

**Modèles Eloquent** : tous dans `app/Models` (les packages ne portent pas de modèles).
Multi-tenance par `client_id` sur quasi toutes les tables.

**Base de données actuelle — tables utiles au module** :

- `employees` : `client_id`, `emp_code`, `first_name`, `last_name`, `area_name`,
  `dept_name`, `phone`, `email`, `status`. Casts `encrypted` sur `first_name`,
  `area_name`, `dept_name`.
- `employee_schedules` : `schedule_type` (`fixe|rotation|planifie`), `day_of_week`,
  `specific_date`, `start_time`, `end_time`, `break_minutes`, `repeat_weekly`,
  `start_date`/`end_date`, `custom_days` (json), `is_active`.
- `work_hour_types`, `schedule_rotations`, `daily_plannings` (unique `employee_id`+`planning_date`), `holidays`.
- `daily_attendance` (migration) — **attention**, le modèle `DailyAttendance` n'a pas de
  `$table` et vise donc `daily_attendances` avec des colonnes différentes
  (`attendance_date`, `check_in`, `check_out`, `work_hours`, `is_late`, `is_early_leave`,
  `is_overtime`, `raw_data`). Idem `AttendanceTransaction` : modèle présent, **migration absente**.
- `employee_permissions`, `leaves` + `leave_types`, `missions`.
- `settings` (1 par client : email, `email_is_active`, `email_employees_is_active`, `sms_is_active`, `sms_credit`).
- `signataires` / `signataire_postes` (cartouche de signature des PDF).
- `pdf_exports` / `pdf_export_params` (suivi des exports asynchrones).

**Envois automatiques déjà en place** (`app/Console/Kernel.php:16-43`) :
`attendance:send-weekly-reports` (samedi 9h), `reports:send-monthly-rh` (le 31 à 9h),
`attendance:send-weekly-sms`. Mailables dans `app/Mail`, vues dans `resources/views/emails`.
Timezone configurée : `Africa/Casablanca`.

**Ce qui est déjà couvert par le cahier des charges** : point 9 (Rapports > Historique des
pointages), point 10 (Terminal de pointage), point 11 (Paramètres), point 7 (Autorisations
d'absence : Permission / Mission / Congé). → **Aucun développement**, seulement du
rebranding de libellés si demandé.

---

## 1. Points bloquants / à faire valider par le client

Ces points doivent être arbitrés **avant** le démarrage du lot 3 (moteur de calcul).
Je propose une règle par défaut pour chacun afin de ne pas bloquer les lots 1 et 2.

### 1.1 Définition de « Heure validée » — **bloquant**

Les 3 lignes d'exemple du cahier des charges ne sont pas cohérentes entre elles :

| Ligne | Prévu | Effectué | « Heure validée » du doc | Durée réelle |
|---|---|---|---|---|
| 01 | 01/06 08h00 → 02/06 08h00 (24h) | 07h47 → 08h15 (J+1) | 24h28min | 24h28 ✅ |
| 02 | 04/06 08h00 → 06/06 08h00 (48h) | 08h05 → 08h05 (J+2) | 24h | 48h ❌ |
| 03 | 08/06 08h00 → 09/06 08h00 (24h) | 07h03 → 10h58 | 1h55 | ~27h55 ❌ |

De plus la colonne « Cumul de retard » vaut 5 en ligne 02 (retard réel 5 min ✅) mais aussi
5 en ligne 03 alors que l'employé est arrivé **en avance** (07h03 pour 08h00).

> **Règle par défaut retenue si pas d'arbitrage** :
> `heure_validée = durée(intersection(intervalle_prévu, intervalle_effectué))`, plafonnée à
> la durée prévue ; `retard = max(0, entrée_réelle − début_prévu)` ;
> `départ_anticipé = max(0, fin_prévue − sortie_réelle)`.
> Cette règle reproduit la ligne 01 (à la troncature près) et est la seule qui soit
> économiquement défendable (on ne paie pas au-delà du planning).

### 1.2 Double source du taux horaire — **bloquant**

Le point 3 définit une **Gestion des Taux** (taux = f(spécialité, type d'occupation,
profil)) et le point 4 met un champ **TAUX HORAIRE** directement sur le **Poste**.

> **Règle par défaut retenue** : `positions.hourly_rate` = taux de base du poste ;
> la table `rates` = surcharge contextuelle. Résolution à la vacation :
> `rates(speciality, profile, occupation_type)` → sinon `positions.hourly_rate`.
> Le type d'occupation (Jour / Nuit / Weekend / Férié) est déduit du créneau planifié et
> du calendrier `holidays`.

### 1.3 Champ Spécialité grisé — **probable coquille du document**

Le doc écrit : *« Si personnel soignant, le champ spécialité devient grisé »*. C'est
l'inverse de la logique métier (Cardiologie / Pédiatrie / Gynécologie sont des spécialités
de soignants).

> **Règle par défaut retenue** : spécialité **obligatoire** si `staff_type = soignant`,
> **grisée/nulle** si `staff_type = administration`.

### 1.4 Référentiels non prévus au menu

Les points 3 et 4 consomment **Profil** (Professeur, Docteur, Infirmier, Aide-soignant) et
**Type d'occupation** (Jour, Nuit, Weekend, Jour férié) mais aucun menu de gestion n'est
prévu pour eux.

> **Proposition** : deux référentiels CRUD supplémentaires (`staff_profiles`,
> `occupation_types`), pré-remplis par seeder, regroupés dans le menu sous
> « Référentiels ». Coût marginal, évite un enum figé en base.

### 1.5 Périodicité de la « Fiche de présence et ponctualité »

Le point 8.2 se génère **par mois** mais le doc demande un envoi **« tous les dimanches à
09H »**.

> **Règle par défaut retenue** : envoi **hebdomadaire** le dimanche 09h portant sur le
> **mois en cours à date** (cumul glissant), + envoi de clôture le 1er du mois.

### 1.6 Fuseau horaire

Les montants sont en **F CFA** et les noms d'exemple (AHO, ADJOU, EGLO) situent le client
en zone UEMOA (UTC+1), alors que `Kernel.php` planifie tout en `Africa/Casablanca`.

> **Action** : basculer les nouvelles tâches sur `Africa/Porto-Novo` (ou `Africa/Lome`) et
> confirmer s'il faut aussi migrer les tâches existantes.

### 1.7 Dette technique préalable — **bloquant pour le lot 3**

Le décalage `daily_attendance` (migration) vs `daily_attendances` (modèle) et l'absence de
migration pour `attendance_transactions` doivent être tranchés : le moteur de calcul des
honoraires lit ces deux tables. Voir lot 0.

---

## 2. Découpage en lots

### Lot 0 — Stabilisation du socle (prérequis) — ⚠️ PARTIELLEMENT LIVRÉ

> **Livré** : les deux migrations de référence manquantes. Constat relevé sur la base de
> production : `daily_attendance` (singulier, créée par la migration de décembre) **n'existe
> plus** ; c'est `daily_attendances` qui porte les données (3 225 lignes), via une migration
> enregistrée dont **le fichier était absent du dépôt**. `attendance_transactions`
> (598 lignes) existait **sans aucune migration**, ni fichier ni enregistrement. Les deux
> fichiers sont désormais présents, gardés par `hasTable` donc sans effet là où les tables
> existent, et `App\Models\DailyAttendance` déclare explicitement `$table`.
>
> **Reste à faire** : le point 3 ci-dessous (colonnes fantômes), qui ne bloque pas le calcul
> des honoraires mais laisse deux filtres inopérants dans l'application.
>
> Autre constat, non traité : 5 autres migrations sont enregistrées en base sans fichier
> (`add_country_to_clients`, `password_reset_tokens`, `create_sms_globals_table`,
> `create_sms_transactions_table`, `add_logo_to_clients_table`). Une installation neuve
> ne reproduira pas ce schéma.


1. Créer une migration de vérité pour la table de présence quotidienne : conserver le nom
   réellement utilisé en production, ajouter `$table` explicite sur le modèle
   `App\Models\DailyAttendance`, et aligner les colonnes attendues par le code
   (`attendance_date`, `check_in`, `check_out`, `work_hours`, `late_minutes`,
   `early_leave_minutes`, `is_late`, `is_early_leave`, `is_overtime`, `raw_data`).
2. Ajouter la migration manquante `attendance_transactions` (colonnes déduites du
   `$fillable` de `App\Models\AttendanceTransaction`).
3. **Colonnes fantômes sur `employees`** — confirmé empiriquement pendant le lot 2 :
   `EmployeeController::bulkUpsertEmployees()` écrit `zone_id`, `department_id` et
   `metadata`, or **aucune de ces trois colonnes n'existe** sur la table. Elles sont
   silencieusement ignorées par la protection contre l'assignation de masse. Conséquences
   en production aujourd'hui :
   - `EmployeeController::applyFilters()` filtre sur `zone_id` → filtre toujours vide ;
   - `Vendor\Report\CustomReportController` lit `$employee->department_id` → toujours
     `null`, donc le filtre par département du rapport de ponctualité ne fonctionne pas ;
   - la charge utile brute de l'API (`metadata`) n'est jamais conservée, ce qui prive
     l'application de toute possibilité de rejeu ou de diagnostic.

   Décider pour chacune : créer la colonne, ou supprimer l'écriture et le code qui la lit.

> Sans ce lot, le calcul des honoraires reposera sur un schéma non reproductible entre
> environnements.

---

### Lot 1 — Référentiels (points 1 à 4 du CDC) — ✅ LIVRÉ

> Écart assumé par rapport au plan initial : les routes sont nommées
> `honoraires.banks.*`, `honoraires.specialities.*`, etc. (et non `banks.*`) afin
> d'éviter toute collision avec les noms de routes existants.
>
> Le CRUD des 6 référentiels est mutualisé dans
> `Vendor\Honoraire\Controllers\ReferentialController` et
> `honoraire::partials.referential` : chaque référentiel ne déclare que ses règles
> de validation, ses colonnes et son formulaire.


**Nouveau package** `packages/vendor/honoraire` → namespace `Vendor\Honoraire`, préfixe de
routes `/honoraires`, namespace de vues `honoraire::`.

À créer, en calquant `packages/vendor/employee` :
- `packages/vendor/honoraire/composer.json`
- `packages/vendor/honoraire/src/HonoraireServiceProvider.php`
- `packages/vendor/honoraire/src/routes/web.php`
- Ajout `"Vendor\\Honoraire\\": "packages/vendor/honoraire/src"` dans `composer.json` (autoload PSR-4)
- Ajout `Vendor\Honoraire\HonoraireServiceProvider::class` dans `config/app.php` (~ligne 193)
- `composer dump-autoload`

#### Migrations

```
create_banks_table
  id, client_id FK cascade, name, address nullable, is_active bool default true, timestamps
  unique(client_id, name)

create_specialities_table
  id, client_id FK cascade, name, code nullable, is_active bool default true, timestamps
  unique(client_id, name)

create_staff_profiles_table          -- Professeur, Docteur, Infirmier, Aide-soignant
  id, client_id FK cascade, name, is_active bool default true, timestamps
  unique(client_id, name)

create_occupation_types_table        -- Jour, Nuit, Weekend, Jour férié
  id, client_id FK cascade, name, code, start_time nullable, end_time nullable,
  applies_to_weekend bool, applies_to_holiday bool, is_active, timestamps
  unique(client_id, code)

create_positions_table               -- Postes
  id, client_id FK cascade,
  staff_type enum('soignant','administration'),
  speciality_id FK nullable nullOnDelete,
  staff_profile_id FK nullable nullOnDelete,
  name, hourly_rate decimal(12,2) default 0,
  is_active bool default true, timestamps
  index(client_id, is_active)

create_rates_table                   -- Taux contextuels
  id, client_id FK cascade,
  speciality_id FK nullable, staff_profile_id FK nullable, occupation_type_id FK,
  hourly_rate decimal(12,2), is_active bool default true, timestamps
  unique(client_id, speciality_id, staff_profile_id, occupation_type_id)
```

#### Modèles (`app/Models`, convention du projet)

`Bank`, `Speciality`, `StaffProfile`, `OccupationType`, `Position`, `Rate` — avec
`belongsTo(Client)`, scopes `active()` / `forClient($id)`, et `$casts` cohérents.
⚠️ Ne **pas** mettre de cast `encrypted` sur les colonnes filtrées/triées en SQL
(leçon des champs `encrypted` de `Employee`/`Client` qui cassent les `LIKE`).

#### Contrôleurs + vues

6 CRUD identiques, calqués sur `Vendor\Employee\Controllers\DepartmentController`
(DataTables serveur yajra + modales Bootstrap store/update/destroy + toggle `is_active`) :
`BankController`, `SpecialityController`, `StaffProfileController`,
`OccupationTypeController`, `PositionController`, `RateController`.

Spécificités :
- `PositionController` : la vue grise dynamiquement `speciality_id` selon `staff_type` (JS),
  et la validation serveur applique `required_if:staff_type,soignant`.
- `RateController` : les selects Spécialité/Profil/Type d'occupation sont alimentés par les
  référentiels du client courant.

#### Seeder

`HonoraireReferentialSeeder` : `staff_profiles` (Professeur, Docteur, Infirmier,
Aide-soignant) et `occupation_types` (Jour, Nuit, Weekend, Jour férié) par client.

---

### Lot 2 — Gestion du personnel (point 5 du CDC) — ✅ LIVRÉ

> `address` était déjà saisie dans l'interface et transmise à l'API biométrique, mais
> aucune colonne locale ne l'accueillait : elle était systématiquement vide à la relecture.
> La migration corrige ce point au passage.
>
> `store()` / `update()` ne persistaient rien en local (ils déléguaient tout à l'API puis
> resynchronisaient). Les quatre champs étant inconnus de l'API, ils sont désormais écrits
> localement après la synchronisation, via `saveLocalOnlyFields()`.


`employees` reçoit les champs manquants :

```
add_honoraire_fields_to_employees_table
  address        string nullable
  position_id    FK positions nullable nullOnDelete
  bank_id        FK banks     nullable nullOnDelete
  account_number string nullable          -- cast encrypted (donnée bancaire)
```

- `App\Models\Employee` : ajouter au `$fillable`, ajouter `position()` / `bank()`,
  cast `account_number => 'encrypted'`.
- `Vendor\Employee\Controllers\EmployeeController` : étendre `store()` / `update()` +
  validation, et ajouter les colonnes Poste / Banque / N° compte à la vue
  `employee::employees.index`.
- Attention : `EmployeeController` synchronise les employés depuis l'API biométrique
  externe. Le `sync`/`forceSync` ne doit **pas** écraser `position_id`, `bank_id`,
  `account_number`, `address` (champs saisis manuellement) → cibler explicitement les
  colonnes mises à jour dans les `updateOrCreate`.

---

### Lot 3 — Honoraires : paramétrage + moteur de calcul (point 6 du CDC) — ✅ LIVRÉ

> Livré sur les **règles par défaut** des §1.1 et §1.2, validées par le client.
>
> Un paramètre supplémentaire, `penalty_mode`, a été ajouté pour lever une ambiguïté que le
> CDC ne tranche pas : un seuil dépassé applique-t-il la pénalité **une seule fois** ou **par
> tranche entamée** ? Défaut : par tranche. Modifiable dans l'écran des règles.
>
> Un second paramètre, `punch_tolerance_minutes` (défaut 240), définit la fenêtre autour
> d'une vacation planifiée dans laquelle un pointage lui est rattaché. Indispensable pour
> les gardes de 24 h et 48 h, où les pointages ne tombent pas le jour de la vacation.
>
> Le point 3.2 (impression et envoi du planning hebdomadaire) est reporté aux lots 4 et 5,
> où il rejoint les autres états PDF et les envois automatiques.


#### 3.1 Règles de pénalités et avantages (6.1)

```
create_honorarium_settings_table
  id, client_id FK cascade unique,
  penalty_enabled          bool default true,   -- toggle « Pénalité de retard ou absence »
  absence_count_threshold  unsignedInteger default 1,
  absence_penalty_percent  decimal(5,2) default 7.00,
  late_minutes_threshold   unsignedInteger default 30,
  late_penalty_percent     decimal(5,2) default 5.00,
  overtime_enabled         bool default true,   -- toggle « Heure supplémentaire »
  overtime_minutes_threshold unsignedInteger default 30,
  overtime_bonus_percent   decimal(5,2) default 5.00,
  timestamps
```

Écran `honoraire::settings.index` : formulaire unique reproduisant les phrases du CDC avec
les valeurs entre crochets en `<input>` inline, + 2 interrupteurs. Route
`GET|POST /honoraires/parametres`.

#### 3.2 Planning des honoraires (6.2)

**Réutilisation** de l'existant (`Vendor\Planning`) — le CDC dit explicitement « comme celui
des jours fixes et planning avec les tours de garde de CHECKTIME ». Concrètement :

- Écran = `schedules.calendar` + `employee-schedules.index` déjà en place.
- **À ajouter** : impression du planning **d'une semaine donnée** →
  `GET /honoraires/planning/export-pdf?week=YYYY-Www` (vue
  `honoraire::planning.exports.weekly-pdf`, DomPDF, orientation paysage, cartouche
  signataires réutilisé).
- **À ajouter** : envoi du planning de la semaine à chaque personnel, **dimanche 10h**
  (lot 5).

#### 3.3 Service de calcul — `app/Services/HonorariumService.php`

Cœur du module. API :

```php
computeEmployeeMonth(Employee $e, int $year, int $month): array
// -> ['lines' => [...], 'totals' => [...]]
```

Algorithme par employé et par mois :

1. **Vacations prévues** : `daily_plannings` (ou reconstruction depuis `employee_schedules`
   + `schedule_rotations` + `holidays`) → intervalles `(début_prévu, fin_prévu)`.
   Gère les vacations à cheval sur plusieurs jours (garde 24h / 48h).
2. **Vacations effectuées** : appariement des punchs `attendance_transactions` /
   `daily_attendance` à chaque vacation prévue (fenêtre de tolérance paramétrable, ex. ±4h
   autour des bornes) → `(entrée_réelle, sortie_réelle)`.
3. **Heure validée** : règle §1.1.
4. **Retard / départ anticipé** : règle §1.1, cumulés en minutes sur le mois.
5. **Absences** : vacation prévue sans punch **et** non couverte par une `leave` approuvée,
   une `employee_permission` approuvée ou une `mission` → absence non justifiée.
6. **Heures supplémentaires** : `max(0, effectué − prévu)` cumulé sur le mois.
7. **Taux applicable** : résolution §1.2 → `montant_ligne = heures_validées × taux`.
8. **Montant brut** = Σ montants de ligne.
9. **Pénalités / bonus** (sur le brut, si activés) :
   - `si absences_non_justifiées >= absence_count_threshold` → `− brut × absence_penalty_percent%`
     (⚠️ à confirmer : par palier ou une seule fois ? défaut = **par tranche atteinte**)
   - `si retard_cumulé_mois >= late_minutes_threshold` → `− brut × late_penalty_percent%`
   - `si heures_sup_mois >= overtime_minutes_threshold` → `+ brut × overtime_bonus_percent%`
10. **Montant net** = brut − pénalités + bonus.
11. **Taux de présence** = jours présents / jours planifiés × 100.
    **Taux de ponctualité** = jours sans retard / jours présents × 100.

#### 3.4 Persistance des calculs

Pour que le PDF envoyé, le récap Directeur et l'état de virement soient **cohérents et
rejouables**, on fige le calcul à la validation du mois :

```
create_honorarium_runs_table
  id, client_id FK cascade, period_year smallint, period_month tinyint,
  status enum('draft','validated','paid') default 'draft',
  total_gross decimal(14,2), total_net decimal(14,2),
  generated_at datetime nullable, validated_at datetime nullable,
  validated_by FK users nullable, timestamps
  unique(client_id, period_year, period_month)

create_honorarium_lines_table
  id, run_id FK cascade, employee_id FK cascade,
  position_name, hourly_rate decimal(12,2),          -- snapshots
  bank_name nullable, account_number nullable,        -- snapshots (encrypted)
  planned_minutes, worked_minutes, validated_minutes int,
  late_minutes, early_leave_minutes, overtime_minutes int,
  absence_count int, presence_rate decimal(5,2), punctuality_rate decimal(5,2),
  gross_amount, late_penalty_amount, absence_penalty_amount,
  overtime_bonus_amount, net_amount decimal(14,2),
  observation text nullable, timestamps
  unique(run_id, employee_id)

create_honorarium_line_details_table   -- 1 ligne = 1 vacation (lignes 01, 02, 03 des fiches)
  id, line_id FK cascade, sequence int,
  planned_start datetime, planned_end datetime,
  actual_start datetime nullable, actual_end datetime nullable,
  validated_minutes int, late_minutes int, early_leave_minutes int,
  is_absence bool, occupation_type_id FK nullable,
  hourly_rate decimal(12,2), amount decimal(14,2),
  observation string nullable, timestamps
```

Flux écran : **Aperçu** (calcul à la volée, aucune écriture) → **Générer/Valider le mois**
(écrit `run` + `lines` + `details`) → **Marquer payé**. Les exports PDF et les envois mail
lisent le `run` validé s'il existe, sinon calculent à la volée.

---

### Lot 4 — États et exports PDF (point 8 du CDC) — ✅ LIVRÉ

> Les quatre états lisent la **clôture du mois si elle existe**, sinon calculent à la volée.
> C'est ce qui garantit que la fiche envoyée au personnel, le récapitulatif du Directeur et
> l'état de virement affichent le même montant : vérifié en modifiant un taux après clôture,
> les états ne bougent pas.
>
> Deux écarts assumés par rapport au CDC, tous deux dans l'état de virement (8.5) :
> les bénéficiaires à 0 F sont exclus (un virement sans montant n'a pas lieu d'être), et
> un encadré signale ceux dont la banque ou le numéro de compte manque, pour éviter
> d'envoyer un état incomplet à la banque.


Placés dans `packages/vendor/honoraire/src/Views/reports/` + un
`HonorariumReportController`. Réutiliser DomPDF, le cartouche `Signataire` et le pattern
d'export asynchrone `pdf_exports` / `GeneratePresenceReportPdf` si le volume l'exige.

| § CDC | État | Route | Filtres | Particularités |
|---|---|---|---|---|
| 8.1 | Historique des pointages | — | — | **Existant**, rien à faire |
| 8.2 | Fiche de présence et ponctualité | `/honoraires/rapports/presence-ponctualite` | mois + 1 ou tous les personnels | **saut de page par personnel** ; colonnes : N°, Horaire prévu (début/fin), Horaire effectué (début/fin), Heure validée, Cumul retard+départ anticipé (min), Nb absences, Observation ; ligne TOTAL |
| 8.3 | Fiche de pointage des honoraires | `/honoraires/rapports/fiche-honoraires` | mois + 1 ou tous | saut de page par personnel ; colonnes : N°, Horaire prévu, Horaire effectué, Heure validée, Taux horaire, Montant ; bloc final `MONTANT TOTAL À PAYER = TOTAL − pénalité retard − pénalité absence` avec les % rappelés depuis 6.1 |
| 8.4 | Point d'assiduité et montant total | `/honoraires/rapports/assiduite` | mois | 1 ligne par personnel : N°, Nom, Taux de présence, Nb absences, Taux de ponctualité, Cumul retard (min), Montant payé (F CFA), Observation ; ligne MONTANT TOTAL |
| 8.5 | État de virement des honoraires | `/honoraires/rapports/etat-virement` | mois | N°, Nom, Montant payé (F CFA), Nom de la banque, N° de compte ; ligne TOTAL ; destiné à la banque |

Formatage : montants en F CFA, séparateur d'espace (`10 623`), 0 décimale.
Durées au format `24h28min`.

---

### Lot 5 — Envois automatiques (points 6.2 et 8 du CDC) — ✅ LIVRÉ

> **Bug bloquant corrigé au passage** : `app/Console/Kernel.php` référençait `SyncZonesJob`
> sans l'importer, donc `schedule:run` levait une `Error` **avant d'enregistrer la moindre
> tâche**. Aucun envoi automatique du projet ne fonctionnait — ni les rapports hebdomadaires,
> ni le rapport RH mensuel, ni les SMS. L'import manquant est ajouté ; `schedule:list`
> affiche désormais les 11 tâches.
>
> Le point 3.2 (impression du planning hebdomadaire) est livré ici : PDF téléchargeable
> depuis l'écran des états, et pièce jointe de l'envoi du dimanche.
>
> Les quatre commandes acceptent `--dry-run`, `--client=` et une option de période
> (`--week=` ou `--period=`), ce qui permet de rejouer un envoi sans attendre l'échéance.


Nouvelles commandes dans `app/Console/Commands`, mailables dans `app/Mail`, vues dans
`resources/views/emails` — en calquant `SendWeeklyAttendanceReports` (boucle clients →
contrôle `Setting::email_employees_is_active` → boucle employés avec email → `Mail::to()`
→ log `email_logs`).

| Commande | Destinataire | Fréquence CDC | `Kernel.php` |
|---|---|---|---|
| `honoraires:send-weekly-planning` | chaque personnel | dimanche **10h** | `->weeklyOn(Schedule::SUNDAY, '10:00')` |
| `honoraires:send-weekly-presence` | chaque personnel | dimanche **09h** | `->weeklyOn(Schedule::SUNDAY, '09:00')` |
| `honoraires:send-monthly-fiche` | chaque personnel | 1er du mois **09h** | `->monthlyOn(1, '09:00')` |
| `honoraires:send-monthly-director` | Directeur (`clients.directeur` / `settings.email`) | 1er du mois **10h** | `->monthlyOn(1, '10:00')` |

Chaque commande : timezone `Africa/Porto-Novo` (§1.6), `->withoutOverlapping()`,
PDF généré en pièce jointe, traçabilité dans `email_logs`, et option `--dry-run` +
`--client=` pour les tests.

⚠️ `queue:work --stop-when-empty` tourne déjà `everyMinute()` : les envois volumineux
doivent être poussés en queue (`ShouldQueue`) plutôt qu'exécutés en synchrone dans la
commande, pour éviter les timeouts.

---

### Lot 6 — Navigation et habilitations — ✅ LIVRÉ

> **Constat préalable** : le projet n'utilisait Spatie que pour le rôle `client`. Il n'existait
> **aucune permission** en base, et aucun écran n'était protégé autrement que par
> `role:client` + `client.active`.
>
> Le module Honoraires introduit donc le premier jeu de permissions du projet — 8 permissions
> séparant consultation et modification. Elles sont **intégralement attribuées au rôle
> `client`** par `HonorairePermissionSeeder`, de sorte que le comportement des comptes
> existants est strictement inchangé (vérifié par un test de non-régression).
>
> Conséquence à connaître : un compte `client` dont le rôle n'a pas reçu ces permissions
> obtiendra un 403 sur les écrans honoraires — et uniquement sur ceux-là. Le remède est de
> rejouer le seeder, désormais appelé par `DatabaseSeeder`.
>
> Les autres modules (employés, plannings, présences, rapports) restent sans permissions :
> les y étendre est un chantier à part, à arbitrer.


`resources/views/components/side-bar.blade.php` — nouvelle arborescence, insérée entre
« Gestion des Employés » et « Gestion des Plannings » :

```
Référentiels                                              ✅ livré (lot 1)
  ├─ Banques                  honoraires.banks.index
  ├─ Spécialités              honoraires.specialities.index
  ├─ Profils                  honoraires.staff-profiles.index      (§1.4)
  ├─ Types d'occupation       honoraires.occupation-types.index    (§1.4)
  ├─ Taux                     honoraires.rates.index
  └─ Postes                   honoraires.positions.index

Gestion des Honoraires
  ├─ Règles pénalités/avantages   honoraires.settings
  ├─ Planning des honoraires      honoraires.planning
  └─ Calcul du mois               honoraires.runs.index

Rapports des Présences   (sous-menu existant, à compléter)
  ├─ …existant…
  ├─ Fiche de présence et ponctualité
  ├─ Fiche de pointage des honoraires
  ├─ Point d'assiduité et montant total
  └─ État de virement des honoraires
```

Permissions Spatie : ajouter les permissions `honoraire.*` et les attacher au rôle
`client` via un seeder, en cohérence avec l'existant.

---

## 3. Récapitulatif des livrables

| Type | Nombre | Détail |
|---|---|---|
| Migrations | ~13 | 6 référentiels + 1 alter `employees` + 1 settings + 3 honorarium + 2 correctives (lot 0) |
| Modèles | ~10 | `Bank`, `Speciality`, `StaffProfile`, `OccupationType`, `Position`, `Rate`, `HonorariumSetting`, `HonorariumRun`, `HonorariumLine`, `HonorariumLineDetail` |
| Package | 1 | `packages/vendor/honoraire` (provider, routes, vues) |
| Contrôleurs | ~9 | 6 CRUD + `HonorariumSettingController` + `HonorariumRunController` + `HonorariumReportController` |
| Service | 1 | `HonorariumService` (moteur de calcul) |
| Vues Blade | ~16 | 6 index CRUD + 2 honoraires + 5 PDF + planning PDF + emails |
| Commandes | 4 | envois automatiques |
| Mailables | 4 | + 4 vues email |
| Seeders | 2 | référentiels + permissions |
| Fichiers modifiés | 5 | `composer.json`, `config/app.php`, `app/Console/Kernel.php`, `side-bar.blade.php`, `EmployeeController` + sa vue |

## 4. Ordre d'exécution recommandé

```
Lot 0  Stabilisation socle          ── prérequis technique
Lot 1  Référentiels                 ── indépendant, démarrable immédiatement
Lot 2  Personnel                    ── dépend du lot 1
Lot 3  Paramétrage + moteur calcul  ── dépend des lots 0, 1, 2 + arbitrages §1.1 et §1.2
Lot 4  États PDF                    ── dépend du lot 3
Lot 5  Envois automatiques          ── dépend des lots 3 et 4
Lot 6  Navigation et habilitations  ── en continu
```

Les lots 1, 2 et 6 sont livrables **sans attendre** les arbitrages du §1 ; seuls les lots 3
à 5 en dépendent.

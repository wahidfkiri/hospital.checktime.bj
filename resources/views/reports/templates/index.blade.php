@extends('layouts.app')

@section('content')
{{-- L'enveloppe #main / #main-content decale le contenu de la barre laterale
     fixe. Sans elle, la page se glisse sous la barre et devient illisible. --}}
<div id="main" class="layout-navbar navbar-fixed">
    <x-nav-bar />
    <div id="main-content">
<div class="page-heading">
    <div class="page-title">
        <div class="row">
            <div class="col-12 col-md-6 order-md-1 order-last">
                <h3>Modèles d'édition</h3>
                <p class="text-subtitle text-muted">
                    Choisissez les tableaux et les colonnes à faire figurer sur le PDF du
                    rapport d'assiduité et de ponctualité.
                </p>
            </div>
            <div class="col-12 col-md-6 order-md-2 order-first">
                <nav aria-label="breadcrumb" class="breadcrumb-header float-start float-lg-end">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('home') }}">Tableau de bord</a></li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('reports.custom.presence') }}">Assiduité et ponctualité</a>
                        </li>
                        <li class="breadcrumb-item active">Modèles d'édition</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>

    <section class="section">
        <div class="row">
            {{-- ── Liste des modèles ─────────────────────────────────────── --}}
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Modèles enregistrés</h5>
                        <button type="button" class="btn btn-sm btn-primary" id="btn-nouveau">
                            <i class="bi bi-plus-lg me-1"></i> Nouveau
                        </button>
                    </div>
                    <div class="card-body">
                        <div id="liste-modeles" class="list-group"></div>
                        <div class="alert alert-light border mt-3 mb-0" style="font-size: .85rem;">
                            <i class="bi bi-info-circle me-1"></i>
                            Le modèle marqué <span class="badge bg-primary">Par défaut</span> est
                            celui présélectionné au moment de l'export.
                        </div>
                    </div>
                </div>
            </div>

            {{-- ── Éditeur ───────────────────────────────────────────────── --}}
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0" id="titre-editeur">Nouveau modèle</h5>
                    </div>
                    <div class="card-body">
                        <form id="form-modele">
                            <input type="hidden" id="modele_id">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="modele_nom" class="form-label">Nom du modèle <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="modele_nom" maxlength="150"
                                           placeholder="Ex. : Rapport direction — synthèse">
                                </div>
                                <div class="col-md-6">
                                    <label for="modele_description" class="form-label">Description</label>
                                    <input type="text" class="form-control" id="modele_description" maxlength="255"
                                           placeholder="À quoi sert ce modèle ?">
                                </div>
                            </div>

                            {{-- Sections et colonnes --}}
                            <h6 class="mb-2">Tableaux et colonnes à afficher</h6>
                            <div class="row g-3">
                                @foreach($groups as $groupKey => $group)
                                    <div class="col-12 col-xl-6">
                                        <div class="card border h-100">
                                            <div class="card-header py-2 d-flex align-items-center justify-content-between">
                                                <div class="form-check mb-0">
                                                    <input class="form-check-input groupe-check" type="checkbox"
                                                           id="groupe_{{ $groupKey }}" data-groupe="{{ $groupKey }}">
                                                    <label class="form-check-label fw-bold" for="groupe_{{ $groupKey }}">
                                                        {{ $group['label'] }}
                                                    </label>
                                                </div>
                                                <span class="badge bg-secondary compteur-groupe" data-groupe="{{ $groupKey }}">0</span>
                                            </div>
                                            <div class="card-body py-2">
                                                @foreach($group['columns'] as $colKey => $col)
                                                    <div class="form-check">
                                                        <input class="form-check-input colonne-check" type="checkbox"
                                                               value="{{ $colKey }}" id="col_{{ $colKey }}"
                                                               data-groupe="{{ $groupKey }}">
                                                        <label class="form-check-label" for="col_{{ $colKey }}">
                                                            {{ $col['label'] }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Mise en page --}}
                            <h6 class="mt-4 mb-2">Mise en page</h6>
                            <div class="row g-3 align-items-end">
                                <div class="col-md-12">
                                    <label for="opt_edition" class="form-label">Type d'édition</label>
                                    <select class="form-select" id="opt_edition">
                                        <option value="standard">Rapport d'assiduité seul</option>
                                        <option value="department">Édition détaillée — synthèse par service et heures d'arrivée/départ</option>
                                    </select>
                                    <small class="text-muted">
                                        Le bouton « Exporter PDF » produit l'édition choisie ici.
                                    </small>
                                </div>
                                <div class="col-md-4">
                                    <label for="opt_orientation" class="form-label">Orientation</label>
                                    <select class="form-select" id="opt_orientation">
                                        <option value="landscape">Paysage</option>
                                        <option value="portrait">Portrait</option>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label for="opt_layout" class="form-label">Disposition des tableaux</label>
                                    <select class="form-select" id="opt_layout">
                                        <option value="single">Un seul tableau, toutes les colonnes ensemble</option>
                                        <option value="per_section">Un tableau par section, chacun sur sa page</option>
                                    </select>
                                    <small class="text-muted d-none" id="aide-layout">
                                        Les colonnes d'identification sont reprises en tête de chaque page,
                                        sans quoi les chiffres ne seraient rattachés à personne.
                                    </small>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="opt_totaux" checked>
                                        <label class="form-check-label" for="opt_totaux">Ligne de totaux</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="opt_signatures" checked>
                                        <label class="form-check-label" for="opt_signatures">Cartouche de signatures</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" id="opt_defaut">
                                <label class="form-check-label" for="opt_defaut">
                                    Proposer ce modèle par défaut à l'export
                                </label>
                            </div>

                            {{-- Aperçu de l'ordre des colonnes --}}
                            <div class="alert alert-light border mt-3">
                                <strong>Ordre des colonnes sur le PDF :</strong>
                                <div id="apercu-colonnes" class="mt-1" style="font-size: .85rem;">
                                    <span class="text-muted">Aucune colonne sélectionnée.</span>
                                </div>
                            </div>

                            <div class="d-flex gap-2 mt-3">
                                <button type="submit" class="btn btn-primary" id="btn-enregistrer">
                                    <i class="bi bi-check-lg me-1"></i> Enregistrer
                                </button>
                                <button type="button" class="btn btn-secondary" id="btn-annuler">Annuler</button>
                                <button type="button" class="btn btn-outline-danger ms-auto d-none" id="btn-supprimer">
                                    <i class="bi bi-trash me-1"></i> Supprimer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
    </div>
</div>

{{-- jQuery n'est pas fourni par layouts.app : chaque page l'inclut elle-même.
     Sans cette ligne, tout le script ci-dessous meurt sur « $ is not defined ». --}}
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(function () {
    const routes = {
        list:      "{{ route('settings.report-templates.list') }}",
        store:     "{{ route('settings.report-templates.store') }}",
        base:      "{{ url('settings/modeles-rapport') }}",
    };
    const csrf = "{{ csrf_token() }}";

    // Libellés des colonnes, pour l'aperçu, dans l'ordre du catalogue.
    @php
        $libelles = [];
        $sectionDeColonne = [];
        foreach ($groups as $cleGroupe => $g) {
            foreach ($g['columns'] as $cle => $col) {
                $libelles[$cle] = $col['label'];
                $sectionDeColonne[$cle] = $cleGroupe;
            }
        }
    @endphp
    const catalogue = @json($libelles);
    const sectionDeColonne = @json($sectionDeColonne);
    const ordreCatalogue = Object.keys(catalogue);
    const colonnesDefaut = @json($defaultKeys);

    let modeles = @json($templates);

    function alerte(icone, titre, texte) {
        Swal.fire({ icon: icone, title: titre, text: texte, timer: icone === 'success' ? 2500 : undefined,
                    showConfirmButton: icone !== 'success' });
    }

    // ── Rendu de la liste ────────────────────────────────────────────────
    function rendreListe() {
        const $liste = $('#liste-modeles').empty();

        if (!modeles.length) {
            $liste.append('<p class="text-muted mb-0">Aucun modèle.</p>');
            return;
        }

        modeles.forEach(function (m) {
            const badge = m.is_default ? ' <span class="badge bg-primary">Par défaut</span>' : '';
            $liste.append(
                '<button type="button" class="list-group-item list-group-item-action item-modele" data-id="' + m.id + '">' +
                    '<div class="d-flex justify-content-between align-items-start">' +
                        '<div>' +
                            '<div class="fw-bold">' + $('<div>').text(m.name).html() + badge + '</div>' +
                            '<small class="text-muted">' + m.column_count + ' colonne(s)' +
                            (m.updated_at ? ' — modifié le ' + m.updated_at : '') + '</small>' +
                        '</div>' +
                        '<span class="d-flex gap-1">' +
                            (m.is_default ? '' :
                                '<span class="btn btn-sm btn-outline-primary btn-defaut" data-id="' + m.id + '" title="Définir par défaut"><i class="bi bi-star"></i></span>') +
                            '<span class="btn btn-sm btn-outline-secondary btn-dupliquer" data-id="' + m.id + '" title="Dupliquer"><i class="bi bi-files"></i></span>' +
                        '</span>' +
                    '</div>' +
                '</button>'
            );
        });
    }

    // ── Formulaire ───────────────────────────────────────────────────────
    function remplirFormulaire(m) {
        $('#modele_id').val(m ? m.id : '');
        $('#modele_nom').val(m ? m.name : '');
        $('#modele_description').val(m ? (m.description || '') : '');
        $('#titre-editeur').text(m ? 'Modifier « ' + m.name + ' »' : 'Nouveau modèle');
        $('#btn-supprimer').toggleClass('d-none', !m);

        const colonnes = m ? m.columns : colonnesDefaut;
        $('.colonne-check').each(function () {
            $(this).prop('checked', colonnes.indexOf($(this).val()) !== -1);
        });

        const options = m ? m.options
            : { orientation: 'landscape', layout: 'single', edition: 'standard',
                show_totals: true, show_signatures: true };
        $('#opt_edition').val(options.edition || 'standard');
        $('#opt_orientation').val(options.orientation);
        $('#opt_layout').val(options.layout || 'single');
        $('#opt_totaux').prop('checked', !!options.show_totals);
        $('#opt_signatures').prop('checked', !!options.show_signatures);
        $('#opt_defaut').prop('checked', m ? !!m.is_default : false);

        rafraichirEtat();
    }

    function colonnesCochees() {
        // On suit l'ordre du catalogue : c'est celui qu'appliquera le PDF.
        return ordreCatalogue.filter(function (cle) {
            return $('#col_' + cle).is(':checked');
        });
    }

    function rafraichirEtat() {
        // Case de section : cochée si toutes ses colonnes le sont,
        // indéterminée si une partie seulement.
        $('.groupe-check').each(function () {
            const groupe = $(this).data('groupe');
            const $cols = $('.colonne-check[data-groupe="' + groupe + '"]');
            const coches = $cols.filter(':checked').length;

            $(this).prop('checked', coches === $cols.length && coches > 0);
            $(this).prop('indeterminate', coches > 0 && coches < $cols.length);
            $('.compteur-groupe[data-groupe="' + groupe + '"]').text(coches + '/' + $cols.length);
        });

        const selection = colonnesCochees();
        const $apercu = $('#apercu-colonnes').empty();

        if (!selection.length) {
            $apercu.html('<span class="text-muted">Aucune colonne sélectionnée.</span>');
            return;
        }

        selection.forEach(function (cle, i) {
            $apercu.append('<span class="badge bg-light text-dark border me-1 mb-1">' +
                (i + 1) + '. ' + $('<div>').text(catalogue[cle]).html() + '</span>');
        });

        // Le découpage par page n'a de sens qu'à partir de deux sections de
        // données : on le dit plutôt que de laisser un PDF d'une seule page
        // paraître ignorer le réglage.
        const parSection = $('#opt_layout').val() === 'per_section';
        const sectionsDonnees = new Set(selection
            .map(cle => sectionDeColonne[cle])
            .filter(s => s !== 'identite'));

        $('#aide-layout').toggleClass('d-none', !parSection);

        if (parSection) {
            if (sectionsDonnees.size >= 2) {
                $apercu.append('<div class="mt-2 text-success">' +
                    '<i class="bi bi-file-earmark-break me-1"></i>' +
                    sectionsDonnees.size + ' page(s) : un tableau par section.</div>');
            } else {
                $apercu.append('<div class="mt-2 text-warning">' +
                    '<i class="bi bi-exclamation-triangle me-1"></i>' +
                    'Une seule section de données est sélectionnée : le PDF restera sur un tableau unique.</div>');
            }
        }
    }

    // ── Événements ───────────────────────────────────────────────────────
    $('.groupe-check').on('change', function () {
        const coche = $(this).is(':checked');
        $('.colonne-check[data-groupe="' + $(this).data('groupe') + '"]').prop('checked', coche);
        rafraichirEtat();
    });

    $('.colonne-check').on('change', rafraichirEtat);
    $('#opt_layout').on('change', rafraichirEtat);

    $('#btn-nouveau, #btn-annuler').on('click', function () {
        $('.item-modele').removeClass('active');
        remplirFormulaire(null);
    });

    $('#liste-modeles').on('click', '.item-modele', function (e) {
        if ($(e.target).closest('.btn-defaut, .btn-dupliquer').length) return;

        $('.item-modele').removeClass('active');
        $(this).addClass('active');

        const m = modeles.find(x => x.id === $(this).data('id'));
        if (m) remplirFormulaire(m);
    });

    $('#liste-modeles').on('click', '.btn-defaut', function (e) {
        e.stopPropagation();
        appeler('POST', routes.base + '/' + $(this).data('id') + '/default', {});
    });

    $('#liste-modeles').on('click', '.btn-dupliquer', function (e) {
        e.stopPropagation();
        appeler('POST', routes.base + '/' + $(this).data('id') + '/duplicate', {});
    });

    $('#form-modele').on('submit', function (e) {
        e.preventDefault();

        const colonnes = colonnesCochees();

        if (!$('#modele_nom').val().trim()) {
            return alerte('warning', 'Nom manquant', 'Donnez un nom au modèle.');
        }
        if (!colonnes.length) {
            return alerte('warning', 'Aucune colonne', 'Sélectionnez au moins une colonne à afficher.');
        }

        const id = $('#modele_id').val();
        const charge = {
            name: $('#modele_nom').val().trim(),
            description: $('#modele_description').val().trim(),
            columns: colonnes,
            options: {
                orientation: $('#opt_orientation').val(),
                layout: $('#opt_layout').val(),
                edition: $('#opt_edition').val(),
                show_totals: $('#opt_totaux').is(':checked') ? 1 : 0,
                show_signatures: $('#opt_signatures').is(':checked') ? 1 : 0,
            },
            is_default: $('#opt_defaut').is(':checked') ? 1 : 0,
        };

        if (id) {
            appeler('PUT', routes.base + '/' + id, charge);
        } else {
            appeler('POST', routes.store, charge);
        }
    });

    $('#btn-supprimer').on('click', function () {
        const id = $('#modele_id').val();
        if (!id) return;

        Swal.fire({
            title: 'Supprimer ce modèle ?',
            text: "Les exports déjà produits ne sont pas affectés.",
            icon: 'warning', showCancelButton: true,
            confirmButtonText: 'Supprimer', cancelButtonText: 'Annuler',
            confirmButtonColor: '#d33'
        }).then(function (r) {
            if (r.isConfirmed) appeler('DELETE', routes.base + '/' + id, {});
        });
    });

    function appeler(methode, url, donnees) {
        $.ajax({
            url: url,
            type: methode === 'GET' ? 'GET' : 'POST',
            data: $.extend({}, donnees, { _token: csrf, _method: methode }),
            success: function (r) {
                if (!r.success) {
                    return alerte('error', 'Erreur', r.message || 'Opération impossible.');
                }
                alerte('success', 'Enregistré', r.message);
                recharger();
            },
            error: function (xhr) {
                let message = xhr.responseJSON?.message || "L'opération a échoué.";
                const erreurs = xhr.responseJSON?.errors;
                if (erreurs) message = Object.values(erreurs).flat().join(' ');
                alerte('error', 'Erreur', message);
            }
        });
    }

    function recharger() {
        $.get(routes.list, function (r) {
            modeles = r.data || [];
            rendreListe();

            const id = parseInt($('#modele_id').val(), 10);
            const courant = modeles.find(x => x.id === id);
            remplirFormulaire(courant || null);

            if (courant) $('.item-modele[data-id="' + courant.id + '"]').addClass('active');
        });
    }

    rendreListe();
    remplirFormulaire(null);
});
</script>
@endsection

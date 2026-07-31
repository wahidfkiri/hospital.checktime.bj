@extends('layouts.app')

@section('content')
@php
    $title = 'Gestion des postes';
    $breadcrumb = 'Postes';
    $routeBase = 'honoraires.positions';
    $createLabel = 'Nouveau poste';
    $formView = 'honoraire::positions._form';
    $filtersView = 'honoraire::positions._filters';
    $extraFilterIds = ['staff_type', 'speciality_id', 'staff_profile_id'];
    $modalSize = 'modal-lg';
    $columns = [
        ['data' => 'name', 'title' => 'Nom du poste', 'width' => '25%'],
        ['data' => 'staff_type_label', 'title' => 'Type de personnel', 'name' => 'staff_type', 'width' => '13%'],
        ['data' => 'speciality_name', 'title' => 'Spécialité', 'name' => 'speciality.name', 'width' => '15%'],
        ['data' => 'profile_name', 'title' => 'Profil', 'name' => 'staffProfile.name', 'width' => '13%'],
        ['data' => 'hourly_rate_formatted', 'title' => 'Taux horaire', 'name' => 'hourly_rate', 'width' => '14%'],
    ];
@endphp

@include('honoraire::partials.referential')

<script>
// Le champ Specialite ne concerne que le personnel soignant.
$(document).ready(function () {
    function syncSpeciality() {
        const isSoignant = $('#staff_type').val() === 'soignant';

        $('#speciality_id')
            .prop('disabled', !isSoignant)
            .prop('required', isSoignant);

        if (!isSoignant) {
            $('#speciality_id').val('');
        }
    }

    $('#staff_type').on('change', syncSpeciality);

    // Rejoue la regle a l'ouverture de la modale (creation comme modification).
    $('#referentialForm').on('referential:reset referential:loaded', syncSpeciality);

    syncSpeciality();
});
</script>
@endsection

@extends('layouts.app')

@section('content')
@php
    $title = 'Gestion des taux';
    $breadcrumb = 'Taux';
    $routeBase = 'honoraires.rates';
    $createLabel = 'Nouveau taux';
    $formView = 'honoraire::rates._form';
    $filtersView = 'honoraire::rates._filters';
    $extraFilterIds = ['speciality_id', 'staff_profile_id', 'occupation_type_id'];
    $modalSize = 'modal-lg';
    $columns = [
        ['data' => 'speciality_name', 'title' => 'Spécialité', 'name' => 'speciality.name', 'width' => '22%'],
        ['data' => 'profile_name', 'title' => 'Profil', 'name' => 'staffProfile.name', 'width' => '18%'],
        ['data' => 'occupation_type_name', 'title' => "Type d'occupation", 'name' => 'occupationType.name', 'width' => '20%'],
        ['data' => 'hourly_rate_formatted', 'title' => 'Taux horaire', 'name' => 'hourly_rate', 'width' => '20%'],
    ];
@endphp

@include('honoraire::partials.referential')
@endsection

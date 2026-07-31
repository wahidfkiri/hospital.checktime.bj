@extends('layouts.app')

@section('content')
@php
    $title = "Gestion des types d'occupation";
    $breadcrumb = "Types d'occupation";
    $routeBase = 'honoraires.occupation-types';
    $createLabel = "Nouveau type d'occupation";
    $formView = 'honoraire::occupation-types._form';
    $columns = [
        ['data' => 'name', 'title' => 'Libellé', 'width' => '30%'],
        ['data' => 'code', 'title' => 'Code', 'width' => '15%'],
        ['data' => 'time_range', 'title' => 'Créneau', 'orderable' => false, 'searchable' => false, 'width' => '15%'],
        ['data' => 'scope', 'title' => "S'applique à", 'orderable' => false, 'searchable' => false, 'width' => '20%'],
    ];
@endphp

@include('honoraire::partials.referential')
@endsection

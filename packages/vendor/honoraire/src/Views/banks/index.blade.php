@extends('layouts.app')

@section('content')
@php
    $title = 'Gestion des banques';
    $breadcrumb = 'Banques';
    $routeBase = 'honoraires.banks';
    $createLabel = 'Nouvelle banque';
    $formView = 'honoraire::banks._form';
    $columns = [
        ['data' => 'name', 'title' => 'Nom de la banque', 'width' => '35%'],
        ['data' => 'address', 'title' => 'Adresse', 'width' => '40%'],
    ];
@endphp

@include('honoraire::partials.referential')
@endsection

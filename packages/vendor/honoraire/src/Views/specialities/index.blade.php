@extends('layouts.app')

@section('content')
@php
    $title = 'Gestion des spécialités';
    $breadcrumb = 'Spécialités';
    $routeBase = 'honoraires.specialities';
    $createLabel = 'Nouvelle spécialité';
    $formView = 'honoraire::specialities._form';
    $columns = [
        ['data' => 'name', 'title' => 'Spécialité', 'width' => '50%'],
        ['data' => 'code', 'title' => 'Code', 'width' => '25%'],
    ];
@endphp

@include('honoraire::partials.referential')
@endsection

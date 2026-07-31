@extends('layouts.app')

@section('content')
@php
    $title = 'Gestion des profils';
    $breadcrumb = 'Profils';
    $routeBase = 'honoraires.staff-profiles';
    $createLabel = 'Nouveau profil';
    $formView = 'honoraire::staff-profiles._form';
    $columns = [
        ['data' => 'name', 'title' => 'Profil', 'width' => '75%'],
    ];
@endphp

@include('honoraire::partials.referential')
@endsection

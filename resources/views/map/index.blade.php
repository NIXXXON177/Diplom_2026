@extends('layouts.app')
@section('layout-mode', 'system')
@section('title', 'Интерактивная карта ТРЦ')
@section('page-title', 'Карта ТРЦ')

@section('content')
    @include('map.partials.mall-map', [
        'zones' => $zones,
        'screens' => $screens,
        'positionUrlTemplate' => $positionUrlTemplate,
    ])
@endsection

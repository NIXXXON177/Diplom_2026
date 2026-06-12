@extends('layouts.admin')
@section('page-title', 'Карта ТРЦ')
@section('title', 'Карта ТРЦ')

@section('content')
    @php
        $stubScreenId = \App\Models\Screen::query()->value('id') ?? 0;
        $adminPlaylistsUrl = str_replace(
            '/'.$stubScreenId,
            '/__ID__',
            route('admin.playlists.show', ['screen' => $stubScreenId]),
        );
    @endphp

    @include('map.partials.mall-map', [
        'zones' => $zones,
        'screens' => $screens,
        'positionUrlTemplate' => $positionUrlTemplate,
        'showPageHeader' => false,
        'playlistsUrlTemplate' => $adminPlaylistsUrl,
        'schedulesUrlTemplate' => '/schedules?screen=__ID__',
        'zonesIndexUrl' => route('admin.zone-bookings.index'),
        'zonesShowBase' => url('/zones'),
    ])
@endsection

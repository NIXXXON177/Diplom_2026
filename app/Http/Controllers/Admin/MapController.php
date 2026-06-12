<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\MapController as OperatorMapController;

class MapController extends Controller
{
    public function index(OperatorMapController $operatorMap)
    {
        return view('admin.map.index', $operatorMap->mapViewData('admin.screens.position'));
    }
}

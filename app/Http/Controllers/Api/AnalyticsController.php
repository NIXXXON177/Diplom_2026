<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    private $adminController;

    public function __construct()
    {
        $this->adminController = new AdminAnalyticsController();
    }

    public function bookings(Request $request)
    {
        return $this->adminController->bookings($request);
    }

    public function revenue(Request $request)
    {
        return $this->adminController->revenue($request);
    }

    public function screens(Request $request)
    {
        return $this->adminController->screens($request);
    }

    public function tenants(Request $request)
    {
        return $this->adminController->tenants($request);
    }

    public function media(Request $request)
    {
        return $this->adminController->media($request);
    }
}

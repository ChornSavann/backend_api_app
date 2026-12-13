<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SettingController extends Controller
{
    private const CACHE_KEY = 'pos_system_settings';

    public function index()
    {
        return response()->json([
            'data' => Cache::get(self::CACHE_KEY, []),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->all();
        Cache::forever(self::CACHE_KEY, $data);

        return response()->json([
            'message' => 'Settings updated',
            'data' => $data,
        ]);
    }
}
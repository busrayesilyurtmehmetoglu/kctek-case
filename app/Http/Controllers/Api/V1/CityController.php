<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\City;
use Illuminate\Http\Request;

class CityController extends BaseController
{
    /**
     * Display a listing of cities
     */
    public function index(Request $request)
    {
        $query = City::with('country');
        
        if ($request->has('country_id')) {
            $query->where('country_id', $request->country_id);
        }
        
        $cities = $query->get();
        
        return $this->successResponse($cities, 'Cities retrieved successfully');
    }

    /**
     * Display the specified city
     */
    public function show($id)
    {
        $city = City::with(['country', 'districts'])->find($id);

        if (!$city) {
            return $this->notFoundResponse('City not found');
        }

        return $this->successResponse($city, 'City retrieved successfully');
    }
} 
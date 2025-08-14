<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Country;
use Illuminate\Http\Request;

class CountryController extends BaseController
{
    /**
     * Display a listing of countries
     */
    public function index()
    {
        $countries = Country::all();
        
        return $this->successResponse($countries, 'Countries retrieved successfully');
    }

    /**
     * Display the specified country
     */
    public function show($id)
    {
        $country = Country::with('cities')->find($id);

        if (!$country) {
            return $this->notFoundResponse('Country not found');
        }

        return $this->successResponse($country, 'Country retrieved successfully');
    }
} 
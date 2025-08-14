<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\District;
use Illuminate\Http\Request;

class DistrictController extends BaseController
{
    /**
     * Display a listing of districts
     */
    public function index(Request $request)
    {
        $query = District::with('city');
        
        if ($request->has('city_id')) {
            $query->where('city_id', $request->city_id);
        }
        
        $districts = $query->get();
        
        return $this->successResponse($districts, 'Districts retrieved successfully');
    }

    /**
     * Display the specified district
     */
    public function show($id)
    {
        $district = District::with('city')->find($id);

        if (!$district) {
            return $this->notFoundResponse('District not found');
        }

        return $this->successResponse($district, 'District retrieved successfully');
    }
} 
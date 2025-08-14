<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\People;
use Illuminate\Http\Request;

class StatisticsController extends BaseController
{
    /**
     * Get application statistics
     */
    public function index()
    {
        $stats = People::getCachedStats();

        return $this->successResponse($stats, 'Statistics retrieved successfully');
    }

    /**
     * Get country statistics
     */
    public function countries()
    {
        $countries = People::select('country')
            ->selectRaw('count(*) as count')
            ->groupBy('country')
            ->orderBy('count', 'desc')
            ->get();

        return $this->successResponse($countries, 'Country statistics retrieved successfully');
    }

    /**
     * Get age distribution
     */
    public function ageDistribution()
    {
        $distribution = [
            '18-30' => People::ageRange(18, 30)->count(),
            '31-50' => People::ageRange(31, 50)->count(),
            '51-70' => People::ageRange(51, 70)->count(),
            '71+' => People::where('age', '>', 70)->count(),
        ];

        return $this->successResponse($distribution, 'Age distribution retrieved successfully');
    }

    /**
     * Get currency distribution
     */
    public function currencyDistribution()
    {
        $currencies = People::select('currency')
            ->selectRaw('count(*) as count')
            ->groupBy('currency')
            ->orderBy('count', 'desc')
            ->get();

        return $this->successResponse($currencies, 'Currency distribution retrieved successfully');
    }

    /**
     * Get recent activity
     */
    public function recentActivity()
    {
        $recent = People::orderBy('created_at', 'desc')
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'email', 'created_at']);

        return $this->successResponse($recent, 'Recent activity retrieved successfully');
    }
} 
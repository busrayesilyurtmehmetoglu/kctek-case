<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\People;
use App\Http\Resources\PeopleResource;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PeopleController extends BaseController
{
    protected $cacheService;
    
    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }
    /**
     * Display a listing of people with advanced filtering, searching, and sorting
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'country_id', 'city_id', 'district_id', 'currency', 'birth_date_from', 'birth_date_to', 'sort_by', 'sort_order']);
        $page = $request->get('page', 1);
        $perPage = $request->get('per_page', 25);
        $perPage = min(max($perPage, 1), 100); // Limit between 1 and 100
        
        $people = $this->cacheService->getPeopleList($filters, $page, $perPage);
        
        return PeopleResource::collection($people);
    }

    /**
     * Store a newly created person
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), People::getValidationRules());

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        DB::beginTransaction();
        try {
            $person = People::create($request->all());
            
            // Clear relevant caches
            $this->cacheService->invalidatePeopleCache();
            $this->cacheService->invalidateStatsCache();
            
            DB::commit();
            
            return (new PeopleResource($person))
                ->additional(['message' => 'Person created successfully'])
                ->response()
                ->setStatusCode(201);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create person: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Display the specified person
     */
    public function show($id)
    {
        try {
            $person = $this->cacheService->getPerson($id);
            
            return (new PeopleResource($person))
                ->additional(['message' => 'Person retrieved successfully']);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->notFoundResponse('Person not found');
        }
    }

    /**
     * Update the specified person
     */
    public function update(Request $request, $id)
    {
        $person = People::find($id);

        if (!$person) {
            return $this->notFoundResponse('Person not found');
        }

        $validator = Validator::make($request->all(), People::getUpdateValidationRules($id));

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        DB::beginTransaction();
        try {
            $person->update($request->all());
            
            // Clear caches
            $this->cacheService->invalidatePeopleCache();
            $this->cacheService->invalidatePersonCache($id);
            $this->cacheService->invalidateStatsCache();
            
            DB::commit();
            
            return (new PeopleResource($person))
                ->additional(['message' => 'Person updated successfully']);
                
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update person: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Remove the specified person
     */
    public function destroy($id)
    {
        $person = People::find($id);

        if (!$person) {
            return $this->notFoundResponse('Person not found');
        }

        DB::beginTransaction();
        try {
            $person->delete();
            
            // Clear caches
            $this->cacheService->invalidatePeopleCache();
            $this->cacheService->invalidatePersonCache($id);
            $this->cacheService->invalidateStatsCache();
            
            DB::commit();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Person deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to delete person: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Bulk delete people
     */
    public function bulkDelete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:people,id'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $ids = $request->get('ids');

        DB::beginTransaction();
        try {
            $deletedCount = People::whereIn('id', $ids)->delete();
            
            // Clear caches
            $this->cacheService->invalidatePeopleCache();
            $this->cacheService->invalidateStatsCache();
            
            DB::commit();
            
            return response()->json([
                'status' => 'success',
                'message' => "{$deletedCount} people deleted successfully",
                'deleted_count' => $deletedCount
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to delete people: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Advanced search people
     */
    public function search(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'query' => 'required|string|min:2|max:100',
            'fields' => 'array|in:first_name,last_name,email,national_id,phone',
            'limit' => 'integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $query = $request->get('query');
        $fields = $request->get('fields', ['first_name', 'last_name', 'email', 'national_id']);
        $limit = $request->get('limit', 50);
        
        $searchQuery = People::with(['country', 'city', 'district']);
        
        $searchQuery->where(function ($q) use ($query, $fields) {
            foreach ($fields as $field) {
                $q->orWhere($field, 'ilike', "%{$query}%");
            }
        });
        
        $people = $searchQuery->limit($limit)->get();

        return PeopleResource::collection($people)
            ->additional(['message' => 'Search completed successfully']);
    }

    /**
     * Export people data
     */
    public function export(Request $request, $format = 'json')
    {
        $validator = Validator::make($request->all(), [
            'format' => 'in:json,csv',
            'filters' => 'array'
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors());
        }

        $query = People::with(['country', 'city', 'district']);

        // Apply filters if provided
        if ($request->has('filters')) {
            $filters = $request->filters;
            
            if (isset($filters['country_id'])) {
                $query->byCountry($filters['country_id']);
            }
            
            if (isset($filters['city_id'])) {
                $query->byCity($filters['city_id']);
            }
            
            if (isset($filters['district_id'])) {
                $query->byDistrict($filters['district_id']);
            }
        }

        $people = $query->get();

        if ($format === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv',
                'Content-Disposition' => 'attachment; filename="people_export.csv"',
            ];

            $callback = function () use ($people) {
                $file = fopen('php://output', 'w');
                
                // CSV headers
                fputcsv($file, ['ID', 'First Name', 'Last Name', 'Email', 'National ID', 'Country', 'City', 'District', 'Currency', 'Phone', 'Birth Date']);
                
                // CSV data
                foreach ($people as $person) {
                    fputcsv($file, [
                        $person->id,
                        $person->first_name,
                        $person->last_name,
                        $person->email,
                        $person->national_id,
                        $person->country?->name ?? '',
                        $person->city?->name ?? '',
                        $person->district?->name ?? '',
                        $person->currency,
                        $person->phone,
                        $person->birth_date?->format('Y-m-d')
                    ]);
                }
                
                fclose($file);
            };

            return response()->stream($callback, 200, $headers);
        }

        // Default JSON format
        return PeopleResource::collection($people)
            ->additional(['message' => 'Export completed successfully']);
    }

    /**
     * Get recent people added in the last hour, or all people if no recent data
     */
    public function recentPeople(Request $request)
    {
        try {
            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 10);
            $perPage = min(max($perPage, 1), 100); // Limit between 1 and 100
            
            // First try to get people from last hour
            $recentPeople = People::with(['country', 'city', 'district'])
                ->where('created_at', '>=', now()->subHour())
                ->orderBy('created_at', 'desc');
            
            // If no recent people, get all people
            if ($recentPeople->count() === 0) {
                $recentPeople = People::with(['country', 'city', 'district'])
                    ->orderBy('created_at', 'desc');
            }
            
            $paginatedPeople = $recentPeople->paginate($perPage, ['*'], 'page', $page);
            
            return $this->paginatedResponse(
                $paginatedPeople,
                'Recent people retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to retrieve recent people: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Get people statistics
     */
    public function statistics()
    {
        $stats = $this->cacheService->getPeopleStats();

        return response()->json([
            'status' => 'success',
            'message' => 'Statistics retrieved successfully',
            'data' => $stats
        ]);
    }
} 
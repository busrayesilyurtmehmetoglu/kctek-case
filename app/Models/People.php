<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Cache;

class People extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'national_id',
        'currency',
        'phone',
        'birth_date',
        'country_id',
        'city_id',
        'district_id',
    ];

    protected $casts = [
        'birth_date' => 'date',
    ];

    /**
     * Get the country that owns the person.
     */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get the city that owns the person.
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /**
     * Get the district that owns the person.
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Scope for filtering by country
     */
    public function scopeByCountry($query, $countryId)
    {
        return $query->where('country_id', $countryId);
    }

    /**
     * Scope for filtering by city
     */
    public function scopeByCity($query, $cityId)
    {
        return $query->where('city_id', $cityId);
    }

    /**
     * Scope for filtering by district
     */
    public function scopeByDistrict($query, $districtId)
    {
        return $query->where('district_id', $districtId);
    }

    /**
     * Scope for filtering by currency
     */
    public function scopeByCurrency($query, $currency)
    {
        return $query->where('currency', 'like', "%{$currency}%");
    }

    /**
     * Scope for searching in multiple fields
     */
    public function scopeSearch($query, $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('first_name', 'like', "%{$searchTerm}%")
              ->orWhere('last_name', 'like', "%{$searchTerm}%")
              ->orWhere('email', 'like', "%{$searchTerm}%")
              ->orWhere('national_id', 'like', "%{$searchTerm}%")
              ->orWhere('phone', 'like', "%{$searchTerm}%")
              ->orWhereHas('country', function ($countryQuery) use ($searchTerm) {
                  $countryQuery->where('name', 'like', "%{$searchTerm}%");
              })
              ->orWhereHas('city', function ($cityQuery) use ($searchTerm) {
                  $cityQuery->where('name', 'like', "%{$searchTerm}%");
              })
              ->orWhereHas('district', function ($districtQuery) use ($searchTerm) {
                  $districtQuery->where('name', 'like', "%{$searchTerm}%");
              });
        });
    }

    /**
     * Get cached statistics
     */
    public static function getCachedStats()
    {
        return Cache::tags(['people'])->remember('people_stats', 300, function () {
            return [
                'total' => self::count(),
                'by_country' => self::with('country')
                    ->select('country_id')
                    ->selectRaw('count(*) as count')
                    ->groupBy('country_id')
                    ->orderBy('count', 'desc')
                    ->limit(10)
                    ->get(),
            ];
        });
    }

    /**
     * Get validation rules for the model.
     */
    public static function getValidationRules(): array
    {
        return [
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:people,email',
            'national_id' => 'nullable|string|max:50|unique:people,national_id',
            'currency' => 'nullable|string|max:10',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'country_id' => 'nullable|exists:countries,id',
            'city_id' => 'nullable|exists:cities,id',
            'district_id' => 'nullable|exists:districts,id',
        ];
    }

    /**
     * Get validation rules for updating the model.
     */
    public static function getUpdateValidationRules(int $id): array
    {
        $rules = self::getValidationRules();
        $rules['email'] = ['required', 'email', 'max:255', Rule::unique('people', 'email')->ignore($id)];
        $rules['national_id'] = ['nullable', 'string', 'max:50', Rule::unique('people', 'national_id')->ignore($id)];
        
        return $rules;
    }

    /**
     * Get the person's full name.
     */
    public function getFullNameAttribute(): string
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    /**
     * Clear cache when model is updated
     */
    protected static function booted()
    {
        static::saved(function ($model) {
            // Use CacheService for better cache management
            $cacheService = app(\App\Services\CacheService::class);
            $cacheService->invalidatePeopleCache();
            $cacheService->invalidatePersonCache($model->id);
            $cacheService->invalidateStatsCache();
        });

        static::deleted(function ($model) {
            // Use CacheService for better cache management
            $cacheService = app(\App\Services\CacheService::class);
            $cacheService->invalidatePeopleCache();
            $cacheService->invalidatePersonCache($model->id);
            $cacheService->invalidateStatsCache();
        });
    }
}

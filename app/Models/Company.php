<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Staudenmeir\EloquentHasManyDeep\HasManyDeep;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;

class Company extends Model
{
    use HasFactory, HasRelationships, SoftDeletes;

    protected $fillable = [
        'name',
        'user_id',
    ];

    public function territories(): HasMany
    {
        return $this->hasMany(Territory::class);
    }

    public function offices(): HasManyThrough
    {
        return $this->hasManyThrough(Office::class, Territory::class);
    }

    public function contacts(): HasManyDeep
    {
        return $this->hasManyDeep(Contact::class, [Territory::class, Office::class]);
    }
}

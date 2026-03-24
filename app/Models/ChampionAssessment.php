<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChampionAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'contact_id',
        'is_champion',
        'source',
        'reasoning',
    ];

    protected function casts(): array
    {
        return [
            'is_champion' => 'boolean',
        ];
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}

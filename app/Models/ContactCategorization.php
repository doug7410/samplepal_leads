<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactCategorization extends Model
{
    use HasFactory;

    protected $fillable = [
        'contact_id',
        'source',
        'old_category',
        'new_category',
        'reasoning',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}

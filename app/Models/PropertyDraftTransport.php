<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyDraftTransport extends Model
{
    use HasFactory;

    protected $table = 'property_draft_transports';

    protected $fillable = [
        'property_draft_id',
        'transport_id',
    ];

    public function draft()
    {
        return $this->belongsTo(PropertyDraft::class, 'property_draft_id');
    }


    public function transport()
    {
        return $this->hasOne(Transport::class, 'id', 'transport_id');
    }
}

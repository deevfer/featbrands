<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateSlugRedirect extends Model
{
    protected $fillable = [
        'certificate_profile_id',
        'slug',
    ];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(
            CertificateProfile::class,
            'certificate_profile_id'
        );
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\URL;

class ClassificationRecord extends Model
{
    protected $fillable = [
        'user_id',
        'file_name',
        'image_path',
        'label',
        'confidence',
        'recommendations_snapshot',
        'is_simulated',
    ];

    protected $casts = [
        'recommendations_snapshot' => 'array',
        'is_simulated'             => 'boolean',
        'confidence'               => 'integer',
    ];

    protected $appends = ['image_url'];

    // Lokasi file di server tidak perlu diketahui browser
    protected $hidden = ['image_path'];

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }
        if (str_starts_with($this->image_path, 'http') || str_starts_with($this->image_path, 'data:')) {
            return $this->image_path;
        }

        // Tautan sementara: foto tidak bisa dibuka lagi setelah 2 jam
        return URL::temporarySignedRoute('scans.image', now()->addHours(2), ['id' => $this->id], absolute: false);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reklame extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'source',
        'external_key',
        'owner_name',
        'size',
        'latitude',
        'longitude',
        'address',
        'notes',
        'photo_path',
        'is_hidden',
        'hidden_at',
        'hidden_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_hidden' => 'boolean',
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * Scope query to only active (non-hidden) billboards.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    public function hiddenByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    /**
     * Resolve the public URL for this billboard's photo, if available.
     */
    public function resolvePhotoUrl(): ?string
    {
        if (! is_string($this->photo_path) || trim($this->photo_path) === '') {
            return null;
        }

        $path = trim($this->photo_path);

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            if (preg_match('#drive\.google\.com/file/d/([a-zA-Z0-9_-]+)#', $path, $m) === 1) {
                return "https://drive.google.com/uc?export=view&id={$m[1]}";
            }

            if (preg_match('#drive\.google\.com/open\?id=([a-zA-Z0-9_-]+)#', $path, $m) === 1) {
                return "https://drive.google.com/uc?export=view&id={$m[1]}";
            }

            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}

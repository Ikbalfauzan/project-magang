<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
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

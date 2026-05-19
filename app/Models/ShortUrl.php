<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ShortUrl extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'created_by',
        'original_url',
        'short_code',
        'title',
        'clicks',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($shortUrl) {
            if (empty($shortUrl->short_code)) {
                do {
                    $code = Str::random(6);
                } while (static::where('short_code', $code)->exists());

                $shortUrl->short_code = $code;
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getShortUrlAttribute(): string
    {
        return url('/s/' . $this->short_code);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    /**
     * `status` et `is_featured` sont pilotés par la modération : hors $fillable
     * pour qu'un avis soumis par un utilisateur ne puisse jamais s'auto-approuver
     * ni se mettre en avant sur la landing.
     */
    protected $fillable = [
        'user_id',
        'rating',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ── Écritures de modération (hors $fillable) ──

    /** Remet l'avis en file de modération (soumission ou édition). */
    public function markPending(): bool
    {
        return $this->forceFill(['status' => 'pending', 'is_featured' => false])->save();
    }

    public function approve(): bool
    {
        return $this->forceFill(['status' => 'approved'])->save();
    }

    public function reject(): bool
    {
        return $this->forceFill(['status' => 'rejected', 'is_featured' => false])->save();
    }

    public function toggleFeatured(): bool
    {
        return $this->forceFill([
            'is_featured' => ! $this->is_featured,
            'status'      => 'approved',
        ])->save();
    }

    // Scopes
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true)->where('status', 'approved');
    }
}

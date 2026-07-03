<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'price', 'image'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // 1. Tell Laravel to automatically include 'is_editable' in JSON output
    protected $appends = ['is_editable'];

    // 2. Define the Accessor logic
    public function getIsEditableAttribute()
    {
        // Get logged-in user ID (using the 'api' guard for JWT/Sanctum)
        $currentUserId = auth('api')->check() ? auth('api')->id() : null;

        // Returns true if current user owns this product
        return $currentUserId !== null && $this->user_id === $currentUserId;
    }
}

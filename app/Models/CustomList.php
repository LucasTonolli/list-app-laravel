<?php

namespace App\Models;

use App\Enums\Roles;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomList extends Model
{
    use HasUuids, HasFactory;

    protected $primaryKey = 'uuid';

    protected $fillable = [
        'title',
        'owner_uuid',
    ];


    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_uuid');
    }

    public function sharedWith(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->using(CustomListUser::class)->withPivot('role')->withTimestamps();
    }

    public function editors(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->using(CustomListUser::class)->wherePivot('role', Roles::Editor);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ListItem::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(ListInvitation::class);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}

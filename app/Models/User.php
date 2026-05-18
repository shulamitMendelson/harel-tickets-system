<?php

namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;



class User extends Authenticatable
{
    /** The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

     /**
     * Get the tickets assigned to the user.
     */

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_user_id');
    }

}

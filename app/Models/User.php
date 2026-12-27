<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

final class User extends Authenticatable
{
    protected $connection = 'company';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $hidden = ['password'];

    protected $casts = ['active' => 'boolean'];
}

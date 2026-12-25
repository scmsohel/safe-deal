<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A message from the admin to everyone, shown under the bell icon. */
class Notice extends Model
{
    protected $fillable = ['title', 'body'];
}

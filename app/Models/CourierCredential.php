<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourierCredential extends Model
{
    protected $table = 'courier_credential';
    protected $fillable = [
        'api_key',
        'secret_key',
        'username',
        'password',
        'grant_type',
        'access_token',
        'refresh_token',
        'content_type',
        'courier_name',
        'status',
        'store_id',

    ];

}

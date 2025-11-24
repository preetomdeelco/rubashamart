<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Customer extends Model
{
    protected $fillable = [
      'user_id',
    ];

    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('Customer')
            ->setDescriptionForEvent(fn(string $eventName) => "Customer has been {$eventName}");
    }

    public function user(){
    	return $this->belongsTo(User::class);
    }
}

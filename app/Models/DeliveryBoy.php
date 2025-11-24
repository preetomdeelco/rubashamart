<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DeliveryBoy extends Model
{
    use LogsActivity;

    protected $dates = ['salary_created_at', 'salary_edited_at'];

    // Alternatively, if you are using Laravel 7 or later:
    protected $casts = [
        'salary_created_at' => 'datetime',
        'salary_edited_at' => 'datetime',
    ];
    
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('DeliveryBoy')
            ->setDescriptionForEvent(fn(string $eventName) => "DeliveryBoy has been {$eventName}");
    }

    public function user(){
    	return $this->belongsTo(User::class);
    }
}

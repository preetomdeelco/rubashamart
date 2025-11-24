<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Zone extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'status'];

    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('Zone')
            ->setDescriptionForEvent(fn(string $eventName) => "Zone has been {$eventName}");
    }

    public function carrier_range_prices(){
    	return $this->hasMany(CarrierRangePrice::class);
    }
}

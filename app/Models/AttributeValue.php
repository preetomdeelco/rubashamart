<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;


class AttributeValue extends Model
{
    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('Attribute')
            ->setDescriptionForEvent(fn(string $eventName) => "Attribute Value has been {$eventName}");
    }
    public function attribute() {
        return $this->belongsTo(Attribute::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class AppSettings extends Model
{
    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('AppSetting')
            ->setDescriptionForEvent(fn(string $eventName) => "App Setting has been {$eventName}");
    }
    public function currency()
    {
        return $this->belongsTo(Currency::class);
    }
}

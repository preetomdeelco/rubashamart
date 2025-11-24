<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Country extends Model
{
    /**
     * Get the Zone that owns the Country
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */


  use LogsActivity;
  public function getActivitylogOptions(): LogOptions
  {
      return LogOptions::defaults()
          ->logAll()
          ->logOnlyDirty()
          ->useLogName('Country')
          ->setDescriptionForEvent(fn(string $eventName) => "Country has been {$eventName}");
  }

    public function zone()
    {
        return $this->belongsTo(Zone::class);
    }

    public function scopeIsEnabled($query)
    {
        return $query->where('status', '1');
    }

}

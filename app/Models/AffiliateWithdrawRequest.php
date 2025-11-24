<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class AffiliateWithdrawRequest extends Model
{

    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('Affiliate')
            ->setDescriptionForEvent(fn(string $eventName) => "Affiliate Widhdrow has been {$eventName}");
    }


    public function user(){
    	return $this->belongsTo(User::class);
    }
}

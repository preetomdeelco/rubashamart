<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class CartProduct extends Model
{
    protected $guarded = [];

    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('Cart')
            ->setDescriptionForEvent(fn(string $eventName) => "Cart has been {$eventName}");
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Seller extends Model
{

  protected $with = ['user', 'user.shop'];

  use LogsActivity;
  public function getActivitylogOptions(): LogOptions
  {
      return LogOptions::defaults()
          ->logAll()
          ->logOnlyDirty()
          ->useLogName('Seller')
          ->setDescriptionForEvent(fn(string $eventName) => "Seller has been {$eventName}");
  }

  public function user(){
  	return $this->belongsTo(User::class);
  }

  public function payments(){
  	return $this->hasMany(Payment::class);
  }

  public function seller_package(){
    return $this->belongsTo(SellerPackage::class);
}
}

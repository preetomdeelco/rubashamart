<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\SellerPackage;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Shop extends Model
{

  protected $with = ['user'];

  use LogsActivity;
  public function getActivitylogOptions(): LogOptions
  {
      return LogOptions::defaults()
          ->logAll()
          ->logOnlyDirty()
          ->useLogName('Shop')
          ->setDescriptionForEvent(fn(string $eventName) => "Shop has been {$eventName}");
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }

  public function seller_package(){
    return $this->belongsTo(SellerPackage::class);
  }
  public function followers(){
    return $this->hasMany(FollowSeller::class);
  }

  // Shop.php model
public function package()
{
    return $this->belongsTo(SellerPackage::class, 'seller_package_id');
}

}

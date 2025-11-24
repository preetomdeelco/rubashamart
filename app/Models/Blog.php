<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;


class Blog extends Model
{
    use SoftDeletes;

    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('Blog')
            ->setDescriptionForEvent(fn(string $eventName) => "Blog has been {$eventName}");
    }

    public function category() {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

}

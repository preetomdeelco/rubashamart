<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class CustomAlert extends Model
{
    use HasFactory;
    use LogsActivity;
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->useLogName('CustomAlert')
            ->setDescriptionForEvent(fn(string $eventName) => "CustomAlert has been {$eventName}");
    }

    protected $guarded = ['id'];

    protected $fillable = [
        'status', 'type', 'banner', 'link', 'description', 'background_color', 'text_color'
    ];
}

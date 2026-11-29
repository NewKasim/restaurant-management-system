<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Key/value store for restaurant level settings.
 * Read values through App\Services\SettingService (cached) or the setting() helper.
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    //
}

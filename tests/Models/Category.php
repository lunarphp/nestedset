<?php

namespace Lunar\Nestedset\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Lunar\Nestedset\NodeTrait;

class Category extends Model
{
    use NodeTrait, SoftDeletes;

    protected $fillable = ['name', 'parent_id'];

    public $timestamps = false;

    public static function resetActionsPerformed()
    {
        static::$actionsPerformed = 0;
    }
}

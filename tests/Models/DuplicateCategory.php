<?php

namespace Lunar\Nestedset\Tests\Models;

use Illuminate\Database\Eloquent\Model;
use Lunar\Nestedset\NodeTrait;

class DuplicateCategory extends Model
{
    use NodeTrait;

    protected $table = 'categories';

    protected $fillable = ['name'];

    public $timestamps = false;
}

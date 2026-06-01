<?php

namespace Lunar\Nestedset\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Lunar\Nestedset\NestedSet;

class ServiceProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('macro_nodes');
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('macro_nodes');

        parent::tearDown();
    }

    public function test_nested_set_blueprint_macro_adds_columns()
    {
        Schema::create('macro_nodes', function (Blueprint $table) {
            $table->increments('id');
            $table->nestedSet();
        });

        foreach (NestedSet::getDefaultColumns() as $column) {
            $this->assertTrue(
                Schema::hasColumn('macro_nodes', $column),
                "Expected column [$column] to be created by the nestedSet() macro."
            );
        }
    }

    public function test_drop_nested_set_blueprint_macro_removes_columns()
    {
        Schema::create('macro_nodes', function (Blueprint $table) {
            $table->increments('id');
            $table->nestedSet();
        });

        Schema::table('macro_nodes', function (Blueprint $table) {
            $table->dropNestedSet();
        });

        foreach (NestedSet::getDefaultColumns() as $column) {
            $this->assertFalse(
                Schema::hasColumn('macro_nodes', $column),
                "Expected column [$column] to be removed by the dropNestedSet() macro."
            );
        }
    }
}

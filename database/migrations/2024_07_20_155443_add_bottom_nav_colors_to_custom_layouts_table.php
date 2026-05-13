<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddBottomNavColorsToCustomLayoutsTable extends Migration
{
    public function up()
    {
        Schema::table('custom_layouts', function (Blueprint $table) {
            $table->string('bottom_nav_bg_color')->nullable();
            $table->string('bottom_nav_text_color')->nullable();
            $table->string('bottom_nav_active_text_color')->nullable();
        });
    }

    public function down()
    {
        Schema::table('custom_layouts', function (Blueprint $table) {
            $table->dropColumn(['bottom_nav_bg_color', 'bottom_nav_text_color', 'bottom_nav_active_text_color']);
        });
    }
}


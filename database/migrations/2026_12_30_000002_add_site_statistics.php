<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Daily page views of published projects, and which form messages were read. Safe to run again. */
class AddSiteStatistics extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('project_visits')) {
            Schema::create('project_visits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('project_id');
                $table->date('day');
                // Only a count: nothing about the visitor is kept
                $table->unsignedInteger('views')->default(0);
                $table->unique(['project_id', 'day']);
            });
        }

        if (!Schema::hasColumn('form_messages', 'read_at')) {
            Schema::table('form_messages', function (Blueprint $table) {
                $table->dateTime('read_at')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('project_visits');
        if (Schema::hasColumn('form_messages', 'read_at')) {
            Schema::table('form_messages', function (Blueprint $table) {
                $table->dropColumn('read_at');
            });
        }
    }
}

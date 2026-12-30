<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The no-code platform: members, plans, subscriptions, projects. Safe to run again. */
class CreatePlatformTables extends Migration
{
    public function up()
    {
        $this->table('members', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 30)->nullable();
            $table->string('password');
            $table->string('status', 20)->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        $this->table('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en');
            $table->text('desc_ar')->nullable();
            $table->text('desc_en')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('period_days')->default(30);
            $table->unsignedInteger('max_projects')->default(1);
            $table->unsignedInteger('max_pages')->default(3);
            $table->boolean('allow_apk')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->table('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id')->index();
            $table->unsignedBigInteger('plan_id')->index();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_method', 30)->nullable();
            $table->string('reference', 100)->nullable();
            $table->string('receipt')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->text('note')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamps();
        });

        $this->table('site_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar');
            $table->string('name_en');
            $table->string('type', 10)->default('website');
            $table->string('locale', 2)->default('en');
            $table->text('theme')->nullable();
            $table->longText('pages')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->table('projects', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id')->index();
            $table->string('name');
            $table->string('slug', 60)->unique();
            $table->string('type', 10)->default('website');
            $table->string('locale', 2)->default('en');
            $table->text('theme')->nullable();
            $table->string('icon')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('is_blocked')->default(false);
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
        });

        $this->table('project_pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->index();
            $table->string('title');
            $table->string('slug', 60);
            $table->longText('html')->nullable();
            $table->longText('css')->nullable();
            $table->longText('published_html')->nullable();
            $table->longText('published_css')->nullable();
            $table->boolean('is_home')->default(false);
            $table->timestamps();
            $table->unique(['project_id', 'slug']);
        });

        $this->table('form_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->index();
            $table->text('data');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        $this->table('app_builds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->index();
            $table->unsignedInteger('version_code');
            $table->string('status', 20)->default('building');
            $table->string('file')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        $this->table('platform_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        foreach (['platform_settings', 'app_builds', 'form_messages', 'project_pages', 'projects', 'site_templates', 'subscriptions', 'plans', 'members'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function table($name, Closure $definition)
    {
        if (!Schema::hasTable($name)) {
            Schema::create($name, $definition);
        }
    }
}

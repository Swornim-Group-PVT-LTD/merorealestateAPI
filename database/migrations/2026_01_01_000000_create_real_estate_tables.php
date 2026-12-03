<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing installations already own these tables through EF migrations.
        if (Schema::hasTable('AspNetUsers')) {
            $tables = ['AspNetUsers', 'agent01profile', 'car01caruosel', 'cat01menu_category', 'cat02menu_sub_category', 'form01application', 'form02application_files', 'lead01lead_info', 'pro01product', 'pro02product_files', 'usr01users'];
            foreach ($tables as $table) {
                if (! Schema::hasTable($table)) {
                    throw new RuntimeException("Missing legacy table: {$table}");
                }
            }

            return;
        }

        Schema::create('AspNetUsers', function (Blueprint $table) {
            $table->string('Id', 450)->primary();
            $table->integer('AccessFailedCount');
            $table->text('ConcurrencyStamp')->nullable();
            $table->string('Email', 256)->nullable();
            $table->boolean('EmailConfirmed');
            $table->string('FirstName', 255);
            $table->string('LastName', 255);
            $table->boolean('LockoutEnabled');
            $table->dateTimeTz('LockoutEnd', 6)->nullable();
            $table->string('NormalizedEmail', 256)->nullable()->unique();
            $table->string('NormalizedUserName', 256)->nullable()->unique();
            $table->text('PasswordHash')->nullable();
            $table->text('PhoneNumber')->nullable();
            $table->boolean('PhoneNumberConfirmed');
            $table->text('SecurityStamp')->nullable();
            $table->boolean('TwoFactorEnabled');
            $table->string('UserName', 256)->nullable();
        });

        Schema::create('agent01profile', function (Blueprint $table) {
            $table->string('agent01uin', 450)->primary();
            $table->text('agent01address');
            $table->text('agent01code');
            $table->text('agent01contact');
            $table->dateTime('agent01created_date', 6);
            $table->text('agent01created_name');
            $table->boolean('agent01deleted');
            $table->text('agent01description');
            $table->text('agent01designation');
            $table->text('agent01email');
            $table->text('agent01experience');
            $table->text('agent01fb_link');
            $table->text('agent01linked_in_profile');
            $table->text('agent01name');
            $table->text('agent01profile_img_path');
            $table->text('agent01skill');
            $table->boolean('agent01status');
            $table->dateTime('agent01updated_date', 6);
            $table->text('agent01updated_name');
            $table->text('agent01website_link');
        });

        Schema::create('car01caruosel', function (Blueprint $table) {
            $table->string('car01uin', 450)->primary();
            $table->dateTime('car01created_date', 6);
            $table->text('car01created_name');
            $table->boolean('car01deleted');
            $table->text('car01description');
            $table->text('car01img_name');
            $table->text('car01img_path');
            $table->text('car01link');
            $table->boolean('car01status');
            $table->text('car01title');
            $table->dateTime('car01updated_date', 6);
            $table->text('car01updated_name');
        });

        Schema::create('cat01menu_category', function (Blueprint $table) {
            $table->string('cat01uin', 450)->primary();
            $table->text('cat01category_code');
            $table->text('cat01category_title');
            $table->dateTime('cat01created_date', 6);
            $table->text('cat01created_name');
            $table->boolean('cat01deleted');
            $table->boolean('cat01status');
            $table->text('cat01thumbnail_img_path');
            $table->dateTime('cat01updated_date', 6);
            $table->text('cat01updated_name');
        });

        Schema::create('cat02menu_sub_category', function (Blueprint $table) {
            $table->string('cat02uin', 450)->primary();
            $table->string('cat02cat01uin', 450);
            $table->dateTime('cat02created_date', 6);
            $table->text('cat02created_name');
            $table->boolean('cat02deleted');
            $table->boolean('cat02status');
            $table->text('cat02sub_category_code');
            $table->text('cat02sub_category_title');
            $table->text('cat02thumbnail_img_path');
            $table->dateTime('cat02updated_date', 6);
            $table->text('cat02updated_name');
            $table->foreign('cat02cat01uin')->references('cat01uin')->on('cat01menu_category');
        });

        Schema::create('form01application', function (Blueprint $table) {
            $table->string('form01uin', 450)->primary();
            $table->text('form01address');
            $table->text('form01contact_num');
            $table->dateTime('form01created_date', 6);
            $table->text('form01created_name');
            $table->boolean('form01deleted');
            $table->text('form01description')->nullable();
            $table->text('form01emali_address');
            $table->text('form01first_name');
            $table->text('form01last_name');
            $table->text('form01middle_name')->nullable();
            $table->boolean('form01status');
            $table->dateTime('form01updated_date', 6);
            $table->text('form01updated_name');
        });

        Schema::create('form02application_files', function (Blueprint $table) {
            $table->string('form02uin', 450)->primary();
            $table->dateTime('form02created_date', 6);
            $table->text('form02created_name');
            $table->boolean('form02deleted');
            $table->string('form02form01uin', 450);
            $table->text('form02img_name');
            $table->text('form02img_path');
            $table->boolean('form02status');
            $table->dateTime('form02updated_date', 6);
            $table->text('form02updated_name');
            $table->foreign('form02form01uin')->references('form01uin')->on('form01application');
        });

        Schema::create('lead01lead_info', function (Blueprint $table) {
            $table->string('lead01uin', 450)->primary();
            $table->text('lead01address');
            $table->text('lead01agent');
            $table->text('lead01category');
            $table->dateTime('lead01created_date', 6);
            $table->text('lead01created_name');
            $table->boolean('lead01deleted');
            $table->text('lead01email');
            $table->text('lead01phone_number');
            $table->text('lead01property');
            $table->text('lead01query_message');
            $table->boolean('lead01status');
            $table->dateTime('lead01updated_date', 6);
            $table->text('lead01updated_name');
            $table->text('lead0first_name');
            $table->text('lead0last_name');
            $table->text('lead0middle_name');
        });

        Schema::create('pro01product', function (Blueprint $table) {
            $table->string('pro01uin', 450)->primary();
            $table->text('pro01address');
            $table->double('pro01area');
            $table->integer('pro01bathroom_count');
            $table->text('pro01cat01uin');
            $table->text('pro01cat02uin');
            $table->text('pro01code');
            $table->dateTime('pro01created_date', 6);
            $table->text('pro01created_name');
            $table->boolean('pro01deleted');
            $table->text('pro01description');
            $table->text('pro01details');
            $table->text('pro01map_link');
            $table->text('pro01name');
            $table->integer('pro01parking_count');
            $table->double('pro01price');
            $table->integer('pro01property_stats');
            $table->integer('pro01room_count');
            $table->boolean('pro01status');
            $table->text('pro01thumbnail_img_path')->nullable();
            $table->dateTime('pro01updated_date', 6);
            $table->text('pro01updated_name');
            $table->text('pro01video_link');
        });

        Schema::create('pro02product_files', function (Blueprint $table) {
            $table->string('pro02uin', 450)->primary();
            $table->dateTime('pro02created_date', 6);
            $table->text('pro02created_name');
            $table->boolean('pro02deleted');
            $table->text('pro02img_name');
            $table->text('pro02img_path');
            $table->string('pro02pro01uin', 450);
            $table->boolean('pro02status');
            $table->dateTime('pro02updated_date', 6);
            $table->text('pro02updated_name');
            $table->foreign('pro02pro01uin')->references('pro01uin')->on('pro01product');
        });

        Schema::create('usr01users', function (Blueprint $table) {
            $table->string('usr01uin', 450)->primary();
            $table->boolean('can_view_all_data');
            $table->boolean('can_view_all_department');
            $table->text('usr01address');
            $table->boolean('usr01approved');
            $table->text('usr01contact_number');
            $table->dateTime('usr01created_date', 6);
            $table->text('usr01created_name');
            $table->boolean('usr01deleted');
            $table->text('usr01email');
            $table->text('usr01first_name');
            $table->text('usr01last_name');
            $table->text('usr01occupation');
            $table->text('usr01post');
            $table->text('usr01profile_img_path')->nullable();
            $table->text('usr01reg_role');
            $table->boolean('usr01status');
            $table->dateTime('usr01updated_date', 6);
            $table->text('usr01updated_name');
            $table->text('usr01user_name');
        });
    }

    public function down(): void
    {
        // These tables may contain pre-existing data imported from the .NET API.
        throw new RuntimeException('Back up and remove real estate tables explicitly.');
    }
};

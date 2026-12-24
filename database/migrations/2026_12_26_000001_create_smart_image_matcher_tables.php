<?php

/**
 * The pictures added while the plugin is on, and the articles they may belong to.
 *
 * @package krafty-sprouts/smart-image-matcher
 *
 * @since   1.0.0
 *
 * @license GPL-2.0-or-later
 */

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('smart_image_matcher_pictures', function (Blueprint $table): void {
            $table->string('id', 26)->primary();
            $table->text('filename');
            // The cleaned filename without years, and without a copy's number too.
            $table->text('series')->index();
            $table->text('name')->index();
            $table->timestampTz('added_at');
            $table->boolean('trashed')->default(false);
        });

        Schema::create('smart_image_matcher_articles', function (Blueprint $table): void {
            $table->string('id', 26)->primary();
            $table->string('type', 64);
            $table->text('slug')->default('');
            // The address without years.
            $table->text('name')->default('')->index();
            $table->string('featured_image_id', 26)->nullable()->index();
            $table->jsonb('translation_ids')->default('[]');
            // Pictures set here before, which are never set again.
            $table->jsonb('given_ids')->default('[]');
            $table->timestampTz('changed_at');
            $table->timestampTz('tried_at')->nullable();
            $table->boolean('unread')->default(true)->index();
            $table->boolean('trashed')->default(false);
        });
    }
};

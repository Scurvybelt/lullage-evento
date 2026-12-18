<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->dateTime('starts_at')->nullable();
            $table->string('venue')->nullable();
            $table->decimal('min_amount', 10, 2)->default(0);
            $table->dateTime('resubmit_deadline')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('arrival_time')->nullable();
            $table->text('how_to_enter')->nullable();
            $table->text('show_description')->nullable();
            $table->text('program')->nullable();
            $table->text('what_to_bring')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();
        });

        Schema::create('event_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('schedule')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('capacity')->default(0);
            $table->timestamps();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_class_id')->constrained('event_classes');
            $table->string('name');
            $table->string('email');
            $table->string('phone', 30);
            $table->string('status', 30)->default('ENVIADO');
            $table->string('status_reason', 1000)->nullable();
            $table->string('access_token', 64)->unique();
            $table->dateTime('access_expires_at')->nullable();
            $table->string('resubmit_token', 64)->nullable()->unique();
            $table->dateTime('resubmit_expires_at')->nullable();
            $table->unsignedTinyInteger('resubmit_count')->default(0);
            $table->dateTime('consent_at')->nullable();
            $table->dateTime('waitlisted_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();

            $table->index(['event_id', 'status']);
            $table->index(['event_id', 'email']);
            $table->index(['event_class_id', 'status']);
        });

        Schema::create('ticket_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->string('folio', 80);
            $table->string('folio_normalized', 80)->index();
            $table->string('store', 120);
            $table->string('store_normalized', 120);
            $table->date('purchase_date');
            $table->decimal('total', 10, 2);
            $table->string('path');
            $table->string('sha256', 64)->index();
            $table->text('phash');
            $table->string('mime', 40);
            $table->unsignedInteger('file_size');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->decimal('blur_score', 10, 2)->nullable();
            $table->json('exif')->nullable();
            $table->json('checks')->nullable();
            $table->timestamps();
        });

        Schema::create('registration_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor', 120);
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('reason', 1000)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('valid_folios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('folio_normalized', 80);
            $table->string('store', 120)->nullable();
            $table->decimal('total', 10, 2)->nullable();
            $table->date('purchase_date')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'folio_normalized']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('valid_folios');
        Schema::dropIfExists('registration_histories');
        Schema::dropIfExists('ticket_submissions');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('event_classes');
        Schema::dropIfExists('events');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};


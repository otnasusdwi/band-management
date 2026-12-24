<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deactivated_at')->nullable();
        });

        Schema::create('managements', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('status')->default('pending_verification')->index();
            $table->timestamps();
        });

        Schema::create('bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('management_id')->constrained('managements')->cascadeOnDelete();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('management_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('management_id')->constrained('managements')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->string('status')->default('pending_approval');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['management_id', 'user_id']);
            $table->index(['management_id', 'status']);
        });

        Schema::create('band_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('band_id')->constrained()->cascadeOnDelete();
            $table->foreignId('management_member_id')->constrained()->cascadeOnDelete();
            $table->string('position');
            $table->timestamps();

            $table->unique(['band_id', 'management_member_id']);
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('management_id')->constrained('managements')->cascadeOnDelete();
            $table->string('email');
            $table->string('role');
            $table->string('token_hash')->unique();
            $table->string('status')->default('pending');
            $table->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->index(['management_id', 'email', 'status']);
        });

        Schema::create('invitation_bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invitation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('band_id')->constrained()->cascadeOnDelete();
            $table->string('position');
            $table->timestamps();

            $table->unique(['invitation_id', 'band_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_bands');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('band_members');
        Schema::dropIfExists('management_members');
        Schema::dropIfExists('bands');
        Schema::dropIfExists('managements');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('deactivated_at');
        });
    }
};

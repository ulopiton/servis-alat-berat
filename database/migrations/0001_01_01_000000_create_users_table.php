<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id('id_user');
            $table->string('username', 20)->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'accounting', 'super_admin']);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->timestamps();

            $table->foreign('created_by', 'fk_users_created_by')
                ->references('id_user')->on('users')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('updated_by', 'fk_users_updated_by')
                ->references('id_user')->on('users')
                ->onUpdate('no action')->onDelete('set null');
            $table->foreign('posted_by', 'fk_users_posted_by')
                ->references('id_user')->on('users')
                ->onUpdate('no action')->onDelete('set null');

            // $table->string('email')->unique();
            // $table->timestamp('email_verified_at')->nullable();
            // $table->rememberToken();
        });

        
        // Schema::create('password_reset_tokens', function (Blueprint $table) {
            //     $table->string('email')->primary();
            //     $table->string('token');
            //     $table->timestamp('created_at')->nullable();
            // });

            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
            
    }
            
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        // Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};

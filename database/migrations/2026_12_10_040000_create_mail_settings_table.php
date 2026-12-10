<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mail_settings', function (Blueprint $table) {$table->id();
            $table->boolean('is_active')->default(true);$table->boolean('auto_send_enabled')->default(true);
            $table->string('mailer', 20)->default('smtp');$table->string('host', 191)->nullable();
            $table->unsignedSmallInteger('port')->default(465);$table->string('scheme', 20)->nullable()->default('smtps');
            $table->string('username', 191)->nullable();$table->text('password')->nullable();
            $table->string('from_address', 191)->nullable();$table->string('from_name', 191)->nullable();
            $table->text('notification_emails')->nullable();$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Result of the most recent TLS certificate check of each node's Wings daemon
        // (p:node:check-certificates). One row per node, overwritten on every run.
        Schema::create('node_certificate_checks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('node_id')->unique();
            $table->string('host', 191);
            $table->unsignedInteger('port');
            $table->timestamp('expires_at')->nullable();
            $table->string('subject', 191)->nullable();
            $table->string('issuer', 191)->nullable();
            $table->text('error')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();

            $table->foreign('node_id')->references('id')->on('nodes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('node_certificate_checks');
    }
};

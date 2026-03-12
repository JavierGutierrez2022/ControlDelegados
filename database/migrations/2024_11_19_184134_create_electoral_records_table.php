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
        Schema::create('electoral_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_id')->unique()->constrained('tables');
            $table->string('image');
            $table->string('code')->nullable();
            $table->integer('qualified_electors')->nullable();
            $table->integer('ballots_in_departmental_amphora')->nullable();
            $table->integer('departmental_unused_ballots')->nullable();
            $table->integer('valid_votes_women')->nullable();
            $table->integer('blank_votes_women')->nullable();
            $table->integer('null_votes_women')->nullable();
            $table->integer('valid_votes_men')->nullable();
            $table->integer('blank_votes_men')->nullable();
            $table->integer('null_votes_men')->nullable();
            $table->boolean('observed')->default(false);
            $table->boolean('fill')->default(false);
            $table->boolean('verified')->default(false);
            $table->enum('state', ['ACTIVO', 'INACTIVO', 'ELIMINADO'])->default('ACTIVO');
            $table->uuid('slug')->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('electoral_records');
    }
};

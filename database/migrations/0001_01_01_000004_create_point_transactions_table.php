<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePointTransactionsTable extends Migration
{
    public function up()
    {
        Schema::create('point_transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->enum('type', ['earn', 'redeem', 'expire', 'bonus']);
            $table->integer('amount');
            $table->string('description')->nullable();
            $table->string('reference_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->index(['user_id', 'type']);
            $table->index(['user_id', 'reference_id']);
            $table->index(['type', 'expires_at']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('point_transactions');
    }
}

<?php
// Laravel: a migration. 'php artisan migrate' builds it, 'migrate:rollback' undoes it.
    Schema::create('products', function (Blueprint $table) {
        $table->id();
        $table->string('code')->unique();
        $table->string('name');
        $table->integer('quantity');
        $table->decimal('price', 8, 2);
        $table->text('description')->nullable();
        $table->timestamps();
    });

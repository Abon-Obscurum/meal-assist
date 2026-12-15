<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('substitution_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('category');
            $table->string('primary_dimension');
            $table->boolean('is_staple')->default(false);
            $table->foreignId('substitution_group_id')->nullable()->constrained()->nullOnDelete();
            $table->string('substitution_quality')->default('equal');
            $table->double('package_size')->nullable();
            $table->decimal('package_price', 8, 2)->nullable(); // später
            $table->string('bls_code')->nullable();             // Phase 2
        });

        Schema::create('ingredient_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            $table->string('unit');
            $table->double('amount');
            $table->unique(['ingredient_id', 'unit']);
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type');
            $table->unsignedInteger('servings');
            $table->unsignedInteger('keeps_days');
            $table->boolean('freezable')->default(false);
            $table->string('source_url', 2048)->nullable();
            $table->text('steps')->nullable();
            $table->double('rating_avg')->nullable();
            $table->unsignedInteger('times_rated')->default(0);
            $table->unsignedInteger('times_cooked')->default(0);
            $table->dateTime('last_cooked_at')->nullable();
        });

        Schema::create('recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('component_id')->nullable()->constrained('recipes')->restrictOnDelete();
            $table->double('amount');
            $table->string('unit');
            $table->string('role');
            $table->boolean('optional')->default(false);
        });

        Schema::create('pantry_items', function (Blueprint $table) {
            $table->foreignId('ingredient_id')->primary()->constrained()->cascadeOnDelete();
            $table->double('amount')->nullable();
            $table->dateTime('opened_at')->nullable();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->dateTime('created_at');
        });

        Schema::create('plan_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipe_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('portions');
            $table->unsignedInteger('day_from')->nullable();
            $table->unsignedInteger('day_to')->nullable();
            $table->json('substitutions');
        });

        Schema::create('shopping_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('created_at');
        });

        Schema::create('shopping_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shopping_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->double('needed');
            $table->double('to_buy');
            $table->string('unit');
            $table->boolean('checked')->default(false);
            $table->dateTime('updated_at')->nullable();
        });

        Schema::create('cook_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->dateTime('cooked_at');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('actual_portions')->nullable();
            $table->unsignedInteger('actual_keeps_days')->nullable();
        });
    }

    public function down(): void
    {
        foreach ([
            'cook_logs', 'shopping_items', 'shopping_lists', 'plan_recipes', 'plans', 'pantry_items',
            'recipe_items', 'recipes', 'ingredient_units', 'ingredients', 'substitution_groups',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

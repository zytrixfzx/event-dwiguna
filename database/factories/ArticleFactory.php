<?php

namespace Database\Factories;

use App\Enums\ArticleStatus;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_category_id' => ArticleCategory::factory(),
            'author_id' => User::factory(),
            'title' => fake()->sentence(4),
            'slug' => Str::slug(fake()->unique()->sentence(4)),
            'excerpt' => fake()->sentence(),
            'body' => fake()->paragraphs(4, true),
            'status' => ArticleStatus::Published,
            'published_at' => now(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => ArticleStatus::Draft,
            'published_at' => null,
        ]);
    }
}

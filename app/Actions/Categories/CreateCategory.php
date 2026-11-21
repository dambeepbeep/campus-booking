<?php

namespace App\Actions\Categories;

use App\Models\Category;

class CreateCategory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): Category
    {
        return Category::create([
            'name' => $data['name'],
            'description' => $data['description'] ?: null,
        ]);
    }
}

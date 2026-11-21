<?php

namespace App\Actions\Categories;

use App\Models\Category;

class UpdateCategory
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Category $category, array $data): Category
    {
        $category->update([
            'name' => $data['name'],
            'description' => $data['description'] ?: null,
        ]);

        return $category->refresh();
    }
}

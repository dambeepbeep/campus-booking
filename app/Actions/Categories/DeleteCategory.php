<?php

namespace App\Actions\Categories;

use App\Models\Category;
use RuntimeException;

class DeleteCategory
{
    public function handle(Category $category): void
    {
        if ($category->facilities()->exists()) {
            throw new RuntimeException('Cannot delete a category that still has assigned facilities.');
        }

        $category->delete();
    }
}

<?php
namespace App\Repositories;

use App\Contracts\CategoryInterface;

class CategoryRepository extends BaseRepository implements CategoryInterface
{
    public function __construct()
    {
        parent::__construct('Category');
    }
}

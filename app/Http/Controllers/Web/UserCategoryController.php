<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Categories;

class UserCategoryController extends Controller
{
    public function __construct(
        private readonly Categories $categories
    )
    {
        parent::__construct($categories);
    }
}

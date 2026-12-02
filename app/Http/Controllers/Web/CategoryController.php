<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Categories;

class CategoryController extends Controller
{
    public function __construct(Categories $categories)
    {
        parent::__construct($categories);
    }
}

<?php
namespace App\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CategoryInterface extends BaseInterface
{
    public function search(array $filters): LengthAwarePaginator;

    public function visibleOnPublicHome(): Collection;
}

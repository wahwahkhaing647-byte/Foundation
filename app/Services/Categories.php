<?php
namespace App\Services;

use App\Contracts\CategoryInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class Categories extends Common
{
    public function __construct(CategoryInterface $category)
    {
        parent::__construct($category);
    }

    public function create(array $data): Model
    {
        $data['created_by'] = Auth::id();

        return parent::create($data);
    }

    public function delete(int $id): bool
    {
        $category = $this->findById($id);

        if ($category->projects()->exists()) {
            throw ValidationException::withMessages([
                'category' => 'This category cannot be deleted because it has associated projects.',
            ]);
        }

        return parent::delete($id);
    }
}

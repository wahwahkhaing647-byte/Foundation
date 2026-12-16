<?php
namespace App\Repositories;

use App\Contracts\DonationInterface;
use App\Models\Donation;
use App\Models\MasterDataCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DonationRepository extends BaseRepository implements DonationInterface
{
    public function __construct()
    {
        parent::__construct('Donation');
    }

    public function search(array $filters): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with([
            'user',
            'project',
            'status',
            'latestPayment.status',
        ]);

        if (filled($filters['search'] ?? null)) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('donation_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $user) => $user->where('email', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"))
                    ->orWhereHas('project', fn (Builder $project) => $project->where('name', 'like', "%{$search}%"));
            });
        }

        foreach (['project_id', 'status_id'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        return $query->latest()->paginate(config('pagination.default'))->withQueryString();
    }

    public function forUser(int $userId): LengthAwarePaginator
    {
        return $this->model->newQuery()->with([
            'project',
            'status',
            'reviewer',
            'reviews.reviewer',
            'reviews.payment',
            'payments.status',
            'payments.media',
            'payments.verifier',
            'certificate',
        ])
            ->where('user_id', $userId)->latest()->paginate(config('pagination.default'))->withQueryString();
    }

    public function findForUpdate(int $id): Donation
    {
        return $this->model->newQuery()->with('status')
            ->lockForUpdate()->findOrFail($id);
    }

    public function findForReview(int $id): Donation
    {
        return $this->model->newQuery()->with([
            'user',
            'project.media',
            'status',
            'reviewer',
            'reviews.reviewer',
            'reviews.payment',
            'payments.status',
            'payments.media',
            'payments.verifier',
        ])->findOrFail($id);
    }

    public function statusId(string $key): int
    {
        $category = MasterDataCategory::query()
            ->where('key', 'payment-status')
            ->firstOrFail();

        return $category->items()
            ->where('key', $key)
            ->value('id')
            ?? throw new ModelNotFoundException("Donation status [{$key}] not found.");
    }

}

<?php

namespace App\Repositories;

use App\Contracts\DonationReviewInterface;

class DonationReviewRepository extends BaseRepository implements DonationReviewInterface
{
    public function __construct()
    {
        parent::__construct('DonationReview');
    }
}

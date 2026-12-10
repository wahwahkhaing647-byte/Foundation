<?php
namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FinancialAssistanceApplicationService;

class FinancialAssistanceApplicationController extends Controller
{
    public function __construct(FinancialAssistanceApplicationService $applicationService)
    {
        parent::__construct($applicationService);
    }
}

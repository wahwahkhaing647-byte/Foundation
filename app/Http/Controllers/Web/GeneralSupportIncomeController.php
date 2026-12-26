<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\GeneralSupportIncomeRequest;
use App\Services\GeneralSupportIncome;
use Illuminate\View\View;

class GeneralSupportIncomeController extends Controller
{
    public function __construct(private readonly GeneralSupportIncome $income)
    {
        parent::__construct($income);
    }

    public function showIncome(GeneralSupportIncomeRequest $request, string $roleSlug): View
    {
        return view('admin.general-support.income', $this->income->indexData($request->validated()));
    }
}

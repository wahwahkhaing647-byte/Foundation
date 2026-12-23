<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\FinancialAssistanceApplication;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FinancialAssistanceReviewDesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_page_shows_summary_server_filters_and_filtered_csv_export(): void
    {
        $reviewer = User::factory()->create();
        $reviewerRole = Role::query()->create([
            'name' => 'assistance-reviewer',
            'guard_name' => 'web',
        ]);
        $reviewerRole->givePermissionTo(Permission::query()->create([
            'name' => 'review assistance applications',
            'guard_name' => 'web',
        ]));
        $reviewer->assignRole($reviewerRole);
        $category = Category::factory()->create(['name' => 'Education Assistance']);
        $project = Project::factory()->for($category)->create([
            'name' => 'Rural School Supplies Program',
            'project_code' => 'EDU-2026-101',
        ]);
        $statusCategory = MasterDataCategory::query()->create([
            'key' => 'financial-assistance-application-status',
            'name' => 'Financial Assistance Application Status',
            'is_active' => true,
        ]);
        $statuses = collect(['pending', 'approved', 'rejected'])
            ->mapWithKeys(fn (string $key): array => [$key => MasterDataItem::query()->create([
                'master_data_category_id' => $statusCategory->getKey(),
                'key' => $key,
                'value' => ucfirst($key),
                'label' => ucfirst($key),
                'is_active' => true,
            ])]);

        $approvedApplicant = User::factory()->create([
            'first_name' => '=Formula',
            'last_name' => 'Applicant',
        ]);
        $approvedApplication = FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $approvedApplicant->getKey(),
            'status_id' => $statuses['approved']->getKey(),
            'requested_amount' => '39000.00',
            'approved_amount' => '39000.00',
            'contact_phone' => '+1 555 0100',
            'home_address' => '123 Example Street',
            'family_member_count' => 2,
            'reason' => 'School supplies.',
        ]);
        $pendingApplicant = User::factory()->create();
        FinancialAssistanceApplication::query()->create([
            'project_id' => $project->getKey(),
            'user_id' => $pendingApplicant->getKey(),
            'status_id' => $statuses['pending']->getKey(),
            'requested_amount' => '60000.00',
            'contact_phone' => '+1 555 0101',
            'home_address' => '456 Example Street',
            'family_member_count' => 3,
            'reason' => 'Emergency support.',
        ]);

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review'))
            ->assertOk()
            ->assertViewHas('reviewSummary', fn (array $summary): bool =>
                $summary['approved'] === '39000.00'
                && $summary['approved_count'] === 1
            )
            ->assertSee('Financial Assistance Applications')
            ->assertSee('Total Applications')
            ->assertSee('MMK 99,000.00')
            ->assertSee('MMK 39,000.00')
            ->assertSee('Pending (1)')
            ->assertSee('All Applications (2)')
            ->assertSee('Search Applicants')
            ->assertSee('Rural School Supplies Program')
            ->assertSee('#'.str_pad((string) $approvedApplication->getKey(), 4, '0', STR_PAD_LEFT))
            ->assertSee('View Details')
            ->assertSee('Export CSV');

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review', ['status' => 'approved']))
            ->assertOk()
            ->assertSee('=Formula Applicant')
            ->assertDontSee($pendingApplicant->email);

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review', [
                'search' => 'Formula Applicant',
            ]))
            ->assertOk()
            ->assertSee('=Formula Applicant')
            ->assertDontSee($pendingApplicant->email);

        foreach (range(1, 11) as $index) {
            $batchApplicant = User::factory()->create([
                'first_name' => 'Formula',
                'last_name' => 'Batch '.$index,
            ]);
            FinancialAssistanceApplication::query()->create([
                'project_id' => $project->getKey(),
                'user_id' => $batchApplicant->getKey(),
                'status_id' => $statuses['pending']->getKey(),
                'requested_amount' => '100.00',
                'contact_phone' => '+1 555 0200',
                'home_address' => '789 Example Street',
                'family_member_count' => 1,
                'reason' => 'Pagination test.',
            ]);
        }

        $filteredListQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$filteredListQueries): void {
            if (str_contains(strtolower($query->sql), 'contact_phone')) {
                $filteredListQueries++;
            }
        });

        $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review', [
                'search' => 'Formula Batch',
                'status' => 'pending',
                'project_id' => $project->getKey(),
                'page' => 2,
            ]))
            ->assertOk()
            ->assertSee('Showing 11 to 11')
            ->assertSee('Formula Batch 11');

        $this->assertSame(2, $filteredListQueries, 'A filtered paginator should run one count and one records query.');

        $export = $this->actingAs($reviewer)
            ->get(route('financial-assistance-applications.review.export', [
                'search' => 'Formula Applicant',
                'status' => 'approved',
                'project_id' => $project->getKey(),
            ]));

        $export->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $export->streamedContent();
        $this->assertStringContainsString("'=Formula Applicant", $csv);
        $this->assertStringNotContainsString($pendingApplicant->email, $csv);
    }
}

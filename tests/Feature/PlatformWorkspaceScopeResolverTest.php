<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Store;
use App\Scopes\ZoneScope;
use App\Services\PlatformWorkspaceScopeResolver;
use App\Services\ScopePolicyResolver;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PlatformWorkspaceScopeResolverTest extends TestCase
{
    use DatabaseTransactions;

    public function test_branch_filter_narrows_overview_to_the_branch_owner_store(): void
    {
        [$firstStoreId] = $this->createStoreFixture();
        [$secondStoreId] = $this->createStoreFixture();

        $branchId = $this->createBranch($firstStoreId);

        $result = app(PlatformWorkspaceScopeResolver::class)->resolve(
            ['branch_id' => $branchId],
            Store::query()->withoutGlobalScope(ZoneScope::class)
        );

        $this->assertSame([$firstStoreId], $result['store_ids']);
        $this->assertSame($branchId, (int) $result['branch']->id);
        $this->assertNotContains($secondStoreId, $result['store_ids']);
    }

    public function test_branch_outside_selected_module_scope_is_rejected(): void
    {
        [$matchingStoreId, $matchingModuleId] = $this->createStoreFixture();
        [$otherStoreId] = $this->createStoreFixture();
        $branchId = $this->createBranch($otherStoreId);

        $this->assertHttpStatus(422, function () use ($branchId, $matchingModuleId) {
            app(PlatformWorkspaceScopeResolver::class)->resolve(
                ['branch_id' => $branchId],
                Store::query()
                    ->withoutGlobalScope(ZoneScope::class)
                    ->where('module_id', $matchingModuleId)
            );
        });

        $this->assertDatabaseHas('stores', ['id' => $matchingStoreId]);
    }

    public function test_selected_store_must_match_module_filter(): void
    {
        [, $firstModuleId] = $this->createStoreFixture();
        [$otherStoreId] = $this->createStoreFixture();

        $this->assertHttpStatus(422, function () use ($otherStoreId, $firstModuleId) {
            app(PlatformWorkspaceScopeResolver::class)->resolve(
                ['store_id' => $otherStoreId],
                Store::query()
                    ->withoutGlobalScope(ZoneScope::class)
                    ->where('module_id', $firstModuleId)
            );
        });
    }

    public function test_soft_deleted_branch_cannot_be_selected(): void
    {
        [$storeId] = $this->createStoreFixture();
        $branchId = $this->createBranch($storeId);

        DB::table('branches')->where('id', $branchId)->update(['deleted_at' => now()]);

        $this->assertHttpStatus(404, function () use ($branchId) {
            app(PlatformWorkspaceScopeResolver::class)->resolve(
                ['branch_id' => $branchId],
                Store::query()->withoutGlobalScope(ZoneScope::class)
            );
        });
    }


    public function test_deactivated_branch_blocks_branch_scoped_capabilities(): void
    {
        [$storeId] = $this->createStoreFixture();
        $branchId = $this->createBranch($storeId);
        DB::table('branches')->where('id', $branchId)->update(['is_active' => false]);

        $scopes = app(ScopePolicyResolver::class)->scopesForEntity('branch', $branchId);
        $decision = app(ScopePolicyResolver::class)->resolve('inventory.multi_warehouse', $scopes);

        $this->assertFalse($decision['allowed']);
        $this->assertSame('branch_disabled_in_existing_master', $decision['reason']);
    }

    private function createStoreFixture(): array
    {
        $suffix = Str::lower(Str::random(8));

        $moduleId = DB::table('modules')->insertGetId([
            'module_name' => 'Workspace Scope Module '.$suffix,
            'module_type' => 'test_grocery_'.$suffix,
            'status' => 1,
            'stores_count' => 0,
            'theme_id' => 1,
            'all_zone_service' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $vendorId = DB::table('vendors')->insertGetId([
            'f_name' => 'Workspace Scope',
            'l_name' => $suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'workspace-'.$suffix.'@example.test',
            'password' => bcrypt('test-only-password'),
            'status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $storeId = (int) DB::table('stores')->insertGetId([
            'name' => 'Workspace Scope Store '.$suffix,
            'phone' => '971'.random_int(1000000000, 9999999999),
            'email' => 'workspace-store-'.$suffix.'@example.test',
            'vendor_id' => $vendorId,
            'module_id' => $moduleId,
            'country_code' => 'AE',
            'currency_code' => 'AED',
            'status' => 1,
            'active' => 1,
            'off_day' => ' ',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$storeId, $moduleId];
    }

    private function createBranch(int $storeId): int
    {
        return (int) DB::table('branches')->insertGetId([
            'store_id' => $storeId,
            'code' => 'BR-'.$storeId.'-'.Str::upper(Str::random(4)),
            'name' => 'Test Branch '.$storeId,
            'branch_type' => 'retail',
            'country_code' => 'AE',
            'is_default' => 0,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertHttpStatus(int $status, callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected HTTP '.$status.' exception was not thrown.');
        } catch (HttpException $exception) {
            $this->assertSame($status, $exception->getStatusCode());
        }
    }
}

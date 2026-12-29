<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class CustomerKycAuthorizationTest extends TestCase
{
    public function test_kyc_profile_endpoints_require_customer_authentication(): void
    {
        $this->getJson('/api/v1/customer/kyc')->assertUnauthorized();\n        $this->getJson('/api/v1/customer/kyc/history')->assertUnauthorized();
        $this->getJson('/api/v1/customer/kyc/countries')->assertUnauthorized();
        $this->postJson('/api/v1/customer/kyc', [
            'current_country_id' => 1,
            'current_address' => 'Test current address',
            'home_country_id' => 1,
            'permanent_address' => 'Test permanent address',
        ])->assertUnauthorized();
    }

    public function test_rank_progress_endpoint_requires_customer_authentication(): void
    {
        $this->getJson('/api/v1/customer/rank/progress')->assertUnauthorized();
    }
}

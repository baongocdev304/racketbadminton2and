<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case Configuration
|--------------------------------------------------------------------------
*/

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Shared Test Helper Functions
|--------------------------------------------------------------------------
*/

if (! function_exists('loginAsAdmin')) {
    function loginAsAdmin(?User $user = null): User
    {
        return test()->actingAsAdmin($user);
    }
}

if (! function_exists('loginAsCustomer')) {
    function loginAsCustomer(?User $user = null): User
    {
        return test()->actingAsCustomer($user);
    }
}

if (! function_exists('loginAsSeller')) {
    function loginAsSeller(?User $user = null, bool $withPayoutAccount = true): User
    {
        return test()->actingAsSeller($user, $withPayoutAccount);
    }
}

if (! function_exists('createCart')) {
    function createCart(mixed $products, ?User $user = null): array
    {
        return test()->createCart($products, $user);
    }
}

if (! function_exists('fakeStorage')) {
    function fakeStorage(?string $disk = null): void
    {
        test()->fakeStorage($disk);
    }
}

if (! function_exists('fakeMail')) {
    function fakeMail(): void
    {
        test()->fakeMail();
    }
}

if (! function_exists('fakeNotification')) {
    function fakeNotification(): void
    {
        test()->fakeNotification();
    }
}

if (! function_exists('fakeAllServices')) {
    function fakeAllServices(?string $disk = null): void
    {
        test()->fakeAllServices($disk);
    }
}

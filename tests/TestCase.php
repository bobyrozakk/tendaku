<?php

namespace Tests;

use App\Models\User;
use App\Models\Vendor;
use App\Services\CurrentVendor;
use Closure;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use ReflectionObject;

abstract class TestCase extends BaseTestCase
{
    /**
     * Login sebagai user vendor tertentu dan set CurrentVendor aktif.
     */
    public function actingAsVendor(User|Vendor $vendorOrUser, string $role = 'vendor_owner'): static
    {
        if ($vendorOrUser instanceof Vendor) {
            $user = User::factory()->create([
                'vendor_id' => $vendorOrUser->id,
                'role' => $role,
                'email_verified_at' => now(),
            ]);
            $vendorId = $vendorOrUser->id;
        } else {
            $user = $vendorOrUser;
            $vendorId = $user->vendor_id;
        }

        CurrentVendor::set($vendorId);

        return $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        CurrentVendor::clear();

        parent::tearDown();

        $this->releaseSubclassProperties();
        gc_collect_cycles();
    }

    /**
     * Unset non-readonly properties declared on test subclasses so PHPUnit does not retain models across the suite.
     */
    private function releaseSubclassProperties(): void
    {
        $reflection = new ReflectionObject($this);

        foreach ($reflection->getProperties() as $property) {
            if ($property->isStatic() || $property->isReadOnly()) {
                continue;
            }

            $declaringClass = $property->getDeclaringClass();

            if (! $declaringClass->isSubclassOf(self::class) || ! $property->isInitialized($this)) {
                continue;
            }

            $name = $property->getName();

            Closure::bind(function () use ($name): void {
                unset($this->{$name});
            }, $this, $declaringClass->getName())();
        }
    }
}

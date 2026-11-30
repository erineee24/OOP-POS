<?php

namespace Tests\Unit;

use App\Enums\SaleStatus;
use PHPUnit\Framework\TestCase;

class SaleStatusTest extends TestCase
{
    public function test_legal_transitions(): void
    {
        $this->assertTrue(SaleStatus::Pending->canTransitionTo(SaleStatus::Completed));
        $this->assertTrue(SaleStatus::Completed->canTransitionTo(SaleStatus::Voided));
    }

    public function test_illegal_transitions(): void
    {
        $this->assertFalse(SaleStatus::Pending->canTransitionTo(SaleStatus::Voided));
        $this->assertFalse(SaleStatus::Completed->canTransitionTo(SaleStatus::Pending));
        $this->assertFalse(SaleStatus::Voided->canTransitionTo(SaleStatus::Completed));
        $this->assertFalse(SaleStatus::Voided->canTransitionTo(SaleStatus::Voided));
    }
}

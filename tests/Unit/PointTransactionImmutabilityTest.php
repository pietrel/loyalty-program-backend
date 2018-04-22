<?php

namespace Tests\Unit;

use App\Models\PointTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class PointTransactionImmutabilityTest extends TestCase
{
    use RefreshDatabase;

    public function testPointTransactionCannotBeUpdated()
    {
        $transaction = factory(PointTransaction::class)->create(['amount' => 100]);

        $this->expectException(LogicException::class);

        $transaction->update(['amount' => 999]);
    }

    public function testPointTransactionCannotBeDeleted()
    {
        $transaction = factory(PointTransaction::class)->create(['amount' => 100]);

        $this->expectException(LogicException::class);

        $transaction->delete();
    }
}

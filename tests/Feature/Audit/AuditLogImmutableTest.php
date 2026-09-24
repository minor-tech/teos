<?php

// tests/Feature/Audit/AuditLogImmutableTest.php

namespace Tests\Feature\Audit;

use App\Models\AuditLog;
use App\Support\Audit;
use Illuminate\Database\Eloquent\MassAssignmentException;
use LogicException;
use Tests\TestCase;

class AuditLogImmutableTest extends TestCase
{
    public function test_a_row_cannot_be_changed(): void
    {
        $log = Audit::record('test.action');

        $this->expectException(LogicException::class);

        $log->forceFill(['action' => 'something.else'])->save();
    }

    public function test_a_row_cannot_be_deleted(): void
    {
        $log = Audit::record('test.action');

        try {
            $log->delete();
            $this->fail('Deleting an audit row should be refused.');
        } catch (LogicException) {
            $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
        }
    }

    public function test_rows_cannot_be_mass_assigned(): void
    {
        $this->expectException(MassAssignmentException::class);

        AuditLog::query()->create(['action' => 'forged.action']);
    }
}

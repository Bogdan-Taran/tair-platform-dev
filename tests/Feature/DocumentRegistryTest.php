<?php

namespace Tests\Feature;

use App\Models\SignedDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocumentRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_find_a_childs_document_and_export_filtered_rows(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::create(['name' => 'admin']));
        $parent = User::factory()->create(['phone' => '79001234567']);
        $child = $parent->children()->create(['firstname' => 'Анна', 'lastname' => 'Иванова', 'birthdate' => '2016-01-01', 'branch_id' => 1]);
        $signedAt = now()->setDate(2026, 11, 27)->setTime(19, 0);
        SignedDocument::factory()->for($parent)->create([
            'child_id' => $child->id,
            'subject_key' => 'child:'.$child->id,
            'title' => 'Договор подопечного',
            'snapshot' => ['number' => 'ТАИР-42', 'passport' => ['number' => 'паспорт-123']],
            'signed_at' => $signedAt,
        ]);
        SignedDocument::factory()->create(['title' => 'Посторонний документ', 'signed_at' => $signedAt]);

        $this->actingAs($admin)->get(route('admin.documents', ['q' => 'Иванова Анна']))
            ->assertOk()->assertSee('Договор подопечного')->assertDontSee('Посторонний документ');

        $response = $this->get(route('admin.documents.export', [
            'q' => '+7 (900) 123-45-67', 'from' => '2026-11-28', 'to' => '2026-11-28',
        ]))->assertOk();

        $csv = $response->streamedContent();
        $this->assertStringContainsString('ТАИР-42', $csv);
        $this->assertStringNotContainsString('паспорт-123', $csv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'document_registry.exported', 'actor_id' => $admin->id]);

        $this->actingAs($parent)->get(route('admin.documents.export'))->assertForbidden();
    }
}

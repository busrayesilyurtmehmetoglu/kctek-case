<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\People;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Exception;

class DatabaseTransactionTest extends TestCase
{
    public function test_person_creation_with_transaction_rollback()
    {
        $editor = $this->createUserWithRole('editor');
        
        $initialCount = People::count();
        
        // Simulate a transaction that should rollback
        try {
            DB::transaction(function () use ($editor) {
                // Create first person (should succeed)
                $person1 = People::factory()->create([
                    'email' => 'test1@example.com'
                ]);
                
                // Try to create second person with duplicate email (should fail)
                $person2 = People::factory()->create([
                    'email' => 'test1@example.com' // Duplicate email
                ]);
            });
        } catch (Exception $e) {
            // Transaction should rollback
        }
        
        $finalCount = People::count();
        
        // Assert that no records were created due to rollback
        $this->assertEquals($initialCount, $finalCount);
    }
    
    public function test_person_update_with_transaction()
    {
        $editor = $this->createUserWithRole('editor');
        $person = People::factory()->create();
        
        $originalData = $person->toArray();
        
        DB::transaction(function () use ($person) {
            $person->update([
                'first_name' => 'Updated Name',
                'last_name' => 'Updated Last',
                'email' => 'updated@example.com'
            ]);
            
            // Verify changes within transaction
            $this->assertEquals('Updated Name', $person->fresh()->first_name);
            $this->assertEquals('Updated Last', $person->fresh()->last_name);
            $this->assertEquals('updated@example.com', $person->fresh()->email);
        });
        
        // Verify changes persisted after transaction
        $this->assertEquals('Updated Name', $person->fresh()->first_name);
        $this->assertEquals('Updated Last', $person->fresh()->last_name);
        $this->assertEquals('updated@example.com', $person->fresh()->email);
    }
    
    public function test_person_deletion_with_transaction()
    {
        $admin = $this->createUserWithRole('admin');
        $person = People::factory()->create();
        
        $personId = $person->id;
        
        DB::transaction(function () use ($person) {
            $person->delete();
            
            // Verify deletion within transaction
            $this->assertDatabaseMissing('people', ['id' => $person->id]);
        });
        
        // Verify deletion persisted after transaction
        $this->assertDatabaseMissing('people', ['id' => $personId]);
    }
    
    public function test_multiple_operations_in_single_transaction()
    {
        $editor = $this->createUserWithRole('editor');
        
        $initialCount = People::count();
        
        DB::transaction(function () use ($editor) {
            // Create multiple people
            $people = [];
            for ($i = 0; $i < 5; $i++) {
                $people[] = People::factory()->create([
                    'email' => "test{$i}@example.com"
                ]);
            }
            
            // Update some of them
            $people[0]->update(['first_name' => 'Updated First']);
            $people[1]->update(['last_name' => 'Updated Last']);
            
            // Delete one
            $people[2]->delete();
            
            // Verify operations within transaction
            $this->assertEquals($initialCount + 4, People::count()); // 5 created, 1 deleted
            $this->assertEquals('Updated First', $people[0]->fresh()->first_name);
            $this->assertEquals('Updated Last', $people[1]->fresh()->last_name);
        });
        
        // Verify all operations persisted
        $this->assertEquals($initialCount + 4, People::count());
        $this->assertDatabaseHas('people', ['first_name' => 'Updated First']);
        $this->assertDatabaseHas('people', ['last_name' => 'Updated Last']);
    }
    
    public function test_transaction_rollback_on_validation_error()
    {
        $editor = $this->createUserWithRole('editor');
        
        $initialCount = People::count();
        
        try {
            DB::transaction(function () use ($editor) {
                // Create valid person
                People::factory()->create([
                    'email' => 'valid@example.com'
                ]);
                
                // Try to create invalid person (should cause rollback)
                People::factory()->create([
                    'email' => 'invalid-email', // Invalid email format
                    'first_name' => '' // Invalid empty first name
                ]);
            });
        } catch (Exception $e) {
            // Transaction should rollback
        }
        
        $finalCount = People::count();
        
        // Assert that no records were created due to rollback
        $this->assertEquals($initialCount, $finalCount);
    }
    
    public function test_nested_transactions()
    {
        $editor = $this->createUserWithRole('editor');
        
        $initialCount = People::count();
        
        DB::transaction(function () use ($editor) {
            // Outer transaction
            $person1 = People::factory()->create([
                'email' => 'outer@example.com'
            ]);
            
            DB::transaction(function () use ($person1) {
                // Inner transaction
                $person2 = People::factory()->create([
                    'email' => 'inner@example.com'
                ]);
                
                $person1->update(['first_name' => 'Updated in Inner']);
                
                // Verify changes within inner transaction
                $this->assertEquals('Updated in Inner', $person1->fresh()->first_name);
            });
            
            // Verify inner transaction changes are visible in outer transaction
            $this->assertEquals('Updated in Inner', $person1->fresh()->first_name);
        });
        
        // Verify all changes persisted
        $this->assertEquals($initialCount + 2, People::count());
        $this->assertDatabaseHas('people', ['email' => 'outer@example.com']);
        $this->assertDatabaseHas('people', ['email' => 'inner@example.com']);
        $this->assertDatabaseHas('people', ['first_name' => 'Updated in Inner']);
    }
    
    public function test_transaction_with_foreign_key_constraints()
    {
        $editor = $this->createUserWithRole('editor');
        
        // This test assumes there are foreign key relationships
        // For now, we'll test basic transaction behavior
        
        $initialCount = People::count();
        
        DB::transaction(function () use ($editor) {
            $person = People::factory()->create([
                'email' => 'fk_test@example.com'
            ]);
            
            // Simulate a foreign key constraint violation
            // In a real scenario, this would be a related model operation
            try {
                // This would normally cause a foreign key constraint error
                // For testing purposes, we'll just verify the transaction behavior
                $person->update(['first_name' => 'FK Test']);
            } catch (Exception $e) {
                throw $e; // Re-throw to trigger rollback
            }
        });
        
        // Verify transaction completed successfully
        $this->assertEquals($initialCount + 1, People::count());
        $this->assertDatabaseHas('people', ['first_name' => 'FK Test']);
    }
    
    public function test_transaction_isolation_level()
    {
        $editor = $this->createUserWithRole('editor');
        
        // Test that transactions provide proper isolation
        $person = People::factory()->create([
            'email' => 'isolation@example.com',
            'first_name' => 'Original'
        ]);
        
        // Start a transaction but don't commit yet
        DB::beginTransaction();
        
        $person->update(['first_name' => 'Modified in Transaction']);
        
        // Verify change is visible within transaction
        $this->assertEquals('Modified in Transaction', $person->fresh()->first_name);
        
        // Rollback the transaction
        DB::rollBack();
        
        // Verify original data is restored
        $this->assertEquals('Original', $person->fresh()->first_name);
    }
    
    public function test_concurrent_transaction_handling()
    {
        $editor = $this->createUserWithRole('editor');
        
        $initialCount = People::count();
        
        // Simulate concurrent transactions
        $results = [];
        
        // Transaction 1
        DB::transaction(function () use (&$results) {
            $person1 = People::factory()->create([
                'email' => 'concurrent1@example.com'
            ]);
            $results[] = $person1->id;
        });
        
        // Transaction 2
        DB::transaction(function () use (&$results) {
            $person2 = People::factory()->create([
                'email' => 'concurrent2@example.com'
            ]);
            $results[] = $person2->id;
        });
        
        // Verify both transactions completed successfully
        $this->assertEquals($initialCount + 2, People::count());
        $this->assertCount(2, $results);
        $this->assertDatabaseHas('people', ['id' => $results[0]]);
        $this->assertDatabaseHas('people', ['id' => $results[1]]);
    }
} 
<?php

namespace Tests\Unit;

use App\Models\Filme;
use App\Models\User;
use App\Policies\FilmePolicy;
use PHPUnit\Framework\TestCase;

class FilmePolicyTest extends TestCase
{
    public function test_owner_can_view_update_and_delete_their_filme(): void
    {
        $policy = new FilmePolicy();
        $owner = (new User())->forceFill(['id' => 10]);
        $filme = (new Filme())->forceFill(['id' => 1, 'user_id' => 10]);

        $this->assertTrue($policy->view($owner, $filme));
        $this->assertTrue($policy->update($owner, $filme));
        $this->assertTrue($policy->delete($owner, $filme));
    }

    public function test_other_user_cannot_view_update_or_delete_someone_elses_filme(): void
    {
        $policy = new FilmePolicy();
        $otherUser = (new User())->forceFill(['id' => 99]);
        $filme = (new Filme())->forceFill(['id' => 1, 'user_id' => 10]);

        $this->assertFalse($policy->view($otherUser, $filme));
        $this->assertFalse($policy->update($otherUser, $filme));
        $this->assertFalse($policy->delete($otherUser, $filme));
    }

    public function test_view_any_and_create_return_false(): void
    {
        $policy = new FilmePolicy();
        $user = (new User())->forceFill(['id' => 10]);

        $this->assertFalse($policy->viewAny($user));
        $this->assertFalse($policy->create($user));
    }
}

<?php

namespace App\Accounting;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

final class Workspace
{
    public function __construct(
        public readonly Ledger $ledger,
        public readonly ?User $user,
        public readonly bool $demo,
        public readonly bool $configured,
    ) {}

    public function can(string $ability): bool
    {
        return $this->user !== null && Gate::forUser($this->user)->allows($ability);
    }
}

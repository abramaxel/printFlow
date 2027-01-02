<?php

namespace App\Support;

use Livewire\ComponentHook;

class ComponentRoleGuard extends ComponentHook
{
    // Komponen di luar peta (Customer/Auth/vendor) dilewati sepenuhnya.
    public function skip(): bool
    {
        return ! array_key_exists($this->component::class, config('component_roles', []));
    }

    public function hydrate(...$args): void { $this->enforce(); }
    public function call(...$args): void    { $this->enforce(); }
    public function render(...$args): void  { $this->enforce(); }

    protected function enforce(): void
    {
        $allowed = config('component_roles')[$this->component::class] ?? null;
        if ($allowed === null) return;

        $role = (string) (auth()->user()->role ?? '');
        if (! in_array($role, $allowed, true)) {
            abort(403, 'Akses komponen ini ditolak untuk peran Anda.');
        }
    }
}

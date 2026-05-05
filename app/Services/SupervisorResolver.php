<?php

namespace App\Services;

use App\Models\Employee;

class SupervisorResolver
{
    public function resolveFor(Employee $employee): ?Employee
    {
        return $employee->supervisor ?: $this->ceo();
    }

    public function ceo(): ?Employee
    {
        return Employee::query()
            ->whereHas('jobTitle', fn ($query) => $query->whereRaw('LOWER(name) = ?', ['ceo']))
            ->first();
    }
}

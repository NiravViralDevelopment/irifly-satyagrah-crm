<?php

namespace App\Enums;

enum UserRole: string
{
    use HasOptions;

    case Owner = 'owner';
    case Admin = 'admin';
    case Manager = 'manager';
    case Agent = 'agent';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::Agent => 'Sales agent',
        };
    }

    /** Owners and admins add people, change roles and turn accounts off. */
    public function canManageTeam(): bool
    {
        return $this === self::Owner || $this === self::Admin;
    }

    /**
     * Roles this role may give to someone else. There is one owner per company;
     * only the owner makes admins.
     *
     * @return list<self>
     */
    public function assignableRoles(): array
    {
        return match ($this) {
            self::Owner => [self::Admin, self::Manager, self::Agent],
            self::Admin => [self::Manager, self::Agent],
            default => [],
        };
    }

    /** Owners, admins and managers see every lead in the company; agents see their own. */
    public function canManageLeads(): bool
    {
        return $this !== self::Agent;
    }

    /** Site work, contractors and site spending are not an agent's job. */
    public function canManageConstruction(): bool
    {
        return $this !== self::Agent;
    }
}

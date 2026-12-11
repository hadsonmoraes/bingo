<?php

namespace App\Enums;

enum GameRole: string
{
    case OWNER = 'owner';
    case ADMIN = 'admin';
    case OPERATOR = 'operator';
    case VIEWER = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::OWNER => 'Proprietário',
            self::ADMIN => 'Administrador',
            self::OPERATOR => 'Operador',
            self::VIEWER => 'Visualizador',
        };
    }

    /** @return array<int, string> */
    public static function shareableValues(): array
    {
        return array_map(fn (self $role) => $role->value, [self::ADMIN, self::OPERATOR, self::VIEWER]);
    }

    public function canManage(): bool
    {
        return in_array($this, [self::OWNER, self::ADMIN], true);
    }

    public function canOperate(): bool
    {
        return in_array($this, [self::OWNER, self::ADMIN, self::OPERATOR], true);
    }
}

<?php

namespace App\Enums;

enum LibraryRole: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Reader = 'reader';

    public function label(): string
    {
        return __('app.roles.'.$this->value);
    }

    /** ¿Puede modificar el catálogo? */
    public function canEdit(): bool
    {
        return $this !== self::Reader;
    }
}

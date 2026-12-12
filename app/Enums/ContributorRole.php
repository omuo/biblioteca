<?php

namespace App\Enums;

enum ContributorRole: string
{
    case Author = 'author';
    case Translator = 'translator';
    case Illustrator = 'illustrator';
    case Editor = 'editor';
    case Photographer = 'photographer';
    case Other = 'other';

    public function label(): string
    {
        return __('catalog.contributor_roles.'.$this->value);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}

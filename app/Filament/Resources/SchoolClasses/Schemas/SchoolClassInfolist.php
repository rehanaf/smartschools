<?php

namespace App\Filament\Resources\SchoolClasses\Schemas;

use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class SchoolClassInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('academicYear.name')
                    ->label('Academic year')
                    ->placeholder('-'),
                TextEntry::make('homeroomEmployee.id')
                    ->label('Homeroom employee')
                    ->placeholder('-'),
                TextEntry::make('name'),
                TextEntry::make('level')
                    ->placeholder('-'),
                TextEntry::make('code')
                    ->placeholder('-'),
                IconEntry::make('is_active')
                    ->boolean(),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}

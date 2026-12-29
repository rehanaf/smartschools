<?php

namespace App\Filament\Resources\SchoolClasses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SchoolClassForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('academic_year_id')
                    ->relationship('academicYear', 'name')
                    ->default(null),
                Select::make('homeroom_employee_id')
                    ->relationship('homeroomEmployee', 'id')
                    ->default(null),
                TextInput::make('name')
                    ->required(),
                TextInput::make('level')
                    ->default(null),
                TextInput::make('code')
                    ->default(null),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}

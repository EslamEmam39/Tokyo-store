<?php

namespace App\Filament\Resources\CustomerProofs;

use App\Filament\Resources\CustomerProofs\Pages\CreateCustomerProof;
use App\Filament\Resources\CustomerProofs\Pages\EditCustomerProof;
use App\Filament\Resources\CustomerProofs\Pages\ListCustomerProofs;
use App\Models\CustomerProof;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomerProofResource extends Resource
{
    protected static ?string $model = CustomerProof::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Customer Feedback';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-photo';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('image')->image()->disk('public')->visibility('public')->directory('customer-proofs')->maxSize(5120)->required(),
            Select::make('platform')->options(['WhatsApp' => 'WhatsApp', 'Instagram' => 'Instagram', 'Facebook' => 'Facebook'])->required(),
            TextInput::make('description')->maxLength(255),
            TextInput::make('sort_order')->integer()->minValue(0)->default(0)->required(),
            Toggle::make('is_active')->label('Visible')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort_order')->columns([
            ImageColumn::make('image')->disk('public')->visibility('public'),
            TextColumn::make('platform'),
            TextColumn::make('description'),
            TextColumn::make('sort_order')->sortable(),
            IconColumn::make('is_active')->boolean(),
        ])->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListCustomerProofs::route('/'), 'create' => CreateCustomerProof::route('/create'), 'edit' => EditCustomerProof::route('/{record}/edit')];
    }
}

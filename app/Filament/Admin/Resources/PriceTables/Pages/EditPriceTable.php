<?php

namespace App\Filament\Admin\Resources\PriceTables\Pages;

use App\Filament\Admin\Resources\PriceTables\PriceTableResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPriceTable extends EditRecord
{
    protected static string $resource = PriceTableResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageEntries')
                ->label('Gerenciar Itens')
                ->icon('heroicon-o-list-bullet')
                ->url(fn () => PriceTableResource::getUrl('entries', ['record' => $this->record])),
            Action::make('pdf')
                ->label('Gerar PDF / Imprimir')
                ->icon('heroicon-o-printer')
                ->url(fn () => route('admin.price-tables.pdf', ['priceTable' => $this->record]))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }
}
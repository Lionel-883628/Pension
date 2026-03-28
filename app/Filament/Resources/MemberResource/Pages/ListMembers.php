<?php

namespace App\Filament\Resources\MemberResource\Pages;

use App\Filament\Resources\MemberResource;
use App\Imports\MembersImport;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Maatwebsite\Excel\Facades\Excel;

class ListMembers extends ListRecords
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('import')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('success')
                ->form([
                    Select::make('pension_fund_id')
                        ->label('Pension Fund')
                        ->relationship('pensionFund', 'name', modifyQueryUsing: fn ($query) => $query->from('pension_funds'))
                        ->options(\App\Models\PensionFund::pluck('name', 'id'))
                        ->required()
                        ->searchable(),
                    Select::make('customer_id')
                        ->label('Customer / Company')
                        ->options(\App\Models\Customer::pluck('name', 'id'))
                        ->required()
                        ->searchable(),
                    FileUpload::make('file')
                        ->label('Excel File')
                        ->required()
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ])
                        ->directory('imports'),
                ])
                ->action(function (array $data) {
                    $filePath = storage_path('app/public/' . $data['file']);
                    try {
                        Excel::import(
                            new MembersImport($data['customer_id'], $data['pension_fund_id']),
                            $filePath
                        );
                        Notification::make()
                            ->title('Members imported successfully')
                            ->success()
                            ->send();
                    } catch (\Exception $e) {
                        Notification::make()
                            ->title('Import failed')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}

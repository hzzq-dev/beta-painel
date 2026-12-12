<?php

namespace App\Filament\Admin\Resources\PlanFonts\Schemas;

use App\Models\PlanFont;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class PlanFontForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cadastro de Fonte (.ttf / .otf / .woff2)')
                ->description('Suba o arquivo da fonte usada nos PPTs da emissora. Ela passa a ser carregada na prévia do Montador e aplicada na exportação PPTX.')
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->label('Nome de Exibição')
                        ->placeholder('Ex: AvantGarde Md BT')
                        ->required(),
                    TextInput::make('family_name')
                        ->label('Nome Exato da Família (igual no PowerPoint)')
                        ->placeholder('Ex: AvantGarde Md BT')
                        ->helperText('Use exatamente o nome que aparece na lista de fontes do PowerPoint.')
                        ->required(),
                    Select::make('usage_role')
                        ->label('Onde aplicar esta fonte')
                        ->options(PlanFont::roleOptions())
                        ->default('body')
                        ->required(),
                    Select::make('font_weight')
                        ->label('Peso (CSS)')
                        ->options([
                            'normal' => 'Normal (400)',
                            '600' => 'SemiBold (600)',
                            'bold' => 'Bold (700)',
                            '800' => 'ExtraBold (800)',
                        ])
                        ->default('normal'),
                    FileUpload::make('file_path')
                        ->label('Arquivo da Fonte (.ttf, .otf, .woff, .woff2)')
                        ->disk('public')
                        ->directory('planning/fonts')
                        ->preserveFilenames()
                        ->rules([
                            fn () => function (string $attribute, $value, \Closure $fail): void {
                                if ($value instanceof TemporaryUploadedFile) {
                                    $ext = strtolower($value->getClientOriginalExtension());
                                    if (! in_array($ext, ['ttf', 'otf', 'woff', 'woff2'], true)) {
                                        $fail('Envie um arquivo de fonte válido (.ttf, .otf, .woff ou .woff2).');
                                    }
                                }
                            },
                        ])
                        ->downloadable()
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label('Fonte Ativa')
                        ->default(true),
                ]),
        ]);
    }
}
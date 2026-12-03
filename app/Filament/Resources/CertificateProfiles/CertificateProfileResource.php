<?php

namespace App\Filament\Resources\CertificateProfiles;

use App\Filament\Resources\CertificateProfiles\Pages\CreateCertificateProfile;
use App\Filament\Resources\CertificateProfiles\Pages\EditCertificateProfile;
use App\Filament\Resources\CertificateProfiles\Pages\ListCertificateProfiles;
use App\Models\CertificateProfile;
use App\Models\CertificateSlugRedirect;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use UnitEnum;

class CertificateProfileResource extends Resource
{
    protected static ?string $model = CertificateProfile::class;

    protected static string|BackedEnum|null $navigationIcon =
        Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Equipo';

    protected static ?string $navigationLabel = 'Certificados IA';

    protected static ?string $modelLabel = 'certificado IA';

    protected static ?string $pluralModelLabel = 'Certificados IA';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Información del integrante')
                ->schema([
                    TextInput::make('name')
                        ->label('Nombre completo')
                        ->required()
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(
                            function (
                                Get $get,
                                Set $set,
                                ?string $old,
                                ?string $state,
                                string $operation
                            ): void {
                                if ($operation !== 'create') {
                                    return;
                                }

                                $currentSlug = $get('slug');

                                if (
                                    filled($currentSlug)
                                    && $currentSlug !== Str::slug($old ?? '')
                                ) {
                                    return;
                                }

                                $set('slug', Str::slug($state ?? ''));
                            }
                        ),

                    TextInput::make('slug')
                        ->label('Slug de la URL')
                        ->required()
                        ->maxLength(150)
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->rules(
                            fn (?CertificateProfile $record): array => [
                                Rule::unique(
                                    'certificate_profiles',
                                    'slug'
                                )->ignore($record?->id),

                                function (
                                    string $attribute,
                                    mixed $value,
                                    Closure $fail
                                ) use ($record): void {
                                    $exists = CertificateSlugRedirect::query()
                                        ->where('slug', $value)
                                        ->when(
                                            $record,
                                            fn ($query) => $query->where(
                                                'certificate_profile_id',
                                                '!=',
                                                $record->id
                                            )
                                        )
                                        ->exists();

                                    if ($exists) {
                                        $fail(
                                            'Este slug pertenece a una URL anterior de otro certificado.'
                                        );
                                    }
                                },
                            ]
                        )
                        ->helperText(
                            fn (?CertificateProfile $record): string => $record?->is_published
                                    ? 'ATENCIÓN: cambiar este slug modificará una URL ya publicada. La dirección anterior redirigirá con código 301.'
                                    : 'Se genera desde el nombre. Podés editarlo manualmente si hay un duplicado.'
                        ),
                ])
                ->columns(2),

            Tabs::make('Idiomas')
                ->tabs([
                    Tab::make('Español')
                        ->schema([
                            TextInput::make('job_title_es')
                                ->label('Puesto')
                                ->required()
                                ->maxLength(120),

                            Textarea::make('description_es')
                                ->label('Descripción')
                                ->required()
                                ->rows(7)
                                ->maxLength(3000)
                                ->live(debounce: 500)
                                ->hint(
                                    fn (?string $state): string => mb_strlen((string) $state).' / 3000'
                                )
                                ->helperText(
                                    'Texto plano. Se respetarán los saltos de párrafo.'
                                ),
                        ]),

                    Tab::make('Inglés')
                        ->schema([
                            TextInput::make('job_title_en')
                                ->label('Job title')
                                ->required()
                                ->maxLength(120),

                            Textarea::make('description_en')
                                ->label('Description')
                                ->required()
                                ->rows(7)
                                ->maxLength(3000)
                                ->live(debounce: 500)
                                ->hint(
                                    fn (?string $state): string => mb_strlen((string) $state).' / 3000'
                                )
                                ->helperText(
                                    'Plain text. Paragraph breaks will be preserved.'
                                ),
                        ]),
                ])
                ->columnSpanFull(),

            Section::make('Fotografía y certificado')
                ->schema([
                    FileUpload::make('photo_path')
                        ->label('Fotografía')
                        ->image()
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ])
                        ->disk('public')
                        ->directory('certificates/ai')
                        ->visibility('public')
                        ->maxSize(4096)
                        ->required()
                        ->helperText(
                            'JPG, PNG o WebP. Máximo 4 MB. Proporción recomendada: 4:5.'
                        ),

                    TextInput::make('photo_alt')
                        ->label('Texto alternativo de la foto')
                        ->maxLength(255)
                        ->helperText(
                            'Opcional. Si está vacío, se genera automáticamente.'
                        ),

                    FileUpload::make('badge_path')
                        ->label('Badge o diploma')
                        ->image()
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                            'image/svg+xml',
                        ])
                        ->disk('public')
                        ->directory('certificates/ai/badges')
                        ->visibility('public')
                        ->maxSize(4096)
                        ->required()
                        ->helperText(
                            'Imagen JPG, PNG, WebP o SVG. Máximo 4 MB. Si el diploma está en PDF, debe convertirse a imagen antes de subirlo.'
                        ),
                ])
                ->columns(2),

            Section::make('Publicación')
                ->schema([
                    Toggle::make('is_published')
                        ->label('Publicado')
                        ->default(false)
                        ->helperText(
                            'Un certificado despublicado no podrá consultarse desde su URL pública.'
                        ),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Foto')
                    ->disk('public')
                    ->circular(),

                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('job_title_es')
                    ->label('Puesto')
                    ->searchable(),

                TextColumn::make('slug')
                    ->label('URL')
                    ->copyable(),

                IconColumn::make('is_published')
                    ->label('Publicado')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Creado')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Estado de publicación'),
            ])
            ->recordActions([
                EditAction::make(),

                Action::make('view')
                    ->label('Ver página')
                    ->url(
                        fn (CertificateProfile $record): string => route('certificate.ai.show', [
                            'slug' => $record->slug,
                        ])
                    )
                    ->openUrlInNewTab()
                    ->visible(
                        fn (CertificateProfile $record): bool => $record->is_published
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificateProfiles::route('/'),
            'create' => CreateCertificateProfile::route('/create'),
            'edit' => EditCertificateProfile::route('/{record}/edit'),
        ];
    }
}

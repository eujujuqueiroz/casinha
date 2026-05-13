<?php

namespace App\Filament\Admin\Pages;

use App\Models\CustomLayout;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Filament\Forms\Components\Actions\Action;
use Creagia\FilamentCodeField\CodeField;
use Illuminate\Support\Facades\Storage;
use Filament\Forms\Components\NumberInput;
use Filament\Forms\Components\DatePicker;




class LayoutCssCustom extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.pages.layout-css-custom';

    protected static ?string $navigationLabel = 'Customização Layout';

    protected static ?string $modelLabel = 'Customização Layout';

    protected static ?string $title = 'Customização Layout';

    protected static ?string $slug = 'custom-layout';

    public ?array $data = [];
    public CustomLayout $custom;

    public static function canAccess(): bool
    {
        return auth()->user()->hasRole('admin');
    }

    public function mount(): void
    {
        $this->custom = CustomLayout::first();
        $this->form->fill($this->custom->toArray());
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data;
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make()
                    ->label('Background')
                    ->schema([
                        ColorPicker::make('background_base')
                            ->label('Background Principal')
                            ->required(),
                        ColorPicker::make('background_base_dark')
                            ->label('Background Principal (Dark)')
                            ->required(),
                        ColorPicker::make('carousel_banners')
                            ->label('Carousel Banners')
                            ->required(),
                        ColorPicker::make('carousel_banners_dark')
                            ->label('Carousel Banners (Dark)')
                            ->required(),
                    ])->columns(4),
                Section::make('Sidebar & Navbar & Footer')
                    ->description('Personalize a aparência do seu site, conferindo-lhe uma identidade única.')
                    ->collapsible()
                    ->collapsed(true)
                    ->schema([
                        ColorPicker::make('sidebar_color')
                            ->label('Sidebar')
                            ->required(),
                        ColorPicker::make('sidebar_color_dark')
                            ->label('Sidebar (Dark)')
                            ->required(),
                        ColorPicker::make('navtop_color')
                            ->label('Navtop')
                            ->required(),
                        ColorPicker::make('navtop_color_dark')
                            ->label('Navtop (Dark)')
                            ->required(),
                        ColorPicker::make('side_menu')
                            ->label('Side Menu Box')
                            ->required(),
                        ColorPicker::make('side_menu_dark')
                            ->label('Side Menu Box (Dark)')
                            ->required(),
                        ColorPicker::make('footer_color')
                            ->label('Footer Color')
                            ->required(),
                        ColorPicker::make('footer_color_dark')
                            ->label('Footer Color (Dark)')
                            ->required(),
                    ])->columns(4),

                Section::make('Customização')
                    ->description('Personalize a aparência do seu site, conferindo-lhe uma identidade única.')
                    ->collapsible()
                    ->collapsed(true)
                    ->schema([
                        ColorPicker::make('primary_color')
                            ->label('Primary Color')
                            ->required(),
                        ColorPicker::make('primary_opacity_color')
                            ->label('Primary Opacity Color')
                            ->required(),
                        ColorPicker::make('input_primary')
                            ->label('Input Primary')
                            ->required(),
                        ColorPicker::make('input_primary_dark')
                            ->label('Input Primary (Dark)')
                            ->required(),
                        ColorPicker::make('card_color')
                            ->label('Card Primary')
                            ->required(),
                        ColorPicker::make('card_color_dark')
                            ->label('Card Primary (Dark)')
                            ->required(),
                        ColorPicker::make('secundary_color')
                            ->label('Secundary Color')
                            ->required(),
                        ColorPicker::make('gray_dark_color')
                            ->label('Gray Dark Color')
                            ->required(),
                        ColorPicker::make('gray_light_color')
                            ->label('Gray Light Color')
                            ->required(),
                        ColorPicker::make('gray_medium_color')
                            ->label('Gray Medium Color')
                            ->required(),
                        ColorPicker::make('gray_over_color')
                            ->label('Gray Over Color')
                            ->required(),
                        ColorPicker::make('title_color')
                            ->label('Title Color')
                            ->required(),
                        ColorPicker::make('text_color')
                            ->label('Text Color')
                            ->required(),
                        ColorPicker::make('sub_text_color')
                            ->label('Sub Text Color')
                            ->required(),
                        ColorPicker::make('placeholder_color')
                            ->label('Placeholder Color')
                            ->required(),
                        ColorPicker::make('background_color')
                            ->label('Background Color')
                            ->required(),
                        TextInput::make('border_radius')
                            ->label('Border Radius')
                            ->required(),
                    ])->columns(4),

                    Section::make('Configurações de Suporte')
                    ->schema([
                        TextInput::make('custom_fields.suporteimagemadmlink')
                            ->label('Link da Imagem do Suporte')
                            ->required(),
                        TextInput::make('custom_fields.imagemsuporteadmlink')
                            ->label('Link de Suporte')
                            ->required(),
                        TextInput::make('custom_fields.grupolinkhome')
                            ->label('Link do Grupo Home')
                            ->required(), // Novo campo adicionado aqui
                    ])
                    ->columns(1),
                

                    Section::make('NAVTOP - ESTILIZAÇÃO - @queenapi')
                    ->description('Personalize a aparencia do navtop.')
                    ->collapsible()
                    ->collapsed(true)
                    ->schema([
                        FileUpload::make('navtop_background_image')
                            ->label('Imagem de Background para o Navtop')
                            ->directory('assets/images')
                            ->image()
                            ->required(),
                
                        Section::make('Customiza botão de login')
                            ->schema([
                                ColorPicker::make('login_button_color')
                                    ->label('Cor do Botão Login')
                                    ->required(),
                                ColorPicker::make('login_button_text_color')
                                    ->label('Cor do Texto do Botão Login')
                                    ->required(),
                            ])->columns(2),
                
                        Section::make('Customizar botão de registro')
                            ->schema([
                                ColorPicker::make('register_button_border_color')
                                    ->label('Cor da Borda do Botão Registro')
                                    ->required(),
                                ColorPicker::make('register_button_font_color')
                                    ->label('Cor da Fonte do Botão Registro')
                                    ->required(),
                            ])->columns(2),
                
                        Section::make('Customizar botão de depósito')
                            ->schema([
                                ColorPicker::make('deposit_button_color')
                                    ->label('Cor do Botão Depósito')
                                    ->required(),
                                ColorPicker::make('deposit_button_text_color')
                                    ->label('Cor do Texto do Botão Depósito')
                                    ->required(),
                                ColorPicker::make('deposit_button_dropdown_color')
                                    ->label('Cor do Menu Dropdown')
                                    ->required(),
                                TextInput::make('deposit_button_text')
                                    ->label('Texto do Botão Depósito')
                                    ->required(),
                                TextInput::make('deposit_button_height')
                                    ->label('Altura do Botão Depósito')
                                    ->default('2rem')
                                    ->required(),
                                TextInput::make('deposit_button_width')
                                    ->label('Largura do Botão Depósito')
                                    ->default('6rem')
                                    ->required(),
                            ])->columns(2),
                
                        Section::make('Customizar ícone')
                            ->schema([
                                ColorPicker::make('icon_color')
                                    ->label('Cor dos Ícones')
                                    ->required(),
                                ColorPicker::make('icon_font')
                                    ->label('Cor dos Icones')
                                    ->required(),
                            ])->columns(2),
                    ])->columns(1),
                
                
                    Section::make('Estilização - Carteira')
                    ->description('Personalize a aparência do saldo da carteira.')
                    ->collapsible()
                    ->collapsed(true)
                    ->schema([
                        ColorPicker::make('wallet_border_color')
                            ->label('Cor da Borda do Saldo')
                            ->required(),
                        ColorPicker::make('wallet_text_color')
                            ->label('Cor do Texto do Saldo')
                            ->required(),
                        ColorPicker::make('wallet_svg_color')
                            ->label('Cor do SVG do Saldo')
                            ->required(),
                    ])->columns(3),
                    
                    Section::make('MODAL DE AUTENTICAÇÃO - ESTILIZAÇÃO - @maydfg95')
                    ->description('Personalize a aparência dos tabs de login e registro.')
                    ->collapsible()
                    ->collapsed(true)
                    ->schema([
                        Section::make('Login Tab')
                            ->schema([
                                TextInput::make('login_tab_text')
                                    ->label('Texto do Tab Login')
                                    ->required(),
                                ColorPicker::make('tab_active_text_color')
                                    ->label('Cor do Texto do Tab Ativo')
                                    ->required(),
                                ColorPicker::make('tab_inactive_text_color')
                                    ->label('Cor do Texto do Tab Inativo')
                                    ->required(),
                                TextInput::make('tab_text_size')
                                    ->label('Tamanho da Fonte do Tab')
                                    ->numeric()
                                    ->step(0.1)
                                    ->required(),
                                ColorPicker::make('tab_underline_color')
                                    ->label('Cor da Linha Abaixo do Tab')
                                    ->required(),
                                TextInput::make('tab_letter_spacing') // Novo campo
                                    ->label('Espaçamento entre Letras do Tab')
                                    ->numeric()
                                    ->step(0.1)
                                    ->required(),
                            ])->columns(1),
                        Section::make('Register Tab')
                            ->schema([
                                TextInput::make('register_tab_text')
                                    ->label('Texto do Tab Registro'),
                                ColorPicker::make('modal_background_color')
                                    ->label('Cor de Fundo da Modal')
                                    ->required(),
                                FileUpload::make('modal_background_image')
                                    ->label('Imagem de Fundo da Modal')
                                    ->directory('assets/images')
                                    ->image()
                                    ->required(),
                                ColorPicker::make('modal_border_color')
                                    ->label('Cor da Borda da Modal')
                                    ->required(),
                            ])->columns(1),
                    ])->columns(2),
                

                    Section::make('Customização do input modal')
                        ->description('Customize seus campos da modal de registro')
                        ->collapsible()
                        ->collapsed(true)
                        ->schema([
                            ColorPicker::make('input_background_color')
                                ->label('Input Background Color')
                                ->required(),
                            ColorPicker::make('input_text_color')
                                ->label('Input Text Color')
                                ->required(),
                            ColorPicker::make('input_icon_color')
                                ->label('Input Icon Color')
                                ->required(),
                            ColorPicker::make('input_focus_border_color')
                                ->label('Input Focus Border Color')
                                ->required(),
                            ColorPicker::make('input_placeholder_color')
                                ->label('Input Placeholder Color')
                                ->required(),
                            TextInput::make('input_font_family')
                                ->label('Input Font Family')
                                ->required(),
                        ])->columns(2),
                

                        Section::make('Customizar botões')
                                            ->description('Customizar botões da modal')
                                            ->collapsible()
                                            ->collapsed(true)
                                            ->schema([
                                                // Seção de Login
                                                Section::make('Login')
                                                    ->schema([
                                                        ColorPicker::make('login_modal_botao_bg_color')
                                                            ->label('Login Button Background Color')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('login_modal_botao_text_color')
                                                            ->label('Login Button Text Color')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        TextInput::make('login_modal_botao_text')
                                                            ->label('Login Button Text')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        TextInput::make('login_modal_botao_font_family')
                                                            ->label('Login Button Font Family')
                                                            ->required()
                                                            ->columnSpan(1),
                                                    ])->columns(2),

                                                // Seção de Registro
                                                Section::make('Registro')
                                                    ->schema([
                                                        ColorPicker::make('register_modal_botao_bg_color')
                                                            ->label('Register Button Background Color')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('register_modal_botao_text_color')
                                                            ->label('Register Button Text Color')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        TextInput::make('register_modal_botao_text')
                                                            ->label('Register Button Text')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        TextInput::make('register_modal_botao_font_family')
                                                            ->label('Register Button Font Family')
                                                            ->required()
                                                            ->columnSpan(1),
                                                    ])->columns(2),
                                            ])->columns(1),

                        
                                        
                                            Section::make('Configurações da Sidebar')
                                            ->description('Personalize a aparência da sua sidebar')
                                            ->collapsible()
                                            ->collapsed(true)
                                            ->schema([
                                                Section::make('Cores')
                                                    ->schema([
                                                        ColorPicker::make('sidebar_bg_color')
                                                            ->label('Cor de Fundo da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('sidebar_text_color')
                                                            ->label('Cor do Texto da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('sidebar_button_bg_color')
                                                            ->label('Cor de Fundo do Botão da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('sidebar_button_text_color')
                                                            ->label('Cor do Texto do Botão da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('sidebar_hover_item_bg_color')
                                                            ->label('Cor de Fundo do Item Hover da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('sidebar_active_item_bg_color')
                                                            ->label('Cor de Fundo do Item Ativo da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('sidebar_shadow_settings')
                                                            ->label('Configurações de Sombra da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('sidebar_icon_color')
                                                            ->label('Cor dos Ícones da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                    ])->columns(2),
                                        
                                                Section::make('Fonte e Espaçamento')
                                                    ->schema([
                                                        TextInput::make('sidebar_padding')
                                                            ->label('Preenchimento da Sidebar (Padding)')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        TextInput::make('sidebar_margin')
                                                            ->label('Margem da Sidebar (Margin)')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        TextInput::make('sidebar_font_family')
                                                            ->label('Família de Fonte da Sidebar')
                                                            ->required()
                                                            ->columnSpan(1),
                                                    ])->columns(2),
                                            ]),
                                        Section::make('Configurações do Music Player')
                                            ->description('Personalize a aparência e funcionalidade do seu Music Player')
                                            ->collapsible()
                                            ->collapsed(true)
                                            ->schema([
                                                // Ativar/Desativar Music Player
                                                Toggle::make('is_music_player_active')
                                                    ->label('Ativar Music Player')
                                                    ->required()
                                                    ->columnSpan(2),
                                        
                                                Section::make('Cores')
                                                    ->schema([
                                                        ColorPicker::make('player_bg_color')
                                                            ->label('Cor de Fundo do Player')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('player_button_color')
                                                            ->label('Cor dos Botões do Player')
                                                            ->required()
                                                            ->columnSpan(1),
                                                        ColorPicker::make('track_text_color')
                                                            ->label('Cor do Texto da Música')
                                                            ->required()
                                                            ->columnSpan(1),
                                                    ])->columns(2),
                                        
                                                Section::make('Fonte e Controle')
                                                    ->schema([
                                                        TextInput::make('player_font_family')
                                                            ->label('Família de Fonte do Player')
                                                            ->required()
                                                            ->columnSpan(1),
                                                    ])->columns(2),
                                                    ]),
                                        
                                                    Section::make('Configurações do Bottom Nav')
                                                    ->description('Personalize a aparência do seu Bottom Nav - Subir a imagem do icone em : https://imgur.com depois clicar com botão direito e ir em : copiar enredeço da imagem e colar no lugar adequado')
                                                    ->collapsible()
                                                    ->collapsed(true)
                                                    ->schema([
                                                        Section::make('Cores')
                                                            ->schema([
                                                                ColorPicker::make('bottom_nav_bg_color')
                                                                    ->label('Cor da Barra Inferior')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                ColorPicker::make('bottom_nav_text_color')
                                                                    ->label('Cor do Texto')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                ColorPicker::make('bottom_nav_active_text_color')
                                                                    ->label('Cor do Texto Ativo')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                            ])->columns(2),
                                                        Section::make('Ícones')
                                                            ->schema([
                                                                TextInput::make('bottom_nav_home_icon')
                                                                    ->label('URL do Ícone Home')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                TextInput::make('bottom_nav_promo_icon')
                                                                    ->label('URL do Ícone Promoção')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                TextInput::make('bottom_nav_deposit_icon')
                                                                    ->label('URL do Ícone Depósito')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                TextInput::make('bottom_nav_support_icon')
                                                                    ->label('URL do Ícone Suporte')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                TextInput::make('bottom_nav_profile_icon')
                                                                    ->label('URL do Ícone Perfil')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                            ])->columns(2),
                                                    ]),
                                                
                                        

                                                    Section::make('Configurações dos Termos e Suporte')
                                                    ->description('Personalize os termos e o email de suporte')
                                                    ->collapsible()
                                                    ->collapsed(true)
                                                    ->schema([
                                                        Section::make('Textos')
                                                            ->schema([
                                                                TextInput::make('terms_text')
                                                                    ->label('Texto dos Termos')
                                                                    ->required()
                                                                    ->columnSpan(2),
                                                                DatePicker::make('effective_date')
                                                                    ->label('Data de Vigência')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                TextInput::make('support_email')
                                                                    ->label('Email de Suporte')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                            ])->columns(2),
                                                        Section::make('Cores')
                                                            ->schema([
                                                                ColorPicker::make('terms_modal_bg_color')
                                                                    ->label('Cor de Fundo da Modal dos Termos')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                                ColorPicker::make('terms_modal_text_color')
                                                                    ->label('Cor do Texto da Modal dos Termos')
                                                                    ->required()
                                                                    ->columnSpan(1),
                                                            ])->columns(2),
                                                            ]),

                
                                                            Section::make('Configurações do Banner de Convite')
                                                            ->description('Personalize os textos do banner de convite')
                                                            ->collapsible()
                                                            ->collapsed(true)
                                                            ->schema([
                                                                Section::make('Textos')
                                                                    ->schema([
                                                                        TextInput::make('invite_banner_text_1')
                                                                            ->label('Texto do Banner de Convite 1')
                                                                            ->required()
                                                                            ->columnSpan(2),
                                                                        TextInput::make('invite_banner_text_2')
                                                                            ->label('Texto do Banner de Convite 2')
                                                                            ->required()
                                                                            ->columnSpan(2),
                                                                    ])->columns(2),
                                                        
                                                                Section::make('Cores')
                                                                    ->schema([
                                                                        ColorPicker::make('invite_banner_icon_color')
                                                                            ->label('Cor do Ícone do Banner de Convite')
                                                                            ->required()
                                                                            ->columnSpan(1),
                                                                        ColorPicker::make('invite_banner_counter_bg_color')
                                                                            ->label('Cor de Fundo do Contador')
                                                                            ->required()
                                                                            ->columnSpan(1),
                                                                        ColorPicker::make('invite_banner_counter_text_color')
                                                                            ->label('Cor do Texto do Contador')
                                                                            ->required()
                                                                            ->columnSpan(1),
                                                                        ColorPicker::make('invite_banner_text_color')
                                                                            ->label('Cor do Texto do Banner')
                                                                            ->required()
                                                                            ->columnSpan(1),
                                                                    ])->columns(2),
                                                        
                                                                Section::make('Espaçamento e Fonte')
                                                                    ->schema([
                                                                        TextInput::make('invite_banner_text_font_size')
                                                                            ->label('Tamanho da Fonte do Texto do Banner')
                                                                            ->required()
                                                                            ->columnSpan(1),
                                                                        TextInput::make('invite_banner_animation_duration')
                                                                            ->label('Duração da Animação do Texto do Banner')
                                                                            ->required()
                                                                            ->columnSpan(1),
                                                                        TextInput::make('invite_banner_spacer_width')
                                                                            ->label('Largura do Espaço entre Textos')
                                                                            ->required()
                                                                            ->columnSpan(1),
                                                                    ])->columns(2),
                                                            ])->columns(1),
                                                        
                                                            
                                                            Section::make('Customização Home Page')
                                                            ->description('Personalize a aparência da página inicial')
                                                            ->schema([
                                                                Section::make('Imagem do Background')
                                                                    ->schema([
                                                                        TextInput::make('custom_fields.bghome')
                                                                            ->label('Link da Imagem do Background')
                                                                            ->required(),
                                                                    ])->columns(1),
                                                                Section::make('Selecionar Jackpot')
                                                                    ->schema([
                                                                        Toggle::make('custom_fields.isJackpot1Active')
                                                                            ->label('Jackpot 1 Ativo')
                                                                            ->reactive()
                                                                            ->afterStateUpdated(function ($state, callable $set) {
                                                                                $set('custom_fields.isJackpotInactive', !$state);
                                                                                if ($state) {
                                                                                    $set('custom_fields.isJackpot2Active', false);
                                                                                }
                                                                            }),
                                                                        Toggle::make('custom_fields.isJackpot2Active')
                                                                            ->label('Jackpot 2 Ativo')
                                                                            ->reactive()
                                                                            ->afterStateUpdated(function ($state, callable $set) {
                                                                                $set('custom_fields.isJackpotInactive', !$state);
                                                                                if ($state) {
                                                                                    $set('custom_fields.isJackpot1Active', false);
                                                                                }
                                                                            }),
                                                                        Toggle::make('custom_fields.isJackpot3Active')
                                                                            ->label('Jackpot 3 Ativo')
                                                                            ->reactive()
                                                                            ->afterStateUpdated(function ($state, callable $set) {
                                                                                $set('custom_fields.isJackpotInactive', !$state);
                                                                                if ($state) {
                                                                                    $set('custom_fields.isJackpot1Active', false);
                                                                                    $set('custom_fields.isJackpot2Active', false);
                                                                                }
                                                                            }),
                                                                        Toggle::make('custom_fields.isJackpotInactive')
                                                                            ->label('Jackpot Inativo')
                                                                            ->reactive()
                                                                            ->afterStateUpdated(function ($state, callable $set) {
                                                                                if ($state) {
                                                                                    $set('custom_fields.isJackpot1Active', false);
                                                                                    $set('custom_fields.isJackpot2Active', false);
                                                                                }
                                                                            }),
                                                                    ])->columns(1),
                                                                Section::make('Customização Categoria')
                                                                    ->schema([
                                                                        TextInput::make('custom_fields.nomecatdestaque1')->label('Nome Cat Destaque 1'),
                                                                        TextInput::make('custom_fields.linkcatdestaqueinativo1')->label('Link Cat Destaque Inativo 1'),
                                                                        TextInput::make('custom_fields.linkcatdestaqueativo1')->label('Link Cat Destaque Ativo 1'),
                                                                    ])->columns(2),
                                                            ])->columns(1),                                                     
                                                
               
                                                            Section::make('Promoções')
                                                            ->schema([
                                                                Repeater::make('custom_fields.promocoes')
                                                                    ->schema([
                                                                        TextInput::make('link')
                                                                            ->label('Link da Promoção')
                                                                            ->required(),
                                                                        TextInput::make('imagem')
                                                                            ->label('Link da Imagem da Promoção')
                                                                            ->required(),
                                                                    ])
                                                                    ->columns(2)
                                                                    ->createItemButtonLabel('Adicionar Promoção')
                                                            ])
                                                            ->columns(1),




                                                                        
                                         
                                            
                
                

                Section::make('Customização no Código HTML BASE')
                    ->description('Customize seu css, js, ou adicione conteúdo no corpo da sua página')
                    ->collapsible()
                    ->collapsed(true)
                    ->schema([
                        CodeField::make('custom_css')
                            ->label('Customização do CSS')
                            ->setLanguage(CodeField::CSS)
                            ->withLineNumbers()
                            ->minHeight(400),
                        CodeField::make('custom_js')
                            ->label('Customização do JS')
                            ->setLanguage(CodeField::JS)
                            ->withLineNumbers()
                            ->minHeight(400),
                        CodeField::make('custom_header')
                            ->label('Customização do Header')
                            ->setLanguage(CodeField::HTML)
                            ->withLineNumbers()
                            ->minHeight(400),
                        CodeField::make('custom_body')
                            ->label('Customização do Body')
                            ->setLanguage(CodeField::HTML)
                            ->withLineNumbers()
                            ->minHeight(400),
                    ])
            ])
            ->statePath('data');
    }
    
    public function submit(): void
    {
        try {
            if (env('APP_DEMO')) {
                Notification::make()
                    ->title('Atenção')
                    ->body('Você não pode realizar esta alteração na versão demo')
                    ->danger()
                    ->send();
                return;
            }
    
            $custom = CustomLayout::first();
    
            if (!empty($custom)) {
                $data = $this->data;
    
                \Log::info('Data before processing images: ', $data);
    
                // Processar upload das imagens
                $data = $this->processImageUploads($data);
    
                \Log::info('Data before saving to database: ', $data);
    
                if ($custom->update($data)) {
                    Cache::put('custom', $custom->toArray());
    
                    Notification::make()
                        ->title('Dados alterados')
                        ->body('Dados alterados com sucesso!')
                        ->success()
                        ->send();
                }
            }
        } catch (\Exception $exception) {
            \Log::error('Error while updating data: ' . $exception->getMessage());
            Notification::make()
                ->title('Erro ao alterar dados!')
                ->body('Erro ao alterar dados: ' . $exception->getMessage())
                ->danger()
                ->send();
        }
    }
    
    private function processImageUploads($data)
    {
        // Processar upload da imagem do navtop
        if (isset($data['navtop_background_image'])) {
            if ($data['navtop_background_image'] instanceof TemporaryUploadedFile) {
                $data['navtop_background_image'] = $this->uploadFile($data['navtop_background_image']);
            } elseif (is_array($data['navtop_background_image'])) {
                $data['navtop_background_image'] = $this->uploadFile(reset($data['navtop_background_image']));
            }
        }
    
        // Processar upload da imagem da modal (Adicionado)
        if (isset($data['modal_background_image'])) {
            if ($data['modal_background_image'] instanceof TemporaryUploadedFile) {
                $data['modal_background_image'] = $this->uploadFile($data['modal_background_image']);
            } elseif (is_array($data['modal_background_image'])) {
                $data['modal_background_image'] = $this->uploadFile(reset($data['modal_background_image']));
            }
        }
    
        // Processar upload dos ícones da bottom nav
    
        return $data;
    }
    
    private function uploadFile($file)
    {
        if ($file instanceof TemporaryUploadedFile) {
            $realPath = $file->getRealPath();
            $contents = file_get_contents($realPath);
            $path = 'assets/images/' . $file->getClientOriginalName();
            Storage::disk('public')->put($path, $contents);
            \Log::info('Uploaded file path (TemporaryUploadedFile): ' . $path);
            return $path;
        } elseif ($file instanceof \Illuminate\Http\UploadedFile) {
            $path = $file->storeAs('public/assets/images', $file->getClientOriginalName());
            \Log::info('Uploaded file path (UploadedFile): ' . $path);
            return Storage::url($path);
        }
        return $file;
    }
    
}
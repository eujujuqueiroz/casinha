<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomLayout extends Model
{
    use HasFactory;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'custom_layouts';


    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [

        //JSON

        'custom_fields',

        // FIM JSON

        'font_family_default',
        'primary_color',
        'primary_opacity_color',
        'secundary_color',
        'gray_dark_color',
        'gray_light_color',
        'gray_medium_color',
        'gray_over_color',
        'title_color',
        'text_color',
        'sub_text_color',
        'placeholder_color',
        'background_color',

        'background_base',
        'background_base_dark',

        'input_primary',
        'input_primary_dark',

        'carousel_banners',
        'carousel_banners_dark',

        'sidebar_color',
        'sidebar_color_dark',

        'navtop_color',
        'navtop_color_dark',

        'side_menu',
        'side_menu_dark',

        'footer_color',
        'footer_color_dark',

        'card_color',
        'card_color_dark',

        'border_radius',
        'custom_css',
        'custom_js',
        'custom_header',
        'custom_body',

        // Nav top 
        
        'login_button_color',
        'login_button_text_color',
        'register_button_border_color',
        'register_button_font_color',
        'navtop_background_image',
        'deposit_button_color',
        'deposit_button_text_color',
        'deposit_button_dropdown_color',
        'deposit_button_text',
        'deposit_button_height',
        'deposit_button_width',
        'icon_color',
        'icon_font',

        //Saldo

        'wallet_border_color',
        'wallet_text_color',
        'wallet_svg_color',

        //MODAIS

        'login_tab_text',
        'register_tab_text',

        // Novos campos para os tabs
        'tab_active_text_color',
        'tab_inactive_text_color',
        'tab_text_size',
        'tab_underline_color',
        'tab_letter_spacing',

        // Base da modal 

        'modal_background_color',
        'modal_background_image',
        'modal_border_color',

        // Inputs

        'input_background_color',
        'input_text_color',
        'input_icon_color',
        'input_focus_border_color',
        'input_placeholder_color',
        'input_font_family',

        // Botoes

        'login_modal_botao_text',
        'login_modal_botao_bg_color',
        'login_modal_botao_text_color',
        'login_modal_botao_font_family',
        'register_modal_botao_text',
        'register_modal_botao_bg_color',
        'register_modal_botao_text_color',
        'register_modal_botao_font_family',
        
        // Sidebar

        'sidebar_bg_color',
        'sidebar_text_color',
        'sidebar_icon_color',
        'sidebar_button_bg_color',
        'sidebar_button_text_color',
        'sidebar_active_item_bg_color',
        'sidebar_hover_item_bg_color',
        'sidebar_shadow_settings',
        'sidebar_padding',
        'sidebar_margin',
        'sidebar_font_family',
        
        // Play Music

        'player_bg_color',
        'player_button_color',
        'track_text_color',
        'is_music_player_active',

        // Bottom Nav

        'bottom_nav_bg_color',
        'bottom_nav_text_color',
        'bottom_nav_active_text_color',
        'bottom_nav_home_icon',
        'bottom_nav_promo_icon',
        'bottom_nav_deposit_icon',
        'bottom_nav_support_icon',
        'bottom_nav_profile_icon',

        // Termos

        'terms_text',
        'effective_date',
        'support_email',
        'terms_modal_bg_color',
        'terms_modal_text_color',

        // Banner promoção

        'invite_banner_text_1',
        'invite_banner_text_2',
        'invite_banner_icon_color',
        'invite_banner_counter_bg_color',
        'invite_banner_counter_text_color',
        'invite_banner_text_color',
        'invite_banner_text_font_size',
        'invite_banner_animation_duration',
        'invite_banner_spacer_width',

    ];

    protected $casts = [
        'custom_fields' => 'array',
    ];

}

<?php

class PluginCreditalertMenu extends CommonGLPI
{
    public static string $rightname = PluginCreditalertProfile::RIGHTNAME;

    public static function getMenuName()
    {
        return PluginCreditalertCreditItem::getTypeName(2);
    }

    public static function getMenuContent()
    {
        $menu = [];
        
        // Écrans ouverts avec « Voir les crédits » ; le lien de configuration demande en plus « Gérer la configuration ».
        if (Session::haveRight(PluginCreditalertProfile::$rightname, PluginCreditalertProfile::RIGHT_READ)) {
            $menu['title'] = self::getMenuName();
            $menu['page'] = '/plugins/creditalert/front/creditlist.php';
            $menu['links']['search'] = '/plugins/creditalert/front/creditlist.php';
            if (Session::haveRight(PluginCreditalertProfile::$rightname, PluginCreditalertProfile::RIGHT_CONFIG)) {
                $menu['links']['config'] = '/plugins/creditalert/front/config.form.php';
            }
            $menu['icon'] = self::getIcon();
        }

        return $menu;
    }

    static function getIcon() {
        return "fa-solid fa-coins";
    }
}

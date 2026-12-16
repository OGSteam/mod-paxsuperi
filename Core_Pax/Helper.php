<?php

/**
 * OGSPY - Mod PAx Superi
 *
 * @package [Mod] Pax Superi
 * @author Machine
 * @copyright Copyright &copy; 2016, https://ogsteam.eu/
 * @license https://opensource.org/licenses/gpl-license.php GNU Public License
 */

if (! defined('IN_SPYOGAME')) {
    exit('Hacking attempt');
}

require_once __DIR__ . '/Interfaces/SettingInterface.php';

/**
 * Classe utilitaire pour le module PaxSuperi.
 *
 * @category   PaxSuperi
 */
class Helper
{
    /**
     * Formate un timestamp pour être compatible avec l'affichage des classements OGSpy (toutes les 8 heures).
     *
     * @param int $time Le timestamp à formater.
     *
     * @return int Le timestamp formaté.
     */
    public static function formatageTimestampForRank(int $time): int
    {
        $temp = getdate($time);

        // On formate la date pour correspondre aux créneaux OGSpy (0h, 8h, 16h)
        $temp['seconds'] = 0;
        $temp['minutes'] = 0;

        if ($temp['hours'] >= 0 && $temp['hours'] < 8) {
            $temp['hours'] = 0;
        } elseif ($temp['hours'] >= 8 && $temp['hours'] < 16) {
            $temp['hours'] = 8;
        } else {
            $temp['hours'] = 16;
        }

        return mktime($temp['hours'], $temp['minutes'], $temp['seconds'], $temp['mon'], $temp['mday'], $temp['year']);
    }

    /**
     * Retourne le jeton d'appel du stepper.
     *
     * Le jeton est généré aléatoirement et enregistré lors du premier appel
     * s'il n'existe pas encore. Il est connu uniquement des pages du mod
     * (page réservée aux admins) et doit accompagner chaque requête
     * vers Core_Pax/Stepper.php.
     *
     * @param SettingInterface $setting Paramètres de configuration du mod
     *
     * @return string Jeton d'appel du stepper
     */
    public static function getStepperToken(SettingInterface $setting): string
    {
        $token = $setting->token;

        // mod_get_option retourne un tableau si l'option n'existe pas encore en base
        if (! is_string($token) || $token === '' || $token === '0') {
            $token          = bin2hex(random_bytes(16));
            $setting->token = $token;
        }

        return $token;
    }
}

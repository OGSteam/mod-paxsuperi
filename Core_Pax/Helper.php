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

    // jeton d'appel du stepper, genere au premier appel si absent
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

    // liste des fichiers xml locaux, leur date et le nombre de lignes integrees en base
    public static function getStateFiles(SettingInterface $setting): array
    {
        global $db;

        $xmlManager = new XmlManager((string) $setting->pays, (string) $setting->uni);
        $files      = [];

        foreach (Constant::getEndpoint() as $endpoint) {
            $timestamp = $xmlManager->getXmlTimestamp($endpoint);
            $count     = null;

            if ($timestamp > 0) {
                [$table, $column] = self::resolveEndpointTable($endpoint);

                if ($table !== null) {
                    $datadate = Constant::getCst()[$endpoint]['isRank'] ? self::formatageTimestampForRank($timestamp) : $timestamp;
                    $result   = $db->sql_query('SELECT COUNT(*) FROM ' . $table . ' WHERE `' . $column . '` = ' . (int) $datadate);
                    $row      = $db->sql_fetch_row($result);
                    $count    = (int) $row[0];
                }
            }

            $files[] = [
                'endpoint' => $endpoint,
                'filename' => basename($xmlManager->getFilePath($endpoint)),
                'exists'   => $timestamp > 0,
                'xmlDate'  => $timestamp > 0 ? date('d/m/Y H:i', $timestamp) : '',
                'upToDate' => $timestamp > 0 && $xmlManager->isUpToDate($endpoint),
                'count'    => $count,
            ];
        }

        return $files;
    }

    // purge de la derniere mise a jour : suppression en base des lignes datees des xml,
    // suppression des fichiers xml du dossier et remise a zero du stepper
    public static function purgeLastImport(SettingInterface $setting): array
    {
        global $db, $pax_logger;

        $xmlManager = new XmlManager((string) $setting->pays, (string) $setting->uni);
        $report     = ['files' => 0, 'tables' => []];

        foreach (Constant::getEndpoint() as $endpoint) {
            $filepath  = $xmlManager->getFilePath($endpoint);
            $timestamp = $xmlManager->getXmlTimestamp($endpoint);

            // suppression des lignes datees du xml
            if ($timestamp > 0) {
                [$table, $column] = self::resolveEndpointTable($endpoint);

                if ($table !== null) {
                    $datadate = Constant::getCst()[$endpoint]['isRank'] ? self::formatageTimestampForRank($timestamp) : $timestamp;
                    $db->sql_query('DELETE FROM ' . $table . ' WHERE `' . $column . '` = ' . (int) $datadate);
                    $report['tables'][$table] = (int) $db->sql_affectedrows();
                    $pax_logger->info('Purge de ' . $table . ' (date ' . $datadate . ') : ' . $report['tables'][$table] . ' ligne(s) supprimee(s)');
                }
            }

            if (is_file($filepath) && unlink($filepath)) {
                $report['files']++;
            }
        }

        // fichiers restants d'une autre configuration (autre univers / pays)
        foreach (glob(MOD_ROOT_XML . '*.xml') ?: [] as $extraFile) {
            if (unlink($extraFile)) {
                $report['files']++;
            }
        }

        // remise a zero du stepper pour un redemarrage propre
        $setting->currentStep    = 0;
        $setting->stepperRunning = 0;

        $pax_logger->info('Purge terminee : ' . $report['files'] . ' fichier(s) supprime(s)');

        return $report;
    }

    // regeneration du jeton, l'ancien ne fonctionne plus
    public static function regenerateToken(SettingInterface $setting): string
    {
        $token          = bin2hex(random_bytes(16));
        $setting->token = $token;

        return $token;
    }

    // table et colonne cible d'un endpoint
    private static function resolveEndpointTable(string $endpoint): array
    {
        switch ($endpoint) {
            case 'CST_PLAYERS':
                return [TABLE_GAME_PLAYER, 'datadate'];
            case 'CST_ALLIANCES':
                return [TABLE_GAME_ALLY, 'datadate'];
            case 'CST_UNIVERSE':
                return [TABLE_USER_BUILDING, 'last_update'];
        }

        $rankTables = [
            'CST_PLAYERS_RANK_POINTS'              => TABLE_RANK_PLAYER_POINTS,
            'CST_PLAYERS_RANK_ECO'                 => TABLE_RANK_PLAYER_ECO,
            'CST_PLAYERS_RANK_TECHNOLOGY'          => TABLE_RANK_PLAYER_TECHNOLOGY,
            'CST_PLAYERS_RANK_MILITARY'            => TABLE_RANK_PLAYER_MILITARY,
            'CST_PLAYERS_RANK_MILITARY_BUILT'      => TABLE_RANK_PLAYER_MILITARY_BUILT,
            'CST_PLAYERS_RANK_MILITARY_DESTROYED'  => TABLE_RANK_PLAYER_MILITARY_DESTRUCT,
            'CST_PLAYERS_RANK_MILITARY_LOST'       => TABLE_RANK_PLAYER_MILITARY_LOOSE,
            'CST_PLAYERS_RANK_MILITARY_HONNOR'    => TABLE_RANK_PLAYER_HONOR,
            'CST_ALLIANCES_RANK_POINTS'             => TABLE_RANK_ALLY_POINTS,
            'CST_ALLIANCES_RANK_ECO'                => TABLE_RANK_ALLY_ECO,
            'CST_ALLIANCES_RANK_TECHNOLOGY'         => TABLE_RANK_ALLY_TECHNOLOGY,
            'CST_ALLIANCES_RANK_MILITARY'           => TABLE_RANK_ALLY_MILITARY,
            'CST_ALLIANCES_RANK_MILITARY_BUILT'     => TABLE_RANK_ALLY_MILITARY_BUILT,
            'CST_ALLIANCES_RANK_MILITARY_DESTROYED' => TABLE_RANK_ALLY_MILITARY_DESTRUCT,
            'CST_ALLIANCES_RANK_MILITARY_LOST'     => TABLE_RANK_ALLY_MILITARY_LOOSE,
            'CST_ALLIANCES_RANK_MILITARY_HONNOR'    => TABLE_RANK_ALLY_HONOR,
        ];

        return [$rankTables[$endpoint] ?? null, 'datadate'];
    }
}

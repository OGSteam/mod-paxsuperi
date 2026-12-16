<?php

if (! defined('IN_SPYOGAME')) {
    exit('Hacking attempt');
}

global $pax_logger;
$pax_logger->info('Chargement de la vue etat');

$setting      = Setting::getInstance();
$stateFiles   = Helper::getStateFiles($setting);
$stateReport  = $pax_state_report ?? null;
$stateMessage = $pax_state_message ?? null;

// libelle affichable d'un endpoint
function pax_endpoint_label(string $endpoint): string
{
    return match ($endpoint) {
        'CST_PLAYERS'   => 'Joueurs',
        'CST_ALLIANCES' => 'Alliances',
        'CST_UNIVERSE'  => 'Univers',
        default => str_replace(
            ['CST_PLAYERS_RANK_', 'CST_ALLIANCES_RANK_', 'MILITARY_BUILT', 'MILITARY_DESTROYED', 'MILITARY_LOST', 'MILITARY_HONNOR', 'MILITARY', 'POINTS', 'ECO', 'TECHNOLOGY'],
            ['Classement joueurs - ', 'Classement alliances - ', 'militaire construit', 'militaire détruit', 'militaire perdu', 'honneur', 'militaire', 'points', 'économie', 'technologie'],
            $endpoint
        ),
    };
}
?>
<div class="og-msg">
    <h3 class="og-title">État des données (univers <?php echo (int) $setting->uni; ?> - <?php echo htmlspecialchars((string) $setting->pays); ?>)</h3>
    <p class="og-content">Fichiers téléchargés depuis l'API OGame et nombre de lignes intégrées en base pour la date du XML.</p>
</div>

<?php if ($stateMessage !== null) : ?>
    <div class="og-msg">
        <p class="og-content"><?php echo htmlspecialchars($stateMessage); ?></p>
    </div>
<?php endif; ?>

<?php if (is_array($stateReport)) : ?>
    <div class="og-msg">
        <h3 class="og-title">Rapport de la purge</h3>
        <p class="og-content">
            Fichiers XML supprimés : <?php echo (int) $stateReport['files']; ?><br>
            <?php foreach ($stateReport['tables'] as $stateTable => $stateRows) : ?>
                <?php echo htmlspecialchars((string) $stateTable); ?> : <?php echo (int) $stateRows; ?> ligne(s) supprimée(s)<br>
            <?php endforeach; ?>
            <br>
            Le stepper a été remis à zéro. Relancez le traitement depuis l'onglet Pax Superi : tout sera retéléchargé et réintégré.
        </p>
    </div>
<?php endif; ?>

<div class="og-msg">
    <table class="og-table og-small-table">
        <thead>
            <tr>
                <th>Donnée</th>
                <th>Fichier XML</th>
                <th>Date du XML</th>
                <th>À jour</th>
                <th>Lignes en base</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stateFiles as $stateFile) : ?>
                <tr>
                    <td class="tdstat"><?php echo htmlspecialchars(pax_endpoint_label($stateFile['endpoint'])); ?></td>
                    <td class="tdvalue"><?php echo $stateFile['exists'] ? htmlspecialchars($stateFile['filename']) : '-'; ?></td>
                    <td class="tdvalue"><?php echo $stateFile['xmlDate'] !== '' ? htmlspecialchars($stateFile['xmlDate']) : '-'; ?></td>
                    <td class="tdvalue"><?php echo $stateFile['exists'] ? ($stateFile['upToDate'] ? 'Oui' : 'Non') : '-'; ?></td>
                    <td class="tdvalue"><?php echo $stateFile['count'] !== null ? (int) $stateFile['count'] : '-'; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="og-msg">
    <form method="post" action="index.php?action=paxsuperi&amp;subaction=state">
        <button class="og-button og-button-warning" type="submit" name="pax_state_action" value="purge_last_import"
                onclick="return confirm('Supprimer les lignes du dernier import et les fichiers XML ? Tout sera retéléchargé au prochain traitement.');">
            Purger la dernière mise à jour
        </button>
        <button class="og-button" type="submit" name="pax_state_action" value="regenerate_token"
                onclick="return confirm('Générer un nouveau jeton ? Le jeton actuel ne fonctionnera plus.');">
            Régénérer le jeton
        </button>
    </form>
</div>

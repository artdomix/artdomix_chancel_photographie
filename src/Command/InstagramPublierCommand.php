<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\Instagram\ConfigurationInstagram;
use App\Service\Instagram\PublicateurInstagram;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

/**
 * Publie les publications Instagram arrivées à échéance.
 *
 * À lancer par la tâche planifiée (cron) de l'hébergement, toutes les cinq ou
 * dix minutes :
 *
 *     php /chemin/du/site/bin/cake.php instagram publier
 *
 * L'hébergement mutualisé n'a pas de processus permanent : c'est cette
 * commande, relancée à intervalle régulier, qui fait office d'horloge. Une
 * publication part donc au plus tard un intervalle après son heure.
 */
class InstagramPublierCommand extends Command
{
    /**
     * @param \App\Service\Instagram\PublicateurInstagram|null $publicateur Service, injecté par le conteneur.
     */
    public function __construct(protected ?PublicateurInstagram $publicateur = null)
    {
        parent::__construct();
    }

    /**
     * @return string
     */
    public static function defaultName(): string
    {
        return 'instagram publier';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser Analyseur d'options.
     * @return \Cake\Console\ConsoleOptionParser
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser->setDescription(
            'Publie sur Instagram les publications planifiées dont l\'heure est passée.',
        );
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments de la commande.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties console.
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $problemes = (new ConfigurationInstagram())->problemes();

        if ($problemes !== []) {
            foreach ($problemes as $probleme) {
                $io->error($probleme);
            }

            return static::CODE_ERROR;
        }

        $bilan = ($this->publicateur ?? PublicateurInstagram::parDefaut())->publierDues();

        if ($bilan['debloquees'] > 0) {
            $io->warning(sprintf(
                '%d publication(s) interrompue(s) passée(s) en échec : vérifiez-les dans le back-office.',
                $bilan['debloquees'],
            ));
        }

        $io->out(sprintf(
            '%d publication(s) mise(s) en ligne, %d en échec.',
            $bilan['publiees'],
            $bilan['echecs'],
        ));

        return $bilan['echecs'] > 0 ? static::CODE_ERROR : static::CODE_SUCCESS;
    }
}

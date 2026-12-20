<?php
declare(strict_types=1);

namespace App\Command;

use App\Service\Notification\Rappels;
use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;

/**
 * Envoie les rappels de séance et de fermeture de galerie.
 *
 * À lancer une fois par jour par la tâche planifiée de l'hébergement :
 *
 *     php /chemin/du/site/bin/cake.php rappels envoyer
 *
 * La relancer le même jour n'envoie rien de plus.
 */
class RappelsEnvoyerCommand extends Command
{
    /**
     * @return string
     */
    public static function defaultName(): string
    {
        return 'rappels envoyer';
    }

    /**
     * @param \Cake\Console\ConsoleOptionParser $parser Analyseur d'options.
     * @return \Cake\Console\ConsoleOptionParser
     */
    public function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription('Rappelle les séances à 7 jours et la veille, et les galeries qui ferment sous 7 jours.')
            ->addOption('dry-run', [
                'boolean' => true,
                'help' => 'Liste les rappels sans rien envoyer.',
            ]);
    }

    /**
     * @param \Cake\Console\Arguments $args Arguments de la commande.
     * @param \Cake\Console\ConsoleIo $io Entrées/sorties console.
     * @return int
     */
    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $simulation = (bool)$args->getOption('dry-run');
        $rappels = (new Rappels())->envoyer($simulation);

        foreach ($rappels as $rappel) {
            $io->verbose($rappel);

            if ($simulation) {
                $io->out($rappel);
            }
        }

        $io->out(sprintf($simulation ? '%d rappel(s) à envoyer.' : '%d rappel(s) traité(s).', count($rappels)));

        return static::CODE_SUCCESS;
    }
}

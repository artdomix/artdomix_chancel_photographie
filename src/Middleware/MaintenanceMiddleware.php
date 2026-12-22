<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Model\Enum\Role;
use App\Service\Site\Apparence;
use App\View\AppView;
use Cake\Http\Response;
use Cake\Http\ServerRequest;
use Cake\View\ViewBuilder;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

/**
 * Page « bientôt de retour » quand la maintenance est activée dans l'admin.
 *
 * Placé après l'authentification : un administrateur connecté continue de voir
 * le site, pour vérifier ce qu'il s'apprête à rouvrir. L'administration et la
 * connexion restent ouvertes à tous, sans quoi personne ne pourrait plus
 * désactiver la maintenance.
 */
class MaintenanceMiddleware implements MiddlewareInterface
{
    /**
     * Chemins jamais fermés.
     *
     * @var list<string>
     */
    protected const OUVERTS = ['/admin', '/connexion', '/deconnexion'];

    /**
     * @param \Psr\Http\Message\ServerRequestInterface $request Requête.
     * @param \Psr\Http\Server\RequestHandlerInterface $handler Suite de la file.
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $chemin = $request->getUri()->getPath();

        foreach (self::OUVERTS as $ouvert) {
            if ($chemin === $ouvert || str_starts_with($chemin, $ouvert . '/')) {
                return $handler->handle($request);
            }
        }

        try {
            $maintenance = (new Apparence())->maintenance();
        } catch (Throwable) {
            // Base injoignable ou table absente : mieux vaut laisser la page
            // dire son erreur que fermer le site sans raison.
            $maintenance = null;
        }

        if ($maintenance === null || $this->estAdmin($request)) {
            return $handler->handle($request);
        }

        $vue = (new ViewBuilder())
            ->setClassName(AppView::class)
            ->setLayout('maintenance')
            ->setTemplatePath('Maintenance')
            ->setTemplate('index')
            ->setVars($maintenance + ['title' => $maintenance['titre']])
            ->build($request instanceof ServerRequest ? $request : null);

        // 503 et Retry-After : les moteurs de recherche reviennent plus tard
        // au lieu de retirer les pages de leur index.
        return (new Response())
            ->withStatus(503)
            ->withHeader('Retry-After', '3600')
            ->withType('html')
            ->withStringBody($vue->render());
    }

    /**
     * @param \Psr\Http\Message\ServerRequestInterface $request Requête.
     * @return bool
     */
    protected function estAdmin(ServerRequestInterface $request): bool
    {
        $identite = $request->getAttribute('identity');
        $role = $identite?->getOriginalData()->role ?? null;

        return $role === Role::Admin;
    }
}

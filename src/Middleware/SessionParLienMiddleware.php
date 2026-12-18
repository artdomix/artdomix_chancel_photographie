<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Service\Compte\LienConnexion;
use Cake\Http\ServerRequest;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Ferme une session ouverte par lien quand ses six heures sont passées, ou quand
 * le lien a été révoqué.
 *
 * Placé avant l'authentification : la requête se poursuit alors comme celle d'un
 * visiteur, et les pages privées mènent d'elles-mêmes à la connexion.
 */
class SessionParLienMiddleware implements MiddlewareInterface
{
    /**
     * @param \Psr\Http\Message\ServerRequestInterface $request Requête.
     * @param \Psr\Http\Server\RequestHandlerInterface $handler Suite du traitement.
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($request instanceof ServerRequest) {
            $session = $request->getSession();

            if (!(new LienConnexion())->sessionValable($session)) {
                $session->delete('Auth');
                $session->delete(LienConnexion::SESSION);
                $request->getFlash()->error(__(
                    'Votre session est terminée. Rouvrez le lien reçu, ou demandez-en un nouveau au photographe.',
                ));
            }
        }

        return $handler->handle($request);
    }
}

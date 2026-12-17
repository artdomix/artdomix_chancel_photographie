<?php
declare(strict_types=1);

namespace App\Service\Instagram;

use RuntimeException;

/**
 * Refus d'Instagram, ou impossibilité de lui soumettre une publication.
 *
 * Le message est destiné au photographe : il est affiché tel quel dans le
 * back-office et enregistré avec la publication en échec.
 */
class InstagramException extends RuntimeException
{
}

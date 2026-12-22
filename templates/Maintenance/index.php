<?php
/**
 * Page « bientôt de retour », servie par `MaintenanceMiddleware`.
 *
 * @var \App\View\AppView $this
 * @var string $titre
 * @var string $message
 */
?>
<p class="surtitre mb-6">Chancel Photographie</p>
<h1 class="titre-page max-w-5xl"><?= h($titre) ?></h1>
<p class="chapo mt-8 max-w-2xl"><?= nl2br(h($message)) ?></p>

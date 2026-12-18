<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Candidature $candidature
 */

$gris = '#9a9a9a';
?>
<h1 style="margin:0 0 20px 0;font-size:20px;font-weight:300;letter-spacing:0.12em;text-transform:uppercase;">
    Candidature reçue
</h1>

<p style="margin:0 0 16px 0;">Bonjour <?= h($candidature->prenom) ?>,</p>

<p style="margin:0 0 16px 0;">
    Merci pour votre candidature, elle est bien arrivée. Si elle correspond à un
    projet de séance, je vous recontacte par e-mail.
</p>

<p style="margin:0;font-size:13px;color:<?= $gris ?>;">
    Pour faire effacer votre candidature et vos photos, répondez simplement à ce message.
</p>

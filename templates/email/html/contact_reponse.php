<?php
/**
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\Message $message
 * @var string $reponse
 */

$gris = '#9a9a9a';
?>
<p style="margin:0 0 28px 0;"><?= nl2br(h($reponse)) ?></p>

<p style="margin:0 0 8px 0;font-size:13px;color:<?= $gris ?>;">
    Votre message du <?= h($message->created->format('d/m/Y')) ?> :
</p>

<div style="border-left:2px solid rgba(255,255,255,0.15);padding-left:16px;font-size:14px;color:<?= $gris ?>;">
    <?= nl2br(h($message->contenu)) ?>
</div>

<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;

$this->setLayout('error');

if (Configure::read('debug')) :
    $this->setLayout('dev_error');

    $this->assign('title', $message);
    $this->assign('templateName', 'error400.php');

    $this->start('file');
    echo $this->element('auto_table_warning');
    $this->end();
endif;
?>
<?php $code = (int)($code ?? 404); ?>
<p class="surtitre mb-6">Erreur <?= h((string)$code) ?></p>
<h1 class="titre-geant"><?= $code === 404 ? 'Introuvable' : 'Requête refusée' ?></h1>
<p class="chapo mt-8 max-w-xl">
    <?= $code === 404
        ? 'Cette page n’existe pas, ou plus. L’image que vous cherchez a peut-être changé de série.'
        : h($message) ?>
</p>

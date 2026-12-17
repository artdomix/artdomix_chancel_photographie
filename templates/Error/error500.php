<?php
/**
 * @var \App\View\AppView $this
 * @var string $message
 * @var string $url
 */
use Cake\Core\Configure;
use Cake\Error\Debugger;

$this->setLayout('error');

if (Configure::read('debug')) :
    $this->setLayout('dev_error');

    $this->assign('title', $message);
    $this->assign('templateName', 'error500.php');

    $this->start('file');
    ?>
    <?php if ($error instanceof Error) : ?>
        <?php $file = $error->getFile() ?>
        <?php $line = $error->getLine() ?>
    <strong>Error in: </strong>
        <?= $this->Html->link(sprintf('%s, line %s', Debugger::trimPath($file), $line), Debugger::editorUrl($file, $line)); ?>
    <?php endif; ?>
    <?php
    echo $this->element('auto_table_warning');

    $this->end();
endif;
?>
<p class="surtitre mb-6">Erreur 500</p>
<h1 class="titre-geant">Un incident</h1>
<p class="chapo mt-8 max-w-xl">
    Le site a rencontré un problème inattendu. Réessayez dans un instant ; si cela se reproduit,
    <a class="underline underline-offset-4" href="<?= $this->Url->build('/contact') ?>">écrivez-nous</a>.
</p>

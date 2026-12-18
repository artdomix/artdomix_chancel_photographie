<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Video;

use App\Service\Video\LienVideo;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Lecture des liens YouTube et Vimeo.
 */
class LienVideoTest extends TestCase
{
    /**
     * @return array<string, array{string, string|null}>
     */
    public static function liens(): array
    {
        return [
            'adresse' => ['https://www.youtube.com/watch?v=hfLvbK-eMvI&t=3s', 'youtube hfLvbK-eMvI'],
            'partage' => ['https://youtu.be/hfLvbK-eMvI?si=abc', 'youtube hfLvbK-eMvI'],
            'mobile, sans protocole' => ['m.youtube.com/watch?v=hfLvbK-eMvI', 'youtube hfLvbK-eMvI'],
            'short' => ['https://youtube.com/shorts/hfLvbK-eMvI', 'youtube hfLvbK-eMvI'],
            'intégration' => ['https://www.youtube-nocookie.com/embed/hfLvbK-eMvI?rel=0', 'youtube hfLvbK-eMvI'],
            'vimeo' => ['https://vimeo.com/76979871', 'vimeo 76979871'],
            'vimeo, chaîne' => ['https://vimeo.com/channels/staffpicks/76979871', 'vimeo 76979871'],
            'vimeo non répertoriée' => ['https://vimeo.com/76979871/8272103f6e', 'vimeo 76979871 8272103f6e'],
            'vimeo, lecteur' => ['https://player.vimeo.com/video/76979871?h=8272103f6e', 'vimeo 76979871 8272103f6e'],
            'chaîne youtube' => ['https://www.youtube.com/@chancel', null],
            'identifiant trop court' => ['https://youtu.be/court', null],
            'paramètre en tableau' => ['https://www.youtube.com/watch?v[]=hfLvbK-eMvI', null],
            'autre site' => ['https://ailleurs.example/watch?v=hfLvbK-eMvI', null],
            'hôte déguisé' => ['https://youtube.com.ailleurs.example/watch?v=hfLvbK-eMvI', null],
            'fichier du site' => ['/media/videos/Film-ft.-A_1.mp4', 'fichier Film-ft.-A_1.mp4'],
            'fichier, remontée' => ['/media/videos/../../config/a.mp4', null],
            'fichier, autre type' => ['/media/videos/page.php', null],
            'fichier ailleurs' => ['https://ailleurs.example/media/videos/a.mp4', null],
            'script' => ['javascript:alert(1)', null],
            'texte' => ['bonjour', null],
        ];
    }

    /**
     * @param string $lien Lien collé.
     * @param string|null $attendu Plateforme, identifiant et clé.
     * @return void
     */
    #[DataProvider('liens')]
    public function testLire(string $lien, ?string $attendu): void
    {
        $video = LienVideo::lire($lien);

        $this->assertSame($attendu, $video === null
            ? null
            : trim($video->plateforme->value . ' ' . $video->reference . ' ' . $video->cle));
    }

    /**
     * @return void
     */
    public function testUneListeGardeLOrdreEtEcarteLesDoublons(): void
    {
        $lecture = LienVideo::lireListe(
            "https://vimeo.com/76979871\r\n\r\nhttps://youtu.be/hfLvbK-eMvI\nnimporte\nhttps://vimeo.com/76979871",
        );

        $this->assertSame(['76979871', 'hfLvbK-eMvI'], array_column($lecture['videos'], 'reference'));
        $this->assertSame(['nimporte'], $lecture['illisibles']);
    }
}

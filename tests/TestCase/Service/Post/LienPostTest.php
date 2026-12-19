<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Post;

use App\Service\Post\LienPost;
use App\Service\Post\ResolveurLien;
use Cake\Http\TestSuite\HttpClientTrait;
use Cake\TestSuite\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Lecture des liens Instagram, Facebook et TikTok.
 */
class LienPostTest extends TestCase
{
    use HttpClientTrait;

    /**
     * @return array<string, array{string, string|null}>
     */
    public static function liens(): array
    {
        $ig = 'https://www.instagram.com/';
        $fb = 'https://www.facebook.com/';
        $tt = 'https://www.tiktok.com/';
        $pfbid = 'pfbid02abcDEF1234567890';

        return [
            'instagram' => [$ig . 'p/fA9uwTtkSN/?igsh=abc', $ig . 'p/fA9uwTtkSN/'],
            'instagram, compte' => ['instagram.com/chancel.photo/p/fA9uwTtkSN', $ig . 'p/fA9uwTtkSN/'],
            'instagram, reels' => [$ig . 'reels/fA9uwTtkSN/', $ig . 'reel/fA9uwTtkSN/'],
            'instagram, profil' => [$ig . 'art_domix/', null],
            'instagram, lien court' => [$ig . 'share/p/BAabcdef12', null],
            'tiktok' => [$tt . '@scout2015/video/6718335390845095173?lang=fr', $tt . '@scout2015/video/6718335390845095173'],
            'tiktok, photo' => ['m.tiktok.com/@a.b/photo/6718335390845095173', $tt . '@a.b/photo/6718335390845095173'],
            'tiktok, profil' => [$tt . '@scout2015', null],
            'facebook, page' => [$fb . 'page/posts/un-titre/10154009990506729/', $fb . 'page/posts/10154009990506729/'],
            'facebook, pfbid' => [$fb . 'page/posts/' . $pfbid . '?fbclid=x', $fb . 'page/posts/' . $pfbid . '/'],
            'facebook, ancien' => [
                'https://m.facebook.com/story.php?story_fbid=' . $pfbid . '&id=100044&eav=x',
                $fb . 'permalink.php?story_fbid=' . $pfbid . '&id=100044',
            ],
            'facebook, photo' => [$fb . 'photo/?fbid=10154009990506729&set=a.1', $fb . 'photo.php?fbid=10154009990506729'],
            'facebook, groupe' => [$fb . 'groups/photo.77/permalink/123456789/', $fb . 'groups/photo.77/posts/123456789/'],
            'facebook, watch' => [$fb . 'watch/?v=123456789', $fb . 'watch/?v=123456789'],
            'facebook, profil' => [$fb . 'artdomix', null],
            'facebook, paramètre en tableau' => [$fb . 'watch/?v[]=123456789', null],
            'hôte déguisé' => ['https://instagram.com.ailleurs.example/p/fA9uwTtkSN/', null],
            'guillemet' => [$ig . 'p/fA9uw"onload="x/', null],
            'script' => ['javascript:alert(1)', null],
        ];
    }

    /**
     * @param string $lien Lien collé.
     * @param string|null $attendu Adresse recomposée.
     * @return void
     */
    #[DataProvider('liens')]
    public function testLire(string $lien, ?string $attendu): void
    {
        $this->assertSame($attendu, LienPost::lire($lien)?->adresse);
    }

    /**
     * Une adresse recomposée se relit à l'identique : c'est elle que le
     * formulaire montre et qui revient à l'enregistrement suivant.
     *
     * @param string $lien Lien collé.
     * @param string|null $attendu Adresse recomposée.
     * @return void
     */
    #[DataProvider('liens')]
    public function testLAdresseSeRelit(string $lien, ?string $attendu): void
    {
        $this->assertSame($attendu, $attendu === null ? null : LienPost::lire($attendu)?->adresse);
    }

    /**
     * @return void
     */
    public function testLesLiensCourtsSontSuivis(): void
    {
        $post = 'https://www.tiktok.com/@scout2015/video/6718335390845095173';
        $this->mockClientGet(
            'https://vm.tiktok.com/ZMabc123/',
            $this->newClientResponse(301, ['Location: ' . $post . '?_r=1']),
        );

        $this->assertSame(
            $post . "\nhttps://www.instagram.com/p/fA9uwTtkSN/",
            (new ResolveurLien())->resoudreListe(
                "http://vm.tiktok.com/ZMabc123/\r\nhttps://www.instagram.com/p/fA9uwTtkSN/",
                12,
            ),
        );
    }

    /**
     * Un raccourcisseur qui enverrait ailleurs n'est pas suivi : aucune réponse
     * n'est simulée pour cette adresse, l'appeler ferait échouer le test.
     *
     * @return void
     */
    public function testUneRedirectionInconnueNEstPasSuivie(): void
    {
        $appels = 0;
        $this->mockClientGet(
            'https://vm.tiktok.com/ZMabc123/',
            $this->newClientResponse(302, ['Location: http://127.0.0.1/admin']),
            ['match' => function () use (&$appels): bool {
                $appels++;

                return true;
            }],
        );

        $this->assertNull((new ResolveurLien())->resoudre('https://vm.tiktok.com/ZMabc123/'));
        $this->assertSame(1, $appels);
        $this->assertFalse(LienPost::estCourt('http://127.0.0.1/admin'));
    }
}

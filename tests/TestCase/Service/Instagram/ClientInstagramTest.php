<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service\Instagram;

use App\Service\Instagram\ClientInstagram;
use App\Service\Instagram\ConfigurationInstagram;
use App\Service\Instagram\InstagramException;
use Cake\Http\Client;
use Cake\Http\Client\Response;
use Cake\TestSuite\TestCase;

/**
 * Traduction des appels et des erreurs de l'API Instagram.
 *
 * Les réponses sont simulées par le mécanisme de bouchons du client HTTP de
 * CakePHP : aucun appel ne sort.
 */
class ClientInstagramTest extends TestCase
{
    protected const API = 'https://graph.instagram.com/v23.0';

    protected ClientInstagram $client;

    /**
     * @return void
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->client = new ClientInstagram(new ConfigurationInstagram([
            'compte' => '1784',
            'jeton' => 'jeton-de-test',
            'api' => self::API . '/',
        ]));
    }

    /**
     * @return void
     */
    public function tearDown(): void
    {
        Client::clearMockResponses();

        parent::tearDown();
    }

    /**
     * @return void
     */
    public function testCreeUnConteneurEtLitSonIdentifiant(): void
    {
        Client::addMockResponse('POST', self::API . '/1784/media', $this->json(['id' => '9001']));

        $this->assertSame('9001', $this->client->creerConteneurImage('https://exemple.fr/a.jpg', 'Légende'));
    }

    /**
     * @return void
     */
    public function testLitLEtatDUnConteneur(): void
    {
        Client::addMockResponse(
            'GET',
            self::API . '/9001?fields=status_code&access_token=jeton-de-test',
            $this->json(['status_code' => 'in_progress', 'id' => '9001']),
        );

        $this->assertSame('IN_PROGRESS', $this->client->statutConteneur('9001'));
    }

    /**
     * Le message destiné à l'utilisateur est préféré au message technique.
     *
     * @return void
     */
    public function testUneErreurDeLApiDevientUneExceptionLisible(): void
    {
        Client::addMockResponse('POST', self::API . '/1784/media_publish', $this->json([
            'error' => [
                'message' => '(#9007) Media ID is not available',
                'code' => 9007,
                'error_user_msg' => 'Le média n\'est pas prêt à être publié.',
            ],
        ], 400));

        try {
            $this->client->publier('9001');
            $this->fail('Une exception était attendue.');
        } catch (InstagramException $e) {
            $this->assertStringContainsString('Le média n\'est pas prêt', $e->getMessage());
            $this->assertSame(9007, $e->getCode());
        }
    }

    /**
     * @return void
     */
    public function testUneReponseIllisibleEstSignalee(): void
    {
        Client::addMockResponse(
            'GET',
            self::API . '/1784?fields=username&access_token=jeton-de-test',
            new Response(['HTTP/1.1 502 Bad Gateway'], '<html>'),
        );

        $this->expectException(InstagramException::class);
        $this->client->nomDuCompte();
    }

    /**
     * @param array<string, mixed> $corps Corps JSON.
     * @param int $code Code HTTP.
     * @return \Cake\Http\Client\Response
     */
    protected function json(array $corps, int $code = 200): Response
    {
        return new Response(
            ['HTTP/1.1 ' . $code . ' OK', 'Content-Type: application/json'],
            (string)json_encode($corps),
        );
    }
}

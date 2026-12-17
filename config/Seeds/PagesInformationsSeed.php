<?php
declare(strict_types=1);

use Migrations\BaseSeed;

/**
 * Pages d'information destinées aux modèles : conditions, collaboration, aide
 * pour les poses, à propos.
 *
 * Le texte est repris du site Inspiration (inspiration.art-domix.fr), passé en
 * maintenance, avec des fautes corrigées et des renvois adaptés à ce site (la
 * page contact, notamment). Les images n'ont pas été reprises : le dépôt n'en
 * contient aucune, et celles du site Inspiration n'existent pas dans la
 * photothèque. Elles s'ajoutent depuis l'administration des pages.
 *
 * Idempotent sans être destructif : une page dont le slug existe déjà est
 * laissée telle quelle. Relancer le seed ne défait donc jamais une correction
 * faite depuis l'administration ; il ne recrée qu'une page supprimée.
 *
 *     bin/cake seeds run PagesInformationsSeed
 */
class PagesInformationsSeed extends BaseSeed
{
    /**
     * @return void
     */
    public function run(): void
    {
        $connexion = $this->getAdapter()->getConnection();
        $existants = $connexion->selectQuery('slug', 'pages')
            ->where(['slug IN' => array_column($this->pages(), 'slug')])
            ->execute()
            ->fetchAll('assoc');
        $existants = array_column($existants, 'slug');

        $maintenant = date('Y-m-d H:i:s');
        $lignes = [];

        foreach ($this->pages() as $page) {
            if (in_array($page['slug'], $existants, true)) {
                continue;
            }

            $lignes[] = $page + [
                'actif' => true,
                'created' => $maintenant,
                'modified' => $maintenant,
            ];
        }

        if ($lignes !== []) {
            $this->table('pages')->insert($lignes)->save();
        }
    }

    /**
     * @return list<array{titre: string, slug: string, meta_description: string, contenu: string}>
     */
    protected function pages(): array
    {
        return [
            [
                'titre' => 'Conditions',
                'slug' => 'conditions',
                'meta_description' => 'Séances photo en collaboration, sans rémunération : '
                    . 'déroulement, studio à Chelles et prise de contact.',
                'contenu' => $this->conditions(),
            ],
            [
                'titre' => 'Poser pour moi',
                'slug' => 'poser-pour-moi',
                'meta_description' => 'Rémunération, photos livrées, lieu, accompagnement, nu et lingerie : '
                    . 'les conditions de mes séances photo.',
                'contenu' => $this->poserPourMoi(),
            ],
            [
                'titre' => 'Aide pour les poses',
                'slug' => 'aide-pour-les-poses',
                'meta_description' => 'Conseils pour placer les mains avec naturel devant l’objectif.',
                'contenu' => $this->aidePourLesPoses(),
            ],
            [
                'titre' => 'À propos',
                'slug' => 'a-propos',
                'meta_description' => 'Les projets photo que je souhaite réaliser, mon équipement et ma lumière.',
                'contenu' => $this->aPropos(),
            ],
        ];
    }

    /**
     * Lecteur YouTube sans cookie de suivi, comme sur les pages vidéo.
     *
     * @param string $reference Identifiant de la vidéo.
     * @param string $titre Titre lu par les lecteurs d'écran.
     * @return string
     */
    protected function video(string $reference, string $titre): string
    {
        return sprintf(
            '<div class="cadre aspect-video w-full bg-[#111013]">'
            . '<iframe class="absolute inset-0 h-full w-full" src="https://www.youtube-nocookie.com/embed/%s"'
            . ' title="%s" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"'
            . ' allow="accelerometer; clipboard-write; encrypted-media; picture-in-picture"'
            . ' allowfullscreen></iframe></div>',
            rawurlencode($reference),
            htmlspecialchars($titre, ENT_QUOTES),
        );
    }

    /**
     * @return string
     */
    protected function conditions(): string
    {
        return <<<'HTML'
<h2>Séance photo</h2>
<p>Je suis photographe amateur. Je ne fais donc pas payer les séances. De même, je travaille avec des modèles amateurs. Nous fonctionnons sous contrat de collaboration (échange poses contre photos).</p>
<p>La seule condition pour travailler avec moi, c’est d’être passionné de photo.</p>
<p>J’aime travailler de façon régulière avec mes modèles. L’expérience me montre que l’on travaille mieux quand on se connaît bien.</p>
<p>Pour moi, la collaboration va plus loin qu’un simple échange poses contre photos. Elle est l’occasion d’échanges et de partage sur les envies, les expériences et les émotions, pour une progression mutuelle.</p>
<p>Personnellement, j’aime entrer dans l’univers de mes modèles et l’interpréter à ma façon. J’aime mettre en lumière et concrétiser leurs projets. Je prends autant de plaisir à faire des photos de mode, de portrait ou de lingerie que du nu. N’hésitez donc pas à me faire part de vos envies.</p>
<h2>Déroulement</h2>
<p>Généralement, la première séance est faite pour apprendre à se connaître et discuter de nos goûts. Elle est souvent multithème (selon le programme du modèle). Elle n’a pas de but artistique précis : c’est l’occasion de se montrer mutuellement nos forces et nos faiblesses, et d’apprendre à fonctionner ensemble. Les séances suivantes sont plus productives et centrées sur les thèmes décidés en commun.</p>
<p>Vous pouvez venir accompagnée d’une personne discrète et patiente, qui ne vous gênera pas pendant la séance. Je préfère toutefois que le modèle reste pleinement concentré pendant la séance.</p>
<p>Le studio est situé à Chelles (77), à 15 minutes en train de la gare de l’Est (ligne P ou RER E).</p>
<p>Les séances se déroulent principalement l’après-midi, le week-end, mais il est également possible d’en faire en matinée.</p>
<h2>Me contacter</h2>
<p>Si vous souhaitez entamer une collaboration artistique avec moi, rien de plus simple : écrivez-moi depuis la page <a href="/contact">contact</a> en joignant le lien vers votre book photo (<a href="https://chancel.kabook.fr/">Kabook</a>, <a href="https://www.facebook.com/artdomix">Facebook</a>, <a href="https://www.instagram.com/art_domix/">Instagram</a>…).</p>
<p><strong>Attention : l’annulation du premier rendez-vous moins de 24 heures à l’avance met fin au projet de collaboration.</strong></p>
HTML;
    }

    /**
     * @return string
     */
    protected function poserPourMoi(): string
    {
        return <<<'HTML'
<p>Faire de la photo en tant qu’amateur, c’est avant tout faire de la photo par passion. Afin que cela reste un loisir à part entière, voici les conditions particulières que j’applique à mes séances.</p>
<h2>Rémunération</h2>
<p>Il n’est jamais question de rémunération entre moi et les modèles. Je n’ai pas le statut de professionnel : je ne me fais donc jamais rémunérer et, de même, je ne rémunère jamais mes modèles. Le principe de pose contre photos est pour moi la seule manière de garantir un échange agréable et simple, qui privilégie l’ambiance et le bon moment, et laisse de côté toute obligation de résultat des deux côtés.</p>
<p>La seule chose que je demande est d’être cité en tant qu’auteur (avec le lien de mon site) lorsque les photos sont utilisées ici ou là. Il n’y a aucune restriction quant à l’utilisation de ces images. De mon côté, les images sont utilisées soit sur ce site, soit pour la promotion de mon travail, notamment sur ma page Facebook.</p>
<h2>Photos</h2>
<p>Le but de la séance est d’arriver à une sélection de quelques images, choisies dans un premier temps par mes soins et discutées avec le modèle, qui seront retouchées et livrées en haute résolution par un lien de téléchargement. Je ne fournis pas l’intégralité des clichés pris pendant la séance, ayant eu de mauvaises surprises avec l’utilisation de photos non retravaillées. Et croyez-moi, retrouver ses « brouillons » sur le net n’est pas quelque chose de très agréable.</p>
<p>La retouche est un « développement numérique » des photos, avec ajustement des lumières, des teintes et de la chromie, ainsi que des retouches cosmétiques (nos petites imperfections de peau n’ont pas forcément vocation à être immortalisées). En revanche, je ne joue pas les magiciens de la chirurgie numérique : d’abord parce que j’en suis incapable, photoshopesquement parlant, ensuite parce que j’y trouve un intérêt assez limité. Inutile donc d’imaginer perdre trois tailles ou gagner deux bonnets sur les photos.</p>
<h2>Une rencontre avant la séance</h2>
<p>Si vous souhaitez que nous nous rencontrions avant la séance, c’est possible, le temps d’un café, histoire d’apprendre à se connaître, de discuter de nos envies respectives et de voir si le courant passe. La rencontre se fait dans un lieu public (café ou autre), mais peut également avoir lieu chez moi. Il n’est pas toujours évident de se retrouver à poser devant un inconnu : cette entrevue a donc pour but de briser la glace. Briser la glace peut aussi passer par quelques prises de vue, histoire de s’apprivoiser mutuellement.</p>
<h2>Lieu de la séance</h2>
<p>Certains modèles préfèrent évoluer dans un environnement connu et familier, d’autres ne sont pas très enchantés à l’idée de recevoir un photographe dans leur intimité et préfèrent faire la séance à mon domicile (Chelles). Selon les thèmes, il peut être plus intéressant de photographier chez le modèle, afin de varier les environnements, mais j’accueille volontiers les modèles chez moi pour les thèmes plus « studio » ou lorsque le modèle le souhaite. L’important est de se sentir à l’aise et détendu.</p>
<p>À noter : les séances chez moi se font principalement sur fond uni, histoire d’éviter d’avoir la même ambiance et les mêmes meubles sur toutes mes photos. Les séances peuvent également avoir lieu en extérieur — Paris est une mine d’endroits photogéniques —, ou dans un tout autre lieu (bar, restaurant, salon de coiffure…) si l’ambiance ou le thème de la séance s’y prêtent.</p>
<h2>Mes disponibilités</h2>
<p>Je ne suis pas professionnel de la photo, et n’ayant pas encore réussi à devenir rentier, veuf d’une riche héritière, heureux gagnant du loto ou alchimiste renommé (rayer la mention inutile), mes disponibilités se limitent aux heures non ouvrées, comme on dit : le soir et le week-end.</p>
<h2>Accompagnement lors de la séance</h2>
<p>Il arrive que les modèles souhaitent être accompagnés lors des séances, pour des questions de sécurité personnelle. Je ne suis pas fan de la présence d’une tierce personne pendant la séance, surtout s’il s’agit du petit ami : le regard d’une troisième personne perturbe souvent le modèle, et j’avoue moi-même être assez gêné (oui, je sais, je suis une petite chose fragile). Il est déjà assez difficile pour un modèle de lâcher prise ; c’est d’autant plus compliqué si l’on est surveillé du coin de l’œil par son copain. Par ailleurs, je refuse les accompagnants lorsque la séance se déroule chez moi, pour des raisons de sécurité personnelle.</p>
<h2>Le nu, la lingerie et les photos glamour</h2>
<p>Une séance consiste avant tout à passer un bon moment : faire de la lingerie ou du nu n’a rien d’obligatoire, tout dépend du thème prévu. On fait ce dont on a envie : je propose, les modèles disposent. Et lorsque le modèle dit non, je n’insiste pas. C’est pourquoi j’aime fixer les limites avant. Il est également possible de faire des photos qui ne seront pas diffusées, à condition que ce soit décidé avant, pour éviter des séances qui ne débouchent que sur des photos non publiées.</p>
<p>Petit aparté sur les sous-vêtements : en photographie, on n’est pas très fan de la bretelle de soutien-gorge qui dépasse, de la dentelle qui se devine sous le haut ou de la marque de la culotte sous la jupe ou le pantalon. Je n’ai rien contre les sous-vêtements, bien au contraire, mais en photo je les préfère soit totalement intégrés à l’image — par un jeu de couleur, de transparence, voire suggérés quand le thème s’y prête —, soit invisibles. Je laisse au modèle le soin de trouver les moyens adéquats, chaque morphologie a ses petits trucs et astuces, mais autant que faire se peut, le but est d’éviter une présence non désirée du sous-vêtement dans l’image (promis, vous ne voulez pas voir la double fesse non plus). Il peut donc arriver que je suggère au modèle d’enlever le bout de tissu en trop. C’est une suggestion, jamais une obligation, et je préfère un modèle à l’aise avec une bretelle apparente qu’un modèle terrorisé à l’idée d’être poitrine nue sous son pull.</p>
<p>Vous voilà au fait de mes tocs de photographe. Bien entendu, tout se discute et tout s’échange, mais cette base m’a toujours garanti des séances joviales et enjouées jusqu’à présent !</p>
HTML;
    }

    /**
     * @return string
     */
    protected function aidePourLesPoses(): string
    {
        $texte = <<<'HTML'
<h2>Les mains</h2>
<p>Quelques recommandations sur le positionnement des mains dans le cadre :</p>
<ul>
<li>Ne présentez pas les articulations à l’appareil photo, qu’il s’agisse des poignets ou des coudes.</li>
<li>Tournez les mains côté étroit vers l’appareil photo : elles paraissent ainsi plus légères et plus gracieuses.</li>
<li>Si la main touche le corps ou le visage, gardez un peu d’air, une petite distance, entre la main et la partie du corps qu’elle touche.</li>
<li>Évitez les doigts tendus et les poings fermés, comme les mains tendues ou fortement pliées : cela traduit une tension — sauf, bien sûr, si c’est l’intention. Mieux vaut des doigts à moitié pliés, certains plus que d’autres, avec un peu d’air entre eux.</li>
<li>Le moyen le plus simple de placer les mains avec naturel est de les occuper avec un objet. Non seulement cela règle la question du placement, mais cela ajoute du mystère à l’image : un livre, des lunettes, une fleur… On peut aussi jouer avec ses cheveux.</li>
</ul>
<h2>En vidéo</h2>
HTML;

        return $texte . "\n" . $this->video('jhjXLbbAwcQ', 'How to Pose for Photos: A Beginner’s Guide') . "\n";
    }

    /**
     * @return string
     */
    protected function aPropos(): string
    {
        $texte = <<<'HTML'
<h2>Projets</h2>
<p>Voici quelques projets que je souhaiterais réaliser :</p>
<ol>
<li><strong>Shooting portrait</strong> — classique, glamour, cocooning.</li>
<li><strong>Japon</strong> — porter un kimono.</li>
<li><strong>Jouer avec les éléments</strong> — du faux sang, de la farine, de l’eau, de la peinture acrylique, des cordes, des plaids, de la fumée et des bougies.</li>
<li><strong>Lieux</strong> — une séance photo sur une dune de sable ou en urbex.</li>
<li><strong>Corps circuit</strong> — lingerie en clair-obscur, bodylandscape, nu artistique.</li>
<li><strong>Expérience</strong> — faire ma première séance en argentique et/ou au Polaroid.</li>
</ol>
<p>Si mon style vous plaît et que vous avez d’autres idées, nous pourrons les réaliser ensemble : <a href="/contact">écrivez-moi</a>.</p>
<h2>Équipement</h2>
<ul>
<li>Boîtier : Canon 5D Mark III</li>
<li>Objectif : Sigma 50 mm F1.4 Art</li>
</ul>
<h2>Lumière</h2>
<p>Des flashs Elinchrom, pour appliquer le triangle des lumières :</p>
<ul>
<li>la pénombre ;</li>
<li>la lumière dure ;</li>
<li>la lumière de transparence.</li>
</ul>
HTML;

        return $texte . "\n" . $this->video('L0pS-JpFfcA', 'Shooting portrait photo par Julien Apruzzese chez Profoto au Salon de la photo 2017') . "\n";
    }
}

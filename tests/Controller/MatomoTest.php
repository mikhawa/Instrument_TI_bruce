<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Factory\UserFactory;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * Suivi Matomo : présent une seule fois sur les pages publiques, d'erreur et du back-office ; absent sans MATOMO_SITE_ID.
 */
final class MatomoTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private mixed $avant;

    protected function setUp(): void
    {
        $this->avant = $_ENV['MATOMO_SITE_ID'] ?? '';
    }

    protected function tearDown(): void
    {
        $this->definir($this->avant);
        parent::tearDown();
    }

    private function definir(string $id): void
    {
        $_ENV['MATOMO_SITE_ID'] = $_SERVER['MATOMO_SITE_ID'] = $id;
    }

    private function contenu(KernelBrowser $client, string $url): string
    {
        $client->request('GET', $url);

        return (string) $client->getResponse()->getContent();
    }

    public function testPagesPubliquesEtPageIntrouvable(): void
    {
        $this->definir('8');
        $client = self::createClient();

        foreach (['/fr', '/en', '/fr/connexion'] as $url) {
            $html = $this->contenu($client, $url);
            self::assertResponseIsSuccessful();
            self::assertSame(1, substr_count($html, "_paq.push(['setSiteId', '8'])"), $url);
            self::assertStringContainsString('turbo:load', $html, 'Les navigations Turbo doivent être comptées.');
        }

        $html = self::getContainer()->get('twig')->render('@Twig/Exception/error.html.twig');
        self::assertStringContainsString("'setSiteId', '8'", $html);
    }

    public function testBackOfficeSansDonneesPersonnelles(): void
    {
        $this->definir('8');
        $client = self::createClient();
        $client->loginUser(UserFactory::createOne(['roles' => ['ROLE_ADMIN']]));

        $html = $this->contenu($client, '/admin/user?query=client');

        self::assertResponseIsSuccessful();
        self::assertSame(1, substr_count($html, "_paq.push(['setSiteId', '8'])"));
        self::assertStringContainsString("['setCustomUrl', location.origin + location.pathname]", $html);
        self::assertStringContainsString("['setDocumentTitle', 'Administration']", $html);
    }

    public function testAucunSuiviSansIdentifiantDeSite(): void
    {
        $this->definir('');
        $client = self::createClient();

        self::assertStringNotContainsString('matomo', $this->contenu($client, '/fr'));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Ticket;
use App\Entity\User;
use App\Model\TicketPriority;
use App\Model\TicketStatus;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;

final class CategoryControllerTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;
    private int $userCounter = 0;

    protected function setUp(): void
    {
        $_ENV['DATABASE_URL'] = 'sqlite:///:memory:';
        $_SERVER['DATABASE_URL'] = 'sqlite:///:memory:';

        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function test_listing_requires_authentication_and_user_can_search_without_agent_actions(): void
    {
        $this->persistCategories('Technical Support', 'Billing', 'Support Tools');
        $client = $this->client;
        $client->request(Request::METHOD_GET, '/categories');
        self::assertResponseRedirects();

        $this->login($client, 'ROLE_USER');
        $crawler = $client->request(Request::METHOD_GET, '/categories');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.category-list', 'Technical Support');
        self::assertSelectorExists('nav a[href="/categories"]');
        self::assertSelectorNotExists('[data-delete-category]');
        self::assertSelectorNotExists('.category-actions');

        $crawler = $client->request(Request::METHOD_GET, '/categories?category_filter[name]=sUp');
        self::assertResponseIsSuccessful();
        self::assertSame(2, $crawler->filter('.category-card')->count());
        self::assertStringContainsString('Technical Support', $client->getResponse()->getContent());
        self::assertStringContainsString('Support Tools', $client->getResponse()->getContent());
        self::assertStringNotContainsString('Billing', $client->getResponse()->getContent());

        $crawler = $client->request(Request::METHOD_GET, '/categories?category_filter[name]=%20');
        self::assertSame(3, $crawler->filter('.category-card')->count());
    }

    public function test_agent_can_create_trimmed_category_and_validation_rejects_invalid_names_and_duplicates(): void
    {
        $client = $this->client;
        $this->login($client, 'ROLE_AGENT');
        $client->request(Request::METHOD_GET, '/categories/new');
        self::assertResponseIsSuccessful();

        $client->submitForm('Crear categoría', ['category[name]' => '  Support  ']);
        self::assertResponseRedirects('/categories');
        $client->followRedirect();
        self::assertSelectorTextContains('.flash-success', 'Categoría creada correctamente');
        self::assertSame('Support', $this->entityManager->getRepository(Category::class)->findOneBy([])->getName());

        foreach (['   ', str_repeat('x', 121), 'Support'] as $invalidName) {
            $client->request(Request::METHOD_GET, '/categories/new');
            $client->submitForm('Crear categoría', ['category[name]' => $invalidName]);
            self::assertResponseStatusCodeSame(422);
            self::assertSelectorExists('form ul');
        }
    }

    public function test_agent_can_edit_category_and_unique_validation_ignores_current_record(): void
    {
        $first = new Category('Original');
        $second = new Category('Taken');
        $this->entityManager->persist($first);
        $this->entityManager->persist($second);
        $this->entityManager->flush();
        $client = $this->client;
        $this->login($client, 'ROLE_AGENT');

        $client->request(Request::METHOD_GET, '/categories/'.$first->getId().'/edit');
        self::assertResponseIsSuccessful();
        $client->submitForm('Guardar cambios', ['category_edit[name]' => 'Original']);
        self::assertResponseRedirects('/categories');

        $client->request(Request::METHOD_GET, '/categories/'.$first->getId().'/edit');
        $client->submitForm('Guardar cambios', ['category_edit[name]' => '  Updated  ']);
        self::assertResponseRedirects('/categories');
        self::assertSame('Updated', $this->entityManager->find(Category::class, $first->getId())->getName());

        $client->request(Request::METHOD_GET, '/categories/'.$first->getId().'/edit');
        $client->submitForm('Guardar cambios', ['category_edit[name]' => 'Taken']);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('form', 'Ya existe una categoría con este nombre.');

        $client->request(Request::METHOD_GET, '/categories/999/edit');
        self::assertResponseStatusCodeSame(404);
    }

    public function test_roles_protect_mutations_and_delete_requires_csrf_and_preserves_tickets(): void
    {
        $category = new Category('To remove');
        $ticket = new Ticket('INC-4321', 'Keep me', TicketPriority::Normal, TicketStatus::Open);
        $ticket->setCategory($category);
        $this->entityManager->persist($category);
        $this->entityManager->persist($ticket);
        $this->entityManager->flush();
        $id = $category->getId();
        $client = $this->client;
        $this->login($client, 'ROLE_USER');

        $client->request(Request::METHOD_GET, '/categories/new');
        self::assertResponseStatusCodeSame(403);
        $client->request(Request::METHOD_GET, '/categories/'.$id.'/edit');
        self::assertResponseStatusCodeSame(403);
        $client->request(Request::METHOD_POST, '/categories/'.$id.'/delete');
        self::assertResponseStatusCodeSame(403);

        $this->login($client, 'ROLE_AGENT');
        $crawler = $client->request(Request::METHOD_GET, '/categories');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#delete-category-modal');
        self::assertSelectorExists('[data-delete-category][data-delete-name="To remove"]');
        self::assertSelectorExists('a[href="/categories"]');

        $client->request(Request::METHOD_POST, '/categories/'.$id.'/delete', ['category_delete[delete]' => '']);
        self::assertResponseStatusCodeSame(403);

        $token = $crawler->filter('#delete-category-form input[name="category_delete[_token]"]')->attr('value');
        $client->request(Request::METHOD_POST, '/categories/'.$id.'/delete', [
            'category_delete' => ['_token' => $token],
        ]);
        self::assertResponseRedirects('/categories');
        $client->followRedirect();
        self::assertSelectorTextContains('.flash-success', 'Categoría eliminada correctamente');

        $this->entityManager->clear();
        self::assertNull($this->entityManager->find(Category::class, $id));
        self::assertNotNull($this->entityManager->getRepository(Ticket::class)->findOneBy(['code' => 'INC-4321']));
        self::assertNull($this->entityManager->getRepository(Ticket::class)->findOneBy(['code' => 'INC-4321'])->getCategory());

        $client->request(Request::METHOD_POST, '/categories/999/delete');
        self::assertResponseStatusCodeSame(404);
    }

    private function persistCategories(string ...$names): void
    {
        foreach ($names as $name) {
            $this->entityManager->persist(new Category($name));
        }
        $this->entityManager->flush();
    }

    private function login(KernelBrowser $client, string $role): void
    {
        $user = new User('Test user', 'test'.$this->userCounter++.'@example.test');
        $user->setRoles([$role]);
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $client->loginUser($user);
    }
}

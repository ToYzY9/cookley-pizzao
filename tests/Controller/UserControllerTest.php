<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class UserControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    private EntityManagerInterface $manager;

    /**
     * @var EntityRepository<User>
     */
    private EntityRepository $userRepository;

    private string $path = '/user/';

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->manager = self::getContainer()->get('doctrine')->getManager();
        $this->userRepository = $this->manager->getRepository(User::class);

        foreach ($this->userRepository->findAll() as $object) {
            $this->manager->remove($object);
        }

        $this->manager->flush();
    }

    public function testIndex(): void
    {
        $this->client->followRedirects();
        $this->client->request('GET', $this->path);

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('User index');

        // Use the $crawler to perform additional assertions e.g.
        // self::assertSame('Some text on the page', $crawler->filter('.p')->first()->text());
    }

    public function testNew(): void
    {
        $this->client->request('POST', sprintf('%snew', $this->path));

        self::assertResponseStatusCodeSame(200);

        $this->client->submitForm('Save', [
            'user[email]' => 'test@test.fr',
            'user[roles]' => ['ROLE_USER'],
            'user[password]' => 'MyPass',
            'user[firstName]' => 'John',
            'user[lastName]' => 'Doe',
        ]);

        self::assertResponseRedirects('/user');

        self::assertSame(1, $this->userRepository->count([]));

    }

    public function testShow(): void
    {
        $fixture = new User();
        $fixture->setEmail('test@test.fr');
        $fixture->setRoles(['ROLE_USER']);
        $fixture->setPassword('MyPass');
        $fixture->setFirstName('Doe');
        $fixture->setLastName('John');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));

        self::assertResponseStatusCodeSame(200);
        self::assertPageTitleContains('User');
    }

    public function testEdit(): void
    {
        $fixture = new User();
        $fixture->setEmail('test@test.fr');
        $fixture->setRoles(['ROLE_USER']);
        $fixture->setPassword('MyPass');
        $fixture->setFirstName('John');
        $fixture->setLastName('Doe');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s/edit', $this->path, $fixture->getId()));

        $this->client->submitForm('Update', [
            'user[email]' => 'test@test.com',
            'user[roles]' => ['ROLE_USER'],
            'user[password]' => 'SomethingPass',
            'user[firstName]' => 'John',
            'user[lastName]' => 'Doe',
        ]);

        self::assertResponseRedirects('/user');

        $fixture = $this->userRepository->findAll();

        self::assertSame('test@test.com', $fixture[0]->getEmail());
        self::assertSame(['ROLE_USER'], $fixture[0]->getRoles());
        self::assertSame('SomethingPass', $fixture[0]->getPassword());
        self::assertSame('John', $fixture[0]->getFirstName());
        self::assertSame('Doe', $fixture[0]->getLastName());
    }

    public function testRemove(): void
    {
        $fixture = new User();
        $fixture->setEmail('dave.doe@test.org');
        $fixture->setRoles(['ROLE_USER']);
        $fixture->setPassword('ValuePass');
        $fixture->setFirstName('Dave');
        $fixture->setLastName('Doe');
        $fixture->setStripeCustomerId('Value');

        $this->manager->persist($fixture);
        $this->manager->flush();

        $this->client->request('GET', sprintf('%s%s', $this->path, $fixture->getId()));
        $this->client->submitForm('Delete');

        self::assertResponseRedirects('/user');
        self::assertSame(0, $this->userRepository->count([]));
    }
}

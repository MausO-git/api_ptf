<?php

namespace App\DataFixtures;

use App\Entity\Tools;
use App\Entity\User;
use App\Entity\Website;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {}
    
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        
        // gestion de l'admin
        $adminUser = new User();
        $adminUser->setFirstName('Admin')
                ->setLastName('Admin')
                ->setEmail('admin@myepse.be')
                ->setPassword($this->passwordHasher->hashPassword($adminUser, 'password'))
                ->setRoles(['ROLE_ADMIN']);
        $manager->persist($adminUser);

        // --- Tools ---
        $toolsData = [
            ['PHP', 'https://cdn.example.com/tools/php.png'],
            ['Symfony', 'https://cdn.example.com/tools/symfony.png'],
            ['JavaScript', 'https://cdn.example.com/tools/js.png'],
            ['React', 'https://cdn.example.com/tools/react.png'],
            ['Node.js', 'https://cdn.example.com/tools/node.png'],
            ['MySQL', 'https://cdn.example.com/tools/mysql.png'],
            ['MongoDB', 'https://cdn.example.com/tools/mongo.png'],
            ['TailwindCSS', 'https://cdn.example.com/tools/tailwind.png'],
        ];

        $tools = [];

        foreach ($toolsData as $data) {
            $tool = new Tools();
            $tool->setName($data[0]);
            $tool->setImageUrl($data[1]);

            $manager->persist($tool);
            $tools[] = $tool;
        }

        // --- Websites ---
        for ($i = 0; $i < 10; $i++) {
            $website = new Website();
            $website->setTitle($faker->sentence(3));
            $website->setDescription($faker->paragraph(4));
            $website->setCover($faker->imageUrl(800, 600, 'technics'));
            $website->setCreatedAt($faker->dateTimeBetween('-2 years', 'now'));
            $website->setUrl($faker->url());
            $website->setGithubUrl($faker->boolean(70) ? $faker->url() : null);

            // Ajout de 1 à 4 outils aléatoires
            $randomTools = $faker->randomElements($tools, rand(1, 4));
            foreach ($randomTools as $tool) {
                $website->addTool($tool);
            }

            $manager->persist($website);
        }

        $manager->flush();
    }
}

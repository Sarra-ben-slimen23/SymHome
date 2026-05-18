<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Meuble;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface; // ✅ Import requis

class AppFixtures extends Fixture
{
    // ✅ Injection du service de hachage via le constructeur
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {}

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        // 1. Catégories
        $categoriesData = [
            ['nom' => 'Séjour', 'slug' => 'sejour', 'desc' => 'Canapés, tables basses, meubles TV'],
            ['nom' => 'Chambre', 'slug' => 'chambre', 'desc' => 'Lits, armoires, tables de chevet'],
            ['nom' => 'Bureau', 'slug' => 'bureau', 'desc' => 'Bureaux, chaises ergonomiques, étagères'],
            ['nom' => 'Cuisine', 'slug' => 'cuisine', 'desc' => 'Tables de repas, chaises, éléments de cuisine'],
        ];
        $categories = [];
        foreach ($categoriesData as $data) {
            $cat = new Categorie();
            $cat->setNom($data['nom'])->setSlug($data['slug'])->setDescription($data['desc']);
            $manager->persist($cat);
            $categories[] = $cat;
        }

        // 2. Utilisateurs
        // ✅ CRÉATION DU COMPTE ADMIN AVEC MOT DE PASSE HASHÉ
        $admin = new User();
        $admin->setEmail('admin1@symhome.tn')
              ->setNom('Admin')
              ->setPrenom('SymHome')
              ->setTelephone('+216 22 333 444')
              ->setAdresse('123 Avenue SymHome, Tunis')
              ->setRoles(['ROLE_ADMIN']) // ✅ Rôle administrateur
              ->setIsVerified(true)       // ✅ Compte actif
              ->setCreatedAt(new \DateTimeImmutable('-1 year'));
        
        // 🔐 Hachage sécurisé du mot de passe "admin123"
        $plainPassword = 'admin123';
        $hashedPassword = $this->passwordHasher->hashPassword($admin, $plainPassword);
        $admin->setPassword($hashedPassword);
        
        $manager->persist($admin);
        $this->addReference('admin_user', $admin); // Référence pour d'autres fixtures si besoin

        // Clients standards
        $users = [];
        for ($i = 1; $i <= 8; $i++) {
            $user = new User();
            $plainPasswordClient = 'client123';
            $hashedPasswordClient = $this->passwordHasher->hashPassword($user, $plainPasswordClient);
            
            $user->setEmail('client'.$i.'@symhome.tn')
                 ->setPassword($hashedPasswordClient)
                 ->setNom($faker->lastName())
                 ->setPrenom($faker->firstName())
                 ->setTelephone($faker->phoneNumber())
                 ->setIsVerified($i !== 3) // Client 3 bloqué pour test modération
                 ->setCreatedAt(new \DateTimeImmutable('-'.rand(1, 12).' months'));
            $manager->persist($user);
            $users[] = $user;
        }

        // 3. Meubles
        $meubles = [];
        $prixBase = [150, 250, 400, 80, 120, 300];
        for ($i = 1; $i <= 15; $i++) {
            $m = new Meuble();
            $cat = $faker->randomElement($categories);
            $m->setNom($cat->getNom().' - '.$faker->word().rand(10,99))
              ->setSlug($faker->slug())
              ->setDescription($faker->paragraph(2))
              ->setPrix(number_format($faker->randomElement($prixBase) + rand(0,50), 2, '.', ''))
              ->setStock(rand(0, 25))
              ->setImage('uploads/meubles/placeholder.jpg')
              ->setCategorie($cat)
              ->setCreatedAt(new \DateTimeImmutable('-'.rand(1, 12).' months'));
            $manager->persist($m);
            $meubles[] = $m;
        }

        // 4. Commandes & Lignes (pour alimenter le dashboard)
        $statuts = [
            'en_attente_paiement',
            'en_cours_livraison',
            'complétée'
        ];
        for ($i = 1; $i <= 20; $i++) {
            $cmd = new Commande();
            $user = $faker->randomElement($users);
            $nbArticles = rand(1, 4);
            $total = 0;

            $cmd->setNumero('CMD-'.str_pad($i, 4, '0', STR_PAD_LEFT))
                ->setStatut($faker->randomElement($statuts))
                ->setUser($user)
                ->setAdresseLivraison($faker->address())
                ->setCreatedAt(new \DateTimeImmutable('-'.rand(0, 11).' months -'.rand(0, 28).' days'));

            for ($j = 0; $j < $nbArticles; $j++) {
                $meuble = $faker->randomElement($meubles);
                $qty = rand(1, 3);
                $prix = (float) $meuble->getPrix();
                $total += $prix * $qty;

                $ligne = new LigneCommande();
                $ligne->setCommande($cmd)->setMeuble($meuble)->setQuantite($qty)->setPrixUnitaire(number_format($prix, 2, '.', ''));
                $manager->persist($ligne);
                $cmd->addLigneCommande($ligne);
            }

            $cmd->setTotal(number_format($total, 2, '.', ''));
            $manager->persist($cmd);
        }

        $manager->flush();
    }
}
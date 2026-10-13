<?php

namespace App\DataFixtures;

use App\Entity\Company;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class CompanyFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $file = __DIR__ . '/../../data/companies.csv';

        $handle = fopen($file, 'r');

        if ($handle === false) {
            throw new \RuntimeException('Impossible d\'ouvrir le fichier companies.csv');
        }

        $headers = fgetcsv($handle, 0, ';');

        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            $company = new Company();

            $company->setName($row[1]);
            $company->setSiret($row[2]);
            $company->setDescription($row[3]);

            $manager->persist($company);
        }

        fclose($handle);

        $manager->flush();
    }
}

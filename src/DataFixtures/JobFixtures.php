<?php

namespace App\DataFixtures;

use App\Entity\Company;
use App\Entity\Job;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

class JobFixtures extends Fixture implements FixtureGroupInterface
{
    public static function getGroups(): array
    {
        return ['job'];
    }

    public function load(ObjectManager $manager): void
    {
        $companiesFile = __DIR__ . '/../../data/companies.csv';
        $jobsFile = __DIR__ . '/../../data/jobs.csv';

        $companiesHandle = fopen($companiesFile, 'r');
        $jobsHandle = fopen($jobsFile, 'r');

        if ($companiesHandle === false || $jobsHandle === false) {
            throw new \RuntimeException(
                'Impossible d’ouvrir les fichiers CSV.'
            );
        }

        // Construire une correspondance entre les IDs CSV et les SIRET.
        fgetcsv($companiesHandle, 0, ';');

        $companySirets = [];

        while (($row = fgetcsv($companiesHandle, 0, ';')) !== false) {
            if (count($row) < 4) {
                continue;
            }

            $companySirets[(int) $row[0]] = $row[2];
        }

        fclose($companiesHandle);

        // Lire les offres d'emploi.
        fgetcsv($jobsHandle, 0, ';');

        $companyRepository = $manager->getRepository(Company::class);

        while (($row = fgetcsv($jobsHandle, 0, ';')) !== false) {
            if (count($row) < 10) {
                throw new \RuntimeException(
                    'Une ligne du fichier jobs.csv est incomplète.'
                );
            }

            $companyId = (int) $row[9];
            $siret = $companySirets[$companyId] ?? null;

            if ($siret === null) {
                throw new \RuntimeException(
                    "Entreprise CSV introuvable : $companyId"
                );
            }

            $company = $companyRepository->findOneBy([
                'siret' => $siret,
            ]);

            if (!$company instanceof Company) {
                throw new \RuntimeException(
                    "Entreprise absente de la BDD : $siret"
                );
            }

            $job = new Job();

            $job->setTitle($row[1]);
            $job->setDescription($row[2]);
            $job->setSalary($this->convertSalary($row[3]));
            $job->setAddress($row[4]);
            $job->setSchedule($row[5]);
            $job->setType($row[6]);
            $job->setPostalCode((int) $row[7]);
            $job->setCity($row[8]);
            $job->setIdCompany($company);

            $manager->persist($job);
        }

        fclose($jobsHandle);

        $manager->flush();
    }

    private function convertSalary(string $salary): float
    {
        // Exemple : 38–45K € devient 41500.
        if (preg_match(
            '/(\d+)\s*[–—-]\s*(\d+)\s*K/i',
            $salary,
            $matches
        )) {
            return (
                ((float) $matches[1] + (float) $matches[2])
                / 2
            ) * 1000;
        }

        // Exemple : 40K € devient 40000.
        if (preg_match('/(\d+)\s*K/i', $salary, $matches)) {
            return (float) $matches[1] * 1000;
        }

        // Valeur technique temporaire pour les salaires textuels.
        return 0.0;
    }
}

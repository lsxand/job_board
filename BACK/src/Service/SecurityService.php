<?php

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

final class SecurityService
{
    private UserRepository $userRepository;
    private EntityManagerInterface $entityManager;
    public function __construct(
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ) {
        $this->userRepository = $userRepository;
        $this->entityManager = $entityManager;
    }

    public function registerUser(array $userData): bool
    {
        try {
            dd($userData);
            // Check if the user already exists
            if ($this->userRepository->findOneBy(['email' => $userData['email']])) {
                throw new \Exception('User with this email already exists.');
            }

            $user = new User();
            $user->setEmail($userData['email']);
            $user->setPassword(password_hash($userData['password'], PASSWORD_BCRYPT));
            $user->setFirstname($userData['firstname']);
            $user->setLastname($userData['lastname']);
            $user->setPhone($userData['phone'] ?? null);
            $user->setAddress($userData['address'] ?? null);
            $user->setPostalCode($userData['postal_code']);
            $user->setCity($userData['city']);
            $user->setGraduate($userData['graduate'] ?? null);

            $this->userRepository->registerUser($user);
            return true;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

}

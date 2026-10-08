<?php

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;

final class SecurityService
{
    private UserRepository $userRepository;
    public function __construct(
        UserRepository $userRepository,
        EntityManagerInterface $em
        )
    {
        $this->userRepository = $userRepository;
    }

    public function registerUser(array $userData): void
    {
        try {
            // Check if the user already exists
            if ($this->userRepository->findOneBy(['email' => $userData['email']])) {
                throw new \Exception('User with this email already exists.');
            }
            $this->userRepository->registerUser($userData);
            return;
        } catch (\Throwable $th) {
            //throw $th;
        }
    }

}

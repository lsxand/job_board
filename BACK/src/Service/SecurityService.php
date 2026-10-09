<?php


namespace App\Service;


use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecurityService
{
    private UserRepository $userRepository;
    private UserPasswordHasherInterface $passwordHasher;
    public function __construct(
        UserRepository $userRepository,
        UserPasswordHasherInterface $passwordHasher
    ) {
        $this->userRepository = $userRepository;
        $this->passwordHasher = $passwordHasher;
    }

    public function registerUser($formData): bool
    {
        try {
            // Check if the user already exists
            if ($this->userRepository->findOneBy(['email' => $formData['email']])) {
                throw new \Exception('User with this email already exists.');
            }

            $user = new User();
            $user->setEmail($formData['email']);
            $user->setPassword($this->passwordHasher->hashPassword($user, $formData['password']));
            $user->setFirstname($formData['firstname']);
            $user->setLastname($formData['lastname']);
            $user->setPhone($formData['phone'] ?? null);
            $user->setAddress($formData['address'] ?? null);
            $user->setPostalCode($formData['postal_code']);
            $user->setCity($formData['city']);
            $user->setGraduate($formData['graduate'] ?? null);
            $user->setRoles(["ROLE_USER"]);

            $this->userRepository->registerUser($user);
            return true;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function loginUser(array $formData): ?User
    {
        $user = $this->userRepository->findOneBy(['email' => $formData["email"]]);

        if (!$user) {
            return null;
        }

        if ($this->passwordHasher->isPasswordValid($user, $formData["password"])) {
            return $user;
        }
        return null;
    }

}

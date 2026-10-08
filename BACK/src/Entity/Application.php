<?php

namespace App\Entity;

use App\Repository\ApplicationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ApplicationRepository::class)]
class Application
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'applications')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Applicant $id_applicant = null;

    #[ORM\ManyToOne(inversedBy: 'applications')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Job $id_job = null;

    #[ORM\OneToOne(cascade: ['persist', 'remove'])]
    private ?Chat $id_chat = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

        return $this;
    }

    public function getIdApplicant(): ?Applicant
    {
        return $this->id_applicant;
    }

    public function setIdApplicant(?Applicant $id_applicant): static
    {
        $this->id_applicant = $id_applicant;

        return $this;
    }

    public function getIdJob(): ?Job
    {
        return $this->id_job;
    }

    public function setIdJob(?Job $id_job): static
    {
        $this->id_job = $id_job;

        return $this;
    }

    public function getIdChat(): ?Chat
    {
        return $this->id_chat;
    }

    public function setIdChat(?Chat $id_chat): static
    {
        $this->id_chat = $id_chat;

        return $this;
    }
}

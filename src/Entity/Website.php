<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\WebsiteRepository;
use App\State\WebsiteDeleteProcessor;
use App\State\WebsiteProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    operations: [
        new Get(),
        new Post(
            uriTemplate: '/websites',
            deserialize: false,
            processor: WebsiteProcessor::class,
            security: 'is_granted("ROLE_ADMIN")'
        ),
        new Post(
            uriTemplate: '/websites/{id}',
            security: 'is_granted("ROLE_ADMIN")',
            deserialize: false,
            processor: WebsiteProcessor::class
        ),
        new GetCollection(),
        new Put(
            security: 'is_granted("ROLE_ADMIN")',
            deserialize: false,
            input: false,
            processor: WebsiteProcessor::class
        ),
        new Patch(
            security: 'is_granted("ROLE_ADMIN")',
            deserialize: false,
            input: false,
            processor: WebsiteProcessor::class
        ),
        new Delete(
            security: 'is_granted("ROLE_ADMIN")',
            processor: WebsiteDeleteProcessor::class
        )
    ],
    normalizationContext: ['groups' => ['websites_read']],
    denormalizationContext: ['groups' => ['websites_write']],
    order: ['createdAt' => 'DESC']
)]
#[ORM\Entity(repositoryClass: WebsiteRepository::class)]
class Website
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['websites_read'])]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Groups(['websites_read', 'websites_write'])]
    #[Assert\NotBlank(message:"Ce champ est obligatoire !")]
    #[Assert\Length(min: 2, max: 150, maxMessage:"Veuillez ne pas dépasser 150 caractères")]
    private ?string $title = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups(['websites_read', 'websites_write'])]
    #[Assert\NotBlank(message:"Ce champ est obligatoire !")]
    #[Assert\Length(min: 20, max: 1000, minMessage:'La descritpion doit faire au moins 20 caractères', maxMessage:"La description doit faire max 1000 caractères")]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    #[Groups(['websites_read', 'websites_write'])]
    #[Assert\NotBlank(message:"Ce champ est obligatoire !")]
    #[Assert\Type(\DateTimeInterface::class, message:"La date doit avoir le bon format")]
    private ?\DateTime $createdAt = null;

    #[ORM\Column(length: 255)]
    #[Groups(['websites_read'])]
    private ?string $cover = null;

    #[ORM\Column(length: 255)]
    #[Groups(['websites_read', 'websites_write'])]
    #[Assert\NotBlank(message:"Ce champ est obligatoire !")]
    #[Assert\Url(message:"Veuillez entrer une Url valide !")]
    #[Assert\Length(max: 255, maxMessage:"Ne pas dépasser les 255 caractères")]
    private ?string $url = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['websites_read', 'websites_write'])]
    #[Assert\NotBlank(message:"Ce champ est obligatoire !")]
    #[Assert\Url(message:"Veuillez entrer une Url valide !")]
    #[Assert\Length(max: 255, maxMessage:"Ne pas dépasser les 255 caractères")]
    private ?string $githubUrl = null;

    /**
     * @var Collection<int, Tools>
     */
    #[ORM\ManyToMany(targetEntity: Tools::class, inversedBy: 'websites')]
    #[Groups(['websites_read', 'websites_write'])]
    private Collection $tools;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['websites_read', 'websites_write'])]
    #[Assert\Url(message:"Veuillez entrer une Url valide !")]
    #[Assert\Length(max: 255, maxMessage:"Ne pas dépasser les 255 caractères")]
    private ?string $figmaUrl = null;

    #[Assert\File(
        maxSize: "5M",
        mimeTypes: ["image/jpeg", "image/png", "image/webp"],
        mimeTypesMessage:"Format invalide"
    )]
    #[Groups(['websites_write'])]
    private ?UploadedFile $coverFile = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['websites_read'])]
    private ?string $thumbnail = null;

    public function __construct()
    {
        $this->tools = new ArrayCollection();
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = $title;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getCover(): ?string
    {
        return $this->cover;
    }

    public function setCover(string $cover): static
    {
        $this->cover = $cover;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function getGithubUrl(): ?string
    {
        return $this->githubUrl;
    }

    public function setGithubUrl(?string $githubUrl): static
    {
        $this->githubUrl = $githubUrl;

        return $this;
    }

    /**
     * @return Collection<int, Tools>
     */
    public function getTools(): Collection
    {
        return $this->tools;
    }

    public function addTool(Tools $tool): static
    {
        if (!$this->tools->contains($tool)) {
            $this->tools->add($tool);
        }

        return $this;
    }

    public function removeTool(Tools $tool): static
    {
        $this->tools->removeElement($tool);

        return $this;
    }

    public function getFigmaUrl(): ?string
    {
        return $this->figmaUrl;
    }

    public function setFigmaUrl(?string $figmaUrl): static
    {
        $this->figmaUrl = $figmaUrl;

        return $this;
    }

    public function getCoverFile(): ?UploadedFile
    {
        return $this->coverFile;
    }

    public function setCoverFile(?UploadedFile $file): self
    {
        $this->coverFile = $file;
        
        return $this;
    }

    public function getThumbnail(): ?string
    {
        return $this->thumbnail;
    }

    public function setThumbnail(?string $thumbnail): static
    {
        $this->thumbnail = $thumbnail;

        return $this;
    }
}

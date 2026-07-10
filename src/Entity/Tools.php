<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Put;
use App\Repository\ToolsRepository;
use App\State\ToolDeleteProcessor;
use App\State\ToolProcessor;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[ApiResource(
    operations: [
        new Get(),
        new Post(
            uriTemplate: '/tools',
            deserialize: false,
            processor: ToolProcessor::class,
            security: 'is_granted("ROLE_ADMIN")'
        ),
        new Post(
            uriTemplate: '/tools/{id}',
            deserialize: false,
            processor: ToolProcessor::class,
            security: 'is_granted("ROLE_ADMIN")'
        ),
        new GetCollection(),
        new Put(
            security: 'is_granted("ROLE_ADMIN")',
            deserialize: false,
            input: false,
            processor: ToolProcessor::class
        ),
        new Patch(
            security: 'is_granted("ROLE_ADMIN")',
            deserialize: false,
            input: false,
            processor: ToolProcessor::class
        ),
        new Delete(
            security: 'is_granted("ROLE_ADMIN")',
            processor: ToolDeleteProcessor::class
        )
    ],
    normalizationContext: ['groups' => ['tools_read']],
    denormalizationContext: ['groups' => ['tools_write']]
)]
#[ORM\Entity(repositoryClass: ToolsRepository::class)]
class Tools
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['tools_read', 'websites_read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['tools_read', 'websites_read', 'tools_write'])]
    #[Assert\NotBlank(message:"Ce champ est obligatoire")]
    #[Assert\Length(min: 2, minMessage:"Veuillez entrer au moins 2 caractères !", max: 255, maxMessage:"Ne dépassez pas les 255 caractères !")]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    #[Groups(['tools_read', 'websites_read'])]
    private ?string $imageUrl = null;

    #[Assert\File(
        maxSize: "5M",
        mimeTypes: ["image/jpeg", "image/png", "image/webp"],
        mimeTypesMessage:"Format invalide"
    )]
    #[Groups(['tools_write'])]
    private ?UploadedFile $imageFile = null;

    /**
     * @var Collection<int, Website>
     */
    #[ORM\ManyToMany(targetEntity: Website::class, mappedBy: 'tools')]
    private Collection $websites;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['tools_read', 'websites_read'])]
    private ?string $thumbnail = null;

    public function __construct()
    {
        $this->websites = new ArrayCollection();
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function setImageUrl(string $imageUrl): static
    {
        $this->imageUrl = $imageUrl;

        return $this;
    }

    /**
     * @return Collection<int, Website>
     */
    public function getWebsites(): Collection
    {
        return $this->websites;
    }

    public function addWebsite(Website $website): static
    {
        if (!$this->websites->contains($website)) {
            $this->websites->add($website);
            $website->addTool($this);
        }

        return $this;
    }

    public function removeWebsite(Website $website): static
    {
        if ($this->websites->removeElement($website)) {
            $website->removeTool($this);
        }

        return $this;
    }

    public function getImageFile(): ?UploadedFile
    {
        return $this->imageFile;
    }

    public function setImageFile(?UploadedFile $file): self
    {
        $this->imageFile = $file;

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

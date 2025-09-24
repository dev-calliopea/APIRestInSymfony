<?php

namespace App\Entity;

use App\Enum\UserRole;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface,PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255,unique:true)]
    private ?string $username = null;

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $role = UserRole::ROLE_USER;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $creation_date = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $updated_date = null;

    /**
     * @var Collection<int, Address>
     */
    #[ORM\OneToMany(targetEntity: Address::class, mappedBy: 'user', cascade: ['remove'])]
    private Collection $addresses;

    /**
     * @var Collection<int, UserWishlist>
     */
    #[ORM\OneToMany(targetEntity: UserWishlist::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $userWishlists;


    public function __construct()
    {
        $this->addresses = new ArrayCollection();
        $this->updated_date = new \DateTimeImmutable();
        $this->userWishlists = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getRoles(): array
    {
        return [$this->role];
    }

    public function eraseCredentials() : void
    {
        // Do nothing
    }

    public function getUserIdentifier(): string
    {
        return $this->username;
    }

    public function getCreationDate(): ?\DateTimeInterface
    {
        return $this->creation_date;
    }

    #[ORM\PrePersist]
    public function setCreationDate(): void
    {
        $this->creation_date = new \DateTimeImmutable();
    }

    public function getUpdatedDate(): ?\DateTimeInterface
    {
        return $this->updated_date;
    }

    #[ORM\PreUpdate]
    public function setUpdatedDate(): void
    {
        $this->updated_date = new \DateTimeImmutable();
    }

    /**
     * @return Collection<int, Address>
     */
    public function getAddresses(): Collection
    {
        return $this->addresses;
    }

    public function addAddress(Address $address): static
    {
        if (!$this->addresses->contains($address)) {
            $this->addresses->add($address);
            $address->setUser($this);
        }

        return $this;
    }

    public function removeAddress(Address $address): static
    {
        if ($this->addresses->removeElement($address)) {
            // set the owning side to null (unless already changed)
            if ($address->getUser() === $this) {
                $address->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, UserWishlist>
     */
    public function getUserWishlists(): Collection
    {
        return $this->userWishlists;
    }

    public function addUserWishlist(UserWishlist $userWishlist): static
    {
        if (!$this->userWishlists->contains($userWishlist)) {
            $this->userWishlists->add($userWishlist);
            $userWishlist->setUser($this);
        }

        return $this;
    }

    public function removeUserWishlist(UserWishlist $userWishlist): static
    {
        if ($this->userWishlists->removeElement($userWishlist)) {
            // set the owning side to null (unless already changed)
            if ($userWishlist->getUser() === $this) {
                $userWishlist->setUser(null);
            }
        }

        return $this;
    }   
}

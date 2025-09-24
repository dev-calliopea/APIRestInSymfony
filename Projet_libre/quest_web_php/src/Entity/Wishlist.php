<?php

namespace App\Entity;

use App\Repository\WishlistRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WishlistRepository::class)]
class Wishlist
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $status = null;

    /**
     * @var Collection<int, Wish>
     */
    #[ORM\OneToMany(targetEntity: Wish::class, mappedBy: 'wishlist', orphanRemoval: true)]
    private Collection $wishes;

    /**
     * @var Collection<int, UserWishlist>
     */
    #[ORM\OneToMany(targetEntity: UserWishlist::class, mappedBy: 'wishlist', orphanRemoval: true)]
    private Collection $userWishlists;

    public function __construct()
    {
        $this->wishes = new ArrayCollection();
        $this->userWishlists = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    /**
     * @return Collection<int, Wish>
     */
    public function getWishes(): Collection
    {
        return $this->wishes;
    }

    public function addWish(Wish $wish): static
    {
        if (!$this->wishes->contains($wish)) {
            $this->wishes->add($wish);
            $wish->setWishlist($this);
        }

        return $this;
    }

    public function removeWish(Wish $wish): static
    {
        if ($this->wishes->removeElement($wish)) {
            // set the owning side to null (unless already changed)
            if ($wish->getWishlist() === $this) {
                $wish->setWishlist(null);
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
            $userWishlist->setWishlist($this);
        }

        return $this;
    }

    public function removeUserWishlist(UserWishlist $userWishlist): static
    {
        if ($this->userWishlists->removeElement($userWishlist)) {
            // set the owning side to null (unless already changed)
            if ($userWishlist->getWishlist() === $this) {
                $userWishlist->setWishlist(null);
            }
        }

        return $this;
    }
}

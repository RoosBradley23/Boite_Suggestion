<?php

namespace App\Entity;

use App\Traits\UserTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\UserRepository;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`users`')]
#[UniqueEntity(fields: ['email'], message: 'There is already an account with this email')]
class User extends BaseEntity implements UserInterface, PasswordAuthenticatedUserInterface
{
    use UserTrait;
    
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $email = null;

    #[ORM\Column]
    public array $roles = [];

    #[ORM\Column(nullable: true)]
    private ?bool $defaultPasswordUsed = null;

    #[ORM\Column(nullable: true)]
    private ?bool $hasTwoFactorAuth = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $lastActivity = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $credentialsExpireAt = null;

    #[ORM\Column(nullable: true)]
    private ?bool $enabled = null;

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 10, nullable: true)]
    private ?string $code2FA = null;

    #[ORM\Column(length: 255, unique: true)]
    private ?string $username = null;

    #[ORM\ManyToOne(inversedBy: 'users', targetEntity: Profil::class)]
    private ?Profil $profil = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Permission::class)]
    public Collection $permissions;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $passwordUpdatedAt = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: Administrateur::class, cascade: ['persist', 'remove'])]
    private ?Administrateur $administrateur = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Token::class)]
    public Collection $tokens;

    #[ORM\Column]
    private bool $isVerified = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function hasRole($role)
    {
        if(in_array($role, $this->getRoles())){
            return true;
        }else{
            return false;
        }
    }

    public function grantAllAccessToUser(): bool
    {
        if($this->hasRole('SUPER_ADMIN')){
            return true;
        }else{
            return false;
        }
    }

    public function __construct(){ 
        parent::__construct();
        $this->enabled = true;
        $this->credentialsExpireAt = $this->newDateForPasswordExpiration();
        $this->defaultPasswordUsed = false;
        $this->roles = ["ROLE_USER"];
        $this->permissions = new ArrayCollection();
        $this->tokens = new ArrayCollection();
    }

    public function isExpired(){
        if (null !== $this->credentialsExpireAt && $this->credentialsExpireAt->getTimestamp() < time()) {
            return true;
        }
        return false; 
    }

    public function infos(){
        $infos = [];
        $infos['email'] = $this->getEmail();
        $infos['username'] = $this->getUsername();
        $infos['profil'] = $this->getProfil()->getLibelle();
        $infos['nom'] = $this->getUsername();
        if($this->getAdministrateur() != null){
            $infos['nom'] = $this->getAdministrateur()->getNom(); 
        }
        return $infos;
    }

    public function toStringEnabled(){
        if($this->enabled == true){
            echo "<span class='badge bg-success-subtle text-success'>ACTIF</span>";
        }else{
            echo "<span class='badge bg-danger-subtle text-danger'>INACTIF</span>";
        }
    }

    public function isDeleted(){
        return false;
    }

    public function isDefaultPasswordUsed(): ?bool
    {
        return $this->defaultPasswordUsed;
    }

    public function setDefaultPasswordUsed(?bool $defaultPasswordUsed): static
    {
        $this->defaultPasswordUsed = $defaultPasswordUsed;

        return $this;
    }

    public function isHasTwoFactorAuth(): ?bool
    {
        return $this->hasTwoFactorAuth;
    }

    public function setHasTwoFactorAuth(?bool $hasTwoFactorAuth): static
    {
        $this->hasTwoFactorAuth = $hasTwoFactorAuth;

        return $this;
    }

    public function getLastActivity(): ?\DateTimeInterface
    {
        return $this->lastActivity;
    }

    public function setLastActivity(?\DateTimeInterface $lastActivity): static
    {
        $this->lastActivity = $lastActivity;

        return $this;
    }

    public function getCredentialsExpireAt(): ?\DateTimeInterface
    {
        return $this->credentialsExpireAt;
    }

    public function setCredentialsExpireAt(?\DateTimeInterface $credentialsExpireAt): static
    {
        $this->credentialsExpireAt = $credentialsExpireAt;

        return $this;
    }

    public function isEnabled(): ?bool
    {
        return $this->enabled;
    }

    public function setEnabled(?bool $enabled): static
    {
        $this->enabled = $enabled;

        return $this;
    }

    public function getCode2FA(): ?string
    {
        return $this->code2FA;
    }

    public function setCode2FA(?string $code2FA): static
    {
        $this->code2FA = $code2FA;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(?string $username): static
    {
        $this->username = $username;

        return $this;
    }

    public function getProfil(): ?Profil
    {
        return $this->profil;
    }

    public function setProfil(?Profil $profil): static
    {
        $this->profil = $profil;

        return $this;
    }

    /**
     * @return Collection<int, Permission>
     */
    public function getPermissions(): Collection
    {
        return $this->permissions;
    }

    public function addPermission(Permission $permission): static
    {
        if (!$this->permissions->contains($permission)) {
            $this->permissions->add($permission);
            $permission->setUser($this);
        }

        return $this;
    }

    public function removePermission(Permission $permission): static
    {
        if ($this->permissions->removeElement($permission)) {
            // set the owning side to null (unless already changed)
            if ($permission->getUser() === $this) {
                $permission->setUser(null);
            }
        }

        return $this;
    }

    public function getPasswordUpdatedAt(): ?\DateTimeInterface
    {
        return $this->passwordUpdatedAt;
    }

    public function setPasswordUpdatedAt(?\DateTimeInterface $passwordUpdatedAt): static
    {
        $this->passwordUpdatedAt = $passwordUpdatedAt;

        return $this;
    }

    /**
     * @return Collection<int, Token>
     */
    public function getTokens(): Collection
    {
        return $this->tokens;
    }

    public function addToken(Token $token): static
    {
        if (!$this->tokens->contains($token)) {
            $this->tokens->add($token);
            $token->setUser($this);
        }

        return $this;
    }

    public function removeToken(Token $token): static
    {
        if ($this->tokens->removeElement($token)) {
            // set the owning side to null (unless already changed)
            if ($token->getUser() === $this) {
                $token->setUser(null);
            }
        }

        return $this;
    }

    public function getDefaultPasswordUsed(): ?string
    {
        return $this->defaultPasswordUsed;
    }

    public function getHasTwoFactorAuth(): ?string
    {
        return $this->hasTwoFactorAuth;
    }

    public function getEnabled(): ?string
    {
        return $this->enabled;
    }

    public function getAdministrateur(): ?Administrateur
    {
        return $this->administrateur;
    }

    public function setAdministrateur(?Administrateur $administrateur): static
    {
        // unset the owning side of the relation if necessary
        if ($administrateur === null && $this->administrateur !== null) {
            $this->administrateur->setUser(null);
        }

        // set the owning side of the relation if necessary
        if ($administrateur !== null && $administrateur->getUser() !== $this) {
            $administrateur->setUser($this);
        }

        $this->administrateur = $administrateur;

        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

}

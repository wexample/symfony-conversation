<?php

namespace Wexample\SymfonyConversation\Entity;

use DateTimeInterface;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\Pseudocode\Attribute\PseudocodeExport;
use Wexample\SymfonyConversation\Repository\UserParticipantRepository;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;

/**
 * A person of the application taking part in a conversation, once at most in
 * each (ConversationService::join: the conversation lives in the root's
 * table, no constraint of this one's can hold the pair). Archived, the
 * conversation is out of their tabs — theirs alone: the others keep it, and
 * nothing of it is deleted.
 */
#[PseudocodeExport(inherited: true)]
#[ORM\Entity(repositoryClass: UserParticipantRepository::class)]
#[ORM\Table(name: 'conversation_user_participant')]
class UserConversationParticipant extends ConversationParticipant
{
    #[ORM\ManyToOne(targetEntity: UserEntityInterface::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    protected UserEntityInterface $user;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    protected ?DateTimeInterface $dateArchived = null;

    public function __construct(Conversation $conversation, UserEntityInterface $user)
    {
        $this->user = $user;

        parent::__construct($conversation);
    }

    public function getUser(): UserEntityInterface
    {
        return $this->user;
    }

    public function isArchived(): bool
    {
        return null !== $this->dateArchived;
    }

    public function archive(): static
    {
        $this->dateArchived = new \DateTime();

        return $this;
    }

    public function getLabel(): string
    {
        return method_exists($this->user, 'getDisplayName')
            ? $this->user->getDisplayName()
            : (string) $this->user->getId();
    }
}

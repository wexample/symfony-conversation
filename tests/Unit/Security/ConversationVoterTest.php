<?php

declare(strict_types=1);

namespace Wexample\SymfonyConversation\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Wexample\SymfonyConversation\Entity\Conversation;
use Wexample\SymfonyConversation\Entity\UserConversationParticipant;
use Wexample\SymfonyConversation\Repository\UserParticipantRepository;
use Wexample\SymfonyConversation\Security\Voter\ConversationVoter;
use Wexample\SymfonyConversation\Tests\Unit\TestUser;

class ConversationVoterTest extends TestCase
{
    public function testAConversationIsItsParticipantsAndNobodyElses(): void
    {
        $conversation = new Conversation();
        $participant = new TestUser();
        $stranger = new TestUser();

        $participants = $this->createStub(UserParticipantRepository::class);
        $participants->method('findOneByConversationAndUser')->willReturnCallback(
            fn (Conversation $asked, TestUser $user) => $user === $participant
                ? new UserConversationParticipant($asked, $user)
                : null
        );

        // Built as the security layer builds it: the class has to load against
        // the Voter it extends, whatever the Symfony installed.
        $voter = new ConversationVoter($participants);

        self::assertSame(
            VoterInterface::ACCESS_GRANTED,
            $voter->vote(new UsernamePasswordToken($participant, 'main', ['ROLE_USER']), $conversation, [ConversationVoter::VIEW])
        );
        self::assertSame(
            VoterInterface::ACCESS_DENIED,
            $voter->vote(new UsernamePasswordToken($stranger, 'main', ['ROLE_USER']), $conversation, [ConversationVoter::VIEW])
        );
    }

    public function testWhatIsNotAConversationIsNotItsToJudge(): void
    {
        $voter = new ConversationVoter($this->createStub(UserParticipantRepository::class));

        self::assertSame(
            VoterInterface::ACCESS_ABSTAIN,
            $voter->vote(new UsernamePasswordToken(new TestUser(), 'main', ['ROLE_USER']), new TestUser(), [ConversationVoter::VIEW])
        );
    }
}

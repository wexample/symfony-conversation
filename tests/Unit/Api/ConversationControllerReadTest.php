<?php

declare(strict_types=1);

namespace Wexample\SymfonyConversation\Tests\Unit\Api;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Wexample\SymfonyApi\Api\Class\ApiResponse;
use Wexample\SymfonyConversation\Api\Controller\ConversationController;
use Wexample\SymfonyConversation\Entity\Conversation;
use Wexample\SymfonyConversation\Entity\UserConversationParticipant;
use Wexample\SymfonyConversation\Repository\ConversationRepository;
use Wexample\SymfonyConversation\Repository\MessageRepository;
use Wexample\SymfonyConversation\Repository\UserParticipantRepository;
use Wexample\SymfonyConversation\Service\ConversationService;
use Wexample\SymfonyConversation\Service\ConversationUnreadService;
use Wexample\SymfonyConversation\Tests\Unit\TestUser;
use Wexample\SymfonyLive\Service\LivePublisherService;

/** What reading a conversation keeps, by who reads it. */
class ConversationControllerReadTest extends TestCase
{
    public function testAPersonTakingPartHasItsReadingKept(): void
    {
        $user = new TestUser();
        $participant = new UserConversationParticipant(new Conversation(), $user);

        $this->assertSame(200, $this->read($user, $participant, kept: true)->getStatus());
        $this->assertNotNull($participant->getDateLastRead());
    }

    public function testAReaderTakingNoPartReadsWithNothingKept(): void
    {
        $this->assertSame(200, $this->read(new TestUser(), null, kept: false)->getStatus());
    }

    public function testNobodySignedInReadsWithNothingKept(): void
    {
        $this->assertSame(200, $this->read(null, null, kept: false)->getStatus());
    }

    private function read(?TestUser $user, ?UserConversationParticipant $participant, bool $kept): ApiResponse
    {
        $conversation = new Conversation();
        $conversations = $this->createStub(ConversationRepository::class);
        $conversations->method('find')->willReturn($conversation);
        $participants = $this->createStub(UserParticipantRepository::class);
        $participants->method('findOneByConversationAndUser')->willReturn($participant);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($kept ? $this->once() : $this->never())->method('flush');

        $tokenStorage = new TokenStorage();
        if ($user) {
            $tokenStorage->setToken(new UsernamePasswordToken($user, 'main'));
        }

        // The application lets everybody read.
        $checker = $this->createStub(AuthorizationCheckerInterface::class);
        $checker->method('isGranted')->willReturn(true);

        $container = new Container();
        $container->set('security.token_storage', $tokenStorage);
        $container->set('security.authorization_checker', $checker);

        $controller = new ConversationController();
        $controller->setContainer($container);

        return $controller->read(
            (string) $conversation->getId(),
            $conversations,
            $participants,
            new ConversationService($entityManager, $participants, new ConversationUnreadService(
                $this->createStub(MessageRepository::class),
                $this->createStub(LivePublisherService::class),
            )),
        );
    }
}

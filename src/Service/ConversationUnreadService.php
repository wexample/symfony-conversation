<?php

namespace Wexample\SymfonyConversation\Service;

use Wexample\SymfonyConversation\Repository\MessageRepository;
use Wexample\SymfonyHelpers\Entity\Interfaces\UserEntityInterface;
use Wexample\SymfonyLive\Enum\LiveTopicAction;
use Wexample\SymfonyLive\Helper\LiveTopicHelper;
use Wexample\SymfonyLive\Service\LivePublisherService;

/**
 * How many lines wait for a person, over all their conversations, and the
 * saying of it as it changes — a line written to them, a conversation read.
 *
 * Where the dot on a page's icon shows them: a line a person wrote, in
 * every tab; an agent's answer, in the tab that asked it alone — the one it
 * acts in (`tab`) — (`everywhere`, `tabs`, by tab).
 *
 * Said on the person's own topic and not on a conversation's: whoever shows
 * the count — a pill on the way to the conversations — has none of them
 * open. Heard where the application opens its accounts to subscription
 * (`#[LiveEntity]` on its user, a voter letting each follow their own);
 * said to nobody elsewhere.
 */
final readonly class ConversationUnreadService
{
    final public const string EVENT_UNREAD = 'conversation-unread';

    public function __construct(
        private MessageRepository $messages,
        private LivePublisherService $publisher,
    ) {
    }

    public function countFor(UserEntityInterface $user): int
    {
        return $this->messages->countUnreadForUser($user);
    }

    /**
     * The lines waiting, by where they show: those of every tab
     * (`everywhere`), those of one tab alone (`tabs`, by its id).
     *
     * @return array{everywhere: int, tabs: object}
     */
    public function byTabFor(UserEntityInterface $user): array
    {
        $byTab = $this->messages->countUnreadByTabForUser($user);
        $everywhere = $byTab[''] ?? 0;
        unset($byTab['']);

        return ['everywhere' => $everywhere, 'tabs' => (object) $byTab];
    }

    /**
     * Said as it changes: the total, conversation by conversation those
     * with something waiting (`conversations`, by id) — what marks each tab
     * of the conversations —, and by browser tab (byTabFor) — what lights
     * the dot of each.
     */
    public function publishFor(UserEntityInterface $user): void
    {
        $conversations = $this->messages->countUnreadByConversationForUser($user);

        $this->publisher->publishEvent(
            LiveTopicHelper::entity($user, LiveTopicAction::EVENT),
            self::EVENT_UNREAD,
            ['unread' => array_sum($conversations), 'conversations' => (object) $conversations] + $this->byTabFor($user)
        );
    }
}

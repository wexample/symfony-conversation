<?php

namespace Wexample\SymfonyConversation\Event;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\EventDispatcher\Event;
use Wexample\SymfonyConversation\Entity\ConversationMessage;

/**
 * Said once a line has been written, for whoever answers it: an engine for an
 * agent taking part, a notification for the people it names. The package
 * writes the line and stops there.
 *
 * The files sent with it go with it (`files`), for the time of the request
 * alone: the line keeps their description, whoever answers keeps the files —
 * an engine sending them on —, or nobody.
 */
class MessageCreatedEvent extends Event
{
    /**
     * @param list<UploadedFile> $files
     */
    public function __construct(
        public readonly ConversationMessage $message,
        public readonly array $files = [],
    ) {
    }
}

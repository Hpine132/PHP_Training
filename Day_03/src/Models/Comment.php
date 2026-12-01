<?php

declare(strict_types=1);

namespace App\Models;

use App\Exceptions\InvalidTicketDataException;

final class Comment
{
    private string $id;
    private string $content;
    private string $authorId;
    private string $ticketId;

    public function __construct(string $id, string $content, string $authorId, string $ticketId)
    {
        $id = trim($id);
        $content = trim($content);
        $authorId = trim($authorId);
        $ticketId = trim($ticketId);

        if ($id === '') {
            throw InvalidTicketDataException::emptyField('comment ID');
        }
        if ($content === '') {
            throw InvalidTicketDataException::emptyField('comment content');
        }
        if ($authorId === '') {
            throw InvalidTicketDataException::emptyField('comment authorId');
        }
        if ($ticketId === '') {
            throw InvalidTicketDataException::emptyField('comment ticketId');
        }

        $this->id = $id;
        $this->content = $content;
        $this->authorId = $authorId;
        $this->ticketId = $ticketId;
    }

    public function getId(): string
    {
        return $this->id;
    }
    public function getContent(): string
    {
        return $this->content;
    }
    public function getAuthorId(): string
    {
        return $this->authorId;
    }
    public function getTicketId(): string
    {
        return $this->ticketId;
    }

}

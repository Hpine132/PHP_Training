<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Status;

final class Comment
{
    private string $id;
    private string $content;
    private string $authorId;
    private string $ticketId;

    public function __construct(string $id, string $content, string $authorId, string $ticketId)
    {
        $this->id = trim($id);
        $this->content = trim($content);
        $this->authorId = trim($authorId);
        $this->ticketId = trim($ticketId);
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

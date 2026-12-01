<?php

declare(strict_types=1);
namespace App\Models;
final class Department {
    private string $id;
    private string $name;

    public function __construct(string $id, string $name)
    {
        $this->id = trim($id);
        $this->name = trim($name);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }
}
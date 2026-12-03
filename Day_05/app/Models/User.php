<?php

declare(strict_types=1);
namespace App\Models;
final class User {
    private string $id;
    private string $name;
    private string $departmentId;

    public function __construct(string $id, string $name, string $departmentId = '')
    {
        $this->id = trim($id);
        $this->name = trim($name);
        $this->departmentId = trim($departmentId);
    }
    public function getId(): string
    {
        return $this->id;
    }
    public function getName(): string
    {
        return $this->name;
    }
    public function getDepartmentId(): string
    {
        return $this->departmentId;
    }
}
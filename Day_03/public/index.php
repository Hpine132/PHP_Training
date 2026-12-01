<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use App\Interfaces\NotificationServiceInterface;
use App\Interfaces\TicketRepositoryInterface;
use App\Repositories\InMemoryTicketRepository;
use App\Services\ConsoleNotificationService;
use App\Services\TicketService;
use DI\ContainerBuilder;

$builder = new ContainerBuilder();
$builder->addDefinitions([
    TicketRepositoryInterface::class => \DI\autowire(InMemoryTicketRepository::class),
    NotificationServiceInterface::class => \DI\autowire(ConsoleNotificationService::class),
]);

$container = $builder->build();
$ticketService = $container->get(TicketService::class);
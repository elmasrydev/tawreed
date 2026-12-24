<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class LogAdminSession
{
    public function __construct(private ActivityLogger $logger) {}

    public function handleLogin(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->logger->log('login', admin: $event->user);
        }
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user instanceof User) {
            $this->logger->log('logout', admin: $event->user);
        }
    }
}

<?php

namespace BoxPHP\Event;

class EventDispatcher
{
    private array $listeners = [];

    public function emit(string $event, array $data = []): void
    {
        if (isset($this->listeners[$event])) {
            foreach ($this->listeners[$event] as $listener) {
                call_user_func($listener, $data);
            }
        }
    }

    public function listen(string $event, callable $listener): void
    {
        $this->listeners[$event][] = $listener;
    }
}

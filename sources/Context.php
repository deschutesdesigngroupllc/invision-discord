<?php

namespace IPS\discord;

use Closure;

class Context
{
    protected static ?Context $instance = null;

    private ?string $context = null;

    public static function i(): static
    {
        if (static::$instance === null) {
            $classname = get_called_class();
            static::$instance = new $classname;
        }

        return static::$instance;
    }

    public function process(string $context, Closure $handler)
    {
        $this->setContext($context);

        return value($handler, $this);
    }

    public function getContext(): ?string
    {
        return $this->context;
    }

    public function setContext(string $context): static
    {
        $this->context = $context;

        return $this;
    }
}

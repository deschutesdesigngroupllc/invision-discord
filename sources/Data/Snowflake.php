<?php

namespace IPS\discord\Data;

use Illuminate\Support\Carbon;

class Snowflake
{
    protected ?int $id = null;

    protected static int $DISCORD_EPOCH = 1420070400000;

    public function __construct(
        protected string|int $timestamp,
        protected string|int $workedId,
        protected string|int $processId,
        protected string|int $increment
    ) {
        //
    }

    public static function fromId(int $id): Snowflake
    {
        $timestamp = ($id >> 22) + self::$DISCORD_EPOCH;

        return tap(new Snowflake(
            timestamp: (int) ($timestamp / 1000),
            workedId: ($id >> 17) & 0x1F,
            processId: ($id >> 12) & 0x1F,
            increment: $id & 0xFFF
        ), function (Snowflake $snowflake) use ($id) {
            $snowflake->setId($id);
        });
    }

    public function setId(string|int $snowflake): Snowflake
    {
        $this->id = (int) $snowflake;

        return $this;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function getDate(): Carbon
    {
        return Carbon::parse($this->timestamp);
    }

    public function getWorkedId(): ?int
    {
        return $this->workedId;
    }

    public function getProcessId(): ?int
    {
        return $this->processId;
    }

    public function getIncrement(): ?int
    {
        return $this->increment;
    }
}

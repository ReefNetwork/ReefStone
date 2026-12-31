<?php

namespace ree_jp\reef_stone\block\tile;

use pocketmine\block\tile\Tile;
use pocketmine\math\Facing;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;
use ree_jp\reef_stone\block\CommandBlock;
use ree_jp\reef_stone\command\CommandBlockExecutor;
use function max;
use function trim;

/**
 * コマンドブロックのブロックエンティティ。
 *
 * バニラの "CommandBlock" と同じ NBT 名で保存するので、旧ワールドに残っている
 * コマンドブロックのタイル（id: CommandBlock）もそのまま読み込める。
 */
class CommandBlockTile extends Tile
{
    public const TAG_COMMAND = "Command";
    public const TAG_TICK_DELAY = "TickDelay";
    public const TAG_AUTO = "auto";
    public const TAG_POWERED = "powered";
    public const TAG_CONDITIONAL = "conditional";
    public const TAG_LAST_OUTPUT = "LastOutput";
    public const TAG_SUCCESS_COUNT = "SuccessCount";
    public const TAG_EXECUTE_ON_FIRST_TICK = "ExecuteOnFirstTick";
    public const TAG_TRACK_OUTPUT = "TrackOutput";
    public const TAG_CUSTOM_NAME = "CustomName";

    private string $command = "";
    private int $tickDelay = 0;
    private bool $auto = false;
    private bool $powered = false;
    private bool $conditional = false;
    private bool $executeOnFirstTick = true;
    private bool $trackOutput = true;
    private string $lastOutput = "";
    private int $successCount = 0;

    /** 実行待ちの残り tick。0 なら待機していない（実行中のみの値なので保存しない） */
    private int $pendingTicks = 0;
    /** @s 用: 最後にこのブロックを操作したプレイヤー名 */
    private string $lastTriggerName = "";

    public function readSaveData(CompoundTag $nbt): void
    {
        $this->command = $nbt->getString(self::TAG_COMMAND, "");
        $this->tickDelay = max(0, $nbt->getInt(self::TAG_TICK_DELAY, 0));
        $this->auto = $nbt->getByte(self::TAG_AUTO, 0) !== 0;
        $this->powered = $nbt->getByte(self::TAG_POWERED, 0) !== 0;
        $this->conditional = $nbt->getByte(self::TAG_CONDITIONAL, 0) !== 0;
        $this->executeOnFirstTick = $nbt->getByte(self::TAG_EXECUTE_ON_FIRST_TICK, 1) !== 0;
        $this->trackOutput = $nbt->getByte(self::TAG_TRACK_OUTPUT, 1) !== 0;
        $this->lastOutput = $nbt->getString(self::TAG_LAST_OUTPUT, "");
        $this->successCount = $nbt->getInt(self::TAG_SUCCESS_COUNT, 0);
    }

    protected function writeSaveData(CompoundTag $nbt): void
    {
        $nbt->setString(self::TAG_COMMAND, $this->command);
        $nbt->setInt(self::TAG_TICK_DELAY, $this->tickDelay);
        $nbt->setByte(self::TAG_AUTO, $this->auto ? 1 : 0);
        $nbt->setByte(self::TAG_POWERED, $this->powered ? 1 : 0);
        $nbt->setByte(self::TAG_CONDITIONAL, $this->conditional ? 1 : 0);
        $nbt->setByte(self::TAG_EXECUTE_ON_FIRST_TICK, $this->executeOnFirstTick ? 1 : 0);
        $nbt->setByte(self::TAG_TRACK_OUTPUT, $this->trackOutput ? 1 : 0);
        $nbt->setString(self::TAG_LAST_OUTPUT, $this->lastOutput);
        $nbt->setInt(self::TAG_SUCCESS_COUNT, $this->successCount);
    }

    public function getCommand(): string
    {
        return $this->command;
    }

    public function setCommand(string $command): void
    {
        $this->command = $command;
    }

    public function getTickDelay(): int
    {
        return $this->tickDelay;
    }

    public function setTickDelay(int $tickDelay): void
    {
        $this->tickDelay = max(0, $tickDelay);
    }

    public function isAuto(): bool
    {
        return $this->auto;
    }

    public function setAuto(bool $auto): void
    {
        $this->auto = $auto;
    }

    public function isPowered(): bool
    {
        return $this->powered;
    }

    public function setPowered(bool $powered): void
    {
        $this->powered = $powered;
    }

    public function isConditional(): bool
    {
        return $this->conditional;
    }

    public function setConditional(bool $conditional): void
    {
        $this->conditional = $conditional;
    }

    public function getLastOutput(): string
    {
        return $this->lastOutput;
    }

    public function setLastOutput(string $lastOutput): void
    {
        $this->lastOutput = $lastOutput;
    }

    public function appendOutput(string $message): void
    {
        $this->lastOutput = trim($this->lastOutput === "" ? $message : $this->lastOutput . "\n" . $message);
    }

    public function getSuccessCount(): int
    {
        return $this->successCount;
    }

    public function setSuccessCount(int $successCount): void
    {
        $this->successCount = $successCount;
    }

    public function getLastTriggerName(): string
    {
        return $this->lastTriggerName;
    }

    public function setLastTriggerName(string $name): void
    {
        $this->lastTriggerName = $name;
    }

    /**
     * リピートコマンドブロックのループを（必要なら）開始する。
     * 実際の実行は onScheduledUpdate() で行う。
     */
    public function startTicking(): void
    {
        $this->getPosition()->getWorld()->scheduleDelayedBlockUpdate($this->getPosition(), 1);
    }

    /**
     * インパルスコマンドブロックの遅延実行を予約する。
     */
    public function scheduleImpulse(int $delay, CommandBlock $block): void
    {
        if ($delay <= 0) {
            $this->execute($block);
            return;
        }
        $this->pendingTicks = $delay;
        $this->getPosition()->getWorld()->scheduleDelayedBlockUpdate($this->getPosition(), 1);
    }

    public function onScheduledUpdate(CommandBlock $block): void
    {
        $world = $this->getPosition()->getWorld();
        $position = $this->getPosition();

        if ($block->getMode() === CommandBlock::MODE_REPEATING) {
            if (!$this->powered && !$this->auto) {
                $this->pendingTicks = 0;
                return;
            }
            if ($this->pendingTicks <= 0) {
                $this->pendingTicks = max(1, $this->tickDelay);
            }
            $this->pendingTicks--;
            if ($this->pendingTicks <= 0) {
                $this->execute($block);
                $this->pendingTicks = max(1, $this->tickDelay);
            }
            $world->scheduleDelayedBlockUpdate($position, 1);
            return;
        }

        if ($block->getMode() === CommandBlock::MODE_IMPULSE && $this->pendingTicks > 0) {
            $this->pendingTicks--;
            if ($this->pendingTicks <= 0) {
                $this->execute($block);
            } else {
                $world->scheduleDelayedBlockUpdate($position, 1);
            }
        }
    }

    /**
     * コマンドを実行し、向いている方向のチェーンコマンドブロックへ繋ぐ。
     *
     * @param array<int, true> $chainGuard チェーンの循環防止
     */
    public function execute(CommandBlock $block, array $chainGuard = []): bool
    {
        $success = false;
        if ($this->shouldRun($block)) {
            $this->lastOutput = "";
            $success = CommandBlockExecutor::execute($this, $block);
        }
        $this->successCount = $success ? 1 : 0;

        $next = $block->getSide($block->getFacing());
        if ($next instanceof CommandBlock && $next->getMode() === CommandBlock::MODE_CHAIN) {
            $guard = $chainGuard;
            $guard[World::blockHash($this->getPosition()->getFloorX(), $this->getPosition()->getFloorY(), $this->getPosition()->getFloorZ())] = true;
            $nextTile = $next->getTile();
            if ($nextTile !== null) {
                $nextHash = World::blockHash($next->getPosition()->getFloorX(), $next->getPosition()->getFloorY(), $next->getPosition()->getFloorZ());
                if (!isset($guard[$nextHash])) {
                    $nextTile->execute($next, $guard);
                }
            }
        }

        return $success;
    }

    public function shouldRun(CommandBlock $block): bool
    {
        if (trim($this->command) === "") {
            return false;
        }

        if ($block->isConditional()) {
            $previous = $block->getSide(Facing::opposite($block->getFacing()));
            if (!$previous instanceof CommandBlock) {
                return false;
            }
            $previousTile = $previous->getTile();
            if ($previousTile === null || $previousTile->getSuccessCount() <= 0) {
                return false;
            }
        }

        if ($block->getMode() === CommandBlock::MODE_REPEATING) {
            return $this->powered || $this->auto;
        }

        return true;
    }
}
